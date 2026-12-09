<?php
/**
 * Super Admin - Comprehensive All Members & Individual Member Reports (2 Clean Tabs)
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\AccountingHelper;

AuthHelper::requireRole(ROLE_SUPER_ADMIN);

$pageTitle = "সকল মেস রিপোর্ট ও এক্সপোর্ট";
$db = Database::getInstance();

$selectedHouse = (int)($_GET['house_id'] ?? 0);
$activeTab = $_GET['tab'] ?? 'all_members';

$fromDate = $_GET['from_date'] ?? date('Y-m-01');
$toDate = $_GET['to_date'] ?? date('Y-m-t');

$selectedMember = (int)($_GET['member_id'] ?? 0);

$houses = $db->query("SELECT id, name FROM houses ORDER BY name ASC")->fetchAll();

if ($selectedHouse === 0 && !empty($houses)) {
    $selectedHouse = (int)$houses[0]['id'];
}

$members = [];
if ($selectedHouse > 0) {
    $stmtMems = $db->prepare("SELECT id, full_name, mobile FROM users WHERE house_id = :hid ORDER BY full_name ASC");
    $stmtMems->execute([':hid' => $selectedHouse]);
    $members = $stmtMems->fetchAll();

    if ($activeTab === 'individual_member' && $selectedMember === 0 && !empty($members)) {
        $selectedMember = (int)$members[0]['id'];
    }
}

$houseHeader = null;
if ($selectedHouse > 0) {
    $stmtHInfo = $db->prepare("SELECT name, address FROM houses WHERE id = :hid");
    $stmtHInfo->execute([':hid' => $selectedHouse]);
    $houseHeader = $stmtHInfo->fetch();
}

// TAB 1: ALL MEMBERS SUMMARY
$allMembersReport = [];
$totalHouseMeals = 0.0;
$totalHouseBazar = 0.0;
$calculatedMealRate = 0.0;

if ($selectedHouse > 0 && $activeTab === 'all_members') {
    $stmtTMeals = $db->prepare("SELECT SUM(total_meal) as tmeals FROM meal_entries WHERE house_id = :hid AND meal_date BETWEEN :fdate AND :tdate");
    $stmtTMeals->execute([':hid' => $selectedHouse, ':fdate' => $fromDate, ':tdate' => $toDate]);
    $totalHouseMeals = (float)($stmtTMeals->fetch()['tmeals'] ?? 0);

    $stmtTBazar = $db->prepare("SELECT SUM(e.amount) as tbazar FROM expenses e JOIN expense_categories c ON e.category_id = c.id WHERE e.house_id = :hid AND e.status = 'active' AND c.type = 'bazar' AND e.expense_date BETWEEN :fdate AND :tdate");
    $stmtTBazar->execute([':hid' => $selectedHouse, ':fdate' => $fromDate, ':tdate' => $toDate]);
    $totalHouseBazar = (float)($stmtTBazar->fetch()['tbazar'] ?? 0);

    $calculatedMealRate = ($totalHouseMeals > 0) ? ($totalHouseBazar / $totalHouseMeals) : 0.0;

    foreach ($members as $m) {
        $uid = (int)$m['id'];

        $stmtM = $db->prepare("SELECT SUM(total_meal) as mmeals FROM meal_entries WHERE house_id = :hid AND user_id = :uid AND meal_date BETWEEN :fdate AND :tdate");
        $stmtM->execute([':hid' => $selectedHouse, ':uid' => $uid, ':fdate' => $fromDate, ':tdate' => $toDate]);
        $mMeals = (float)($stmtM->fetch()['mmeals'] ?? 0);
        $mMealCost = round($mMeals * $calculatedMealRate, 2);

        $stmtEx = $db->prepare("SELECT SUM(eem.assigned_amount) as mextra FROM extra_expense_members eem JOIN extra_expenses ee ON eem.extra_expense_id = ee.id WHERE ee.house_id = :hid AND eem.user_id = :uid AND ee.status = 'active' AND ee.expense_date BETWEEN :fdate AND :tdate");
        $stmtEx->execute([':hid' => $selectedHouse, ':uid' => $uid, ':fdate' => $fromDate, ':tdate' => $toDate]);
        $mExtraCost = (float)($stmtEx->fetch()['mextra'] ?? 0);

        $mTotalCost = $mMealCost + $mExtraCost;

        $stmtDep = $db->prepare("SELECT SUM(amount) as mdep FROM deposits WHERE house_id = :hid AND user_id = :uid AND status = 'active' AND deposit_date BETWEEN :fdate AND :tdate");
        $stmtDep->execute([':hid' => $selectedHouse, ':uid' => $uid, ':fdate' => $fromDate, ':tdate' => $toDate]);
        $mDeposits = (float)($stmtDep->fetch()['mdep'] ?? 0);

        $stmtDueP = $db->prepare("SELECT SUM(amount) as mdue FROM due_settlements WHERE house_id = :hid AND user_id = :uid AND type = 'due_paid' AND settlement_date BETWEEN :fdate AND :tdate");
        $stmtDueP->execute([':hid' => $selectedHouse, ':uid' => $uid, ':fdate' => $fromDate, ':tdate' => $toDate]);
        $mDuePaid = (float)($stmtDueP->fetch()['mdue'] ?? 0);

        $stmtRefP = $db->prepare("SELECT SUM(amount) as mref FROM due_settlements WHERE house_id = :hid AND user_id = :uid AND type = 'refund_paid' AND settlement_date BETWEEN :fdate AND :tdate");
        $stmtRefP->execute([':hid' => $selectedHouse, ':uid' => $uid, ':fdate' => $fromDate, ':tdate' => $toDate]);
        $mRefundPaid = (float)($stmtRefP->fetch()['mref'] ?? 0);

        $mTotalPaid = $mDeposits + $mDuePaid - $mRefundPaid;
        $mNetBalance = $mTotalPaid - $mTotalCost;

        $allMembersReport[] = [
            'user_id' => $uid,
            'full_name' => $m['full_name'],
            'mobile' => $m['mobile'],
            'total_meals' => $mMeals,
            'meal_cost' => $mMealCost,
            'extra_cost' => $mExtraCost,
            'total_cost' => $mTotalCost,
            'total_paid' => $mTotalPaid,
            'net_balance' => $mNetBalance
        ];
    }
}

// TAB 2: INDIVIDUAL MEMBER REPORT
$memberInfo = null;
$indMeals = [];
$indDeposits = [];
$indSettlements = [];
$indExtras = [];

$indTotalMeals = 0.0;
$indTotalDeposits = 0.0;
$indTotalDuePaid = 0.0;
$indTotalRefundPaid = 0.0;

if ($selectedHouse > 0 && $activeTab === 'individual_member' && $selectedMember > 0) {
    $stmtMInfo = $db->prepare("SELECT u.*, h.name as house_name, h.address as house_address FROM users u JOIN houses h ON u.house_id = h.id WHERE u.id = :uid AND u.house_id = :hid");
    $stmtMInfo->execute([':uid' => $selectedMember, ':hid' => $selectedHouse]);
    $memberInfo = $stmtMInfo->fetch();

    if ($memberInfo) {
        $stmtMeals = $db->prepare("SELECT * FROM meal_entries WHERE house_id = :hid AND user_id = :uid AND meal_date BETWEEN :fdate AND :tdate ORDER BY meal_date ASC");
        $stmtMeals->execute([':hid' => $selectedHouse, ':uid' => $selectedMember, ':fdate' => $fromDate, ':tdate' => $toDate]);
        $indMeals = $stmtMeals->fetchAll();
        foreach ($indMeals as $mr) { $indTotalMeals += (float)$mr['total_meal']; }

        $stmtDep = $db->prepare("SELECT * FROM deposits WHERE house_id = :hid AND user_id = :uid AND status = 'active' AND deposit_date BETWEEN :fdate AND :tdate ORDER BY deposit_date ASC");
        $stmtDep->execute([':hid' => $selectedHouse, ':uid' => $selectedMember, ':fdate' => $fromDate, ':tdate' => $toDate]);
        $indDeposits = $stmtDep->fetchAll();
        foreach ($indDeposits as $dr) { $indTotalDeposits += (float)$dr['amount']; }

        $stmtSet = $db->prepare("SELECT * FROM due_settlements WHERE house_id = :hid AND user_id = :uid AND settlement_date BETWEEN :fdate AND :tdate ORDER BY settlement_date ASC");
        $stmtSet->execute([':hid' => $selectedHouse, ':uid' => $selectedMember, ':fdate' => $fromDate, ':tdate' => $toDate]);
        $indSettlements = $stmtSet->fetchAll();
        foreach ($indSettlements as $sr) {
            if ($sr['type'] === 'due_paid') $indTotalDuePaid += (float)$sr['amount'];
            elseif ($sr['type'] === 'refund_paid') $indTotalRefundPaid += (float)$sr['amount'];
        }

        $stmtEx = $db->prepare("SELECT eem.*, ee.title, ee.expense_date, c.name as category_name
                                FROM extra_expense_members eem
                                JOIN extra_expenses ee ON eem.extra_expense_id = ee.id
                                JOIN expense_categories c ON ee.category_id = c.id
                                WHERE ee.house_id = :hid AND eem.user_id = :uid AND ee.status = 'active' AND ee.expense_date BETWEEN :fdate AND :tdate
                                ORDER BY ee.expense_date ASC");
        $stmtEx->execute([':hid' => $selectedHouse, ':uid' => $selectedMember, ':fdate' => $fromDate, ':tdate' => $toDate]);
        $indExtras = $stmtEx->fetchAll();
    }
}

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-3 d-print-none">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-print text-primary me-2"></i>সকল মেস রিপোর্ট ও এক্সপোর্ট</h3>
                <p class="text-muted small mb-0">হাউসভিত্তিক সামগ্রিক মান্থলি স্টেটমেন্ট ও একক মেম্বার রিপোর্ট</p>
            </div>
            <button onclick="window.print()" class="btn btn-primary shadow-sm px-4 btn-lg"><i class="fas fa-file-pdf me-2"></i>১ পেজে পিডিএফ ডাউনলোড / প্রিন্ট</button>
        </div>

        <!-- 2 Sub-Tabs Bar -->
        <ul class="nav nav-pills mb-4 d-print-none bg-white p-2 rounded-3 border shadow-sm">
            <li class="nav-item me-2" role="presentation">
                <a href="reports.php?tab=all_members&house_id=<?php echo $selectedHouse; ?>&from_date=<?php echo $fromDate; ?>&to_date=<?php echo $toDate; ?>" class="nav-link fw-bold <?php echo $activeTab === 'all_members' ? 'active' : ''; ?>">
                    <i class="fas fa-users me-2"></i>১. সকল সদস্যের সামারি রিপোর্ট (All Members Report)
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a href="reports.php?tab=individual_member&house_id=<?php echo $selectedHouse; ?>&from_date=<?php echo $fromDate; ?>&to_date=<?php echo $toDate; ?>&member_id=<?php echo $selectedMember; ?>" class="nav-link fw-bold <?php echo $activeTab === 'individual_member' ? 'active' : ''; ?>">
                    <i class="fas fa-user me-2"></i>২. একক সদস্যের রিপোর্ট (Individual Member Report)
                </a>
            </li>
        </ul>

        <!-- Filter Form -->
        <div class="card border-0 shadow-sm rounded-3 mb-4 d-print-none">
            <div class="card-body py-3">
                <form action="reports.php" method="GET" class="row g-3 align-items-end">
                    <input type="hidden" name="tab" value="<?php echo $activeTab; ?>">

                    <div class="col-md-3">
                        <label class="form-label fw-bold mb-1">মেস (House) <span class="text-danger">*</span></label>
                        <select name="house_id" class="form-select" onchange="this.form.submit()" required>
                            <option value="">-- মেস নির্বাচন --</option>
                            <?php foreach ($houses as $h): ?>
                                <option value="<?php echo $h['id']; ?>" <?php echo $selectedHouse === (int)$h['id'] ? 'selected' : ''; ?>>
                                    <?php echo Security::sanitize($h['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold mb-1">হতে (From Date)</label>
                        <input type="date" name="from_date" class="form-control" value="<?php echo $fromDate; ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold mb-1">পর্যন্ত (To Date)</label>
                        <input type="date" name="to_date" class="form-control" value="<?php echo $toDate; ?>" required>
                    </div>

                    <?php if ($activeTab === 'individual_member'): ?>
                        <div class="col-md-3">
                            <label class="form-label fw-bold mb-1">সদস্য নির্বাচন করুন</label>
                            <select name="member_id" class="form-select" onchange="this.form.submit()">
                                <option value="">-- সদস্য সিলেক্ট করুন --</option>
                                <?php foreach ($members as $m): ?>
                                    <option value="<?php echo $m['id']; ?>" <?php echo $selectedMember === (int)$m['id'] ? 'selected' : ''; ?>>
                                        <?php echo Security::sanitize($m['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="col-md-<?php echo $activeTab === 'individual_member' ? '12' : '3'; ?> text-end mt-2">
                        <button type="submit" class="btn btn-primary fw-bold px-4"><i class="fas fa-filter me-1"></i> ফিল্টার করুন</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($selectedHouse > 0 && $houseHeader): ?>
            <!-- Printable Area -->
            <div class="card border shadow-sm p-4 bg-white printable-card" id="printable-area">
                <div class="text-center mb-3 border-bottom pb-2">
                    <h3 class="fw-bold text-primary mb-0"><?php echo htmlspecialchars($houseHeader['name']); ?></h3>
                    <small class="text-muted d-block mb-1"><?php echo htmlspecialchars($houseHeader['address']); ?></small>
                    <div class="badge bg-light text-dark border px-3 py-1 fw-bold fs-6">
                        <?php if ($activeTab === 'all_members'): ?>
                            সকল সদস্যদের সামারি রিপোর্ট: <?php echo FormatHelper::formatDate($fromDate); ?> হতে <?php echo FormatHelper::formatDate($toDate); ?>
                        <?php else: ?>
                            একক সদস্যের ব্যক্তিগত রিপোর্ট: <?php echo FormatHelper::formatDate($fromDate); ?> হতে <?php echo FormatHelper::formatDate($toDate); ?>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($activeTab === 'all_members'): ?>
                    <!-- TAB 1: ALL MEMBERS SUMMARY -->
                    <div class="row g-2 mb-3 align-items-center">
                        <div class="col-6">
                            <small><strong>মোট সদস্য:</strong> <?php echo FormatHelper::bnNum(count($allMembersReport)); ?> জন</small> |
                            <small><strong>মোট মিল:</strong> <?php echo FormatHelper::bnNum($totalHouseMeals); ?> টি</small>
                        </div>
                        <div class="col-6 text-end">
                            <small><strong>মিল রেট:</strong> <?php echo FormatHelper::formatTaka($calculatedMealRate); ?></small> |
                            <small><strong>তারিখ:</strong> <?php echo FormatHelper::formatDate(date('Y-m-d')); ?></small>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle mb-0 text-center compact-print-table">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th class="text-start">সদস্যের নাম</th>
                                    <th>মিল সংখ্যা</th>
                                    <th>মিল কস্ট</th>
                                    <th>বিশেষ খরচ</th>
                                    <th>মোট খরচ</th>
                                    <th>মোট জমা / পরিশোধ</th>
                                    <th>নিট ব্যালেন্স</th>
                                    <th>স্ট্যাটাস</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                    $sumMeals = 0; $sumMealCost = 0; $sumExtra = 0; $sumTotalCost = 0; $sumPaid = 0; $sumNet = 0;
                                ?>
                                <?php if (empty($allMembersReport)): ?>
                                    <tr><td colspan="9" class="text-center py-3 text-muted">এই সময়ের মধ্যে কোনো মেম্বারের হিসাব পাওয়া যায়নি।</td></tr>
                                <?php else: ?>
                                    <?php foreach ($allMembersReport as $idx => $r): ?>
                                        <?php
                                            $sumMeals += $r['total_meals'];
                                            $sumMealCost += $r['meal_cost'];
                                            $sumExtra += $r['extra_cost'];
                                            $sumTotalCost += $r['total_cost'];
                                            $sumPaid += $r['total_paid'];
                                            $sumNet += $r['net_balance'];
                                        ?>
                                        <tr>
                                            <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                            <td class="text-start fw-bold"><?php echo Security::sanitize($r['full_name']); ?></td>
                                            <td><?php echo FormatHelper::bnNum($r['total_meals']); ?></td>
                                            <td><?php echo FormatHelper::formatTaka($r['meal_cost']); ?></td>
                                            <td><?php echo FormatHelper::formatTaka($r['extra_cost']); ?></td>
                                            <td class="fw-bold text-danger"><?php echo FormatHelper::formatTaka($r['total_cost']); ?></td>
                                            <td class="fw-bold text-success"><?php echo FormatHelper::formatTaka($r['total_paid']); ?></td>
                                            <td class="fw-bold <?php echo $r['net_balance'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                                <?php echo FormatHelper::formatTaka($r['net_balance']); ?>
                                            </td>
                                            <td>
                                                <?php if ($r['net_balance'] >= 0): ?>
                                                    <span class="badge bg-success">পাওনা</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">বকেয়া</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="2" class="text-end">সর্বমোট:</td>
                                    <td><?php echo FormatHelper::bnNum($sumMeals); ?></td>
                                    <td><?php echo FormatHelper::formatTaka($sumMealCost); ?></td>
                                    <td><?php echo FormatHelper::formatTaka($sumExtra); ?></td>
                                    <td class="text-danger"><?php echo FormatHelper::formatTaka($sumTotalCost); ?></td>
                                    <td class="text-success"><?php echo FormatHelper::formatTaka($sumPaid); ?></td>
                                    <td class="<?php echo $sumNet >= 0 ? 'text-success' : 'text-danger'; ?>"><?php echo FormatHelper::formatTaka($sumNet); ?></td>
                                    <td>-</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                <?php elseif ($selectedMember > 0 && $memberInfo): ?>
                    <!-- TAB 2: INDIVIDUAL MEMBER -->
                    <div class="row mb-3 p-2 bg-light rounded border g-2 align-items-center">
                        <div class="col-6">
                            <small><strong>সদস্যের নাম:</strong> <?php echo htmlspecialchars($memberInfo['full_name']); ?></small> |
                            <small><strong>মোবাইল:</strong> <?php echo FormatHelper::bnNum($memberInfo['mobile']); ?></small>
                        </div>
                        <div class="col-6 text-end">
                            <small><strong>যোগদানের তারিখ:</strong> <?php echo FormatHelper::formatDate($memberInfo['joining_date']); ?></small> |
                            <small><strong>ওপেনিং ব্যালেন্স:</strong> <?php echo FormatHelper::formatTaka($memberInfo['opening_balance']); ?></small>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-3">
                            <div class="border p-2 rounded text-center bg-light">
                                <small class="text-muted d-block fw-bold">মোট মিল</small>
                                <span class="fw-bold text-primary fs-6"><?php echo FormatHelper::bnNum($indTotalMeals); ?> টি</span>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="border p-2 rounded text-center bg-light">
                                <small class="text-muted d-block fw-bold">মোট জমা</small>
                                <span class="fw-bold text-success fs-6"><?php echo FormatHelper::formatTaka($indTotalDeposits); ?></span>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="border p-2 rounded text-center bg-light">
                                <small class="text-muted d-block fw-bold">বকেয়া পরিশোধ</small>
                                <span class="fw-bold text-success fs-6"><?php echo FormatHelper::formatTaka($indTotalDuePaid); ?></span>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="border p-2 rounded text-center bg-light">
                                <small class="text-muted d-block fw-bold">রিফান্ড প্রদান</small>
                                <span class="fw-bold text-danger fs-6"><?php echo FormatHelper::formatTaka($indTotalRefundPaid); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- 1. Meals Table -->
                    <h6 class="fw-bold border-bottom pb-1 text-primary"><i class="fas fa-utensils me-1"></i> ১. তারিখভিত্তিক মিলের হিসাব</h6>
                    <div class="table-responsive mb-3">
                        <table class="table table-bordered table-sm align-middle text-center compact-print-table">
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
                                <?php if (empty($indMeals)): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-2">কোনো মিলের রেকর্ড নেই।</td></tr>
                                <?php else: ?>
                                    <?php foreach ($indMeals as $mr): ?>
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
                    <h6 class="fw-bold border-bottom pb-1 text-primary"><i class="fas fa-hand-holding-usd me-1"></i> ২. জমা, বকেয়া পরিশোধ ও রিফান্ড হিস্ট্রি</h6>
                    <div class="table-responsive mb-3">
                        <table class="table table-bordered table-sm align-middle compact-print-table">
                            <thead class="table-light">
                                <tr>
                                    <th>তারিখ</th>
                                    <th>টাইপ</th>
                                    <th>পেমেন্ট মেথড</th>
                                    <th>বিবরণ</th>
                                    <th class="text-end">টাকার পরিমাণ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($indDeposits) && empty($indSettlements)): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-2">কোনো জমা বা সেটেলমেন্টের এন্ট্রি নেই।</td></tr>
                                <?php else: ?>
                                    <?php foreach ($indDeposits as $dr): ?>
                                        <tr>
                                            <td><?php echo FormatHelper::formatDate($dr['deposit_date']); ?></td>
                                            <td><span class="badge bg-success">নিয়মিত জমা</span></td>
                                            <td><?php echo strtoupper($dr['payment_method']); ?></td>
                                            <td><small><?php echo htmlspecialchars($dr['note'] ?: '-'); ?></small></td>
                                            <td class="text-end fw-bold text-success">+ <?php echo FormatHelper::formatTaka($dr['amount']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php foreach ($indSettlements as $sr): ?>
                                        <tr>
                                            <td><?php echo FormatHelper::formatDate($sr['settlement_date']); ?></td>
                                            <td>
                                                <?php if ($sr['type'] === 'due_paid'): ?>
                                                    <span class="badge bg-success">বকেয়া পরিশোধ</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark">রিফান্ড প্রদান</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo strtoupper($sr['payment_method']); ?></td>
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
                    <h6 class="fw-bold border-bottom pb-1 text-primary"><i class="fas fa-file-invoice-dollar me-1"></i> ৩. বিশেষ খরচ বরাদ্দ (Extra Expenses)</h6>
                    <div class="table-responsive mb-3">
                        <table class="table table-bordered table-sm align-middle compact-print-table">
                            <thead class="table-light">
                                <tr>
                                    <th>তারিখ</th>
                                    <th>খরচের বিষয়</th>
                                    <th>ক্যাটাগরি</th>
                                    <th class="text-end">বরাদ্দকৃত পরিমাণ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($indExtras)): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-2">কোনো বিশেষ খরচের বরাদ্দ নেই।</td></tr>
                                <?php else: ?>
                                    <?php foreach ($indExtras as $er): ?>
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
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-user-search fa-3x mb-3 text-secondary"></i>
                        <h5>উপরের ড্রপডাউন থেকে একজন সদস্য নির্বাচন করে তারিখ ফিল্টার করুন।</h5>
                    </div>
                <?php endif; ?>

            <!-- Signatures -->
            <div class="row mt-4 pt-3 print-signature-row">
                <div class="col-6 text-center">
                    <div class="border-top border-dark pt-1 d-inline-block px-4 fw-bold">মেম্বারের স্বাক্ষর</div>
                </div>
                <div class="col-6 text-center">
                    <div class="border-top border-dark pt-1 d-inline-block px-4 fw-bold">ম্যানেজার / এডমিনের স্বাক্ষর</div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
