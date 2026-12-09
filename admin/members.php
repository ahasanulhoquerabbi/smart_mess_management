<?php
/**
 * Super Admin & Support Admin - All Members View with Edit Username, Delete Member & Auto Login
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
    if (!AuthHelper::hasSupportPermission(AuthHelper::getUserId(), 'member_manage')) {
        die("<div style='padding:30px; text-align:center;'>আপনাকে সকল মেম্বার তথ্য পর্যবেক্ষণের অনুমতি দেওয়া হয়নি।</div>");
    }
} elseif ($userRole !== ROLE_SUPER_ADMIN) {
    AuthHelper::requireRole(ROLE_SUPER_ADMIN);
}

$pageTitle = "সকল সদস্য তালিকা";
$db = Database::getInstance();
$message = '';
$error = '';

// Handle Member Add / Edit / Delete / Password Reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $action = $_POST['action'];

        if ($action === 'create_member') {
            $houseId = (int)($_POST['house_id'] ?? 0);
            $fullName = trim($_POST['full_name'] ?? '');
            $mobile = trim($_POST['mobile'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $joiningDate = $_POST['joining_date'] ?? date('Y-m-d');
            $bloodGroup = trim($_POST['blood_group'] ?? '');
            $lastDonationDate = $_POST['last_donation_date'] ?: null;
            $emergencyContact = trim($_POST['emergency_contact'] ?? '');
            $openingBalance = (float)($_POST['opening_balance'] ?? 0);
            $status = $_POST['status'] ?? 'active';

            if (empty($houseId) || empty($fullName) || empty($mobile) || empty($username) || empty($password)) {
                $error = 'মেস (House), সদস্যের নাম, মোবাইল, ইউজারনেম এবং পাসওয়ার্ড প্রদান করুন।';
            } else {
                $check = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :u OR (email != '' AND email = :e)");
                $check->execute([':u' => $username, ':e' => $email]);
                if ($check->fetchColumn() > 0) {
                    $error = 'ইউজারনেম অথবা ইমেইল ইতিমধ্যে ব্যবহার করা হয়েছে।';
                } else {
                    $hashed = Security::hashPassword($password);
                    $stmt = $db->prepare("INSERT INTO users (role_id, house_id, full_name, mobile, email, username, password, joining_date, blood_group, last_donation_date, emergency_contact, opening_balance, status, created_at)
                                          VALUES (:rid, :hid, :name, :mobile, :email, :username, :pass, :jdate, :bg, :ldate_don, :em, :ob, :status, NOW())");
                    $stmt->execute([
                        ':rid' => ROLE_MEMBER,
                        ':hid' => $houseId,
                        ':name' => $fullName,
                        ':mobile' => $mobile,
                        ':email' => $email,
                        ':username' => $username,
                        ':pass' => $hashed,
                        ':jdate' => $joiningDate,
                        ':bg' => $bloodGroup,
                        ':ldate_don' => $lastDonationDate,
                        ':em' => $emergencyContact,
                        ':ob' => $openingBalance,
                        ':status' => $status
                    ]);
                    $newId = $db->lastInsertId();
                    ActivityLogger::log('member_create_global', 'users', null, ['user_id' => $newId, 'house_id' => $houseId]);
                    $message = 'নতুন মেস সদস্য <strong>' . Security::sanitize($fullName) . '</strong> সফলভাবে যুক্ত করা হয়েছে।';
                }
            }
        } elseif ($action === 'edit_user') {
            $targetUserId = (int)($_POST['target_user_id'] ?? 0);
            $fullName = trim($_POST['full_name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $mobile = trim($_POST['mobile'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $status = $_POST['status'] ?? 'active';

            if ($targetUserId <= 0 || empty($fullName) || empty($username) || empty($mobile)) {
                $error = 'নাম, ইউজারনেম এবং মোবাইল নম্বর প্রদান করুন।';
            } else {
                $check = $db->prepare("SELECT COUNT(*) FROM users WHERE (username = :u OR (email != '' AND email = :e)) AND id != :uid");
                $check->execute([':u' => $username, ':e' => $email, ':uid' => $targetUserId]);
                if ($check->fetchColumn() > 0) {
                    $error = 'এই ইউজারনেম অথবা ইমেইল অন্য ইউজারের ক্ষেত্রে ব্যবহৃত হচ্ছে।';
                } else {
                    $stmtUp = $db->prepare("UPDATE users SET full_name = :name, username = :u, mobile = :mobile, email = :email, status = :status WHERE id = :uid");
                    $stmtUp->execute([':name' => $fullName, ':u' => $username, ':mobile' => $mobile, ':email' => $email, ':status' => $status, ':uid' => $targetUserId]);
                    ActivityLogger::log('user_edit_details', 'users', null, ['target_user' => $targetUserId, 'username' => $username]);
                    $message = 'সদস্যের তথ্য ও ইউজারনেম সফলভাবে পরিবর্তন করা হয়েছে।';
                }
            }
        } elseif ($action === 'delete_user') {
            $targetUserId = (int)($_POST['target_user_id'] ?? 0);
            if ($targetUserId > 0) {
                $db->prepare("DELETE FROM users WHERE id = :uid")->execute([':uid' => $targetUserId]);
                ActivityLogger::log('user_delete', 'users', null, ['target_user' => $targetUserId]);
                $message = 'মেম্বার অ্যাকাউন্টটি সফলভাবে মুছে ফেলা হয়েছে।';
            }
        } elseif ($action === 'reset_password') {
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
                $message = 'মেম্বারের পাসওয়ার্ড সফলভাবে আপডেট করা হয়েছে।';
            }
        }
    }
}

$houseFilter = (int)($_GET['house_id'] ?? 0);
$search = trim($_GET['search'] ?? '');

$query = "SELECT u.*, h.name as house_name
          FROM users u
          LEFT JOIN houses h ON u.house_id = h.id
          WHERE u.role_id = " . ROLE_MEMBER;

$params = [];

if ($houseFilter > 0) {
    $query .= " AND u.house_id = :hid";
    $params[':hid'] = $houseFilter;
}

if (!empty($search)) {
    $query .= " AND (u.full_name LIKE :s OR u.mobile LIKE :s OR u.email LIKE :s OR u.username LIKE :s)";
    $params[':s'] = "%$search%";
}

$query .= " ORDER BY u.id DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$members = $stmt->fetchAll();

$houses = $db->query("SELECT id, name FROM houses WHERE status = 'active' ORDER BY name ASC")->fetchAll();
$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-users text-primary me-2"></i>সকল সদস্যের তালিকা</h3>
                <p class="text-muted small mb-0">ইউজারনেম পরিবর্তন, মেম্বার ডিলিট, পাসওয়ার্ড রিসেট ও ১-ক্লিক অটো লগইন</p>
            </div>
            <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addSystemMemberModal">
                <i class="fas fa-user-plus me-1"></i> নতুন মেম্বার যুক্ত করুন
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show mb-3 py-2"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-3 py-2"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- Filter Form -->
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-3">
                <form action="members.php" method="GET" class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small mb-1">হাউস ফিল্টার</label>
                        <select name="house_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- সকল হাউস --</option>
                            <?php foreach ($houses as $h): ?>
                                <option value="<?php echo $h['id']; ?>" <?php echo $houseFilter === (int)$h['id'] ? 'selected' : ''; ?>>
                                    <?php echo Security::sanitize($h['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small mb-1">মেম্বার সার্চ (নাম / ফোন / ইউজারনেম)</label>
                        <input type="text" name="search" class="form-control form-control-sm" value="<?php echo Security::sanitize($search); ?>" placeholder="Search member...">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-search me-1"></i> খুঁজুন</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Member Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-2">
                <h5 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-list me-1"></i>মেম্বারদের তালিকা (<?php echo FormatHelper::bnNum(count($members)); ?> জন)</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>সদস্যের নাম</th>
                            <th>হাউসের নাম</th>
                            <th>মোবাইল নম্বর</th>
                            <th>ইউজারনেম</th>
                            <th>যোগদানের তারিখ</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-center">অ্যাকশন & এক্সেস</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($members)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">কোনো সদস্য পাওয়া যায়নি। নতুন সদস্য যুক্ত করতে ওপরের বাটনে চাপ দিন।</td></tr>
                        <?php else: ?>
                            <?php foreach ($members as $idx => $m): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($m['full_name']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo Security::sanitize($m['house_name'] ?: 'N/A'); ?></span></td>
                                    <td><?php echo FormatHelper::bnNum($m['mobile']); ?></td>
                                    <td><code><?php echo Security::sanitize($m['username']); ?></code></td>
                                    <td><?php echo FormatHelper::formatDate($m['joining_date']); ?></td>
                                    <td><?php echo FormatHelper::statusBadge($m['status']); ?></td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            <button class="btn btn-sm btn-outline-primary fw-bold" data-bs-toggle="modal" data-bs-target="#editUserModal<?php echo $m['id']; ?>" title="ইউজারনেম ও তথ্য সংশোধন">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-warning text-dark fw-bold" data-bs-toggle="modal" data-bs-target="#resetPassModal<?php echo $m['id']; ?>" title="পাসওয়ার্ড পরিবর্তন">
                                                <i class="fas fa-key"></i>
                                            </button>
                                            <a href="<?php echo BASE_URL; ?>/admin/impersonate.php?action=start&user_id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-success fw-bold" title="১-ক্লিকে অটো লগইন">
                                                <i class="fas fa-sign-in-alt"></i>
                                            </a>
                                            <form action="members.php" method="POST" onsubmit="return confirm('আপনি কি নিশ্চিতভাবে এই মেম্বারকে ডিলিট করতে চান?');" class="d-inline">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action" value="delete_user">
                                                <input type="hidden" name="target_user_id" value="<?php echo $m['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="মেম্বার মুছে ফেলুন">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Edit Username & Details Modal -->
                                <div class="modal fade" id="editUserModal<?php echo $m['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="members.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action" value="edit_user">
                                                <input type="hidden" name="target_user_id" value="<?php echo $m['id']; ?>">

                                                <div class="modal-header bg-primary text-white py-3">
                                                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-user-edit me-1"></i>মেম্বার তথ্য & ইউজারনেম পরিবর্তন</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-3">
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold small mb-1">সদস্যের নাম <span class="text-danger">*</span></label>
                                                        <input type="text" name="full_name" class="form-control form-control-sm" value="<?php echo Security::sanitize($m['full_name']); ?>" required>
                                                    </div>

                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold small mb-1">ইউজারনেম (Username) <span class="text-danger">*</span></label>
                                                        <input type="text" name="username" class="form-control form-control-sm" value="<?php echo Security::sanitize($m['username']); ?>" required>
                                                    </div>

                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold small mb-1">মোবাইল নম্বর <span class="text-danger">*</span></label>
                                                        <input type="text" name="mobile" class="form-control form-control-sm" value="<?php echo Security::sanitize($m['mobile']); ?>" required>
                                                    </div>

                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold small mb-1">ইমেইল এড্রেস</label>
                                                        <input type="email" name="email" class="form-control form-control-sm" value="<?php echo Security::sanitize($m['email']); ?>">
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
                                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save me-1"></i> তথ্য সেভ করুন</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Reset Password Modal -->
                                <div class="modal fade" id="resetPassModal<?php echo $m['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="members.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action" value="reset_password">
                                                <input type="hidden" name="target_user_id" value="<?php echo $m['id']; ?>">

                                                <div class="modal-header bg-warning text-dark py-3">
                                                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-key me-1"></i>সদস্যের পাসওয়ার্ড পরিবর্তন</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-3">
                                                    <p class="mb-2"><strong>সদস্যের নাম:</strong> <?php echo Security::sanitize($m['full_name']); ?> (<code><?php echo Security::sanitize($m['username']); ?></code>)</p>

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
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Member for Any House Modal -->
<div class="modal fade" id="addSystemMemberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="members.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="create_member">

                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-user-plus me-1"></i>নতুন মেস মেম্বার তৈরি করুন (সকল মেস)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">মেস/হাউস নির্বাচন করুন <span class="text-danger">*</span></label>
                        <select name="house_id" class="form-select form-select-sm" required>
                            <option value="">-- মেস পছন্দ করুন --</option>
                            <?php foreach ($houses as $h): ?>
                                <option value="<?php echo $h['id']; ?>"><?php echo Security::sanitize($h['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">সদস্যের নাম <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control form-control-sm" required placeholder="e.g. মোঃ সাকিব হাসান">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">মোবাইল নম্বর <span class="text-danger">*</span></label>
                            <input type="text" name="mobile" class="form-control form-control-sm" required placeholder="01700000000">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">ইমেইল</label>
                            <input type="email" name="email" class="form-control form-control-sm" placeholder="member@example.com">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">ইউজারনেম <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control form-control-sm" required placeholder="sakib_01">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">পাসওয়ার্ড <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control form-control-sm" required placeholder="******">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1 text-danger"><i class="fas fa-tint me-1"></i> রক্তের গ্রুপ</label>
                            <select name="blood_group" class="form-select form-select-sm">
                                <option value="">-- সিলেক্ট করুন --</option>
                                <option value="A+">A+</option><option value="A-">A-</option>
                                <option value="B+">B+</option><option value="B-">B-</option>
                                <option value="O+">O+</option><option value="O-">O-</option>
                                <option value="AB+">AB+</option><option value="AB-">AB-</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">সর্বশেষ রক্তদানের তারিখ</label>
                            <input type="date" name="last_donation_date" class="form-control form-control-sm">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">যোগদানের তারিখ</label>
                            <input type="date" name="joining_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">ওপেনিং ব্যালেন্স (৳)</label>
                            <input type="number" step="0.01" name="opening_balance" class="form-control form-control-sm" value="0.00">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">জরুরি যোগাযোগ (Emergency Contact)</label>
                        <input type="text" name="emergency_contact" class="form-control form-control-sm" placeholder="অভিভাবকের নাম ও ফোন">
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-user-plus me-1"></i> সদস্য তৈরি করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
