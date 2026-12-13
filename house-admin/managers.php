<?php
/**
 * House Admin & Super Admin - Manager Appointment, 15-Day Validity & Demotion Control
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::requireRole(ROLE_SUPER_ADMIN, ROLE_HOUSE_ADMIN);

$pageTitle = "ম্যানেজার নিয়োগ ও পারমিশন";
$db = Database::getInstance();

$houseId = AuthHelper::getHouseId();
if ($houseId === 0) {
    $houseId = (int)($_GET['house_id'] ?? $_POST['house_id'] ?? $db->query("SELECT id FROM houses WHERE status = 'active' LIMIT 1")->fetchColumn() ?: 0);
}

$message = '';
$error = '';

// Handle Actions (Create, Promote Member to Manager, Demote Manager, Edit, Delete, Permissions)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $actionType = $_POST['action_type'] ?? '';

        if ($actionType === 'promote_member') {
            $memberId = (int)($_POST['member_id'] ?? 0);
            $durationType = $_POST['duration_type'] ?? '15_days';
            $startDate = $_POST['start_date'] ?? date('Y-m-d');
            $customExpiry = $_POST['custom_expiry_date'] ?? null;
            $targetHouse = (int)($_POST['house_id'] ?? $houseId);

            if ($memberId <= 0 || empty($targetHouse)) {
                $error = 'মেম্বার নির্বাচন করুন।';
            } else {
                // Update role_id to Manager (ROLE_MANAGER = 3)
                $db->prepare("UPDATE users SET role_id = " . ROLE_MANAGER . " WHERE id = :uid AND house_id = :hid")->execute([':uid' => $memberId, ':hid' => $targetHouse]);

                // Calculate expiry date
                $expiryDate = null;
                if ($durationType === '15_days') $expiryDate = date('Y-m-d', strtotime('+15 days', strtotime($startDate)));
                elseif ($durationType === '1_month') $expiryDate = date('Y-m-d', strtotime('+1 month', strtotime($startDate)));
                elseif ($durationType === '3_months') $expiryDate = date('Y-m-d', strtotime('+3 months', strtotime($startDate)));
                elseif ($durationType === '6_months') $expiryDate = date('Y-m-d', strtotime('+6 months', strtotime($startDate)));
                elseif ($durationType === '12_months') $expiryDate = date('Y-m-d', strtotime('+12 months', strtotime($startDate)));
                elseif ($durationType === 'custom') $expiryDate = $customExpiry;

                // Record validity
                $stmtVal = $db->prepare("INSERT INTO manager_validities (user_id, house_id, start_date, expiry_date, duration_type, status, created_by, created_at)
                                         VALUES (:uid, :hid, :sdate, :edate, :dtype, 'active', :cb, NOW())");
                $stmtVal->execute([
                    ':uid' => $memberId,
                    ':hid' => $targetHouse,
                    ':sdate' => $startDate,
                    ':edate' => $expiryDate,
                    ':dtype' => $durationType,
                    ':cb' => AuthHelper::getUserId()
                ]);

                // Grant default permissions
                $insertPerm = $db->prepare("INSERT INTO manager_permissions (user_id, house_id, permission_key, is_granted)
                                            VALUES (:uid, :hid, :pkey, 1) ON DUPLICATE KEY UPDATE is_granted = 1");
                foreach (array_keys(PERMISSIONS_LIST) as $pkey) {
                    $insertPerm->execute([':uid' => $memberId, ':hid' => $targetHouse, ':pkey' => $pkey]);
                }

                ActivityLogger::log('manager_promote', 'users', null, ['id' => $memberId, 'duration' => $durationType], $targetHouse);
                $message = 'সদস্যকে সফলভাবে মেস ম্যানেজার পদে উন্নীত করা হয়েছে।';
            }
        } elseif ($actionType === 'demote_manager') {
            $managerId = (int)($_POST['user_id'] ?? 0);
            $targetHouse = (int)($_POST['house_id'] ?? $houseId);

            if ($managerId > 0) {
                $db->prepare("UPDATE users SET role_id = " . ROLE_MEMBER . " WHERE id = :uid AND house_id = :hid")->execute([':uid' => $managerId, ':hid' => $targetHouse]);
                $db->prepare("UPDATE manager_validities SET status = 'settled' WHERE user_id = :uid AND house_id = :hid")->execute([':uid' => $managerId, ':hid' => $targetHouse]);

                ActivityLogger::log('manager_demote', 'users', null, ['id' => $managerId], $targetHouse);
                $message = 'ম্যানেজারকে সফলভাবে সাধারণ মেস মেম্বার পদে ডিমোট/পরিবর্তন করা হয়েছে।';
            }
        } elseif ($actionType === 'create_manager') {
            $fullName = trim($_POST['full_name'] ?? '');
            $mobile = trim($_POST['mobile'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $durationType = $_POST['duration_type'] ?? '15_days';
            $startDate = $_POST['start_date'] ?? date('Y-m-d');
            $customExpiry = $_POST['custom_expiry_date'] ?? null;
            $targetHouse = (int)($_POST['house_id'] ?? $houseId);

            if (empty($targetHouse) || empty($fullName) || empty($mobile) || empty($email) || empty($username) || empty($password)) {
                $error = 'মেস নির্বাচনসহ সবগুলো তথ্য সঠিকভাবে প্রদান করুন।';
            } else {
                $check = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :u OR email = :e");
                $check->execute([':u' => $username, ':e' => $email]);
                if ($check->fetchColumn() > 0) {
                    $error = 'ইউজারনেম বা ইমেইল আগে থেকেই বিদ্যমান।';
                } else {
                    $hashed = Security::hashPassword($password);
                    $stmtUser = $db->prepare("INSERT INTO users (role_id, house_id, full_name, mobile, email, username, password, joining_date, status, created_at)
                                              VALUES (:rid, :hid, :name, :mobile, :email, :username, :pass, CURDATE(), 'active', NOW())");
                    $stmtUser->execute([
                        ':rid' => ROLE_MANAGER,
                        ':hid' => $targetHouse,
                        ':name' => $fullName,
                        ':mobile' => $mobile,
                        ':email' => $email,
                        ':username' => $username,
                        ':pass' => $hashed
                    ]);
                    $newManagerId = $db->lastInsertId();

                    $expiryDate = null;
                    if ($durationType === '15_days') $expiryDate = date('Y-m-d', strtotime('+15 days', strtotime($startDate)));
                    elseif ($durationType === '1_month') $expiryDate = date('Y-m-d', strtotime('+1 month', strtotime($startDate)));
                    elseif ($durationType === '3_months') $expiryDate = date('Y-m-d', strtotime('+3 months', strtotime($startDate)));
                    elseif ($durationType === '6_months') $expiryDate = date('Y-m-d', strtotime('+6 months', strtotime($startDate)));
                    elseif ($durationType === '12_months') $expiryDate = date('Y-m-d', strtotime('+12 months', strtotime($startDate)));
                    elseif ($durationType === 'custom') $expiryDate = $customExpiry;

                    $stmtVal = $db->prepare("INSERT INTO manager_validities (user_id, house_id, start_date, expiry_date, duration_type, status, created_by, created_at)
                                             VALUES (:uid, :hid, :sdate, :edate, :dtype, 'active', :cb, NOW())");
                    $stmtVal->execute([
                        ':uid' => $newManagerId,
                        ':hid' => $targetHouse,
                        ':sdate' => $startDate,
                        ':edate' => $expiryDate,
                        ':dtype' => $durationType,
                        ':cb' => AuthHelper::getUserId()
                    ]);

                    $insertPerm = $db->prepare("INSERT INTO manager_permissions (user_id, house_id, permission_key, is_granted) VALUES (:uid, :hid, :pkey, 1)");
                    foreach (array_keys(PERMISSIONS_LIST) as $pkey) {
                        $insertPerm->execute([':uid' => $newManagerId, ':hid' => $targetHouse, ':pkey' => $pkey]);
                    }

                    ActivityLogger::log('manager_create', 'users', null, ['id' => $newManagerId], $targetHouse);
                    $message = 'নতুন ম্যানেজার সফলভাবে তৈরি করা হয়েছে।';
                }
            }
        } elseif ($actionType === 'edit_manager') {
            $managerId = (int)($_POST['user_id'] ?? 0);
            $fullName = trim($_POST['full_name'] ?? '');
            $mobile = trim($_POST['mobile'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $status = $_POST['status'] ?? 'active';

            if ($managerId > 0 && !empty($fullName) && !empty($username) && !empty($mobile)) {
                $check = $db->prepare("SELECT COUNT(*) FROM users WHERE (username = :u OR (email != '' AND email = :e)) AND id != :uid");
                $check->execute([':u' => $username, ':e' => $email, ':uid' => $managerId]);
                if ($check->fetchColumn() > 0) {
                    $error = 'এই ইউজারনেম অথবা ইমেইল অন্য ইউজারের ক্ষেত্রে ব্যবহৃত হচ্ছে।';
                } else {
                    $sql = "UPDATE users SET full_name = :name, username = :u, mobile = :mobile, email = :email, status = :status";
                    $params = [
                        ':name' => $fullName,
                        ':u' => $username,
                        ':mobile' => $mobile,
                        ':email' => $email,
                        ':status' => $status,
                        ':uid' => $managerId
                    ];
                    if (!empty($password)) {
                        $sql .= ", password = :pass";
                        $params[':pass'] = Security::hashPassword($password);
                    }
                    $sql .= " WHERE id = :uid";

                    $db->prepare($sql)->execute($params);
                    ActivityLogger::log('manager_edit_profile', 'users', null, ['id' => $managerId, 'username' => $username]);
                    $message = 'ম্যানেজারের প্রোফাইল, ইউজারনেম ও পাসওয়ার্ড সফলভাবে আপডেট করা হয়েছে।';
                }
            }
        } elseif ($actionType === 'delete_manager') {
            $managerId = (int)($_POST['user_id'] ?? 0);
            if ($managerId > 0) {
                $db->prepare("DELETE FROM users WHERE id = :uid AND role_id = " . ROLE_MANAGER)->execute([':uid' => $managerId]);
                ActivityLogger::log('manager_delete', 'users', null, ['id' => $managerId]);
                $message = 'ম্যানেজার অ্যাকাউন্টটি সফলভাবে মুছে ফেলা হয়েছে।';
            }
        } elseif ($actionType === 'update_permissions') {
            $managerId = (int)($_POST['user_id'] ?? 0);
            $selectedPerms = $_POST['permissions'] ?? [];
            $targetHouse = (int)($_POST['house_id'] ?? $houseId);

            if ($managerId > 0 && $targetHouse > 0) {
                foreach (array_keys(PERMISSIONS_LIST) as $pkey) {
                    $isGranted = in_array($pkey, $selectedPerms) ? 1 : 0;
                    $upsert = $db->prepare("INSERT INTO manager_permissions (user_id, house_id, permission_key, is_granted)
                                            VALUES (:uid, :hid, :pkey, :g)
                                            ON DUPLICATE KEY UPDATE is_granted = VALUES(is_granted)");
                    $upsert->execute([':uid' => $managerId, ':hid' => $targetHouse, ':pkey' => $pkey, ':g' => $isGranted]);
                }
                ActivityLogger::log('manager_permission_update', 'permissions', null, ['manager_id' => $managerId], $targetHouse);
                $message = 'ম্যানেজারের পারমিশন ম্যাট্রিক্স সফলভাবে আপডেট করা হয়েছে।';
            }
        }
    }
}

// Fetch Existing House Members for Promotion Dropdown
$stmtMembers = $db->prepare("SELECT id, full_name, username, mobile FROM users WHERE house_id = :hid AND role_id = " . ROLE_MEMBER . " AND status = 'active' ORDER BY full_name ASC");
$stmtMembers->execute([':hid' => $houseId]);
$houseMembers = $stmtMembers->fetchAll();

// Fetch Houses for Super Admin selection
$housesList = $db->query("SELECT id, name FROM houses WHERE status = 'active' ORDER BY name ASC")->fetchAll();

// Fetch House Managers safely
if ($houseId > 0) {
    $stmtManagers = $db->prepare("SELECT u.*, h.name as house_name,
        (SELECT duration_type FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as duration_type,
        (SELECT start_date FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as start_date,
        (SELECT expiry_date FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as expiry_date
        FROM users u
        LEFT JOIN houses h ON u.house_id = h.id
        WHERE u.house_id = :hid AND u.role_id = " . ROLE_MANAGER . "
        ORDER BY u.id DESC");
    $stmtManagers->execute([':hid' => $houseId]);
} else {
    $stmtManagers = $db->prepare("SELECT u.*, h.name as house_name,
        (SELECT duration_type FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as duration_type,
        (SELECT start_date FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as start_date,
        (SELECT expiry_date FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as expiry_date
        FROM users u
        LEFT JOIN houses h ON u.house_id = h.id
        WHERE u.role_id = " . ROLE_MANAGER . "
        ORDER BY u.id DESC");
    $stmtManagers->execute();
}
$managers = $stmtManagers->fetchAll();

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-user-tie text-primary me-2"></i>ম্যানেজার নিয়োগ ও পারমিশন কন্ট্রোল</h3>
                <p class="text-muted small mb-0">যে কোনো মেম্বারকে ম্যানেজার নিয়োগ করুন (১৫ দিন / ১ মাস / কাস্টম মেয়াদ), প্রোফাইল ও পারমিশন নির্ধারণ করুন</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-success shadow-sm btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#promoteMemberModal">
                    <i class="fas fa-user-check me-1"></i> মেম্বার থেকে ম্যানেজার নিয়োগ
                </button>
                <button class="btn btn-primary shadow-sm btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#createManagerModal">
                    <i class="fas fa-plus-circle me-1"></i> নতুন ম্যানেজার অ্যাকাউন্ট
                </button>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show mb-3 py-2"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-3 py-2"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- Manager Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-2">
                <h5 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-list me-1"></i>বর্তমান ম্যানেজার তালিকা (<?php echo FormatHelper::bnNum(count($managers)); ?> জন)</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>ম্যানেজারের নাম</th>
                            <th>মেস (House)</th>
                            <th>মোবাইল / ইউজারনেম</th>
                            <th>মেয়াদের অপশন</th>
                            <th>মেয়াদ শেষ</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-center">অ্যাকশন & পারমিশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($managers)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">কোনো ম্যানেজার পাওয়া যায়নি। নতুন ম্যানেজার তৈরি করতে ওপরের বাটনে ক্লিক করুন।</td></tr>
                        <?php else: ?>
                            <?php foreach ($managers as $idx => $m): ?>
                                <?php
                                    $mHouseId = (int)$m['house_id'];
                                    $isExpired = AuthHelper::isManagerExpired((int)$m['id'], $mHouseId);
                                ?>
                                <tr class="<?php echo $isExpired ? 'table-danger' : ''; ?>">
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($m['full_name']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo Security::sanitize($m['house_name'] ?: 'N/A'); ?></span></td>
                                    <td>
                                        <div><?php echo FormatHelper::bnNum($m['mobile']); ?></div>
                                        <small class="text-muted"><code><?php echo Security::sanitize($m['username']); ?></code></small>
                                    </td>
                                    <td><span class="badge bg-secondary"><?php echo Security::sanitize($m['duration_type'] ?? '15_days'); ?></span></td>
                                    <td class="fw-bold">
                                        <?php
                                            if (empty($m['expiry_date'])) echo '<span class="text-success">স্থায়ী</span>';
                                            else echo FormatHelper::formatDate($m['expiry_date']);
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($isExpired): ?>
                                            <span class="badge bg-danger"><i class="fas fa-lock me-1"></i> মেয়াদ শেষ</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> সক্রিয়</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            <button class="btn btn-sm btn-outline-primary fw-bold" data-bs-toggle="modal" data-bs-target="#editManagerModal<?php echo $m['id']; ?>" title="প্রোফাইল, ইউজারনেম & পাসওয়ার্ড এডিট">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-info text-dark fw-bold" data-bs-toggle="modal" data-bs-target="#permModal<?php echo $m['id']; ?>" title="পারমিশন কাস্টমাইজেশন">
                                                <i class="fas fa-sliders-h"></i>
                                            </button>
                                            <form action="managers.php" method="POST" onsubmit="return confirm('আপনি কি নিশ্চিতভাবে এই ম্যানেজারকে সাধারণ মেম্বারে ডিমোট করতে চান?');" class="d-inline">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action_type" value="demote_manager">
                                                <input type="hidden" name="user_id" value="<?php echo $m['id']; ?>">
                                                <input type="hidden" name="house_id" value="<?php echo $mHouseId; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-warning text-dark fw-bold" title="মেম্বারে পরিবর্তন করুন">
                                                    <i class="fas fa-user-minus"></i>
                                                </button>
                                            </form>
                                            <form action="managers.php" method="POST" onsubmit="return confirm('আপনি কি নিশ্চিতভাবে এই ম্যানেজারকে ডিলিট করতে চান?');" class="d-inline">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action_type" value="delete_manager">
                                                <input type="hidden" name="user_id" value="<?php echo $m['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="ম্যানেজার ডিলিট করুন">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Edit Manager Modal -->
                                <div class="modal fade" id="editManagerModal<?php echo $m['id']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="managers.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action_type" value="edit_manager">
                                                <input type="hidden" name="user_id" value="<?php echo $m['id']; ?>">

                                                <div class="modal-header bg-primary text-white py-3">
                                                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-edit me-1"></i>ম্যানেজার প্রোফাইল & পাসওয়ার্ড পরিবর্তন</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-3">
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold small mb-1">ম্যানেজারের নাম <span class="text-danger">*</span></label>
                                                        <input type="text" name="full_name" class="form-control form-control-sm" value="<?php echo Security::sanitize($m['full_name']); ?>" required>
                                                    </div>

                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold small mb-1">ইউজারনেম (Username) <span class="text-danger">*</span></label>
                                                        <input type="text" name="username" class="form-control form-control-sm" value="<?php echo Security::sanitize($m['username']); ?>" required>
                                                    </div>

                                                    <div class="row">
                                                        <div class="col-md-6 mb-2">
                                                            <label class="form-label fw-bold small mb-1">মোবাইল <span class="text-danger">*</span></label>
                                                            <input type="text" name="mobile" class="form-control form-control-sm" value="<?php echo Security::sanitize($m['mobile']); ?>" required>
                                                        </div>
                                                        <div class="col-md-6 mb-2">
                                                            <label class="form-label fw-bold small mb-1">ইমেইল</label>
                                                            <input type="email" name="email" class="form-control form-control-sm" value="<?php echo Security::sanitize($m['email']); ?>">
                                                        </div>
                                                    </div>

                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold small mb-1">নতুন পাসওয়ার্ড (পরিবর্তন না করলে খালি রাখুন)</label>
                                                        <input type="password" name="password" class="form-control form-control-sm" placeholder="New Password">
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold small mb-1">স্ট্যাটাস</label>
                                                        <select name="status" class="form-select form-select-sm">
                                                            <option value="active" <?php echo $m['status'] === 'active' ? 'selected' : ''; ?>>সক্রিয় (Active)</option>
                                                            <option value="inactive" <?php echo $m['status'] === 'inactive' ? 'selected' : ''; ?>>নিষ্ক্রিয় (Inactive)</option>
                                                            <option value="suspended" <?php echo $m['status'] === 'suspended' ? 'selected' : ''; ?>>সাসপেন্ডড (Suspended)</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer py-2">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save me-1"></i> আপডেট করুন</button>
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

<!-- Promote Existing Member to Manager Modal -->
<div class="modal fade" id="promoteMemberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="managers.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action_type" value="promote_member">

                <div class="modal-header bg-success text-white py-3">
                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-user-check me-1"></i>বিদ্যমান মেম্বারকে ম্যানেজার নিয়োগ করুন</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">মেম্বার নির্বাচন করুন <span class="text-danger">*</span></label>
                        <select name="member_id" class="form-select form-select-sm" required>
                            <option value="">-- মেস সদস্য নির্বাচন করুন --</option>
                            <?php foreach ($houseMembers as $hm): ?>
                                <option value="<?php echo $hm['id']; ?>"><?php echo Security::sanitize($hm['full_name']); ?> (<?php echo Security::sanitize($hm['username']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">মেয়াদের অপশন (Validity Option)</label>
                        <select name="duration_type" class="form-select form-select-sm" required>
                            <option value="15_days">১৫ দিন (15 Days)</option>
                            <option value="1_month">১ মাস (1 Month)</option>
                            <option value="3_months">৩ মাস (3 Months)</option>
                            <option value="6_months">৬ মাস (6 Months)</option>
                            <option value="12_months">১ বছর (12 Months)</option>
                            <option value="custom">কাস্টম মেয়াদ (Custom)</option>
                            <option value="permanent">স্থায়ী (Permanent)</option>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">শুরুর তারিখ</label>
                            <input type="date" name="start_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">কাস্টম মেয়াদ শেষের তারিখ</label>
                            <input type="date" name="custom_expiry_date" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold"><i class="fas fa-check me-1"></i> ম্যানেজার নিয়োগ দিন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Create Manager Modal -->
<div class="modal fade" id="createManagerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="managers.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action_type" value="create_manager">

                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-user-plus me-1"></i>নতুন মেস ম্যানেজার তৈরি</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <?php if ($houseId === 0): ?>
                        <div class="mb-2">
                            <label class="form-label fw-bold small mb-1">মেস (House) নির্বাচন করুন <span class="text-danger">*</span></label>
                            <select name="house_id" class="form-select form-select-sm" required>
                                <option value="">-- মেস নির্বাচন --</option>
                                <?php foreach ($housesList as $hl): ?>
                                    <option value="<?php echo $hl['id']; ?>"><?php echo Security::sanitize($hl['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="house_id" value="<?php echo $houseId; ?>">
                    <?php endif; ?>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ম্যানেজারের নাম <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control form-control-sm" required placeholder="e.g. তানভীর হাসান">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">মোবাইল নম্বর <span class="text-danger">*</span></label>
                            <input type="text" name="mobile" class="form-control form-control-sm" required placeholder="01700000000">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">ইমেইল <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control form-control-sm" required placeholder="manager@example.com">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">ইউজারনেম <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control form-control-sm" required placeholder="manager_tanvir">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">পাসওয়ার্ড <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control form-control-sm" required placeholder="******">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">মেয়াদের অপশন (Validity)</label>
                        <select name="duration_type" class="form-select form-select-sm" required>
                            <option value="15_days">১৫ দিন (15 Days)</option>
                            <option value="1_month">১ মাস (1 Month)</option>
                            <option value="3_months">৩ মাস (3 Months)</option>
                            <option value="6_months">৬ মাস (12 Months)</option>
                            <option value="custom">কাস্টম মেয়াদ</option>
                            <option value="permanent">স্থায়ী (Permanent)</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">শুরুর তারিখ</label>
                            <input type="date" name="start_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">কাস্টম মেয়াদ শেষের তারিখ</label>
                            <input type="date" name="custom_expiry_date" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-check me-1"></i> তৈরি করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Permission Customize Modals -->
<?php foreach ($managers as $m): ?>
    <?php
        $mHouseId = (int)$m['house_id'];
        $stmtP = $db->prepare("SELECT permission_key FROM manager_permissions WHERE user_id = :uid AND house_id = :hid AND is_granted = 1");
        $stmtP->execute([':uid' => $m['id'], ':hid' => $mHouseId]);
        $grantedKeys = $stmtP->fetchAll(PDO::FETCH_COLUMN);
    ?>
    <div class="modal fade" id="permModal<?php echo $m['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form action="managers.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="action_type" value="update_permissions">
                    <input type="hidden" name="user_id" value="<?php echo $m['id']; ?>">
                    <input type="hidden" name="house_id" value="<?php echo $mHouseId; ?>">

                    <div class="modal-header bg-primary text-white py-3">
                        <h5 class="modal-title fw-bold fs-6"><i class="fas fa-user-shield me-2"></i>পারমিশন কাস্টমাইজেশন - <?php echo Security::sanitize($m['full_name']); ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-3">
                        <p class="text-muted small mb-3">যেসব ফিচারের টিক চিহ্ন (Checked) দেওয়া থাকবে ম্যানেজার শুধুমাত্র সেই ফিচারগুলো ব্যবহার করতে পারবেন। ব্যাকএন্ড থেকে এগুলো ভেরিফাই করা হবে।</p>
                        <div class="row g-3">
                            <?php foreach (PERMISSIONS_LIST as $pkey => $label): ?>
                                <div class="col-md-6">
                                    <div class="form-check form-switch border p-2 rounded">
                                        <input class="form-check-input ms-0 me-2" type="checkbox" name="permissions[]" value="<?php echo $pkey; ?>" id="p_<?php echo $m['id'] . '_' . $pkey; ?>" <?php echo in_array($pkey, $grantedKeys) ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-bold small" for="p_<?php echo $m['id'] . '_' . $pkey; ?>"><?php echo $label; ?></label>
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

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
