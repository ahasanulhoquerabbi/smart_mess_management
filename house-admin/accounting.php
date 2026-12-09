<?php
/**
 * House Admin & Manager - Monthly Accounting Cycle & Lock
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\AccountingHelper;
use App\Helpers\ActivityLogger;

AuthHelper::requireLogin();
$userRole = AuthHelper::getUserRole();

if ($userRole === ROLE_MANAGER) {
    AuthHelper::requirePermission('accounting_view');
} elseif ($userRole !== ROLE_HOUSE_ADMIN && $userRole !== ROLE_SUPER_ADMIN) {
    die("Permission Denied.");
}

$pageTitle = "মাসিক হিসাব ও লক";
$db = Database::getInstance();
$houseId = AuthHelper::getHouseId();

$selectedMonth = $_GET['month'] ?? date('Y-m');

$message = '';
$error = '';

// Handle Lock / Unlock Month
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $parts = explode('-', $selectedMonth);
        $yr = (int)$parts[0];
        $mth = (int)$parts[1];

        if ($_POST['action'] === 'lock_month') {
            if ($userRole === ROLE_MANAGER && !AuthHelper::hasPermission(AuthHelper::getUserId(), $houseId, 'accounting_lock')) {
                $error = 'ম্যানেজার হিসেবে আপনার মাস লক করার অনুমতি নেই।';
            } else {
                $stmt = $db->prepare("UPDATE monthly_cycles SET status = 'locked', locked_at = NOW(), locked_by = :lby WHERE house_id = :hid AND year = :yr AND month = :mth");
                $stmt->execute([':lby' => AuthHelper::getUserId(), ':hid' => $houseId, ':yr' => $yr, ':mth' => $mth]);
                ActivityLogger::log('month_lock', 'accounting', null, ['month' => $selectedMonth], $houseId);
                $message = 'মাসিক হিসাব সফলভাবে লক করা হয়েছে। এখন লককৃত মাসের বকেয়া পরিশোধ বা রিফান্ড সেটেলমেন্ট গ্রহণ করা যাবে।';
            }
        } elseif ($_POST['action'] === 'unlock_month') {
            if ($userRole === ROLE_MANAGER && !AuthHelper::hasPermission(AuthHelper::getUserId(), $houseId, 'accounting_unlock')) {
                $error = 'ম্যানেজার হিসেবে আপনার মাস আনলক করার অনুমতি নেই।';
            } else {
                $reason = trim($_POST['unlocked_reason'] ?? '');
                $stmt = $db->prepare("UPDATE monthly_cycles SET status = 'open', unlocked_reason = :r WHERE house_id = :hid AND year = :yr AND month = :mth");
                $stmt->execute([':r' => $reason, ':hid' => $houseId, ':yr' => $yr, ':mth' => $mth]);
                ActivityLogger::log('month_unlock', 'accounting', null, ['month' => $selectedMonth, 'reason' => $reason], $houseId);
                $message = 'মাসিক হিসাব সফলভাবে আনলক করা হয়েছে।';
            }
        }
    }
}

// Recalculate Cycle & Balances
$cycleData = AccountingHelper::calculateAndSyncMonthlyCycle($houseId, $selectedMonth);
$cycleInfo = AccountingHelper::getOrCreateCycle($houseId, $selectedMonth);

// Fetch Member Balances
$stmtBals = $db->prepare("SELECT mb.*, u.full_name, u.mobile
                          FROM member_monthly_balances mb
                          JOIN users u ON mb.user_id = u.id
                          WHERE mb.house_id = :hid AND mb.accounting_month = :mth
                          ORDER BY u.full_name ASC");
$stmtBals->execute([':hid' => $houseId, ':mth' => $selectedMonth]);
$memberBalances = $stmtBals->fetchAll();

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-calculator text-primary me-2"></i>মাসিক হিসাব ও লক প্যানেল</h3>
                <p class="text-muted small mb-0">মেসের মাসিক ফাইনাল ব্যালেন্স শিট এবং অ্যাকাউন্টস লক পরিচালনা</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- Month Filter Card -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body">
                <form action="accounting.php" method="GET" class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">হিসাবের মাস নির্বাচন করুন</label>
                        <input type="month" name="month" class="form-control form-control-lg" value="<?php echo $selectedMonth; ?>" onchange="this.form.submit()">
                    </div>
                    <div class="col-md-6 text-end">
                        <span class="fs-5 fw-bold me-2"><?php echo FormatHelper::getBnMonth(date('m', strtotime($selectedMonth . '-01'))); ?> <?php echo FormatHelper::bnNum(date('Y', strtotime($selectedMonth . '-01'))); ?></span>
                        <?php echo FormatHelper::statusBadge($cycleInfo['status']); ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Cards Grid -->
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
                    <div class="text-muted small">মিল রেট (Meal Rate)</div>
                    <h3 class="fw-bold text-warning mb-0"><?php echo FormatHelper::formatTaka($cycleData['meal_rate']); ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card p-3 border-start border-success border-4">
                    <div class="text-muted small">মোট জমার পরিমাণ</div>
                    <h3 class="fw-bold text-success mb-0"><?php echo FormatHelper::formatTaka($cycleData['total_deposits']); ?></h3>
                </div>
            </div>
        </div>

        <!-- Lock / Unlock Action Header -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="fw-bold m-0"><i class="fas fa-lock me-2 text-warning"></i>মাসিক হিসাব ফাইনাল ও লক অবস্থা</h5>
                    <small class="text-muted">লক করা থাকলে এই মাসের সাধারণ এন্ট্রি বন্ধ হবে এবং বকেয়া পরিশোধ/রিফান্ড অপশন সক্রিয় হবে</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($cycleInfo['status'] === 'locked'): ?>
                        <a href="<?php echo BASE_URL; ?>/house-admin/deposits.php" class="btn btn-warning fw-bold px-3">
                            <i class="fas fa-exchange-alt me-1"></i> বকেয়া পরিশোধ / রিফান্ড করুন
                        </a>
                    <?php endif; ?>

                    <?php if ($cycleInfo['status'] === 'open'): ?>
                        <form action="accounting.php?month=<?php echo $selectedMonth; ?>" method="POST" class="m-0">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            <input type="hidden" name="action" value="lock_month">
                            <button type="submit" class="btn btn-warning fw-bold px-4"><i class="fas fa-lock me-1"></i> এই মাসটি লক করুন</button>
                        </form>
                    <?php else: ?>
                        <button class="btn btn-danger fw-bold px-4" data-bs-toggle="modal" data-bs-target="#unlockModal">
                            <i class="fas fa-unlock me-1"></i> মাস আনলক করুন
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Unlock Modal -->
        <div class="modal fade" id="unlockModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form action="accounting.php?month=<?php echo $selectedMonth; ?>" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                        <input type="hidden" name="action" value="unlock_month">
                        <div class="modal-header bg-danger text-white">
                            <h5 class="modal-title fw-bold"><i class="fas fa-unlock me-1"></i> মাস আনলক করুন</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label fw-bold">আনলক করার কারণ (Activity Log এ সংরক্ষিত হবে) <span class="text-danger">*</span></label>
                                <textarea name="unlocked_reason" class="form-control" rows="3" required placeholder="আনলকের যৌক্তিক কারণ উল্লেখ করুন..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">বাতিল</button>
                            <button type="submit" class="btn btn-danger"><i class="fas fa-unlock me-1"></i> আনলক করুন</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Member Balances Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-users me-1"></i>সদস্যদের ফাইনাল স্টেটমেন্ট (<?php echo FormatHelper::getBnMonth(date('m', strtotime($selectedMonth . '-01'))); ?>)</h5>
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
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
