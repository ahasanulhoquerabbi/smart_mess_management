<?php
/**
 * Member Personal Statement Report & PDF/Print
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;

AuthHelper::requireRole(ROLE_MEMBER);

$pageTitle = "আমার ব্যক্তিগত রিপোর্ট";
$db = Database::getInstance();
$userId = AuthHelper::getUserId();
$houseId = AuthHelper::getHouseId();

$fromDate = $_GET['from_date'] ?? date('Y-m-01');
$toDate = $_GET['to_date'] ?? date('Y-m-t');

// 1. Fetch Member Info
$stmtMInfo = $db->prepare("SELECT u.*, h.name as house_name, h.address as house_address FROM users u JOIN houses h ON u.house_id = h.id WHERE u.id = :uid AND u.house_id = :hid");
$stmtMInfo->execute([':uid' => $userId, ':hid' => $houseId]);
$memberInfo = $stmtMInfo->fetch();

// 2. Fetch Meals between dates
$stmtMeals = $db->prepare("SELECT * FROM meal_entries WHERE house_id = :hid AND user_id = :uid AND meal_date BETWEEN :fdate AND :tdate ORDER BY meal_date ASC");
$stmtMeals->execute([':hid' => $houseId, ':uid' => $userId, ':fdate' => $fromDate, ':tdate' => $toDate]);
$mealReport = $stmtMeals->fetchAll();

$totalMeals = 0.0;
foreach ($mealReport as $mr) {
    $totalMeals += (float)$mr['total_meal'];
}

// 3. Fetch Deposits between dates
$stmtDep = $db->prepare("SELECT * FROM deposits WHERE house_id = :hid AND user_id = :uid AND status = 'active' AND deposit_date BETWEEN :fdate AND :tdate ORDER BY deposit_date ASC");
$stmtDep->execute([':hid' => $houseId, ':uid' => $userId, ':fdate' => $fromDate, ':tdate' => $toDate]);
$depositReport = $stmtDep->fetchAll();

$totalDeposits = 0.0;
foreach ($depositReport as $dr) {
    $totalDeposits += (float)$dr['amount'];
}

// 4. Fetch Settlements between dates
$stmtSet = $db->prepare("SELECT * FROM due_settlements WHERE house_id = :hid AND user_id = :uid AND settlement_date BETWEEN :fdate AND :tdate ORDER BY settlement_date ASC");
$stmtSet->execute([':hid' => $houseId, ':uid' => $userId, ':fdate' => $fromDate, ':tdate' => $toDate]);
$settlementReport = $stmtSet->fetchAll();

$totalDuePaid = 0.0;
$totalRefundPaid = 0.0;
foreach ($settlementReport as $sr) {
    if ($sr['type'] === 'due_paid') $totalDuePaid += (float)$sr['amount'];
    elseif ($sr['type'] === 'refund_paid') $totalRefundPaid += (float)$sr['amount'];
}

// 5. Fetch Extra Expenses between dates
$stmtEx = $db->prepare("SELECT eem.*, ee.title, ee.expense_date, c.name as category_name
                        FROM extra_expense_members eem
                        JOIN extra_expenses ee ON eem.extra_expense_id = ee.id
                        JOIN expense_categories c ON ee.category_id = c.id
                        WHERE ee.house_id = :hid AND eem.user_id = :uid AND ee.status = 'active' AND ee.expense_date BETWEEN :fdate AND :tdate
                        ORDER BY ee.expense_date ASC");
$stmtEx->execute([':hid' => $houseId, ':uid' => $userId, ':fdate' => $fromDate, ':tdate' => $toDate]);
$extraReport = $stmtEx->fetchAll();

$totalExtraCost = 0.0;
foreach ($extraReport as $er) {
    $totalExtraCost += (float)$er['assigned_amount'];
}

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4 d-print-none">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-file-pdf text-primary me-2"></i>আমার তারিখভিত্তিক ব্যক্তিগত রিপোর্ট</h3>
                <p class="text-muted small mb-0">যে কোনো নির্দিষ্ট তারিখ থেকে তারিখ পর্যন্ত আপনার ব্যক্তিগত হিসাব</p>
            </div>
            <button onclick="window.print()" class="btn btn-primary shadow-sm"><i class="fas fa-print me-1"></i> প্রিন্ট / ডাউনলোড করুন</button>
        </div>

        <!-- Filter Form -->
        <div class="card border-0 shadow-sm rounded-3 mb-4 d-print-none">
            <div class="card-body">
                <form action="report.php" method="GET" class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label fw-bold">হতে (From Date) <span class="text-danger">*</span></label>
                        <input type="date" name="from_date" class="form-control form-control-lg" value="<?php echo $fromDate; ?>" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-bold">পর্যন্ত (To Date) <span class="text-danger">*</span></label>
                        <input type="date" name="to_date" class="form-control form-control-lg" value="<?php echo $toDate; ?>" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="fas fa-search me-1"></i> ফিল্টার</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Report Layout -->
        <div class="card border shadow-sm p-4 bg-white" id="printable-area">
            <!-- Header -->
            <div class="text-center mb-4 border-bottom pb-3">
                <h2 class="fw-bold text-primary mb-1"><?php echo htmlspecialchars($memberInfo['house_name']); ?></h2>
                <p class="text-muted mb-1"><?php echo htmlspecialchars($memberInfo['house_address']); ?></p>
                <h5 class="fw-bold bg-light d-inline-block px-4 py-2 rounded-3 border">
                    আমার ব্যক্তিগত রিপোর্ট: <?php echo FormatHelper::formatDate($fromDate); ?> হতে <?php echo FormatHelper::formatDate($toDate); ?>
                </h5>
            </div>

            <!-- Member Info Grid -->
            <div class="row mb-4 p-3 bg-light rounded-3 border g-2">
                <div class="col-md-6">
                    <p class="mb-1"><strong>আমার নাম:</strong> <?php echo htmlspecialchars($memberInfo['full_name']); ?></p>
                    <p class="mb-1"><strong>মোবাইল নম্বর:</strong> <?php echo FormatHelper::bnNum($memberInfo['mobile']); ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-1"><strong>যোগদানের তারিখ:</strong> <?php echo FormatHelper::formatDate($memberInfo['joining_date']); ?></p>
                    <p class="mb-0"><strong>রিপোর্ট তৈরির সময়:</strong> <?php echo FormatHelper::formatDate(date('Y-m-d')); ?></p>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="border p-3 rounded-3 text-center bg-light">
                        <small class="text-muted d-block fw-bold">মোট মিল</small>
                        <h4 class="fw-bold text-primary m-0"><?php echo FormatHelper::bnNum($totalMeals); ?> টি</h4>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border p-3 rounded-3 text-center bg-light">
                        <small class="text-muted d-block fw-bold">জমাকৃত টাকা</small>
                        <h4 class="fw-bold text-success m-0"><?php echo FormatHelper::formatTaka($totalDeposits); ?></h4>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border p-3 rounded-3 text-center bg-light">
                        <small class="text-muted d-block fw-bold">বকেয়া পরিশোধ</small>
                        <h4 class="fw-bold text-success m-0"><?php echo FormatHelper::formatTaka($totalDuePaid); ?></h4>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border p-3 rounded-3 text-center bg-light">
                        <small class="text-muted d-block fw-bold">রিফান্ড প্রাপ্তি</small>
                        <h4 class="fw-bold text-danger m-0"><?php echo FormatHelper::formatTaka($totalRefundPaid); ?></h4>
                    </div>
                </div>
            </div>

            <!-- 1. Meals Table -->
            <h6 class="fw-bold border-bottom pb-2 text-primary mt-3"><i class="fas fa-utensils me-1"></i> ১. তারিখভিত্তিক মিলের হিসাব</h6>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>তারিখ</th>
                            <th>নাস্তা</th>
                            <th>দুপুর</th>
                            <th>রাত</th>
                            <th>মোট মিল</th>
                            <th>নোট</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($mealReport)): ?>
                            <tr><td colspan="6" class="text-center text-muted">এই তারিখের মধ্যে কোনো মিলের এন্ট্রি নেই।</td></tr>
                        <?php else: ?>
                            <?php foreach ($mealReport as $mr): ?>
                                <tr>
                                    <td><?php echo FormatHelper::formatDate($mr['meal_date']); ?></td>
                                    <td><?php echo FormatHelper::bnNum($mr['breakfast']); ?></td>
                                    <td><?php echo FormatHelper::bnNum($mr['lunch']); ?></td>
                                    <td><?php echo FormatHelper::bnNum($mr['dinner']); ?></td>
                                    <td class="fw-bold text-primary"><?php echo FormatHelper::bnNum($mr['total_meal']); ?></td>
                                    <td><small><?php echo htmlspecialchars($mr['note'] ?: '-'); ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- 2. Deposits & Settlements Table -->
            <h6 class="fw-bold border-bottom pb-2 text-primary"><i class="fas fa-hand-holding-usd me-1"></i> ২. জমা, বকেয়া পরিশোধ ও রিফান্ড হিস্ট্রি</h6>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>তারিখ</th>
                            <th>টাইপ</th>
                            <th>পেমেন্ট মেথড</th>
                            <th>ট্রানজেকশন আইডি</th>
                            <th>বিবরণ</th>
                            <th class="text-end">টাকার পরিমাণ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($depositReport) && empty($settlementReport)): ?>
                            <tr><td colspan="6" class="text-center text-muted">এই তারিখের মধ্যে কোনো জমা বা সেটেলমেন্টের এন্ট্রি নেই।</td></tr>
                        <?php else: ?>
                            <?php foreach ($depositReport as $dr): ?>
                                <tr>
                                    <td><?php echo FormatHelper::formatDate($dr['deposit_date']); ?></td>
                                    <td><span class="badge bg-success">নিয়মিত জমা (Deposit)</span></td>
                                    <td><?php echo strtoupper($dr['payment_method']); ?></td>
                                    <td><code><?php echo htmlspecialchars($dr['transaction_id'] ?: '-'); ?></code></td>
                                    <td><small><?php echo htmlspecialchars($dr['note'] ?: '-'); ?></small></td>
                                    <td class="text-end fw-bold text-success">+ <?php echo FormatHelper::formatTaka($dr['amount']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php foreach ($settlementReport as $sr): ?>
                                <tr>
                                    <td><?php echo FormatHelper::formatDate($sr['settlement_date']); ?></td>
                                    <td>
                                        <?php if ($sr['type'] === 'due_paid'): ?>
                                            <span class="badge bg-success">বকেয়া পরিশোধ (Due Collection)</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">মেস রিফান্ড প্রাপ্তি (Refund Received)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo strtoupper($sr['payment_method']); ?></td>
                                    <td><code><?php echo htmlspecialchars($sr['transaction_id'] ?: '-'); ?></code></td>
                                    <td><small><?php echo htmlspecialchars($sr['note'] ?: '-'); ?></small></td>
                                    <td class="text-end fw-bold <?php echo $sr['type'] === 'due_paid' ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo $sr['type'] === 'due_paid' ? '+ ' : '- '; ?><?php echo FormatHelper::formatTaka($sr['amount']); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- 3. Extra Expenses Table -->
            <h6 class="fw-bold border-bottom pb-2 text-primary"><i class="fas fa-file-invoice-dollar me-1"></i> ৩. বিশেষ খরচ বরাদ্দ (Extra Expenses)</h6>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>তারিখ</th>
                            <th>খরচের বিষয়</th>
                            <th>ক্যাটাগরি</th>
                            <th class="text-end">বরাদ্দকৃত পরিমাণ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($extraReport)): ?>
                            <tr><td colspan="4" class="text-center text-muted">এই তারিখের মধ্যে কোনো বিশেষ খরচের বরাদ্দ নেই।</td></tr>
                        <?php else: ?>
                            <?php foreach ($extraReport as $er): ?>
                                <tr>
                                    <td><?php echo FormatHelper::formatDate($er['expense_date']); ?></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($er['title']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($er['category_name']); ?></span></td>
                                    <td class="text-end fw-bold text-danger">- <?php echo FormatHelper::formatTaka($er['assigned_amount']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Signatures -->
            <div class="row mt-5 pt-4">
                <div class="col-6 text-center">
                    <div class="border-top pt-2 d-inline-block px-4">মেম্বারের স্বাক্ষর</div>
                </div>
                <div class="col-6 text-center">
                    <div class="border-top pt-2 d-inline-block px-4">ম্যানেজার / এডমিনের স্বাক্ষর</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
