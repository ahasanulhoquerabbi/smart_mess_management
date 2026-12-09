<?php
/**
 * Super Admin - Combined Accounting & Month Unlock
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\AccountingHelper;
use App\Helpers\ActivityLogger;

AuthHelper::requireRole(ROLE_SUPER_ADMIN);

$pageTitle = "কম্বাইন্ড অ্যাকাউন্টিং & মাস আনলক";
$db = Database::getInstance();
$message = '';
$error = '';

$selectedHouse = (int)($_GET['house_id'] ?? 0);
$selectedMonth = $_GET['month'] ?? date('Y-m');

// Handle Month Unlock Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'unlock_month') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $targetHouse = (int)($_POST['house_id'] ?? 0);
        $targetMonth = $_POST['month'] ?? '';
        $reason = trim($_POST['unlocked_reason'] ?? '');

        if ($targetHouse > 0 && !empty($targetMonth) && !empty($reason)) {
            $parts = explode('-', $targetMonth);
            $yr = (int)$parts[0];
            $mth = (int)$parts[1];

            $stmt = $db->prepare("UPDATE monthly_cycles SET status = 'open', unlocked_reason = :r WHERE house_id = :hid AND year = :yr AND month = :mth");
            $stmt->execute([':r' => $reason, ':hid' => $targetHouse, ':yr' => $yr, ':mth' => $mth]);

            ActivityLogger::log('month_unlock', 'accounting', null, ['house_id' => $targetHouse, 'month' => $targetMonth, 'reason' => $reason], $targetHouse);
            $message = 'মাসটি সফলভাবে আনলক করা হয়েছে।';
        } else {
            $error = 'মাস আনলক করার সঠিক কারণ উল্লেখ করুন।';
        }
    }
}

// Fetch Houses List
$houses = $db->query("SELECT id, name FROM houses WHERE status = 'active' ORDER BY name ASC")->fetchAll();

// If house selected, fetch cycle & recalculate summary
$cycleData = null;
$memberBalances = [];
if ($selectedHouse > 0) {
    $cycleData = AccountingHelper::calculateAndSyncMonthlyCycle($selectedHouse, $selectedMonth);
    $cycleInfo = AccountingHelper::getOrCreateCycle($selectedHouse, $selectedMonth);

    // Fetch member balances
    $stmtBals = $db->prepare("SELECT mb.*, u.full_name, u.mobile
                              FROM member_monthly_balances mb
                              JOIN users u ON mb.user_id = u.id
                              WHERE mb.house_id = :hid AND mb.accounting_month = :mth
                              ORDER BY u.full_name ASC");
    $stmtBals->execute([':hid' => $selectedHouse, ':mth' => $selectedMonth]);
    $memberBalances = $stmtBals->fetchAll();
}

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-calculator text-primary me-2"></i>কম্বাইন্ড অ্যাকাউন্টিং & আনলক প্যানেল</h3>
                <p class="text-muted small mb-0">যেকোনো হাউসের মাসিক হিসাব বিস্তারিত দেখুন এবং লক করা মাস আনলক করুন</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- Filter Card -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body">
                <form action="combined_accounting.php" method="GET" class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label fw-bold">হাউস (Mess) নির্বাচন করুন</label>
                        <select name="house_id" class="form-select" required>
                            <option value="">-- মেস নির্বাচন করুন --</option>
                            <?php foreach ($houses as $h): ?>
                                <option value="<?php echo $h['id']; ?>" <?php echo $selectedHouse === (int)$h['id'] ? 'selected' : ''; ?>>
                                    <?php echo Security::sanitize($h['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">হিসাবের মাস</label>
                        <input type="month" name="month" class="form-control" value="<?php echo $selectedMonth; ?>" required>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-eye me-1"></i> হিসাব দেখুন</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($selectedHouse > 0 && isset($cycleInfo)): ?>
            <!-- Cycle Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="stat-card p-3 border-start border-primary border-4">
                        <div class="text-muted small">মোট মিল সংখ্যা</div>
                        <h3 class="fw-bold text-primary mb-0"><?php echo FormatHelper::bnNum($cycleData['total_meals']); ?> টি</h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card p-3 border-start border-danger border-4">
                        <div class="text-muted small">মোট বাজার খরচ</div>
                        <h3 class="fw-bold text-danger mb-0"><?php echo FormatHelper::formatTaka($cycleData['total_bazar']); ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card p-3 border-start border-warning border-4">
                        <div class="text-muted small">স্বয়ংক্রিয় মিল রেট (Meal Rate)</div>
                        <h3 class="fw-bold text-warning mb-0"><?php echo FormatHelper::formatTaka($cycleData['meal_rate']); ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card p-3 border-start border-success border-4">
                        <div class="text-muted small">মাসিক অ্যাকাউন্টিং স্ট্যাটাস</div>
                        <div class="mt-1">
                            <?php echo FormatHelper::statusBadge($cycleInfo['status']); ?>
                            <?php if ($cycleInfo['status'] === 'locked'): ?>
                                <button class="btn btn-sm btn-outline-danger ms-2" data-bs-toggle="modal" data-bs-target="#unlockModal">
                                    <i class="fas fa-unlock"></i> আনলক করুন
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Unlock Modal -->
            <div class="modal fade" id="unlockModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form action="combined_accounting.php?house_id=<?php echo $selectedHouse; ?>&month=<?php echo $selectedMonth; ?>" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            <input type="hidden" name="action" value="unlock_month">
                            <input type="hidden" name="house_id" value="<?php echo $selectedHouse; ?>">
                            <input type="hidden" name="month" value="<?php echo $selectedMonth; ?>">

                            <div class="modal-header bg-warning text-dark">
                                <h5 class="modal-title fw-bold"><i class="fas fa-exclamation-triangle me-1"></i> মাস আনলক নিশ্চিতকরণ</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p>আপনি মেসের <strong><?php echo FormatHelper::formatDate($selectedMonth . '-01'); ?></strong> মাসের বন্ধকৃত হিসাব আনলক করতে যাচ্ছেন।</p>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">আনলক করার কারণ (Activity Log এ সংরক্ষিত থাকবে) <span class="text-danger">*</span></label>
                                    <textarea name="unlocked_reason" class="form-control" rows="3" required placeholder="আনলক করার সুনির্দিষ্ট কারণ লিখুন..."></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">বাতিল</button>
                                <button type="submit" class="btn btn-warning"><i class="fas fa-unlock me-1"></i> হ্যাঁ, মাস আনলক করুন</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Member Balances Table -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-users me-1"></i>সদস্যদের ফাইনাল স্টেটমেন্ট (<?php echo FormatHelper::formatDate($selectedMonth . '-01'); ?>)</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>সদস্যের নাম</th>
                                <th>মোট মিল</th>
                                <th>মিল কস্ট</th>
                                <th>বিশেষ খরচ (Extra)</th>
                                <th>মোট খরচ</th>
                                <th>মোট জমা</th>
                                <th>পূর্বের ব্যালেন্স</th>
                                <th>ফাইনাল ব্যালেন্স</th>
                                <th>অবস্থা</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($memberBalances as $b): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo Security::sanitize($b['full_name']); ?></td>
                                    <td><?php echo FormatHelper::bnNum($b['total_meals']); ?></td>
                                    <td><?php echo FormatHelper::formatTaka($b['meal_cost']); ?></td>
                                    <td><?php echo FormatHelper::formatTaka($b['extra_expense_cost']); ?></td>
                                    <td class="fw-bold text-danger"><?php echo FormatHelper::formatTaka($b['total_cost']); ?></td>
                                    <td class="fw-bold text-success"><?php echo FormatHelper::formatTaka($b['total_deposit']); ?></td>
                                    <td><?php echo FormatHelper::formatTaka($b['previous_balance']); ?></td>
                                    <td class="fw-bold <?php echo $b['final_balance'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo FormatHelper::formatTaka($b['final_balance']); ?>
                                    </td>
                                    <td>
                                        <?php if ($b['final_balance'] >= 0): ?>
                                            <span class="badge bg-success">মেস পাবে (পাওনা)</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">বকেয়া (Due)</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
