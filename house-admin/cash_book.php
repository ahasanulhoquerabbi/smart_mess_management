<?php
/**
 * House Admin & Manager - Cash Book
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\AccountingHelper;
use App\Helpers\ActivityLogger;

AuthHelper::requireLogin();
$userRole = AuthHelper::getUserRole();

if ($userRole !== ROLE_HOUSE_ADMIN && $userRole !== ROLE_SUPER_ADMIN) {
    die("Permission Denied.");
}

$pageTitle = "ক্যাশ বুক (Cash Book)";
$db = Database::getInstance();
$houseId = AuthHelper::getHouseId();

$message = '';
$error = '';

// Handle Manual Cash Transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $type = $_POST['type'] ?? 'cash_in';
        $amount = (float)($_POST['amount'] ?? 0);
        $tdate = $_POST['transaction_date'] ?? date('Y-m-d');
        $category = trim($_POST['category'] ?? 'অন্যান্য');
        $personInCharge = (int)($_POST['person_in_charge'] ?? 0);
        $description = trim($_POST['description'] ?? '');

        if ($amount <= 0 || $personInCharge <= 0) {
            $error = 'টাকার পরিমাণ এবং দায়িত্বপ্রাপ্ত ব্যক্তির নাম প্রদান করুন।';
        } else {
            $stmt = $db->prepare("INSERT INTO cash_transactions (house_id, type, amount, transaction_date, category, person_in_charge, description, created_by, created_at)
                                  VALUES (:hid, :type, :amt, :tdate, :cat, :pic, :desc, :cb, NOW())");
            $stmt->execute([
                ':hid' => $houseId,
                ':type' => $type,
                ':amt' => $amount,
                ':tdate' => $tdate,
                ':cat' => $category,
                ':pic' => $personInCharge,
                ':desc' => $description,
                ':cb' => AuthHelper::getUserId()
            ]);

            ActivityLogger::log('cash_transaction_add', 'cash_book', null, ['type' => $type, 'amount' => $amount], $houseId);
            $message = 'ক্যাশ ট্রানজেকশন সফলভাবে রেকর্ড করা হয়েছে।';
        }
    }
}

$cashSummary = AccountingHelper::getCashBookSummary($houseId);

// Fetch Cash Transactions
$stmtCash = $db->prepare("SELECT c.*, p.full_name as person_name
                          FROM cash_transactions c
                          JOIN users p ON c.person_in_charge = p.id
                          WHERE c.house_id = :hid
                          ORDER BY c.transaction_date DESC, c.id DESC LIMIT 100");
$stmtCash->execute([':hid' => $houseId]);
$transactions = $stmtCash->fetchAll();

// Fetch Active Members
$stmtMem = $db->prepare("SELECT id, full_name FROM users WHERE house_id = :hid AND status = 'active' ORDER BY full_name ASC");
$stmtMem->execute([':hid' => $houseId]);
$members = $stmtMem->fetchAll();

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-book text-primary me-2"></i>ক্যাশ বুক (Cash Book)</h3>
                <p class="text-muted small mb-0">হাউসের ক্যাশ ইন, ক্যাশ আউট এবং বর্তমান ক্যাশ জমার স্টেটমেন্ট</p>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCashModal">
                <i class="fas fa-plus-circle me-1"></i> ম্যানুয়াল ক্যাশ ট্রানজেকশন
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- Summary Cards Grid -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card p-3 border-start border-secondary border-4">
                    <div class="text-muted small">ওপেনিং ক্যাশ ব্যালেন্স</div>
                    <h4 class="fw-bold m-0"><?php echo FormatHelper::formatTaka($cashSummary['opening_cash']); ?></h4>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card p-3 border-start border-success border-4">
                    <div class="text-muted small">মোট ক্যাশ ইন (Cash In)</div>
                    <h4 class="fw-bold text-success m-0"><?php echo FormatHelper::formatTaka($cashSummary['total_cash_in']); ?></h4>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card p-3 border-start border-danger border-4">
                    <div class="text-muted small">মোট ক্যাশ আউট (Cash Out)</div>
                    <h4 class="fw-bold text-danger m-0"><?php echo FormatHelper::formatTaka($cashSummary['total_cash_out']); ?></h4>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card p-3 border-start border-primary border-4 bg-primary-soft">
                    <div class="text-muted small">বর্তমান ক্যাশ হাতে জমার পরিমাণ</div>
                    <h3 class="fw-bold text-primary m-0"><?php echo FormatHelper::formatTaka($cashSummary['current_cash']); ?></h3>
                </div>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-history me-1"></i>ক্যাশ ট্রানজেকশন তালিকা</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>তারিখ</th>
                            <th>টাইপ</th>
                            <th>ক্যাটাগরি</th>
                            <th>দায়িত্বপ্রাপ্ত ব্যক্তি</th>
                            <th>বিবরণ</th>
                            <th>পরিমাণ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transactions)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">কোনো ক্যাশ ট্রানজেকশন রেকর্ড পাওয়া যায়নি।</td></tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $idx => $t): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td><?php echo FormatHelper::formatDate($t['transaction_date']); ?></td>
                                    <td>
                                        <?php if ($t['type'] === 'cash_in'): ?>
                                            <span class="badge bg-success"><i class="fas fa-arrow-down me-1"></i> Cash In</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger"><i class="fas fa-arrow-up me-1"></i> Cash Out</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge bg-secondary"><?php echo Security::sanitize($t['category']); ?></span></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($t['person_name']); ?></td>
                                    <td><small class="text-muted"><?php echo Security::sanitize($t['description']); ?></small></td>
                                    <td class="fw-bold <?php echo $t['type'] === 'cash_in' ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo FormatHelper::formatTaka($t['amount']); ?>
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

<!-- Add Cash Transaction Modal -->
<div class="modal fade" id="addCashModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="cash_book.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-1"></i>ক্যাশ ইন / আউট এন্ট্রি</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">ট্রানজেকশনের ধরন <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            <option value="cash_in">ক্যাশ ইন (Cash In - ক্যাশে জমা)</option>
                            <option value="cash_out">ক্যাশ আউট (Cash Out - ক্যাশ থেকে খরচ)</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">টাকার পরিমাণ (৳) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control" required placeholder="0.00">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">তারিখ <span class="text-danger">*</span></label>
                            <input type="date" name="transaction_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">ক্যাটাগরি / বিষয় <span class="text-danger">*</span></label>
                        <input type="text" name="category" class="form-control" required placeholder="e.g. বুয়া বেতন / ডাল কেনা">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">দায়িত্বপ্রাপ্ত / টাকা গ্রহণকারী ব্যক্তি <span class="text-danger">*</span></label>
                        <select name="person_in_charge" class="form-select" required>
                            <option value="">-- মেম্বার নির্বাচন --</option>
                            <?php foreach ($members as $m): ?>
                                <option value="<?php echo $m['id']; ?>"><?php echo Security::sanitize($m['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">বিবরণ</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check me-1"></i> সেভ করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
