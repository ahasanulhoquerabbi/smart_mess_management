<?php
/**
 * Login Page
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

                    // If Manager, check validity / expiration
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
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            max-width: 420px;
            width: 100%;
            overflow: hidden;
        }
        .login-header {
            background: #0284c7;
            color: #ffffff;
            padding: 30px 20px;
            text-align: center;
        }
        .login-header h3 {
            margin: 0;
            font-weight: 700;
        }
        .login-body {
            padding: 30px;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <h3><i class="fas fa-home me-2"></i>মেস ম্যানেজমেন্ট</h3>
            <small>স্মার্ট হাউস কমার্শিয়াল সলিউশন</small>
        </div>
        <div class="login-body">
            <?php if ($timeout): ?>
                <div class="alert alert-warning py-2"><i class="fas fa-exclamation-triangle me-1"></i> <?php echo $timeout; ?></div>
            <?php endif; ?>

            <?php if ($expired): ?>
                <div class="alert alert-danger py-2"><i class="fas fa-lock me-1"></i> <?php echo $expired; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                <div class="mb-3">
                    <label class="form-label fw-bold">ইউজারনেম অথবা ইমেইল</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" name="login_input" class="form-control" placeholder="Username or Email" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">পাসওয়ার্ড</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="Password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold"><i class="fas fa-sig-in-alt me-2"></i>লগইন করুন</button>
            </form>
        </div>
    </div>
</body>
</html>
