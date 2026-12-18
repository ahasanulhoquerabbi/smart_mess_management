<?php
/**
 * House Admin & Manager - Expense & Bazar Management (Simplified)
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
    AuthHelper::requirePermission('expense_view');
} elseif ($userRole !== ROLE_HOUSE_ADMIN && $userRole !== ROLE_SUPER_ADMIN) {
    die("Permission Denied.");
}

$pageTitle = "বাজার ও সাধারণ খরচ";
$db = Database::getInstance();
$houseId = AuthHelper::getHouseId();

$message = '';
$error = '';

// Handle Expense Entry
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $title = trim($_POST['title'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $amount = (float)($_POST['amount'] ?? 0);
        $expenseDate = $_POST['expense_date'] ?? date('Y-m-d');
        $accountingMonth = $_POST['accounting_month'] ?? date('Y-m');
        $boughtBy = (int)($_POST['bought_by'] ?? 0);
        $paidBy = ($boughtBy > 0) ? $boughtBy : AuthHelper::getUserId();
        $description = trim($_POST['description'] ?? '');

        if (AccountingHelper::isMonthLocked($houseId, $accountingMonth)) {
            $error = 'মনোনীত মাসের হিসাব লক করা আছে। নতুন খরচ যুক্ত করা যাবে না।';
        } elseif (empty($title) || $categoryId <= 0 || $amount <= 0 || $boughtBy <= 0) {
            $error = 'খরচের শিরোনাম, ক্যাটাগরি, পরিমাণ এবং বাজারকারীর নাম নির্বাচন করুন।';
        } else {
            $receiptName = null;
            if (isset($_FILES['receipt_image']) && $_FILES['receipt_image']['error'] === UPLOAD_ERR_OK) {
                $receiptName = Security::uploadFile($_FILES['receipt_image'], ROOT_PATH . '/uploads');
            }

            $stmt = $db->prepare("INSERT INTO expenses (house_id, category_id, title, amount, expense_date, accounting_month, paid_by, bought_by, receipt_image, description, status, created_by, created_at)
                                  VALUES (:hid, :cat, :title, :amt, :edate, :mth, :pby, :bby, :rcpt, :desc, 'active', :cb, NOW())");
            $stmt->execute([
                ':hid' => $houseId,
                ':cat' => $categoryId,
                ':title' => $title,
                ':amt' => $amount,
                ':edate' => $expenseDate,
                ':mth' => $accountingMonth,
                ':pby' => $paidBy,
                ':bby' => $boughtBy,
                ':rcpt' => $receiptName,
                ':desc' => $description,
                ':cb' => AuthHelper::getUserId()
            ]);
            $expenseId = $db->lastInsertId();

            $stmtCash = $db->prepare("INSERT INTO cash_transactions (house_id, type, amount, transaction_date, category, reference_id, reference_type, person_in_charge, description, created_by, created_at)
                                      VALUES (:hid, 'cash_out', :amt, :tdate, 'বাজার/সাধারণ খরচ', :refid, 'expense', :pic, :desc, :cb, NOW())");
            $stmtCash->execute([
                ':hid' => $houseId,
                ':amt' => $amount,
                ':tdate' => $expenseDate,
                ':refid' => $expenseId,
                ':pic' => $boughtBy,
                ':desc' => $title . ' - ' . $description,
                ':cb' => AuthHelper::getUserId()
            ]);

            AccountingHelper::calculateAndSyncMonthlyCycle($houseId, $accountingMonth);
            ActivityLogger::log('expense_add', 'expenses', null, ['id' => $expenseId, 'amount' => $amount], $houseId);
            $message = 'বাজার / খরচ সফলভাবে যুক্ত করা হয়েছে।';
        }
    }
}

// Fetch Expense Categories
$categories = $db->query("SELECT * FROM expense_categories WHERE (house_id = {$houseId} OR house_id IS NULL) AND type IN ('bazar', 'general') ORDER BY name ASC")->fetchAll();

// Fetch Active Members
$stmtMem = $db->prepare("SELECT id, full_name FROM users WHERE house_id = :hid AND status = 'active' ORDER BY full_name ASC");
$stmtMem->execute([':hid' => $houseId]);
$members = $stmtMem->fetchAll();

// Fetch Expenses History
$stmtExpenses = $db->prepare("SELECT e.*, c.name as category_name, c.type as category_type, b.full_name as bought_by_name
                              FROM expenses e
                              JOIN expense_categories c ON e.category_id = c.id
                              LEFT JOIN users b ON e.bought_by = b.id
                              WHERE e.house_id = :hid
                              ORDER BY e.expense_date DESC, e.id DESC LIMIT 100");
$stmtExpenses->execute([':hid' => $houseId]);
$expenses = $stmtExpenses->fetchAll();

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-shopping-basket text-primary me-2"></i>বাজার ও সাধারণ খরচ</h3>
                <p class="text-muted small mb-0">দৈনিক বাজার ও অন্যান্য সাধারণ খরচের হিসাব সংরক্ষণ</p>
            </div>
            <button class="btn btn-primary shadow-sm btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
                <i class="fas fa-plus-circle me-1"></i> নতুন বাজার এন্ট্রি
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
                <h5 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-list me-1"></i>বাজার ও খরচের তালিকা (<?php echo FormatHelper::bnNum(count($expenses)); ?> টি)</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>তারিখ</th>
                            <th>খরচের বিবরণ</th>
                            <th>ক্যাটাগরি</th>
                            <th>কে বাজার করেছে</th>
                            <th>টাকার পরিমাণ</th>
                            <th>মেমো/রসিদ</th>
                            <th>স্ট্যাটাস</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($expenses)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">কোনো খরচের এন্ট্রি পাওয়া যায়নি। নতুন বাজার এন্ট্রি করতে ওপরের বাটনে চাপ দিন।</td></tr>
                        <?php else: ?>
                            <?php foreach ($expenses as $idx => $e): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td><?php echo FormatHelper::formatDate($e['expense_date']); ?></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($e['title']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo Security::sanitize($e['category_name']); ?></span></td>
                                    <td class="fw-bold text-primary"><i class="fas fa-user-tag me-1"></i><?php echo Security::sanitize($e['bought_by_name'] ?: 'মেস ফান্ড'); ?></td>
                                    <td class="fw-bold text-danger"><?php echo FormatHelper::formatTaka($e['amount']); ?></td>
                                    <td>
                                        <?php if (!empty($e['receipt_image'])): ?>
                                            <a href="<?php echo BASE_URL . '/uploads/' . htmlspecialchars($e['receipt_image']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="fas fa-image"></i> মেমো ছবি</a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo FormatHelper::statusBadge($e['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Expense Modal -->
<div class="modal fade" id="addExpenseModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="expenses.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-cart-plus me-1"></i>নতুন বাজার / খরচ এন্ট্রি</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">খরচের বিষয়/বিবরণ <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control form-control-sm" required placeholder="e.g. চাল, রুই মাছ, মুরগি ও সবজি কেনা">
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
                            <label class="form-label fw-bold small mb-1">টাকার পরিমাণ (৳) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control form-control-sm" required placeholder="0.00">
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
                        <label class="form-label fw-bold small mb-1 text-primary"><i class="fas fa-shopping-cart me-1"></i> কে বাজার / শপিং করেছে <span class="text-danger">*</span></label>
                        <select name="bought_by" class="form-select form-select-sm" required>
                            <option value="">-- বাজারকারী মেম্বার নির্বাচন করুন --</option>
                            <?php foreach ($members as $m): ?>
                                <option value="<?php echo $m['id']; ?>"><?php echo Security::sanitize($m['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ক্যাশ মেমো / ভাউচারের ছবি (Optional)</label>
                        <input type="file" name="receipt_image" class="form-control form-control-sm" accept="image/*,.pdf">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">অতিরিক্ত নোট / বিবরণ (Optional)</label>
                        <textarea name="description" class="form-control form-control-sm" rows="2" placeholder="অতিরিক্ত বিবরণ..."></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-check me-1"></i> সেভ বাজার খরচ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
