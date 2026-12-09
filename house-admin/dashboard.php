<?php
/**
 * House Admin Dashboard
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\AccountingHelper;

AuthHelper::requireRole(ROLE_HOUSE_ADMIN);

$pageTitle = "হাউস এডমিন ড্যাশবোর্ড";
$db = Database::getInstance();
$houseId = AuthHelper::getHouseId();
$currentMonth = date('Y-m');

// Fetch House Details
$stmtHouse = $db->prepare("SELECT * FROM houses WHERE id = :hid");
$stmtHouse->execute([':hid' => $houseId]);
$house = $stmtHouse->fetch();

// Stats Queries
$totalMembers = $db->query("SELECT COUNT(*) FROM users WHERE house_id = {$houseId} AND role_id = " . ROLE_MEMBER)->fetchColumn();
$totalManagers = $db->query("SELECT COUNT(*) FROM users WHERE house_id = {$houseId} AND role_id = " . ROLE_MANAGER)->fetchColumn();

// Today's Meals
$todayStr = date('Y-m-d');
$todayMeals = $db->query("SELECT SUM(total_meal) FROM meal_entries WHERE house_id = {$houseId} AND meal_date = '{$todayStr}'")->fetchColumn() ?: 0;

// Monthly Cycle Stats
$cycleData = AccountingHelper::calculateAndSyncMonthlyCycle($houseId, $currentMonth);
$cashSummary = AccountingHelper::getCashBookSummary($houseId);

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-home text-primary me-2"></i><?php echo htmlspecialchars($house['name'] ?? 'হাউস'); ?> - ড্যাশবোর্ড</h3>
                <p class="text-muted small mb-0">হাউসের সার্বিক মেস হিসাব ও সদস্য ওভারভিউ (<?php echo FormatHelper::formatDate($currentMonth . '-01'); ?>)</p>
            </div>
            <a href="meals.php" class="btn btn-primary"><i class="fas fa-plus-circle me-1"></i> আজকের মিল এন্ট্রি</a>
        </div>

        <!-- Stat Cards Grid -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">মেস মেম্বার সংখ্যা</div>
                            <h4 class="fw-bold m-0"><?php echo FormatHelper::bnNum($totalMembers); ?> জন</h4>
                            <small class="text-muted"><?php echo FormatHelper::bnNum($totalManagers); ?> জন ম্যানেজার</small>
                        </div>
                        <div class="stat-icon bg-primary-soft"><i class="fas fa-users"></i></div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">আজকের মোট মিল</div>
                            <h4 class="fw-bold m-0"><?php echo FormatHelper::bnNum($todayMeals); ?> টি</h4>
                            <small class="text-success"><?php echo FormatHelper::formatDate($todayStr); ?></small>
                        </div>
                        <div class="stat-icon bg-warning-soft"><i class="fas fa-utensils"></i></div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">চলতি মাসের মোট মিল</div>
                            <h4 class="fw-bold m-0"><?php echo FormatHelper::bnNum($cycleData['total_meals']); ?> টি</h4>
                            <small class="text-muted">মিল রেট: <?php echo FormatHelper::formatTaka($cycleData['meal_rate']); ?></small>
                        </div>
                        <div class="stat-icon bg-info-soft"><i class="fas fa-chart-pie"></i></div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">বর্তমান ক্যাশ ব্যালেন্স</div>
                            <h4 class="fw-bold m-0 text-success"><?php echo FormatHelper::formatTaka($cashSummary['current_cash']); ?></h4>
                            <small class="text-muted">ক্যাশ বুক অনুযায়ী</small>
                        </div>
                        <div class="stat-icon bg-success-soft"><i class="fas fa-wallet"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Financial Overview Grid -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card p-3 border-start border-success border-4">
                    <div class="text-muted small">চলতি মাসে মোট জমা (Deposit)</div>
                    <h3 class="fw-bold text-success mb-0"><?php echo FormatHelper::formatTaka($cycleData['total_deposits']); ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card p-3 border-start border-danger border-4">
                    <div class="text-muted small">চলতি মাসে মোট বাজার খরচ</div>
                    <h3 class="fw-bold text-danger mb-0"><?php echo FormatHelper::formatTaka($cycleData['total_bazar']); ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card p-3 border-start border-warning border-4">
                    <div class="text-muted small">চলতি মাসে মোট বিশেষ খরচ (Extra)</div>
                    <h3 class="fw-bold text-warning mb-0"><?php echo FormatHelper::formatTaka($cycleData['total_extra']); ?></h3>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
