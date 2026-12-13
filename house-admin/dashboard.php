<?php
/**
 * House Admin Dashboard with Session Meal Breakdown, Interactive Chart.js Analytics & Digital Notice Board
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\AccountingHelper;
use App\Helpers\Security;

AuthHelper::requireRole(ROLE_HOUSE_ADMIN);

$pageTitle = "হাউস এডমিন ড্যাশবোর্ড";
$db = Database::getInstance();
$houseId = AuthHelper::getHouseId();
$currentMonth = date('Y-m');
$message = '';
$error = '';

// Notice Post & Delete Action Handling
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $action = $_POST['action'];
        if ($action === 'add_notice') {
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $type = $_POST['notice_type'] ?? 'info';

            if (!empty($title) && !empty($content)) {
                $stmtN = $db->prepare("INSERT INTO notices (house_id, title, content, notice_type, created_by, created_at) VALUES (:hid, :title, :content, :ntype, :cb, NOW())");
                $stmtN->execute([':hid' => $houseId, ':title' => $title, ':content' => $content, ':ntype' => $type, ':cb' => AuthHelper::getUserId()]);
                $message = 'ডিজিটাল নোটিশ সফলভাবে বোর্ডে পোস্ট করা হয়েছে।';
            } else {
                $error = 'নোটিশের শিরোনাম ও বিস্তারিত বিষয়বস্তু প্রদান করুন।';
            }
        } elseif ($action === 'delete_notice') {
            $noticeId = (int)($_POST['notice_id'] ?? 0);
            $db->prepare("DELETE FROM notices WHERE id = :nid AND house_id = :hid")->execute([':nid' => $noticeId, ':hid' => $houseId]);
            $message = 'নোটিশটি বোর্ড থেকে মুছে ফেলা হয়েছে।';
        }
    }
}

// Fetch House Details
$stmtHouse = $db->prepare("SELECT * FROM houses WHERE id = :hid");
$stmtHouse->execute([':hid' => $houseId]);
$house = $stmtHouse->fetch();

// Stats Queries
$totalMembers = $db->query("SELECT COUNT(*) FROM users WHERE house_id = {$houseId} AND role_id = " . ROLE_MEMBER)->fetchColumn();
$totalManagers = $db->query("SELECT COUNT(*) FROM users WHERE house_id = {$houseId} AND role_id = " . ROLE_MANAGER)->fetchColumn();

// Today's Meals Breakdown Query (Breakfast, Lunch, Dinner)
$todayStr = date('Y-m-d');
$stmtTodaySessions = $db->prepare("SELECT SUM(breakfast) as today_bf, SUM(lunch) as today_ln, SUM(dinner) as today_dn, SUM(total_meal) as today_ttl FROM meal_entries WHERE house_id = :hid AND meal_date = :tdate");
$stmtTodaySessions->execute([':hid' => $houseId, ':tdate' => $todayStr]);
$todaySessionRow = $stmtTodaySessions->fetch();

$todayBreakfast = (float)($todaySessionRow['today_bf'] ?? 0);
$todayLunch = (float)($todaySessionRow['today_ln'] ?? 0);
$todayDinner = (float)($todaySessionRow['today_dn'] ?? 0);
$todayMeals = (float)($todaySessionRow['today_ttl'] ?? 0);

// Monthly Cycle Stats
$cycleData = AccountingHelper::calculateAndSyncMonthlyCycle($houseId, $currentMonth);
$cashSummary = AccountingHelper::getCashBookSummary($houseId);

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

// Fetch Daily Meal Chart Analytics
$monthStart = $currentMonth . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));

$stmtChart = $db->prepare("SELECT meal_date, SUM(total_meal) as daily_meals FROM meal_entries WHERE house_id = :hid AND meal_date BETWEEN :start AND :end GROUP BY meal_date ORDER BY meal_date ASC");
$stmtChart->execute([':hid' => $houseId, ':start' => $monthStart, ':end' => $monthEnd]);
$chartRaw = $stmtChart->fetchAll();

$chartLabels = [];
$chartData = [];
foreach ($chartRaw as $cr) {
    $chartLabels[] = date('d M', strtotime($cr['meal_date']));
    $chartData[] = (float)$cr['daily_meals'];
}

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <!-- Header Banner -->
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-home text-primary me-2"></i><?php echo Security::sanitize($house['name'] ?? 'হাউস'); ?> - ড্যাশবোর্ড</h3>
                <p class="text-muted small mb-0">হাউসের সার্বিক মেস হিসাব, সেশনভিত্তিক মিল, অ্যানালিটিক্স ও ডিজিটাল নোটিশ বোর্ড (<?php echo FormatHelper::formatDate($currentMonth . '-01'); ?>)</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-warning text-dark btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addNoticeModal">
                    <i class="fas fa-bullhorn me-1"></i> নোটিশ পোস্ট করুন
                </button>
                <a href="meals.php" class="btn btn-primary btn-sm fw-bold"><i class="fas fa-plus-circle me-1"></i> আজকের মিল এন্ট্রি</a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show mb-3 py-2"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-3 py-2"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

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
                                <div class="bg-white p-2 px-3 rounded-2 border border-warning d-flex align-items-center justify-content-between">
                                    <div>
                                        <span class="fw-bold text-dark me-2">📢 <?php echo Security::sanitize($n['title']); ?>:</span>
                                        <span class="text-secondary small"><?php echo Security::sanitize($n['content']); ?></span>
                                        <span class="text-muted small ms-2">(<?php echo Security::sanitize($n['author_name']); ?> - <?php echo FormatHelper::formatDate($n['created_at']); ?>)</span>
                                    </div>
                                    <form action="dashboard.php" method="POST" onsubmit="return confirm('নোটিশটি মুছে ফেলতে চান?');" class="m-0">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                        <input type="hidden" name="action" value="delete_notice">
                                        <input type="hidden" name="notice_id" value="<?php echo $n['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0 ms-2" title="মুছে ফেলুন"><i class="fas fa-trash-alt"></i></button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Today's Meal Session Breakdown Card (Morning, Lunch, Dinner) -->
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-header bg-white py-2 d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-utensils me-2"></i>আজকের মিলের সেশনভিত্তিক ব্রেকডাউন (Today's Meal Sessions - <?php echo FormatHelper::formatDate($todayStr); ?>)</h6>
                <span class="badge bg-primary fs-6">মোট মিল: <?php echo FormatHelper::bnNum($todayMeals); ?> টি</span>
            </div>
            <div class="card-body p-3">
                <div class="row g-3 text-center">
                    <div class="col-md-4 col-12">
                        <div class="p-3 rounded-3 bg-warning-soft border border-warning shadow-sm">
                            <small class="text-muted d-block fw-bold mb-1"><i class="fas fa-sun me-1 text-warning fs-5"></i> সকালের মিল (Breakfast)</small>
                            <h3 class="fw-bold mb-0 text-dark"><?php echo FormatHelper::bnNum($todayBreakfast); ?> <small class="fs-6 text-muted">টি</small></h3>
                        </div>
                    </div>
                    <div class="col-md-4 col-12">
                        <div class="p-3 rounded-3 bg-info-soft border border-info shadow-sm">
                            <small class="text-muted d-block fw-bold mb-1"><i class="fas fa-cloud-sun me-1 text-info fs-5"></i> দুপুরের মিল (Lunch)</small>
                            <h3 class="fw-bold mb-0 text-dark"><?php echo FormatHelper::bnNum($todayLunch); ?> <small class="fs-6 text-muted">টি</small></h3>
                        </div>
                    </div>
                    <div class="col-md-4 col-12">
                        <div class="p-3 rounded-3 bg-primary-soft border border-primary shadow-sm">
                            <small class="text-muted d-block fw-bold mb-1"><i class="fas fa-moon me-1 text-primary fs-5"></i> রাতের মিল (Dinner)</small>
                            <h3 class="fw-bold mb-0 text-dark"><?php echo FormatHelper::bnNum($todayDinner); ?> <small class="fs-6 text-muted">টি</small></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stat Cards Grid -->
        <div class="row g-3 mb-3">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-primary-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">মেস মেম্বার সংখ্যা</small>
                            <h3 class="fw-bold mb-0 text-primary"><?php echo FormatHelper::bnNum($totalMembers); ?> জন</h3>
                            <small class="text-muted"><?php echo FormatHelper::bnNum($totalManagers); ?> জন ম্যানেজার</small>
                        </div>
                        <div class="stat-icon bg-primary text-white rounded-circle p-2">
                            <i class="fas fa-users fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-warning-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">আজকের মোট মিল</small>
                            <h3 class="fw-bold mb-0 text-warning"><?php echo FormatHelper::bnNum($todayMeals); ?> টি</h3>
                            <small class="text-success"><?php echo FormatHelper::formatDate($todayStr); ?></small>
                        </div>
                        <div class="stat-icon bg-warning text-dark rounded-circle p-2">
                            <i class="fas fa-utensils fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-info-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">চলতি মাসের মোট মিল</small>
                            <h3 class="fw-bold mb-0 text-info"><?php echo FormatHelper::bnNum($cycleData['total_meals']); ?> টি</h3>
                            <small class="text-muted">রেট: <?php echo FormatHelper::formatTaka($cycleData['meal_rate']); ?></small>
                        </div>
                        <div class="stat-icon bg-info text-white rounded-circle p-2">
                            <i class="fas fa-chart-pie fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-success-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">বর্তমান ক্যাশ ব্যালেন্স</small>
                            <h3 class="fw-bold mb-0 text-success"><?php echo FormatHelper::formatTaka($cashSummary['current_cash']); ?></h3>
                            <small class="text-muted">ক্যাশ বুক অনুযায়ী</small>
                        </div>
                        <div class="stat-icon bg-success text-white rounded-circle p-2">
                            <i class="fas fa-wallet fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Interactive Chart.js Analytics Charts -->
        <div class="row g-3 mb-3">
            <div class="col-md-7">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-2">
                        <h6 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-chart-line me-1"></i>দৈনিক মিল ট্রেন্ড লাইন চার্ট (Daily Meal Trend Chart)</h6>
                    </div>
                    <div class="card-body p-3">
                        <canvas id="dailyMealChart" style="max-height: 220px;"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-2">
                        <h6 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-chart-bar me-1"></i>জমা বনাম খরচ বার চার্ট (Deposit vs Expenses)</h6>
                    </div>
                    <div class="card-body p-3">
                        <canvas id="depositVsExpenseChart" style="max-height: 220px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Financial Overview Grid -->
        <div class="row g-3">
            <div class="col-md-4">
                <div class="stat-card p-3 border-start border-success border-4 shadow-sm bg-white">
                    <div class="text-muted small fw-bold">চলতি মাসে মোট জমা (Deposit)</div>
                    <h3 class="fw-bold text-success mb-0"><?php echo FormatHelper::formatTaka($cycleData['total_deposits']); ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card p-3 border-start border-danger border-4 shadow-sm bg-white">
                    <div class="text-muted small fw-bold">চলতি মাসে মোট বাজার খরচ</div>
                    <h3 class="fw-bold text-danger mb-0"><?php echo FormatHelper::formatTaka($cycleData['total_bazar']); ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card p-3 border-start border-warning border-4 shadow-sm bg-white">
                    <div class="text-muted small fw-bold">চলতি মাসে মোট বিশেষ খরচ (Extra)</div>
                    <h3 class="fw-bold text-warning mb-0"><?php echo FormatHelper::formatTaka($cycleData['total_extra']); ?></h3>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Notice Modal -->
<div class="modal fade" id="addNoticeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="dashboard.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="add_notice">

                <div class="modal-header bg-warning text-dark py-3">
                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-bullhorn me-1"></i>নতুন ডিজিটাল নোটিশ পোস্ট করুন</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">নোটিশের বিষয়/শিরোনাম <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control form-control-sm" required placeholder="e.g. আজ রাতে ডিনার স্পেশাল মেন্যু">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">নোটিশ টাইপ</label>
                        <select name="notice_type" class="form-select form-select-sm">
                            <option value="info">তথ্যমূলক (Info)</option>
                            <option value="warning">জরুরি সতর্কবার্তা (Warning)</option>
                            <option value="success">সাফল্য/শুভ সংবাদ (Success)</option>
                            <option value="danger">জরুরি সতর্কতা (Danger)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">বিস্তারিত বার্তা/ঘোষণা <span class="text-danger">*</span></label>
                        <textarea name="content" class="form-control form-control-sm" rows="3" required placeholder="সকল সদস্যের অবগতির জন্য জানানো যাচ্ছে যে..."></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" class="btn btn-warning btn-sm fw-bold"><i class="fas fa-paper-plane me-1"></i> বোর্ডে পোস্ট করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Render Interactive Chart.js Scripts -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Daily Meal Trend Line Chart
    const mealCanvas = document.getElementById('dailyMealChart');
    if (mealCanvas) {
        const mealCtx = mealCanvas.getContext('2d');
        new Chart(mealCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chartLabels); ?>,
                datasets: [{
                    label: 'দৈনিক মিলের সংখ্যা (টি)',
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
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // 2. Deposit vs Expenses Bar Chart
    const finCanvas = document.getElementById('depositVsExpenseChart');
    if (finCanvas) {
        const finCtx = finCanvas.getContext('2d');
        new Chart(finCtx, {
            type: 'bar',
            data: {
                labels: ['মোট জমা', 'বাজার খরচ', 'বিশেষ খরচ'],
                datasets: [{
                    data: [
                        <?php echo $cycleData['total_deposits']; ?>,
                        <?php echo $cycleData['total_bazar']; ?>,
                        <?php echo $cycleData['total_extra']; ?>
                    ],
                    backgroundColor: ['#10b981', '#ef4444', '#f59e0b'],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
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
