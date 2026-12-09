<?php
/**
 * Super Admin - All Members View with Password Reset & Auto Login
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::requireRole(ROLE_SUPER_ADMIN);

$pageTitle = "সকল সদস্য তালিকা";
$db = Database::getInstance();
$message = '';
$error = '';

// Handle Password Reset Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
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

$houses = $db->query("SELECT id, name FROM houses ORDER BY name ASC")->fetchAll();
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
                <p class="text-muted small mb-0">সকল মেসের মেম্বারদের তথ্য, পাসওয়ার্ড রিসেট এবং ১-ক্লিকে পোর্টাল অটো লগইন</p>
            </div>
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
                            <tr><td colspan="8" class="text-center py-4 text-muted">কোনো সদস্য পাওয়া যায়নি।</td></tr>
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
                                        <div class="d-flex justify-content-center gap-2">
                                            <button class="btn btn-sm btn-outline-warning text-dark fw-bold" data-bs-toggle="modal" data-bs-target="#resetPassModal<?php echo $m['id']; ?>" title="পাসওয়ার্ড পরিবর্তন করুন">
                                                <i class="fas fa-key me-1"></i> পাসওয়ার্ড পরিবর্তন
                                            </button>
                                            <a href="<?php echo BASE_URL; ?>/admin/impersonate.php?action=start&user_id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-primary fw-bold" title="মেম্বার পোর্টাল ১-ক্লিকে অটো লগইন করুন">
                                                <i class="fas fa-sign-in-alt me-1"></i> অটো লগইন
                                            </a>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Reset Password Modal -->
                                <div class="modal fade" id="resetPassModal<?php echo $m['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="members.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action" value="reset_password">
                                                <input type="hidden" name="target_user_id" value="<?php echo $m['id']; ?>">

                                                <div class="modal-header bg-warning text-dark py-3">
                                                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-key me-1"></i>সদস্যের পাসওয়ার্ড পরিবর্তন (Super Admin)</h5>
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

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
