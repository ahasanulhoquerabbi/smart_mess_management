<?php
/**
 * House Admin & Manager - Extra Expense Engine
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;
use App\Helpers\AccountingHelper;

AuthHelper::requireLogin();
$userRole = AuthHelper::getUserRole();

if ($userRole === ROLE_MANAGER) {
    AuthHelper::requirePermission('extra_expense_view');
} elseif ($userRole !== ROLE_HOUSE_ADMIN && $userRole !== ROLE_SUPER_ADMIN) {
    die("Permission Denied.");
}

$pageTitle = "বিশেষ খরচ (Extra Expenses)";
$db = Database::getInstance();
$houseId = AuthHelper::getHouseId();

$message = '';
$error = '';

// Handle Extra Expense Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $title = trim($_POST['title'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $totalAmount = (float)($_POST['total_amount'] ?? 0);
        $expenseDate = $_POST['expense_date'] ?? date('Y-m-d');
        $accountingMonth = $_POST['accounting_month'] ?? date('Y-m');
        $distributionType = $_POST['distribution_type'] ?? 'equal';
        $assignedMembers = $_POST['assigned_members'] ?? [];
        $customAmounts = $_POST['custom_amounts'] ?? [];

        if (AccountingHelper::isMonthLocked($houseId, $accountingMonth)) {
            $error = 'মনোনীত মাসের হিসাব লক করা আছে। নতুন বিশেষ খরচ যুক্ত করা যাবে না।';
        } elseif (empty($title) || $categoryId <= 0 || $totalAmount <= 0 || empty($assignedMembers)) {
            $error = 'শিরোনাম, ক্যাটাগরি, মোট টাকা এবং অন্তত একজন সদস্য নির্বাচন করুন।';
        } else {
            $assignedMap = [];
            $sumAssigned = 0.0;

            if ($distributionType === 'equal') {
                $perMember = round($totalAmount / count($assignedMembers), 2);
                foreach ($assignedMembers as $uid) {
                    $assignedMap[$uid] = $perMember;
                    $sumAssigned += $perMember;
                }
            } elseif ($distributionType === 'custom' || $distributionType === 'fixed') {
                foreach ($assignedMembers as $uid) {
                    $amt = (float)($customAmounts[$uid] ?? 0);
                    $assignedMap[$uid] = $amt;
                    $sumAssigned += $amt;
                }
            }

            if (abs($sumAssigned - $totalAmount) > 1.0) {
                $error = 'সদস্যদের বন্টনকৃত টাকার যোগফল (' . FormatHelper::formatTaka($sumAssigned) . ') সর্বমোট টাকার (' . FormatHelper::formatTaka($totalAmount) . ') সমান নয়।';
            } else {
                $stmt = $db->prepare("INSERT INTO extra_expenses (house_id, category_id, title, total_amount, expense_date, accounting_month, distribution_type, description, status, created_by, created_at)
                                      VALUES (:hid, :cat, :title, :tot, :edate, :mth, :dtype, '', 'active', :cb, NOW())");
                $stmt->execute([
                    ':hid' => $houseId,
                    ':cat' => $categoryId,
                    ':title' => $title,
                    ':tot' => $totalAmount,
                    ':edate' => $expenseDate,
                    ':mth' => $accountingMonth,
                    ':dtype' => $distributionType,
                    ':cb' => AuthHelper::getUserId()
                ]);
                $extraExpenseId = $db->lastInsertId();

                $stmtMem = $db->prepare("INSERT INTO extra_expense_members (extra_expense_id, user_id, assigned_amount, is_paid) VALUES (:eeid, :uid, :amt, 0)");
                foreach ($assignedMap as $uid => $amt) {
                    $stmtMem->execute([
                        ':eeid' => $extraExpenseId,
                        ':uid' => $uid,
                        ':amt' => $amt
                    ]);
                }

                AccountingHelper::calculateAndSyncMonthlyCycle($houseId, $accountingMonth);

                ActivityLogger::log('extra_expense_add', 'extra_expenses', null, ['id' => $extraExpenseId, 'total' => $totalAmount], $houseId);
                $message = 'বিশেষ খরচ সফলভাবে তৈরি ও সদস্যভিত্তিক বন্টন করা হয়েছে।';
            }
        }
    }
}

// Fetch Extra Expense Categories
$categories = $db->query("SELECT * FROM expense_categories WHERE (house_id = {$houseId} OR house_id IS NULL) AND type = 'extra' ORDER BY name ASC")->fetchAll();

// Fetch Active Members
$stmtMem = $db->prepare("SELECT id, full_name FROM users WHERE house_id = :hid AND role_id = " . ROLE_MEMBER . " AND status = 'active' ORDER BY full_name ASC");
$stmtMem->execute([':hid' => $houseId]);
$members = $stmtMem->fetchAll();

// Fetch Extra Expenses List
$stmtExtras = $db->prepare("SELECT e.*, c.name as category_name,
                            (SELECT COUNT(*) FROM extra_expense_members WHERE extra_expense_id = e.id) as assigned_count
                            FROM extra_expenses e
                            JOIN expense_categories c ON e.category_id = c.id
                            WHERE e.house_id = :hid
                            ORDER BY e.expense_date DESC LIMIT 100");
$stmtExtras->execute([':hid' => $houseId]);
$extraExpenses = $stmtExtras->fetchAll();

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-file-invoice-dollar text-primary me-2"></i>বিশেষ খরচ (Extra Expenses)</h3>
                <p class="text-muted small mb-0">ওয়াইফাই, বিদ্যুৎ বিল, বাড়ি ভাড়া ও অন্যান্য বিশেষ খরচের বন্টন</p>
            </div>
            <button class="btn btn-primary shadow-sm btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addExtraExpenseModal">
                <i class="fas fa-plus-circle me-1"></i> নতুন বিশেষ খরচ যুক্ত করুন
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show mb-3 py-2"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-3 py-2"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-2">
                <h5 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-list me-1"></i>বিশেষ খরচের তালিকা (<?php echo FormatHelper::bnNum(count($extraExpenses)); ?> টি)</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>তারিখ</th>
                            <th>খরচের শিরোনাম</th>
                            <th>ক্যাটাগরি</th>
                            <th>বন্টনের পদ্ধতি</th>
                            <th>বরাদ্দকৃত মেম্বার</th>
                            <th>সর্বমোট টাকা</th>
                            <th>স্ট্যাটাস</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($extraExpenses)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">কোনো বিশেষ খরচ পাওয়া যায়নি। নতুন বিশেষ খরচ যুক্ত করতে ওপরের বাটনে চাপ দিন।</td></tr>
                        <?php else: ?>
                            <?php foreach ($extraExpenses as $idx => $ex): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td><?php echo FormatHelper::formatDate($ex['expense_date']); ?></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($ex['title']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo Security::sanitize($ex['category_name']); ?></span></td>
                                    <td><span class="badge bg-secondary"><?php echo strtoupper($ex['distribution_type']); ?></span></td>
                                    <td><span class="badge bg-primary"><?php echo FormatHelper::bnNum($ex['assigned_count']); ?> জন</span></td>
                                    <td class="fw-bold text-danger"><?php echo FormatHelper::formatTaka($ex['total_amount']); ?></td>
                                    <td><?php echo FormatHelper::statusBadge($ex['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Extra Expense Modal -->
<div class="modal fade" id="addExtraExpenseModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form action="extra_expenses.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-plus-circle me-1"></i>বিশেষ খরচ তৈরি ও বন্টন</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">খরচের শিরোনাম <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control form-control-sm" required placeholder="e.g. মার্চ মাসের ওয়াইফাই বিল">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">ক্যাটাগরি <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select form-select-sm" required>
                                <option value="">-- ক্যাটাগরি --</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo Security::sanitize($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">সর্বমোট টাকার পরিমাণ (৳) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="total_amount" class="form-control form-control-sm" required placeholder="0.00">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">তারিখ <span class="text-danger">*</span></label>
                            <input type="date" name="expense_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">হিসাবের মাস <span class="text-danger">*</span></label>
                            <input type="month" name="accounting_month" class="form-control form-control-sm" value="<?php echo date('Y-m'); ?>" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">বন্টনের ধরন (Distribution Method)</label>
                        <select name="distribution_type" class="form-select form-select-sm">
                            <option value="equal">সমান ভাগ (Equal Distribution - মোট টাকা সকল সদস্যের মাঝে সমান)</option>
                            <option value="custom">কাস্টম পরিমাণ (Custom Amount per member)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">যেসব সদস্যের ওপর খরচের ভাগ প্রযোজ্য <span class="text-danger">*</span></label>
                        <div class="border rounded p-2" style="max-height: 180px; overflow-y: auto;">
                            <?php foreach ($members as $m): ?>
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" name="assigned_members[]" value="<?php echo $m['id']; ?>" id="mem_<?php echo $m['id']; ?>" checked>
                                    <label class="form-check-label small fw-bold ms-1" for="mem_<?php echo $m['id']; ?>">
                                        <?php echo Security::sanitize($m['full_name']); ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-check me-1"></i> খরচ বন্টন সেভ করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
