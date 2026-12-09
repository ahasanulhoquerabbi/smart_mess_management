<?php
/**
 * Member Personal Meals History
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;

AuthHelper::requireRole(ROLE_MEMBER);

$pageTitle = "আমার মিল হিসাব";
$db = Database::getInstance();
$userId = AuthHelper::getUserId();
$houseId = AuthHelper::getHouseId();

$selectedMonth = $_GET['month'] ?? date('Y-m');

$stmt = $db->prepare("SELECT * FROM meal_entries WHERE house_id = :hid AND user_id = :uid AND DATE_FORMAT(meal_date, '%Y-%m') = :mth ORDER BY meal_date DESC");
$stmt->execute([':hid' => $houseId, ':uid' => $userId, ':mth' => $selectedMonth]);
$myMeals = $stmt->fetchAll();

$totalMonthMeal = 0.0;
foreach ($myMeals as $m) {
    $totalMonthMeal += (float)$m['total_meal'];
}

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-utensils text-primary me-2"></i>আমার দৈনিক ও মাসিক মিল স্টেটমেন্ট</h3>
                <p class="text-muted small mb-0">আপনার ব্যক্তিগত মিল এন্ট্রি ও মোট সংখ্যা (<?php echo FormatHelper::getBnMonth(date('m', strtotime($selectedMonth . '-01'))); ?>)</p>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body">
                <form action="meals.php" method="GET" class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">মাস ফিল্টার করুন</label>
                        <input type="month" name="month" class="form-control" value="<?php echo $selectedMonth; ?>" onchange="this.form.submit()">
                    </div>
                    <div class="col-md-6 text-end">
                        <span class="fs-5 fw-bold text-primary">চলতি মাসে মোট মিল: <?php echo FormatHelper::bnNum($totalMonthMeal); ?> টি</span>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>তারিখ</th>
                            <th>নাস্তা (Breakfast)</th>
                            <th>দুপুর (Lunch)</th>
                            <th>রাত (Dinner)</th>
                            <th>মোট মিল</th>
                            <th>ভ্যাকেশন/নোট</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($myMeals)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">এই মাসে কোনো মিলের রেকর্ড পাওয়া যায়নি।</td></tr>
                        <?php else: ?>
                            <?php foreach ($myMeals as $m): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo FormatHelper::formatDate($m['meal_date']); ?></td>
                                    <td><?php echo FormatHelper::bnNum($m['breakfast']); ?></td>
                                    <td><?php echo FormatHelper::bnNum($m['lunch']); ?></td>
                                    <td><?php echo FormatHelper::bnNum($m['dinner']); ?></td>
                                    <td class="fw-bold text-primary"><?php echo FormatHelper::bnNum($m['total_meal']); ?></td>
                                    <td>
                                        <?php if ($m['is_vacation']): ?>
                                            <span class="badge bg-warning text-dark"><i class="fas fa-plane-departure me-1"></i> Vacation</span>
                                        <?php endif; ?>
                                        <small class="text-muted"><?php echo htmlspecialchars($m['note'] ?? ''); ?></small>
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

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
