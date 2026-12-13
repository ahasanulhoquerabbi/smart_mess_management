<?php
/**
 * Member Dashboard with Real-Time Meal Sync, Digital Notice Board & Chart.js Analytics
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\AccountingHelper;

AuthHelper::requireRole(ROLE_MEMBER);

$pageTitle = "আমার মেস ড্যাশবোর্ড";
$db = Database::getInstance();
$userId = AuthHelper::getUserId();
$houseId = AuthHelper::getHouseId();
$currentMonth = date('Y-m');

// Ensure monthly cycle synced
$cycleData = AccountingHelper::calculateAndSyncMonthlyCycle($houseId, $currentMonth);

// Fetch Member's Balance Statement for Current Month
$stmtBal = $db->prepare("SELECT * FROM member_monthly_balances WHERE house_id = :hid AND user_id = :uid AND accounting_month = :mth");
$stmtBal->execute([':hid' => $houseId, ':uid' => $userId, ':mth' => $currentMonth]);
$myBal = $stmtBal->fetch();

// Live Real-Time Meals Query fallback directly from meal_entries
$stmtLiveMeals = $db->prepare("SELECT SUM(total_meal) as live_m FROM meal_entries WHERE house_id = :hid AND user_id = :uid AND DATE_FORMAT(meal_date, '%Y-%m') = :mth");
$stmtLiveMeals->execute([':hid' => $houseId, ':uid' => $userId, ':mth' => $currentMonth]);
$liveMeals = (float)($stmtLiveMeals->fetch()['live_m'] ?? 0);

$myMeals = $myBal ? (float)$myBal['total_meals'] : $liveMeals;
if ($liveMeals > $myMeals) {
    $myMeals = $liveMeals;
}

$mealRate = (float)($cycleData['meal_rate'] ?? 0);
$myMealCost = $myBal ? (float)$myBal['meal_cost'] : round($myMeals * $mealRate, 2);
$myExtraCost = $myBal ? (float)$myBal['extra_expense_cost'] : 0;
$myTotalCost = $myBal ? (float)$myBal['total_cost'] : ($myMealCost + $myExtraCost);
$myDeposit = $myBal ? (float)$myBal['total_deposit'] : 0;
$prevBal = $myBal ? (float)$myBal['previous_balance'] : 0;
$finalBal = $myBal ? (float)$myBal['final_balance'] : ($myDeposit - $myTotalCost + $prevBal);

// Fetch Active Notices with Failsafe Auto-Create Table
$notices = [];
try {
    $notices = $db->query("SELECT n.*, u.full_name as author_name FROM notices n LEFT JOIN users u ON n.created_by = u.id WHERE n.house_id = {$houseId} AND n.is_active = 1 ORDER BY n.id DESC LIMIT 5")->fetchAll();
} catch (\Throwable $e) {
    $db->exec("CREATE TABLE IF NOT EXISTS `notices` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `house_id` INT NOT NULL,
        `title` VARCHAR(255) NOT NULL,
        `content` TEXT NOT NULL,
        `notice_type` ENUM('info', 'warning', 'danger', 'success') DEFAULT 'info',
        `is_active` TINYINT(1) DEFAULT 1,
        `created_by` INT NOT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    $notices = [];
}

// Fetch Member's Daily Meal Trend for Chart.js
$monthStart = $currentMonth . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));

$stmtChart = $db->prepare("SELECT meal_date, total_meal as daily_meals FROM meal_entries WHERE house_id = :hid AND user_id = :uid AND meal_date BETWEEN :start AND :end ORDER BY meal_date ASC");
$stmtChart->execute([':hid' => $houseId, ':uid' => $userId, ':start' => $monthStart, ':end' => $monthEnd]);
$chartRaw = $stmtChart->fetchAll();

$chartLabels = [];
$chartData = [];
foreach ($chartRaw as $cr) {
    $chartLabels[] = date('d M', strtotime($cr['meal_date']));
    $chartData[] = (float)$cr['daily_meals'];
}

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <!-- Header Banner -->
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-user-circle text-primary me-2"></i>স্বাগতম, <?php echo Security::sanitize(AuthHelper::getUserFullName()); ?></h3>
                <p class="text-muted small mb-0">আপনার রিয়েল-টাইম মেস হিসাব, অ্যানালিটিক্স ও নোটিশ (<?php echo FormatHelper::getBnMonth(date('m')); ?> <?php echo FormatHelper::bnNum(date('Y')); ?>)</p>
            </div>
            <a href="report.php" class="btn btn-primary btn-sm shadow-sm"><i class="fas fa-file-pdf me-1"></i> কোনটা ডাউনলোড</a>
        </div>

        <!-- Digital Notice Board Banner Section -->
        <?php if (!empty($notices)): ?>
            <div class="card border-0 shadow-sm rounded-3 mb-3 bg-warning-soft">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <h6 class="fw-bold mb-0 text-dark fs-6"><i class="fas fa-bullhorn text-warning me-2"></i>ডিজিটাল নোটিশ বোর্ড & ঘোষণা</h6>
                        <span class="badge bg-warning text-dark"><?php echo FormatHelper::bnNum(count($notices)); ?> টি নোটিশ</span>
                    </div>
                    <div class="row g-2">
                        <?php foreach ($notices as $n): ?>
                            <div class="col-md-12">
                                <div class="bg-white p-2 px-3 rounded-2 border border-warning">
                                    <span class="fw-bold text-dark me-2">📢 <?php echo Security::sanitize($n['title']); ?>:</span>
                                    <span class="text-secondary small"><?php echo Security::sanitize($n['content']); ?></span>
                                    <span class="text-muted small ms-2">(<?php echo Security::sanitize($n['author_name']); ?> - <?php echo FormatHelper::formatDate($n['created_at']); ?>)</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Personal Summary Cards Grid -->
        <div class="row g-3 mb-3">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-primary-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">আমার মোট মিল</small>
                            <h3 class="fw-bold mb-0 text-primary"><?php echo FormatHelper::bnNum($myMeals); ?> টি</h3>
                            <small class="text-muted">মিল খরচ: <?php echo FormatHelper::formatTaka($myMealCost); ?></small>
                        </div>
                        <div class="stat-icon bg-primary text-white rounded-circle p-2">
                            <i class="fas fa-utensils fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-warning-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">বিশেষ খরচ (Extra Share)</small>
                            <h3 class="fw-bold mb-0 text-warning"><?php echo FormatHelper::formatTaka($myExtraCost); ?></h3>
                            <small class="text-muted">ওয়াইফাই, বিল ইত্যাদি</small>
                        </div>
                        <div class="stat-icon bg-warning text-dark rounded-circle p-2">
                            <i class="fas fa-file-invoice-dollar fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-success-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">আমার জমাকৃত টাকা</small>
                            <h3 class="fw-bold mb-0 text-success"><?php echo FormatHelper::formatTaka($myDeposit); ?></h3>
                            <small class="text-success">চলতি মাসে মোট জমা</small>
                        </div>
                        <div class="stat-icon bg-success text-white rounded-circle p-2">
                            <i class="fas fa-hand-holding-usd fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3 rounded-3 shadow-sm border-start border-4 <?php echo $finalBal >= 0 ? 'border-success bg-success-soft' : 'border-danger bg-danger-soft'; ?>">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">ফাইনাল ব্যালেন্স</small>
                            <h3 class="fw-bold mb-0 <?php echo $finalBal >= 0 ? 'text-success' : 'text-danger'; ?>">
                                <?php echo FormatHelper::formatTaka($finalBal); ?>
                            </h3>
                            <small class="<?php echo $finalBal >= 0 ? 'text-success fw-bold' : 'text-danger fw-bold'; ?>">
                                <?php echo $finalBal >= 0 ? 'মেস পাবে (পাওনা)' : 'বকেয়া (Due)'; ?>
                            </small>
                        </div>
                        <div class="stat-icon <?php echo $finalBal >= 0 ? 'bg-success text-white' : 'bg-danger text-white'; ?> rounded-circle p-2">
                            <i class="fas fa-balance-scale fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Interactive Chart.js Analytics Section -->
        <div class="row g-3 mb-3">
            <div class="col-md-7">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-2">
                        <h6 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-chart-line me-1"></i>আমার দৈনিক মিল ট্রেন্ড লাইন চার্ট (My Daily Meals)</h6>
                    </div>
                    <div class="card-body p-3">
                        <canvas id="myMealChart" style="max-height: 220px;"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-2">
                        <h6 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-chart-pie me-1"></i>আমার খরচ বনাম জমা বার চার্ট (Cost vs Deposit)</h6>
                    </div>
                    <div class="card-body p-3">
                        <canvas id="myFinChart" style="max-height: 220px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Personal Financial Breakdown Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-2">
                <h6 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-receipt me-1"></i>আমার চলতি মাসের বিস্তারিত ব্যালেন্স সামারি</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <tbody>
                        <tr>
                            <td class="fw-bold text-muted" style="width: 50%;">পূর্বের মাসের জের (Previous Month Balance)</td>
                            <td class="fw-bold text-end"><?php echo FormatHelper::formatTaka($prevBal); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold text-muted">চলতি মাসে জমার পরিমাণ (Total Deposit)</td>
                            <td class="fw-bold text-success text-end">+ <?php echo FormatHelper::formatTaka($myDeposit); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold text-muted">মিল বাবদ খরচ (Meal Cost)</td>
                            <td class="fw-bold text-danger text-end">- <?php echo FormatHelper::formatTaka($myMealCost); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold text-muted">বিশেষ খরচ (Extra Expenses Share)</td>
                            <td class="fw-bold text-danger text-end">- <?php echo FormatHelper::formatTaka($myExtraCost); ?></td>
                        </tr>
                        <tr class="table-light fs-6">
                            <td class="fw-bold text-dark">চলতি মাসের নিট ফাইনাল ব্যালেন্স</td>
                            <td class="fw-bold text-end <?php echo $finalBal >= 0 ? 'text-success' : 'text-danger'; ?>">
                                <?php echo FormatHelper::formatTaka($finalBal); ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Member's Daily Meal Trend Chart
    const mealCanvas = document.getElementById('myMealChart');
    if (mealCanvas) {
        const mealCtx = mealCanvas.getContext('2d');
        new Chart(mealCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chartLabels); ?>,
                datasets: [{
                    label: 'আমার মিল (টি)',
                    data: <?php echo json_encode($chartData); ?>,
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#2563eb'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // 2. Member's Cost vs Deposit Chart
    const finCanvas = document.getElementById('myFinChart');
    if (finCanvas) {
        const finCtx = finCanvas.getContext('2d');
        new Chart(finCtx, {
            type: 'bar',
            data: {
                labels: ['জমা টাকা', 'মিল খরচ', 'বিশেষ খরচ'],
                datasets: [{
                    data: [
                        <?php echo $myDeposit; ?>,
                        <?php echo $myMealCost; ?>,
                        <?php echo $myExtraCost; ?>
                    ],
                    backgroundColor: ['#10b981', '#ef4444', '#f59e0b'],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
