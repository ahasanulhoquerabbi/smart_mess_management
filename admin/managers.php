<?php
/**
 * Super Admin - Manager & Validity Management with Auto Login
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::requireRole(ROLE_SUPER_ADMIN);

$pageTitle = "ম্যানেজার ও মেয়াদ ব্যবস্থাপনা";
$db = Database::getInstance();
$message = '';
$error = '';

// Handle Validity Extension / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $userId = (int)($_POST['user_id'] ?? 0);
        $houseId = (int)($_POST['house_id'] ?? 0);
        $durationType = $_POST['duration_type'] ?? '1_month';
        $startDate = $_POST['start_date'] ?? date('Y-m-d');
        $customExpiryDate = $_POST['custom_expiry_date'] ?? null;
        $notes = trim($_POST['notes'] ?? '');

        if ($userId > 0 && $houseId > 0) {
            $expiryDate = null;
            if ($durationType === '1_month') {
                $expiryDate = date('Y-m-d', strtotime('+1 month', strtotime($startDate)));
            } elseif ($durationType === '3_months') {
                $expiryDate = date('Y-m-d', strtotime('+3 months', strtotime($startDate)));
            } elseif ($durationType === '6_months') {
                $expiryDate = date('Y-m-d', strtotime('+6 months', strtotime($startDate)));
            } elseif ($durationType === '12_months') {
                $expiryDate = date('Y-m-d', strtotime('+12 months', strtotime($startDate)));
            } elseif ($durationType === 'custom' && !empty($customExpiryDate)) {
                $expiryDate = $customExpiryDate;
            } elseif ($durationType === 'permanent') {
                $expiryDate = null;
            }

            // Insert new validity history record
            $stmt = $db->prepare("INSERT INTO manager_validities (user_id, house_id, start_date, expiry_date, duration_type, status, notes, created_by, created_at)
                                  VALUES (:uid, :hid, :sdate, :edate, :dtype, 'active', :notes, :cb, NOW())");
            $stmt->execute([
                ':uid' => $userId,
                ':hid' => $houseId,
                ':sdate' => $startDate,
                ':edate' => $expiryDate,
                ':dtype' => $durationType,
                ':notes' => $notes,
                ':cb' => AuthHelper::getUserId()
            ]);

            // Ensure user status is active
            $db->prepare("UPDATE users SET status = 'active' WHERE id = :uid")->execute([':uid' => $userId]);

            ActivityLogger::log('manager_validity_update', 'users', null, ['user_id' => $userId, 'duration' => $durationType, 'expiry' => $expiryDate]);
            $message = 'ম্যানেজারের মেয়াদ সফলভাবে হালনাগাদ করা হয়েছে।';
        }
    }
}

// Fetch all Managers across all houses
$stmtManagers = $db->query("SELECT u.*, h.name as house_name,
    (SELECT duration_type FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as duration_type,
    (SELECT start_date FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as start_date,
    (SELECT expiry_date FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as expiry_date,
    (SELECT status FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as validity_status
    FROM users u
    LEFT JOIN houses h ON u.house_id = h.id
    WHERE u.role_id = " . ROLE_MANAGER . "
    ORDER BY u.id DESC");
$managers = $stmtManagers->fetchAll();

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-user-tie text-primary me-2"></i>ম্যানেজার ও মেয়াদ ব্যবস্থাপনা</h3>
                <p class="text-muted small mb-0">সকল হাউসের ম্যানেজারদের মেয়াদের অবস্থা এবং ১-ক্লিকে ম্যানেজার প্যানেলে অটো লগইন</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-list me-1"></i>ম্যানেজারদের তালিকা ও মেয়াদের অবস্থা</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>ম্যানেজারের নাম</th>
                            <th>মেস (House)</th>
                            <th>মোবাইল</th>
                            <th>মেয়াদের ধরন</th>
                            <th>মেয়াদ শেষের তারিখ</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-center">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($managers)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">কোনো ম্যানেজার পাওয়া যায়নি।</td></tr>
                        <?php else: ?>
                            <?php foreach ($managers as $idx => $m): ?>
                                <?php
                                    $isExpired = AuthHelper::isManagerExpired((int)$m['id'], (int)$m['house_id']);
                                ?>
                                <tr class="<?php echo $isExpired ? 'table-danger' : ''; ?>">
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($m['full_name']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo Security::sanitize($m['house_name'] ?: 'N/A'); ?></span></td>
                                    <td><?php echo FormatHelper::bnNum($m['mobile']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo Security::sanitize($m['duration_type'] ?? '1_month'); ?></span></td>
                                    <td class="fw-bold">
                                        <?php
                                            if (empty($m['expiry_date'])) echo '<span class="text-success">স্থায়ী (Permanent)</span>';
                                            else echo FormatHelper::formatDate($m['expiry_date']);
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($isExpired): ?>
                                            <span class="badge bg-danger"><i class="fas fa-lock me-1"></i> মেয়াদ শেষ (Expired)</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> সক্রিয়</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <a href="<?php echo BASE_URL; ?>/admin/impersonate.php?action=start&user_id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-primary fw-bold" title="ম্যানেজার প্যানেলে ১-ক্লিকে অটো লগইন করুন">
                                                <i class="fas fa-sign-in-alt me-1"></i> অটো লগইন
                                            </a>
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#extendModal<?php echo $m['id']; ?>">
                                                <i class="fas fa-clock me-1"></i> মেয়াদ বাড়ান
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Extend Modal -->
                                <div class="modal fade" id="extendModal<?php echo $m['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="managers.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="user_id" value="<?php echo $m['id']; ?>">
                                                <input type="hidden" name="house_id" value="<?php echo $m['house_id']; ?>">

                                                <div class="modal-header bg-primary text-white">
                                                    <h5 class="modal-title fw-bold"><i class="fas fa-clock me-1"></i>ম্যানেজার মেয়াদ এক্সটেনশন</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="mb-2"><strong>ম্যানেজার:</strong> <?php echo Security::sanitize($m['full_name']); ?></p>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">মেয়াদের অপশন নির্বাচন করুন</label>
                                                        <select name="duration_type" class="form-select" required>
                                                            <option value="1_month">১ মাস (1 Month)</option>
                                                            <option value="3_months">৩ মাস (3 Months)</option>
                                                            <option value="6_months">৬ মাস (6 Months)</option>
                                                            <option value="12_months">১ বছর (1 Year)</option>
                                                            <option value="custom">কাস্টম মেয়াদ (Custom)</option>
                                                            <option value="permanent">স্থায়ী (Permanent)</option>
                                                        </select>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">কার্যকর হওয়ার তারিখ</label>
                                                        <input type="date" name="start_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">কাস্টম মেয়াদ শেষের তারিখ (যদি Custom সিলেক্ট করা হয়)</label>
                                                        <input type="date" name="custom_expiry_date" class="form-control">
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">নোট (নবায়ন সংক্রান্ত বিবরণ)</label>
                                                        <textarea name="notes" class="form-control" rows="2" placeholder="নবায়নের কারণ বা নোট"></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">বাতিল</button>
                                                    <button type="submit" class="btn btn-primary"><i class="fas fa-check me-1"></i> মেয়াদ আপডেট করুন</button>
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
