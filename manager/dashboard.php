<?php
/**
 * Manager Dashboard
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\AccountingHelper;

AuthHelper::requireRole(ROLE_MANAGER);

$pageTitle = "ম্যানেজার ড্যাশবোর্ড";
$db = Database::getInstance();
$houseId = AuthHelper::getHouseId();
$currentMonth = date('Y-m');

// Fetch House Info
$stmtHouse = $db->prepare("SELECT * FROM houses WHERE id = :hid");
$stmtHouse->execute([':hid' => $houseId]);
$house = $stmtHouse->fetch();

// Check Manager Expiration
if (AuthHelper::isManagerExpired(AuthHelper::getUserId(), $houseId)) {
    AuthHelper::logout();
    header("Location: " . BASE_URL . "/login.php?expired=1");
    exit;
}

// Stats
$totalMembers = $db->query("SELECT COUNT(*) FROM users WHERE house_id = {$houseId} AND role_id = " . ROLE_MEMBER)->fetchColumn();
$todayStr = date('Y-m-d');
$todayMeals = $db->query("SELECT SUM(total_meal) FROM meal_entries WHERE house_id = {$houseId} AND meal_date = '{$todayStr}'")->fetchColumn() ?: 0;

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
                <h3 class="fw-bold mb-1"><i class="fas fa-user-tie text-primary me-2"></i>ম্যানেজার কন্ট্রোল প্যানেল - <?php echo Security::sanitize($house['name'] ?? 'মেস'); ?></h3>
                <p class="text-muted small mb-0">আপনার মেসের আজকের ও চলতি মাসের ওভারভিউ</p>
            </div>
            <?php if (AuthHelper::hasPermission(AuthHelper::getUserId(), $houseId, 'meal_add')): ?>
                <a href="meals.php" class="btn btn-primary"><i class="fas fa-plus-circle me-1"></i> আজকের মিল এন্ট্রি</a>
            <?php endif; ?>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">মোট মেম্বার</div>
                            <h4 class="fw-bold m-0"><?php echo FormatHelper::bnNum($totalMembers); ?> জন</h4>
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
                        </div>
                        <div class="stat-icon bg-warning-soft"><i class="fas fa-utensils"></i></div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">চলতি মাসের মিল রেট</div>
                            <h4 class="fw-bold m-0"><?php echo FormatHelper::formatTaka($cycleData['meal_rate']); ?></h4>
                        </div>
                        <div class="stat-icon bg-info-soft"><i class="fas fa-calculator"></i></div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">ক্যাশ বুক ব্যালেন্স</div>
                            <h4 class="fw-bold text-success m-0"><?php echo FormatHelper::formatTaka($cashSummary['current_cash']); ?></h4>
                        </div>
                        <div class="stat-icon bg-success-soft"><i class="fas fa-wallet"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
