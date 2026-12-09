<?php
/**
 * Super Admin & Support Admin - House Admin Management with Password Reset & Modal Forms
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::requireLogin();
$userRole = AuthHelper::getUserRole();

if ($userRole === ROLE_SUPPORT_ADMIN) {
    if (!AuthHelper::hasSupportPermission(AuthHelper::getUserId(), 'house_admin_manage')) {
        die("<div style='padding:30px; text-align:center;'>আপনাকে হাউস এডমিন ব্যবস্থাপনার অনুমতি দেওয়া হয়নি।</div>");
    }
} elseif ($userRole !== ROLE_SUPER_ADMIN) {
    AuthHelper::requireRole(ROLE_SUPER_ADMIN);
}

$pageTitle = "হাউস এডমিন ব্যবস্থাপনা";
$db = Database::getInstance();
$message = '';
$error = '';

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
                $message = 'হাউস এডমিনের পাসওয়ার্ড সফলভাবে আপডেট করা হয়েছে।';
            }
        } elseif ($action === 'create_house_admin') {
            $houseId = (int)($_POST['house_id'] ?? 0);
            $fullName = trim($_POST['full_name'] ?? '');
            $mobile = trim($_POST['mobile'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($houseId) || empty($fullName) || empty($mobile) || empty($email) || empty($username) || empty($password)) {
                $error = 'সবগুলো তথ্য সঠিকভাবে প্রদান করুন।';
            } else {
                $check = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :u OR email = :e");
                $check->execute([':u' => $username, ':e' => $email]);
                if ($check->fetchColumn() > 0) {
                    $error = 'এই ইউজারনেম অথবা ইমেইল ইতিমধ্যে ব্যবহার করা হয়েছে।';
                } else {
                    $hashed = Security::hashPassword($password);
                    $stmt = $db->prepare("INSERT INTO users (role_id, house_id, full_name, mobile, email, username, password, joining_date, status, created_at)
                                          VALUES (:rid, :hid, :name, :mobile, :email, :username, :pass, CURDATE(), 'active', NOW())");
                    $stmt->execute([
                        ':rid' => ROLE_HOUSE_ADMIN,
                        ':hid' => $houseId,
                        ':name' => $fullName,
                        ':mobile' => $mobile,
                        ':email' => $email,
                        ':username' => $username,
                        ':pass' => $hashed
                    ]);
                    $newUserId = $db->lastInsertId();

                    $map = $db->prepare("INSERT INTO house_admins (house_id, user_id, assigned_at) VALUES (:hid, :uid, NOW())");
                    $map->execute([':hid' => $houseId, ':uid' => $newUserId]);

                    foreach (PERMISSIONS_HOUSE_ADMIN as $pkey => $pname) {
                        $stmtP = $db->prepare("INSERT INTO house_admin_permissions (user_id, house_id, permission_key, is_granted) VALUES (:uid, :hid, :pkey, 1)");
                        $stmtP->execute([':uid' => $newUserId, ':hid' => $houseId, ':pkey' => $pkey]);
                    }

                    ActivityLogger::log('house_admin_create', 'users', null, ['user_id' => $newUserId, 'house_id' => $houseId]);
                    $message = 'নতুন হাউস এডমিন অ্যাকাউন্ট সফলভাবে তৈরি করা হয়েছে।';
                }
            }
        } elseif ($action === 'update_house_admin_permissions') {
            $targetUserId = (int)($_POST['target_user_id'] ?? 0);
            $targetHouseId = (int)($_POST['target_house_id'] ?? 0);
            $selectedPerms = $_POST['permissions'] ?? [];

            if ($targetUserId > 0 && $targetHouseId > 0) {
                foreach (PERMISSIONS_HOUSE_ADMIN as $pkey => $plabel) {
                    $isGranted = in_array($pkey, $selectedPerms) ? 1 : 0;
                    $stmtP = $db->prepare("INSERT INTO house_admin_permissions (user_id, house_id, permission_key, is_granted)
                                           VALUES (:uid, :hid, :pkey, :grant)
                                           ON DUPLICATE KEY UPDATE is_granted = :grant2");
                    $stmtP->execute([':uid' => $targetUserId, ':hid' => $targetHouseId, ':pkey' => $pkey, ':grant' => $isGranted, ':grant2' => $isGranted]);
                }

                ActivityLogger::log('house_admin_permissions_update', 'users', null, ['target_user' => $targetUserId, 'house_id' => $targetHouseId]);
                $message = 'হাউস এডমিনের পারমিশন সফলভাবে আপডেট করা হয়েছে।';
            }
        }
    }
}

// Fetch Houses
$houses = $db->query("SELECT id, name FROM houses WHERE status = 'active' ORDER BY name ASC")->fetchAll();

// Fetch House Admins List
$stmtAdmins = $db->query("SELECT u.*, h.name as house_name
                          FROM users u
                          JOIN houses h ON u.house_id = h.id
                          WHERE u.role_id = " . ROLE_HOUSE_ADMIN . "
                          ORDER BY u.id DESC");
$admins = $stmtAdmins->fetchAll();

function getHouseAdminPermissions(int $userId, int $houseId): array {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT permission_key, is_granted FROM house_admin_permissions WHERE user_id = :uid AND house_id = :hid");
    $stmt->execute([':uid' => $userId, ':hid' => $houseId]);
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
                <h3 class="fw-bold mb-1"><i class="fas fa-user-shield text-primary me-2"></i>হাউস এডমিন ব্যবস্থাপনা</h3>
                <p class="text-muted small mb-0">নতুন হাউস এডমিন তৈরি করুন, পাসওয়ার্ড রিসেট করুন ও কাস্টম পারমিশন কন্ট্রোল করুন</p>
            </div>
            <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addHouseAdminModal">
                <i class="fas fa-user-plus me-1"></i> নতুন হাউস এডমিন যুক্ত করুন
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show mb-3 py-2"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-3 py-2"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- Full Width Admin List Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-2">
                <h5 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-list me-1"></i>হাউস এডমিনদের তালিকা (<?php echo FormatHelper::bnNum(count($admins)); ?> জন)</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>এডমিনের নাম</th>
                            <th>বরাদ্দকৃত হাউস</th>
                            <th>মোবাইল / ইমেইল</th>
                            <th>ইউজারনেম</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-center">পারমিশন & এক্সেস</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($admins)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">কোনো হাউস এডমিন পাওয়া যায়নি। নতুন এডমিন তৈরি করতে ওপরের বাটনে চাপ দিন।</td></tr>
                        <?php else: ?>
                            <?php foreach ($admins as $idx => $a): ?>
                                <?php $haPerms = getHouseAdminPermissions((int)$a['id'], (int)$a['house_id']); ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($a['full_name']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo Security::sanitize($a['house_name']); ?></span></td>
                                    <td>
                                        <div><?php echo FormatHelper::bnNum($a['mobile']); ?></div>
                                        <small class="text-muted"><?php echo Security::sanitize($a['email']); ?></small>
                                    </td>
                                    <td><code><?php echo Security::sanitize($a['username']); ?></code></td>
                                    <td><?php echo FormatHelper::statusBadge($a['status']); ?></td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <button class="btn btn-sm btn-outline-warning text-dark fw-bold" data-bs-toggle="modal" data-bs-target="#resetPassModal<?php echo $a['id']; ?>" title="পাসওয়ার্ড পরিবর্তন করুন">
                                                <i class="fas fa-key me-1"></i> পাসওয়ার্ড রিসেট
                                            </button>
                                            <button class="btn btn-sm btn-outline-primary fw-bold" data-bs-toggle="modal" data-bs-target="#haPermModal<?php echo $a['id']; ?>">
                                                <i class="fas fa-sliders-h me-1"></i> পারমিশন সেট
                                            </button>
                                            <a href="<?php echo BASE_URL; ?>/admin/impersonate.php?action=start&user_id=<?php echo $a['id']; ?>" class="btn btn-sm btn-success fw-bold" title="১-ক্লিকে এডমিন প্যানেলে অটো লগইন করুন">
                                                <i class="fas fa-sign-in-alt me-1"></i> অটো লগইন
                                            </a>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Reset Password Modal -->
                                <div class="modal fade" id="resetPassModal<?php echo $a['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="house_admins.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action" value="reset_password">
                                                <input type="hidden" name="target_user_id" value="<?php echo $a['id']; ?>">

                                                <div class="modal-header bg-warning text-dark py-3">
                                                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-key me-1"></i>হাউস এডমিনের পাসওয়ার্ড পরিবর্তন</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-3">
                                                    <p class="mb-2"><strong>এডমিনের নাম:</strong> <?php echo Security::sanitize($a['full_name']); ?> (<code><?php echo Security::sanitize($a['username']); ?></code>)</p>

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

                                <!-- House Admin Permission Modal -->
                                <div class="modal fade" id="haPermModal<?php echo $a['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content">
                                            <form action="house_admins.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action" value="update_house_admin_permissions">
                                                <input type="hidden" name="target_user_id" value="<?php echo $a['id']; ?>">
                                                <input type="hidden" name="target_house_id" value="<?php echo $a['house_id']; ?>">

                                                <div class="modal-header bg-primary text-white py-3">
                                                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-sliders-h me-1"></i>হাউস এডমিন পারমিশন কনফিগারেশন</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-3">
                                                    <p class="fw-bold mb-3 text-dark">এডমিন: <?php echo Security::sanitize($a['full_name']); ?> | মেস: <?php echo Security::sanitize($a['house_name']); ?></p>

                                                    <div class="row g-3">
                                                        <?php foreach (PERMISSIONS_HOUSE_ADMIN as $pkey => $plabel): ?>
                                                            <?php $checked = (!isset($haPerms[$pkey]) || $haPerms[$pkey]) ? 'checked' : ''; ?>
                                                            <div class="col-md-6">
                                                                <div class="form-check card p-3 border shadow-sm h-100">
                                                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="<?php echo $pkey; ?>" id="hap_<?php echo $a['id'] . '_' . $pkey; ?>" <?php echo $checked; ?>>
                                                                    <label class="form-check-label fw-bold text-dark ms-2" for="hap_<?php echo $a['id'] . '_' . $pkey; ?>">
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

<!-- Add House Admin Modal -->
<div class="modal fade" id="addHouseAdminModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="house_admins.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="create_house_admin">

                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-user-plus me-1"></i>নতুন হাউস এডমিন যুক্ত করুন</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">হাউস (Mess) নির্বাচন করুন <span class="text-danger">*</span></label>
                        <select name="house_id" class="form-select form-select-sm" required>
                            <option value="">-- মেস পছন্দ করুন --</option>
                            <?php foreach ($houses as $h): ?>
                                <option value="<?php echo $h['id']; ?>"><?php echo Security::sanitize($h['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">এডমিনের পুরো নাম <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control form-control-sm" required placeholder="e.g. মোঃ আবদুর রহিম">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">মোবাইল নম্বর <span class="text-danger">*</span></label>
                        <input type="text" name="mobile" class="form-control form-control-sm" required placeholder="01700000000">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ইমেইল <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control form-control-sm" required placeholder="admin@example.com">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ইউজারনেম (Username) <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control form-control-sm" required placeholder="admin_rahim">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">পাসওয়ার্ড <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control form-control-sm" required placeholder="******">
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-user-plus me-1"></i> এডমিন অ্যাকাউন্ট তৈরি করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
