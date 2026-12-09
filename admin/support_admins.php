<?php
/**
 * Super Admin - Support Admin Management with Password Reset & Modal Popup Forms
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::requireRole(ROLE_SUPER_ADMIN);

$pageTitle = "সাপোর্ট এডমিন ও পারমিশন";
$db = Database::getInstance();
$message = '';
$error = '';

// Handle Support Admin Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $action = $_POST['action'];

        if ($action === 'reset_password') {
            $targetUserId = (int)($_POST['target_user_id'] ?? 0);
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if ($targetUserId <= 0 || empty($newPassword)) {
                $error = 'নতুন পাসওয়ার্ড প্রদান করুন।';
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'পাসওয়ার্ড দুটি হুবহু মেলেনি।';
            } else {
                $hashed = Security::hashPassword($newPassword);
                $stmtPass = $db->prepare("UPDATE users SET password = :pass WHERE id = :uid");
                $stmtPass->execute([':pass' => $hashed, ':uid' => $targetUserId]);

                ActivityLogger::log('super_admin_reset_password', 'users', null, ['target_user' => $targetUserId]);
                $message = 'সাপোর্ট এডমিনের পাসওয়ার্ড সফলভাবে আপডেট করা হয়েছে।';
            }
        } elseif ($action === 'create_support_admin') {
            $fullName = trim($_POST['full_name'] ?? '');
            $mobile = trim($_POST['mobile'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($fullName) || empty($mobile) || empty($email) || empty($username) || empty($password)) {
                $error = 'সবগুলো তথ্য সঠিকভাবে প্রদান করুন।';
            } else {
                $check = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :u OR email = :e");
                $check->execute([':u' => $username, ':e' => $email]);
                if ($check->fetchColumn() > 0) {
                    $error = 'ইউজারনেম অথবা ইমেইল ইতিমধ্যে ব্যবহার করা হয়েছে।';
                } else {
                    $hashed = Security::hashPassword($password);
                    $stmt = $db->prepare("INSERT INTO users (role_id, house_id, full_name, mobile, email, username, password, joining_date, status, created_at)
                                          VALUES (:rid, NULL, :name, :mobile, :email, :username, :pass, CURDATE(), 'active', NOW())");
                    $stmt->execute([
                        ':rid' => ROLE_SUPPORT_ADMIN,
                        ':name' => $fullName,
                        ':mobile' => $mobile,
                        ':email' => $email,
                        ':username' => $username,
                        ':pass' => $hashed
                    ]);
                    $newId = $db->lastInsertId();

                    foreach (PERMISSIONS_SUPPORT_ADMIN as $pkey => $pname) {
                        $stmtP = $db->prepare("INSERT INTO support_admin_permissions (user_id, permission_key, is_granted) VALUES (:uid, :pkey, 1)");
                        $stmtP->execute([':uid' => $newId, ':pkey' => $pkey]);
                    }

                    ActivityLogger::log('support_admin_create', 'users', null, ['user_id' => $newId, 'name' => $fullName]);
                    $message = 'নতুন সাপোর্ট এডমিন অ্যাকাউন্ট তৈরি করা হয়েছে।';
                }
            }
        } elseif ($action === 'update_permissions') {
            $targetUserId = (int)($_POST['target_user_id'] ?? 0);
            $selectedPerms = $_POST['permissions'] ?? [];

            if ($targetUserId > 0) {
                foreach (PERMISSIONS_SUPPORT_ADMIN as $pkey => $plabel) {
                    $isGranted = in_array($pkey, $selectedPerms) ? 1 : 0;
                    $stmtP = $db->prepare("INSERT INTO support_admin_permissions (user_id, permission_key, is_granted)
                                           VALUES (:uid, :pkey, :grant)
                                           ON DUPLICATE KEY UPDATE is_granted = :grant2");
                    $stmtP->execute([':uid' => $targetUserId, ':pkey' => $pkey, ':grant' => $isGranted, ':grant2' => $isGranted]);
                }

                ActivityLogger::log('support_admin_permissions_update', 'users', null, ['target_user' => $targetUserId]);
                $message = 'সাপোর্ট এডমিনের পারমিশন সফলভাবে আপডেট করা হয়েছে।';
            }
        }
    }
}

// Fetch Support Admins List
$stmtSupp = $db->query("SELECT * FROM users WHERE role_id = " . ROLE_SUPPORT_ADMIN . " ORDER BY id DESC");
$supportAdmins = $stmtSupp->fetchAll();

function getSupportAdminPermissions(int $userId): array {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT permission_key, is_granted FROM support_admin_permissions WHERE user_id = :uid");
    $stmt->execute([':uid' => $userId]);
    $rows = $stmt->fetchAll();
    $perms = [];
    foreach ($rows as $r) {
        $perms[$r['permission_key']] = (bool)$r['is_granted'];
    }
    return $perms;
}

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-headset text-primary me-2"></i>সাপোর্ট এডমিন ও পারমিশন কন্ট্রোল</h3>
                <p class="text-muted small mb-0">সুপার এডমিনের সহকারী হিসেবে সাপোর্ট এডমিন নিয়োগ, পাসওয়ার্ড রিসেট ও পারমিশন প্রদান</p>
            </div>
            <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addSupportAdminModal">
                <i class="fas fa-user-plus me-1"></i> নতুন সাপোর্ট এডমিন যুক্ত করুন
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show mb-3 py-2"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-3 py-2"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- Full Width Support Admin List Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-2">
                <h5 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-users-cog me-1"></i>সাপোর্ট এডমিনদের তালিকা & পারমিশন (<?php echo FormatHelper::bnNum(count($supportAdmins)); ?> জন)</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>নাম</th>
                            <th>মোবাইল / ইমেইল</th>
                            <th>ইউজারনেম</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-center">পারমিশন & এক্সেস</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($supportAdmins)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">কোনো সাপোর্ট এডমিন পাওয়া যায়নি। নতুন সাপোর্ট এডমিন তৈরি করতে ওপরের বাটনে চাপ দিন।</td></tr>
                        <?php else: ?>
                            <?php foreach ($supportAdmins as $idx => $sa): ?>
                                <?php $userPerms = getSupportAdminPermissions((int)$sa['id']); ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($sa['full_name']); ?></td>
                                    <td>
                                        <div><?php echo FormatHelper::bnNum($sa['mobile']); ?></div>
                                        <small class="text-muted"><?php echo Security::sanitize($sa['email']); ?></small>
                                    </td>
                                    <td><code><?php echo Security::sanitize($sa['username']); ?></code></td>
                                    <td><?php echo FormatHelper::statusBadge($sa['status']); ?></td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <button class="btn btn-sm btn-outline-warning text-dark fw-bold" data-bs-toggle="modal" data-bs-target="#resetPassModal<?php echo $sa['id']; ?>" title="পাসওয়ার্ড পরিবর্তন করুন">
                                                <i class="fas fa-key me-1"></i> পাসওয়ার্ড রিসেট
                                            </button>
                                            <button class="btn btn-sm btn-outline-primary fw-bold" data-bs-toggle="modal" data-bs-target="#permModal<?php echo $sa['id']; ?>">
                                                <i class="fas fa-shield-alt me-1"></i> পারমিশন সেট
                                            </button>
                                            <a href="<?php echo BASE_URL; ?>/admin/impersonate.php?action=start&user_id=<?php echo $sa['id']; ?>" class="btn btn-sm btn-success fw-bold">
                                                <i class="fas fa-sign-in-alt me-1"></i> অটো লগইন
                                            </a>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Reset Password Modal -->
                                <div class="modal fade" id="resetPassModal<?php echo $sa['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="support_admins.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action" value="reset_password">
                                                <input type="hidden" name="target_user_id" value="<?php echo $sa['id']; ?>">

                                                <div class="modal-header bg-warning text-dark py-3">
                                                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-key me-1"></i>সাপোর্ট এডমিনের পাসওয়ার্ড পরিবর্তন</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-3">
                                                    <p class="mb-2"><strong>এডমিনের নাম:</strong> <?php echo Security::sanitize($sa['full_name']); ?> (<code><?php echo Security::sanitize($sa['username']); ?></code>)</p>

                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold small mb-1">নতুন পাসওয়ার্ড <span class="text-danger">*</span></label>
                                                        <input type="password" name="new_password" class="form-control form-control-sm" required placeholder="******">
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold small mb-1">কনফার্ম নতুন পাসওয়ার্ড <span class="text-danger">*</span></label>
                                                        <input type="password" name="confirm_password" class="form-control form-control-sm" required placeholder="******">
                                                    </div>
                                                </div>
                                                <div class="modal-footer py-2">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                                                    <button type="submit" class="btn btn-warning btn-sm fw-bold"><i class="fas fa-check me-1"></i> পাসওয়ার্ড সেভ করুন</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Permission Modal -->
                                <div class="modal fade" id="permModal<?php echo $sa['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content">
                                            <form action="support_admins.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action" value="update_permissions">
                                                <input type="hidden" name="target_user_id" value="<?php echo $sa['id']; ?>">

                                                <div class="modal-header bg-primary text-white py-3">
                                                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-shield-alt me-1"></i>সাপোর্ট এডমিন পারমিশন কনফিগারেশন</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-3">
                                                    <p class="fw-bold mb-3 text-dark">এডমিন: <?php echo Security::sanitize($sa['full_name']); ?> (<code><?php echo Security::sanitize($sa['username']); ?></code>)</p>

                                                    <div class="row g-3">
                                                        <?php foreach (PERMISSIONS_SUPPORT_ADMIN as $pkey => $plabel): ?>
                                                            <?php $checked = (!isset($userPerms[$pkey]) || $userPerms[$pkey]) ? 'checked' : ''; ?>
                                                            <div class="col-md-6">
                                                                <div class="form-check card p-3 border shadow-sm h-100">
                                                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="<?php echo $pkey; ?>" id="p_<?php echo $sa['id'] . '_' . $pkey; ?>" <?php echo $checked; ?>>
                                                                    <label class="form-check-label fw-bold text-dark ms-2" for="p_<?php echo $sa['id'] . '_' . $pkey; ?>">
                                                                        <?php echo $plabel; ?>
                                                                    </label>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                                <div class="modal-footer py-2">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save me-1"></i> পারমিশন সেভ করুন</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Support Admin Modal -->
<div class="modal fade" id="addSupportAdminModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="support_admins.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="create_support_admin">

                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-user-plus me-1"></i>নতুন সাপোর্ট এডমিন যুক্ত করুন</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">এডমিনের নাম <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control form-control-sm" required placeholder="e.g. মোঃ তানভীর আহমেদ">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">মোবাইল নম্বর <span class="text-danger">*</span></label>
                        <input type="text" name="mobile" class="form-control form-control-sm" required placeholder="01700000000">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ইমেইল এড্রেস <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control form-control-sm" required placeholder="support@example.com">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ইউজারনেম (Username) <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control form-control-sm" required placeholder="support_tanvir">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">পাসওয়ার্ড <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control form-control-sm" required placeholder="******">
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-user-check me-1"></i> অ্যাকাউন্ট তৈরি করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
