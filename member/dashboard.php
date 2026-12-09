<?php
/**
 * Member Dashboard
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\AccountingHelper;

AuthHelper::requireRole(ROLE_MEMBER);

$pageTitle = "আমার মেস ড্যাশবোর্ড";
$db = Database::getInstance();
$userId = AuthHelper::getUserId();
$houseId = AuthHelper::getHouseId();
$currentMonth = date('Y-m');

// Ensure monthly cycle synced
AccountingHelper::calculateAndSyncMonthlyCycle($houseId, $currentMonth);

// Fetch Member's Balance Statement for Current Month
$stmtBal = $db->prepare("SELECT * FROM member_monthly_balances WHERE house_id = :hid AND user_id = :uid AND accounting_month = :mth");
$stmtBal->execute([':hid' => $houseId, ':uid' => $userId, ':mth' => $currentMonth]);
$myBal = $stmtBal->fetch();

$myMeals = $myBal ? (float)$myBal['total_meals'] : 0;
$myMealCost = $myBal ? (float)$myBal['meal_cost'] : 0;
$myExtraCost = $myBal ? (float)$myBal['extra_expense_cost'] : 0;
$myTotalCost = $myBal ? (float)$myBal['total_cost'] : 0;
$myDeposit = $myBal ? (float)$myBal['total_deposit'] : 0;
$prevBal = $myBal ? (float)$myBal['previous_balance'] : 0;
$finalBal = $myBal ? (float)$myBal['final_balance'] : 0;

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-user-circle text-primary me-2"></i>স্বাগতম, <?php echo htmlspecialchars(AuthHelper::getUserFullName()); ?></h3>
                <p class="text-muted small mb-0">আপনার ব্যক্তিগত মেস হিসাব ও ব্যালেন্স (<?php echo FormatHelper::getBnMonth(date('m')); ?> <?php echo FormatHelper::bnNum(date('Y')); ?>)</p>
            </div>
            <a href="report.php" class="btn btn-outline-primary"><i class="fas fa-file-pdf me-1"></i> ব্যক্তিগত রিপোর্ট ডাউনলোড</a>
        </div>

        <!-- Personal Summary Cards Grid -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">আমার মোট মিল</div>
                            <h4 class="fw-bold m-0 text-primary"><?php echo FormatHelper::bnNum($myMeals); ?> টি</h4>
                            <small class="text-muted">মিল কস্ট: <?php echo FormatHelper::formatTaka($myMealCost); ?></small>
                        </div>
                        <div class="stat-icon bg-primary-soft"><i class="fas fa-utensils"></i></div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">বিশেষ খরচ (Extra Expense)</div>
                            <h4 class="fw-bold m-0 text-warning"><?php echo FormatHelper::formatTaka($myExtraCost); ?></h4>
                            <small class="text-muted">ওয়াইফাই, বিল ইত্যাদি</small>
                        </div>
                        <div class="stat-icon bg-warning-soft"><i class="fas fa-file-invoice-dollar"></i></div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">আমার জমাকৃত টাকা</div>
                            <h4 class="fw-bold m-0 text-success"><?php echo FormatHelper::formatTaka($myDeposit); ?></h4>
                            <small class="text-success">চলতি মাসে জমা</small>
                        </div>
                        <div class="stat-icon bg-success-soft"><i class="fas fa-hand-holding-usd"></i></div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3 border-start border-3 <?php echo $finalBal >= 0 ? 'border-success' : 'border-danger'; ?>">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">ফাইনাল ব্যালেন্স (স্ট্যাটাস)</div>
                            <h4 class="fw-bold m-0 <?php echo $finalBal >= 0 ? 'text-success' : 'text-danger'; ?>">
                                <?php echo FormatHelper::formatTaka($finalBal); ?>
                            </h4>
                            <small class="<?php echo $finalBal >= 0 ? 'text-success' : 'text-danger'; ?>">
                                <?php echo $finalBal >= 0 ? 'মেস পাবে (পাওনা)' : 'বকেয়া (Due)'; ?>
                            </small>
                        </div>
                        <div class="stat-icon <?php echo $finalBal >= 0 ? 'bg-success-soft' : 'bg-danger-soft'; ?>">
                            <i class="fas fa-balance-scale"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Personal Financial Breakdown Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-receipt me-1"></i>আমার চলতি মাসের বিস্তারিত ব্যালেন্স সামারি</h5>
            </div>
            <div class="card-body">
                <table class="table align-middle">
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
                            <td class="fw-bold text-muted">বিশেষ খরচ (Extra Expenses)</td>
                            <td class="fw-bold text-danger text-end">- <?php echo FormatHelper::formatTaka($myExtraCost); ?></td>
                        </tr>
                        <tr class="table-light fs-5">
                            <td class="fw-bold">চলতি মাসের ফাইনাল ব্যালেন্স</td>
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

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
