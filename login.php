<?php
/**
 * Ultra-Modern Glassmorphic Login Page
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::initSession();

if (AuthHelper::isLoggedIn()) {
    header("Location: " . BASE_URL . "/index.php");
    exit;
}

$error = '';
$timeout = isset($_GET['timeout']) ? 'আপনার সেশনের মেয়াদ শেষ হয়ে গেছে। দয়া করে পুনরায় লগইন করুন।' : '';
$expired = isset($_GET['expired']) ? 'আপনার ম্যানেজার অ্যাকাউন্টের মেয়াদ শেষ হয়ে গেছে। মেস এডমিন বা সুপার এডমিনের সাথে যোগাযোগ করুন।' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginInput = trim($_POST['login_input'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর। পুনরায় চেষ্টা করুন।';
    } elseif (empty($loginInput) || empty($password)) {
        $error = 'ইউজারনেম/ইমেইল এবং পাসওয়ার্ড প্রদান করুন।';
    } else {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM users WHERE username = :input1 OR email = :input2 LIMIT 1");
            $stmt->execute([':input1' => $loginInput, ':input2' => $loginInput]);
            $user = $stmt->fetch();

            if ($user && Security::verifyPassword($password, $user['password'])) {
                if ($user['status'] !== 'active') {
                    $error = 'আপনার অ্যাকাউন্টটি নিষ্ক্রিয় (Inactive) অথবা সাসপেন্ড করা আছে।';
                } else {
                    $roleId = (int)$user['role_id'];

                    if ($roleId === ROLE_MANAGER) {
                        if (AuthHelper::isManagerExpired((int)$user['id'], (int)$user['house_id'])) {
                            $error = 'আপনার ম্যানেজার অ্যাকাউন্টের মেয়াদ শেষ হয়ে গেছে। অনুগ্রহ করে মেয়াদ বৃদ্ধি করুন।';
                        }
                    }

                    if (empty($error)) {
                        $_SESSION['user_id'] = (int)$user['id'];
                        $_SESSION['user_role'] = $roleId;
                        $_SESSION['house_id'] = (int)$user['house_id'];
                        $_SESSION['full_name'] = $user['full_name'];
                        $_SESSION['last_activity'] = time();

                        ActivityLogger::log('login_success', 'auth', null, ['user_id' => $user['id']], (int)$user['house_id'], (int)$user['id']);

                        header("Location: " . BASE_URL . "/index.php");
                        exit;
                    }
                }
            } else {
                ActivityLogger::log('login_failed', 'auth', null, ['login_input' => $loginInput]);
                $error = 'ইউজারনেম অথবা পাসওয়ার্ড ভুল হয়েছে।';
            }
        } catch (\Exception $e) {
            $error = 'সার্ভার ত্রুটি: ' . $e->getMessage();
        }
    }
}

$csrfToken = Security::generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>লগইন - স্মার্ট হাউস & মেস ম্যানেজমেন্ট</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Hind Siliguri', -apple-system, sans-serif;
            background: radial-gradient(circle at 10% 20%, #0f172a 0%, #1e293b 90%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #1e293b;
        }
        .login-wrapper {
            max-width: 440px;
            width: 100%;
        }
        .login-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: transform 0.3s ease;
        }
        .login-header {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff;
            padding: 35px 25px 30px 25px;
            text-align: center;
            position: relative;
        }
        .login-header .brand-icon {
            width: 65px;
            height: 65px;
            background: rgba(255, 255, 255, 0.18);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }
        .login-header h3 {
            margin: 0;
            font-weight: 700;
            font-size: 1.5rem;
            letter-spacing: 0.3px;
        }
        .login-header small {
            color: #e0f2fe;
            font-size: 0.88rem;
        }
        .login-body {
            padding: 32px 28px;
        }
        .form-control {
            border-radius: 10px;
            padding: 11px 16px;
            font-size: 0.95rem;
            border: 1px solid #cbd5e1;
        }
        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        .input-group-text {
            border-radius: 10px 0 0 10px;
            background-color: #f8fafc;
            border-color: #cbd5e1;
            color: #64748b;
        }
        .btn-login {
            background: #2563eb;
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-size: 1rem;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
            transition: all 0.2s ease;
        }
        .btn-login:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }
        .demo-box {
            background: #f1f5f9;
            border-radius: 12px;
            padding: 14px;
            margin-top: 20px;
            border: 1px dashed #cbd5e1;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card">
            <div class="login-header">
                <div class="brand-icon">
                    <i class="fas fa-home fa-2x"></i>
                </div>
                <h3>স্মার্ট মেস সিস্টেম</h3>
                <small>মাল্টি-হাউস স্মার্ট মেস & একাউন্টিং সলিউশন</small>
            </div>
            <div class="login-body">
                <?php if ($timeout): ?>
                    <div class="alert alert-warning py-2 mb-3 small"><i class="fas fa-exclamation-triangle me-1"></i> <?php echo $timeout; ?></div>
                <?php endif; ?>

                <?php if ($expired): ?>
                    <div class="alert alert-danger py-2 mb-3 small"><i class="fas fa-lock me-1"></i> <?php echo $expired; ?></div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 mb-3 small"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?></div>
                <?php endif; ?>

                <form action="login.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">ইউজারনেম অথবা ইমেইল এড্রেস</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" name="login_input" class="form-control" placeholder="test@gmail.com or username" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold small text-dark">পাসওয়ার্ড</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" name="password" id="passwordInput" class="form-control" placeholder="******" required>
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility()"><i class="fas fa-eye" id="passToggleIcon"></i></button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 btn-login text-white mb-2"><i class="fas fa-sign-in-alt me-2"></i>লগইন করুন</button>
                </form>

                <div class="demo-box text-center text-muted">
                    <div class="fw-bold text-dark mb-1"><i class="fas fa-key me-1 text-primary"></i> ডেমো সুপার এডমিন ক্রেডেনশিয়াল:</div>
                    <div>ইমেইল: <code class="text-dark fw-bold">test@gmail.com</code> | পাসওয়ার্ড: <code class="text-dark fw-bold">12345678</code></div>
                </div>
            </div>
        </div>
    </div>

<script>
function togglePasswordVisibility() {
    const input = document.getElementById('passwordInput');
    const icon = document.getElementById('passToggleIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
</script>
</body>
</html>
