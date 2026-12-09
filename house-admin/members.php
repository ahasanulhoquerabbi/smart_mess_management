<?php
/**
 * House Admin & Manager - Member Management with Blood Group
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
$houseId = AuthHelper::getHouseId();

if ($userRole === ROLE_MANAGER) {
    AuthHelper::requirePermission('member_view');
} elseif ($userRole !== ROLE_HOUSE_ADMIN && $userRole !== ROLE_SUPER_ADMIN) {
    die("Permission Denied.");
}

$pageTitle = "সদস্য ব্যবস্থাপনা";
$db = Database::getInstance();

$message = '';
$error = '';

// Handle Add / Edit Member
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $memberId = (int)($_POST['member_id'] ?? 0);
        $fullName = trim($_POST['full_name'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $joiningDate = $_POST['joining_date'] ?? date('Y-m-d');
        $leavingDate = $_POST['leaving_date'] ?: null;
        $bloodGroup = trim($_POST['blood_group'] ?? '');
        $lastDonationDate = $_POST['last_donation_date'] ?: null;
        $emergencyContact = trim($_POST['emergency_contact'] ?? '');
        $openingBalance = (float)($_POST['opening_balance'] ?? 0);
        $status = $_POST['status'] ?? 'active';

        if (empty($fullName) || empty($mobile) || empty($username)) {
            $error = 'সদস্যের নাম, মোবাইল নম্বর এবং ইউজারনেম প্রদান করুন।';
        } else {
            if ($memberId > 0) {
                // Check Manager permission for edit
                if ($userRole === ROLE_MANAGER && !AuthHelper::hasPermission(AuthHelper::getUserId(), $houseId, 'member_edit')) {
                    $error = 'ম্যানেজার হিসেবে আপনার মেম্বার তথ্য সংশোধন করার অনুমতি নেই।';
                } else {
                    $sql = "UPDATE users SET full_name = :name, mobile = :mobile, email = :email, joining_date = :jdate, leaving_date = :ldate, blood_group = :bg, last_donation_date = :ldate_don, emergency_contact = :em, opening_balance = :ob, status = :status";
                    $params = [
                        ':name' => $fullName,
                        ':mobile' => $mobile,
                        ':email' => $email,
                        ':jdate' => $joiningDate,
                        ':ldate' => $leavingDate,
                        ':bg' => $bloodGroup,
                        ':ldate_don' => $lastDonationDate,
                        ':em' => $emergencyContact,
                        ':ob' => $openingBalance,
                        ':status' => $status,
                        ':id' => $memberId,
                        ':hid' => $houseId
                    ];
                    if (!empty($password)) {
                        $sql .= ", password = :pass";
                        $params[':pass'] = Security::hashPassword($password);
                    }
                    $sql .= " WHERE id = :id AND house_id = :hid";

                    $stmt = $db->prepare($sql);
                    $stmt->execute($params);

                    ActivityLogger::log('member_edit', 'members', null, ['id' => $memberId, 'name' => $fullName], $houseId);
                    $message = 'সদস্য তথ্য সফলভাবে আপডেট করা হয়েছে।';
                }
            } else {
                // Check Manager permission for add
                if ($userRole === ROLE_MANAGER && !AuthHelper::hasPermission(AuthHelper::getUserId(), $houseId, 'member_add')) {
                    $error = 'ম্যানেজার হিসেবে আপনার নতুন মেম্বার যোগ করার অনুমতি নেই।';
                } elseif (empty($password)) {
                    $error = 'নতুন সদস্যের জন্য পাসওয়ার্ড দিন।';
                } else {
                    $check = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :u OR email = :e");
                    $check->execute([':u' => $username, ':e' => $email]);
                    if ($check->fetchColumn() > 0) {
                        $error = 'ইউজারনেম অথবা ইমেইল ইতিমধ্যে ব্যবহার করা হয়েছে।';
                    } else {
                        $hashed = Security::hashPassword($password);
                        $stmt = $db->prepare("INSERT INTO users (role_id, house_id, full_name, mobile, email, username, password, joining_date, leaving_date, blood_group, last_donation_date, emergency_contact, opening_balance, status, created_at)
                                              VALUES (:rid, :hid, :name, :mobile, :email, :username, :pass, :jdate, :ldate, :bg, :ldate_don, :em, :ob, :status, NOW())");
                        $stmt->execute([
                            ':rid' => ROLE_MEMBER,
                            ':hid' => $houseId,
                            ':name' => $fullName,
                            ':mobile' => $mobile,
                            ':email' => $email,
                            ':username' => $username,
                            ':pass' => $hashed,
                            ':jdate' => $joiningDate,
                            ':ldate' => $leavingDate,
                            ':bg' => $bloodGroup,
                            ':ldate_don' => $lastDonationDate,
                            ':em' => $emergencyContact,
                            ':ob' => $openingBalance,
                            ':status' => $status
                        ]);
                        $newId = $db->lastInsertId();
                        ActivityLogger::log('member_create', 'members', null, ['id' => $newId, 'name' => $fullName], $houseId);
                        $message = 'নতুন মেস সদস্য সফলভাবে যুক্ত করা হয়েছে।';
                    }
                }
            }
        }
    }
}

// Fetch Members
$stmtMembers = $db->prepare("SELECT * FROM users WHERE house_id = :hid AND role_id = " . ROLE_MEMBER . " ORDER BY id DESC");
$stmtMembers->execute([':hid' => $houseId]);
$members = $stmtMembers->fetchAll();

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-users text-primary me-2"></i>মেস মেম্বারশিপ & ব্লাড গ্রুপ পরিচালনা</h3>
                <p class="text-muted small mb-0">হাউসের সকল মেম্বারের তালিকা, রক্তের গ্রুপ ও জরুরি ডোনার ট্র্যাকিং</p>
            </div>
            <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addMemberModal">
                <i class="fas fa-user-plus me-1"></i> নতুন মেম্বার যুক্ত করুন
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-list me-1"></i>মেম্বার তালিকা (<?php echo FormatHelper::bnNum(count($members)); ?> জন)</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>নাম</th>
                            <th>মোবাইল নম্বর</th>
                            <th>রক্তের গ্রুপ</th>
                            <th>শেষ রক্তদান</th>
                            <th>যোগদানের তারিখ</th>
                            <th>ওপেনিং ব্যালেন্স</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-center">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($members)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">কোনো সদস্য পাওয়া যায়নি। নতুন সদস্য যুক্ত করতে ওপরের বাটনে ক্লিক করুন।</td></tr>
                        <?php else: ?>
                            <?php foreach ($members as $idx => $m): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($m['full_name']); ?></td>
                                    <td><?php echo FormatHelper::bnNum($m['mobile']); ?></td>
                                    <td>
                                        <?php if (!empty($m['blood_group'])): ?>
                                            <span class="badge bg-danger"><i class="fas fa-tint me-1"></i> <?php echo Security::sanitize($m['blood_group']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <?php echo !empty($m['last_donation_date']) ? FormatHelper::formatDate($m['last_donation_date']) : '-'; ?>
                                        </small>
                                    </td>
                                    <td><?php echo FormatHelper::formatDate($m['joining_date']); ?></td>
                                    <td><?php echo FormatHelper::formatTaka($m['opening_balance']); ?></td>
                                    <td><?php echo FormatHelper::statusBadge($m['status']); ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editMemberModal<?php echo $m['id']; ?>">
                                            <i class="fas fa-edit"></i> এডিট
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modals Outside Main Container -->

<!-- Add Member Modal -->
<div class="modal fade" id="addMemberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-1"></i>নতুন মেস মেম্বার যোগ করুন</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">সদস্যের নাম <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" required placeholder="e.g. মোঃ সাকিব হাসান">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">মোবাইল <span class="text-danger">*</span></label>
                            <input type="text" name="mobile" class="form-control" required placeholder="01700000000">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">ইমেইল</label>
                            <input type="email" name="email" class="form-control" placeholder="member@example.com">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">ইউজারনেম <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" required placeholder="sakib_01">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">পাসওয়ার্ড <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required placeholder="******">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-danger"><i class="fas fa-tint me-1"></i> রক্তের গ্রুপ</label>
                            <select name="blood_group" class="form-select">
                                <option value="">-- সিলেক্ট করুন --</option>
                                <option value="A+">A+</option><option value="A-">A-</option>
                                <option value="B+">B+</option><option value="B-">B-</option>
                                <option value="O+">O+</option><option value="O-">O-</option>
                                <option value="AB+">AB+</option><option value="AB-">AB-</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">সর্বশেষ রক্তদানের তারিখ</label>
                            <input type="date" name="last_donation_date" class="form-control">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">যোগদানের তারিখ</label>
                            <input type="date" name="joining_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">ওপেনিং ব্যালেন্স (৳)</label>
                            <input type="number" step="0.01" name="opening_balance" class="form-control" value="0.00">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">জরুরি যোগাযোগ (Emergency Contact)</label>
                        <input type="text" name="emergency_contact" class="form-control" placeholder="অভিভাবকের নাম ও ফোন">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check me-1"></i> সদস্য তৈরি করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Member Modals -->
<?php foreach ($members as $m): ?>
    <div class="modal fade" id="editMemberModal<?php echo $m['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="member_id" value="<?php echo $m['id']; ?>">

                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title fw-bold">সদস্য তথ্য সংশোধন</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">পুরো নাম <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo Security::sanitize($m['full_name']); ?>" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">মোবাইল <span class="text-danger">*</span></label>
                                <input type="text" name="mobile" class="form-control" value="<?php echo Security::sanitize($m['mobile']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">ইমেইল</label>
                                <input type="email" name="email" class="form-control" value="<?php echo Security::sanitize($m['email']); ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold text-danger"><i class="fas fa-tint me-1"></i> রক্তের গ্রুপ</label>
                                <select name="blood_group" class="form-select">
                                    <option value="">-- সিলেক্ট করুন --</option>
                                    <?php
                                        $bGroups = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];
                                        foreach ($bGroups as $bg) {
                                            $selected = ($m['blood_group'] === $bg) ? 'selected' : '';
                                            echo "<option value=\"$bg\" $selected>$bg</option>";
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">শেষ রক্তদানের তারিখ</label>
                                <input type="date" name="last_donation_date" class="form-control" value="<?php echo $m['last_donation_date']; ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">যোগদানের তারিখ</label>
                                <input type="date" name="joining_date" class="form-control" value="<?php echo $m['joining_date']; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">মেস ছাড়ার তারিখ</label>
                                <input type="date" name="leaving_date" class="form-control" value="<?php echo $m['leaving_date']; ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">পাসওয়ার্ড (পরিবর্তন না করলে খালি রাখুন)</label>
                            <input type="password" name="password" class="form-control" placeholder="New Password">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">ওপেনিং ব্যালেন্স (৳)</label>
                                <input type="number" step="0.01" name="opening_balance" class="form-control" value="<?php echo $m['opening_balance']; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">স্ট্যাটাস</label>
                                <select name="status" class="form-select">
                                    <option value="active" <?php echo $m['status'] === 'active' ? 'selected' : ''; ?>>সক্রিয়</option>
                                    <option value="inactive" <?php echo $m['status'] === 'inactive' ? 'selected' : ''; ?>>নিষ্ক্রিয়</option>
                                    <option value="suspended" <?php echo $m['status'] === 'suspended' ? 'selected' : ''; ?>>সাসপেন্ড</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">বাতিল</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> আপডেট করুন</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
