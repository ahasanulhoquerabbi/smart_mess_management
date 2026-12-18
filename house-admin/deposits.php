<?php
/**
 * House Admin & Manager - Deposit & Due Settlement Management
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
$userId = AuthHelper::getUserId();
$houseId = AuthHelper::getHouseId();

// Check if Manager Post-Expiry Settlement Grace Period active
$isSettlementMode = !empty($_SESSION['is_settlement_mode']);

if ($userRole === ROLE_MANAGER && !$isSettlementMode) {
    AuthHelper::requirePermission('deposit_view');
} elseif ($userRole !== ROLE_HOUSE_ADMIN && $userRole !== ROLE_SUPER_ADMIN && !$isSettlementMode) {
    die("Permission Denied.");
}

$pageTitle = "জমা ও বকেয়া পরিশোধ (Settlement)";
$db = Database::getInstance();

$currentMonth = date('Y-m');
$isCurrentMonthLocked = AccountingHelper::isMonthLocked($houseId, $currentMonth);

// Rule: ONLY Running Active Manager can take regular deposits!
$showRegularDepositBtn = (($userRole === ROLE_MANAGER || $userRole === ROLE_HOUSE_ADMIN) && !$isSettlementMode && !$isCurrentMonthLocked);
$showSettlementBtn = ($isSettlementMode || $isCurrentMonthLocked || $userRole === ROLE_HOUSE_ADMIN);

$message = '';
$error = '';

// Handle Deposit or Due Settlement Entry
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $formType = $_POST['form_type'] ?? 'deposit';

        if ($formType === 'deposit') {
            $accountingMonth = $_POST['accounting_month'] ?? date('Y-m');

            if (!$showRegularDepositBtn) {
                $error = 'শুধুমাত্র রানিং মেস ম্যানেজার চলতি আনলকড মাসে জমার টাকা গ্রহণ করতে পারবেন।';
            } elseif ($isSettlementMode || AccountingHelper::isMonthLocked($houseId, $accountingMonth)) {
                $error = 'এই মাসের হিসাব লক করা আছে। সাধারণ নতুন জমা নেওয়া সম্ভব নয়, শুধুমাত্র বকেয়া পরিশোধ ও রিফান্ড সেটেলমেন্ট করা যাবে।';
            } else {
                $userIdSelect = (int)($_POST['user_id'] ?? 0);
                $amount = (float)($_POST['amount'] ?? 0);
                $depositDate = $_POST['deposit_date'] ?? date('Y-m-d');
                $method = $_POST['payment_method'] ?? 'cash';
                $trxId = trim($_POST['transaction_id'] ?? '');
                $note = trim($_POST['note'] ?? '');

                if ($userIdSelect <= 0 || $amount <= 0) {
                    $error = 'সদস্য এবং জমার সঠিক পরিমাণ উল্লেখ করুন।';
                } else {
                    $stmt = $db->prepare("INSERT INTO deposits (house_id, user_id, amount, deposit_date, accounting_month, payment_method, transaction_id, note, received_by, status, created_at)
                                          VALUES (:hid, :uid, :amt, :ddate, :mth, :method, :trx, :note, :rec, 'active', NOW())");
                    $stmt->execute([
                        ':hid' => $houseId,
                        ':uid' => $userIdSelect,
                        ':amt' => $amount,
                        ':ddate' => $depositDate,
                        ':mth' => $accountingMonth,
                        ':method' => $method,
                        ':trx' => $trxId,
                        ':note' => $note,
                        ':rec' => AuthHelper::getUserId()
                    ]);
                    $depositId = $db->lastInsertId();

                    if ($method === 'cash') {
                        $stmtCash = $db->prepare("INSERT INTO cash_transactions (house_id, type, amount, transaction_date, category, reference_id, reference_type, person_in_charge, description, created_by, created_at)
                                                  VALUES (:hid, 'cash_in', :amt, :tdate, 'মেম্বার জমা (Deposit)', :refid, 'deposit', :pic, :desc, :cb, NOW())");
                        $stmtCash->execute([
                            ':hid' => $houseId,
                            ':amt' => $amount,
                            ':tdate' => $depositDate,
                            ':refid' => $depositId,
                            ':pic' => $userIdSelect,
                            ':desc' => 'Deposit ID #' . $depositId . ' - ' . $note,
                            ':cb' => AuthHelper::getUserId()
                        ]);
                    }

                    AccountingHelper::calculateAndSyncMonthlyCycle($houseId, $accountingMonth);
                    ActivityLogger::log('deposit_add', 'deposits', null, ['id' => $depositId, 'amount' => $amount], $houseId);
                    $message = 'জমাকৃত টাকা সফলভাবে রেকর্ড করা হয়েছে।';
                }
            }
        } elseif ($formType === 'settlement') {
            if (!$showSettlementBtn) {
                $error = 'হিসাব লক না হওয়া পর্যন্ত বকেয়া পরিশোধ বা রিফান্ড সেটেলমেন্ট নেওয়া সম্ভব নয়।';
            } else {
                $userIdSelect = (int)($_POST['user_id'] ?? 0);
                $settleType = $_POST['settlement_type'] ?? 'due_paid';
                $amount = (float)($_POST['amount'] ?? 0);
                $settleDate = $_POST['settlement_date'] ?? date('Y-m-d');
                $accountingMonth = $_POST['accounting_month'] ?? date('Y-m');
                $method = $_POST['payment_method'] ?? 'cash';
                $trxId = trim($_POST['transaction_id'] ?? '');
                $note = trim($_POST['note'] ?? '');

                if ($userIdSelect <= 0 || $amount <= 0) {
                    $error = 'সদস্য এবং টাকার সঠিক পরিমাণ উল্লেখ করুন।';
                } else {
                    $stmtSet = $db->prepare("INSERT INTO due_settlements (house_id, user_id, type, amount, settlement_date, accounting_month, payment_method, transaction_id, note, handled_by, created_at)
                                             VALUES (:hid, :uid, :type, :amt, :sdate, :mth, :method, :trx, :note, :hby, NOW())");
                    $stmtSet->execute([
                        ':hid' => $houseId,
                        ':uid' => $userIdSelect,
                        ':type' => $settleType,
                        ':amt' => $amount,
                        ':sdate' => $settleDate,
                        ':mth' => $accountingMonth,
                        ':method' => $method,
                        ':trx' => $trxId,
                        ':note' => $note,
                        ':hby' => AuthHelper::getUserId()
                    ]);
                    $settleId = $db->lastInsertId();

                    if ($method === 'cash') {
                        $cashType = ($settleType === 'due_paid') ? 'cash_in' : 'cash_out';
                        $catDesc = ($settleType === 'due_paid') ? 'বকেয়া পরিশোধ (Due Collection)' : 'টাকা ফেরত / রিফান্ড (Refund Paid)';

                        $stmtCash = $db->prepare("INSERT INTO cash_transactions (house_id, type, amount, transaction_date, category, reference_id, reference_type, person_in_charge, description, created_by, created_at)
                                                  VALUES (:hid, :ctype, :amt, :tdate, :cat, :refid, 'due_settlement', :pic, :desc, :cb, NOW())");
                        $stmtCash->execute([
                            ':hid' => $houseId,
                            ':ctype' => $cashType,
                            ':amt' => $amount,
                            ':tdate' => $settleDate,
                            ':cat' => $catDesc,
                            ':refid' => $settleId,
                            ':pic' => $userIdSelect,
                            ':desc' => $catDesc . ' - ' . $note,
                            ':cb' => AuthHelper::getUserId()
                        ]);
                    }

                    AccountingHelper::calculateAndSyncMonthlyCycle($houseId, $accountingMonth);
                    ActivityLogger::log('due_settlement', 'due_settlements', null, ['type' => $settleType, 'amount' => $amount], $houseId);

                    if (!AccountingHelper::hasUnsettledBalances($houseId)) {
                        if ($userRole === ROLE_MANAGER && $isSettlementMode) {
                            $demote = $db->prepare("UPDATE users SET role_id = :rid WHERE id = :uid");
                            $demote->execute([':rid' => ROLE_MEMBER, ':uid' => $userId]);
                            $_SESSION['user_role'] = ROLE_MEMBER;
                            $_SESSION['is_settlement_mode'] = false;

                            header("Location: " . BASE_URL . "/member/dashboard.php?settlement_complete=1");
                            exit;
                        }
                    }

                    $message = ($settleType === 'due_paid' ? 'বকেয়া টাকা আদায়' : 'টাকা ফেরত / রিফান্ড প্রদান') . ' সফলভাবে সম্পন্ন হয়েছে।';
                }
            }
        }
    }
}

// Fetch ALL Active Users of House
$stmtMem = $db->prepare("SELECT u.id, u.full_name, r.display_name as role_name
                        FROM users u
                        JOIN roles r ON u.role_id = r.id
                        WHERE u.house_id = :hid AND u.status = 'active'
                        ORDER BY u.role_id ASC, u.full_name ASC");
$stmtMem->execute([':hid' => $houseId]);
$members = $stmtMem->fetchAll();

// Fetch Deposits History
$stmtDeposits = $db->prepare("SELECT d.*, u.full_name as member_name, r.full_name as receiver_name
                              FROM deposits d
                              JOIN users u ON d.user_id = u.id
                              LEFT JOIN users r ON d.received_by = r.id
                              WHERE d.house_id = :hid
                              ORDER BY d.id DESC LIMIT 50");
$stmtDeposits->execute([':hid' => $houseId]);
$deposits = $stmtDeposits->fetchAll();

// Fetch Settlements History
$stmtSettles = $db->prepare("SELECT s.*, u.full_name as member_name, r.full_name as handler_name
                            FROM due_settlements s
                            JOIN users u ON s.user_id = u.id
                            LEFT JOIN users r ON s.handled_by = r.id
                            WHERE s.house_id = :hid
                            ORDER BY s.id DESC LIMIT 50");
$stmtSettles->execute([':hid' => $houseId]);
$settlements = $stmtSettles->fetchAll();

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <?php if ($isSettlementMode): ?>
            <div class="alert alert-warning border-0 shadow-sm p-3 mb-3 rounded-3">
                <h5 class="fw-bold mb-1 text-dark fs-6"><i class="fas fa-exclamation-circle text-warning me-2"></i>ম্যানেজার মেয়াদ সমাপ্ত - বকেয়া & রিফান্ড সেটেলমেন্ট মোড</h5>
                <p class="mb-0 small">আপনার ম্যানেজারের মেয়াদ শেষ হয়েছে। তবে মেসে বকেয়া টাকা আদায় বা রিফান্ড বাকি থাকায় আপনি শুধুমাত্র সেটেলমেন্ট করার সুবিধা পাচ্ছেন।</p>
            </div>
        <?php elseif ($isCurrentMonthLocked): ?>
            <div class="alert alert-warning border-0 shadow-sm p-3 mb-3 rounded-3">
                <h5 class="fw-bold mb-1 text-dark fs-6"><i class="fas fa-lock text-warning me-2"></i>চলতি মাসের হিসাব লক করা আছে (Month Locked)</h5>
                <p class="mb-0 small">চলতি মাসের হিসাব লক করা থাকায় রানিং জমা বন্ধ রয়েছে। এখন শুধুমাত্র সদস্যদের ফাইনাল বকেয়া আদায় অথবা টাকা ফেরত সেটেলমেন্ট গ্রহণ করা যাবে।</p>
            </div>
        <?php endif; ?>

        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-hand-holding-usd text-primary me-2"></i>মেম্বার জমা & বকেয়া/রিফান্ড পরিশোধ</h3>
                <p class="text-muted small mb-0">মেসের সদস্যদের জমার টাকা এবং বকেয়া পরিশোধ বা রিফান্ডের হিসাব</p>
            </div>
            <div class="d-flex gap-2">
                <?php if ($showRegularDepositBtn): ?>
                    <button class="btn btn-success btn-sm shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addDepositModal">
                        <i class="fas fa-plus-circle me-1"></i> নতুন জমা এন্ট্রি
                    </button>
                <?php endif; ?>

                <?php if ($showSettlementBtn): ?>
                    <button class="btn btn-warning text-dark btn-sm shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addSettlementModal">
                        <i class="fas fa-exchange-alt me-1"></i> বকেয়া পরিশোধ / রিফান্ড এন্ট্রি
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show mb-3 py-2"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-3 py-2"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- Tabs -->
        <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold btn-sm <?php echo ($isSettlementMode || $isCurrentMonthLocked) ? '' : 'active'; ?>" id="pills-deposits-tab" data-bs-toggle="pill" data-bs-target="#pills-deposits" type="button"><i class="fas fa-wallet me-1"></i> নিয়মিত জমা তালিকা (Deposits)</button>
            </li>
            <li class="nav-item ms-2" role="presentation">
                <button class="nav-link fw-bold btn-sm <?php echo ($isSettlementMode || $isCurrentMonthLocked) ? 'active' : ''; ?>" id="pills-settlements-tab" data-bs-toggle="pill" data-bs-target="#pills-settlements" type="button"><i class="fas fa-check-double me-1"></i> বকেয়া আদায় & রিফান্ড হিস্ট্রি</button>
            </li>
        </ul>

        <div class="tab-content" id="pills-tabContent">
            <!-- Deposits Tab -->
            <div class="tab-pane fade <?php echo ($isSettlementMode || $isCurrentMonthLocked) ? '' : 'show active'; ?>" id="pills-deposits" role="tabpanel">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>তারিখ</th>
                                    <th>সদস্য/ব্যবহারকারীর নাম</th>
                                    <th>হিসাবের মাস</th>
                                    <th>পেমেন্ট মেথড</th>
                                    <th>ট্রানজেকশন আইডি</th>
                                    <th>টাকার পরিমাণ</th>
                                    <th>গ্রহণ করেছেন (ম্যানেজার)</th>
                                    <th>স্ট্যাটাস</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($deposits)): ?>
                                    <tr><td colspan="9" class="text-center py-4 text-muted">কোনো জমা টাকা রেকর্ড পাওয়া যায়নি।</td></tr>
                                <?php else: ?>
                                    <?php foreach ($deposits as $idx => $d): ?>
                                        <tr>
                                            <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                            <td><?php echo FormatHelper::formatDate($d['deposit_date']); ?></td>
                                            <td class="fw-bold"><?php echo Security::sanitize($d['member_name']); ?></td>
                                            <td><span class="badge bg-secondary"><?php echo $d['accounting_month']; ?></span></td>
                                            <td><span class="badge bg-info text-dark"><?php echo strtoupper($d['payment_method']); ?></span></td>
                                            <td><code><?php echo Security::sanitize($d['transaction_id'] ?: '-'); ?></code></td>
                                            <td class="fw-bold text-success"><?php echo FormatHelper::formatTaka($d['amount']); ?></td>
                                            <td><small class="text-muted"><?php echo Security::sanitize($d['receiver_name'] ?: 'System'); ?></small></td>
                                            <td><?php echo FormatHelper::statusBadge($d['status']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Settlements Tab -->
            <div class="tab-pane fade <?php echo ($isSettlementMode || $isCurrentMonthLocked) ? 'show active' : ''; ?>" id="pills-settlements" role="tabpanel">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>তারিখ</th>
                                    <th>সদস্যের নাম</th>
                                    <th>লেনদেনের ধরন</th>
                                    <th>হিসাবের মাস</th>
                                    <th>টাকার পরিমাণ</th>
                                    <th>মেথড</th>
                                    <th>নোট / বিবরণ</th>
                                    <th>দায়িত্বপ্রাপ্ত</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($settlements)): ?>
                                    <tr><td colspan="9" class="text-center py-4 text-muted">কোনো বকেয়া পরিশোধ বা রিফান্ডের হিস্ট্রি নেই।</td></tr>
                                <?php else: ?>
                                    <?php foreach ($settlements as $idx => $s): ?>
                                        <tr>
                                            <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                            <td><?php echo FormatHelper::formatDate($s['settlement_date']); ?></td>
                                            <td class="fw-bold"><?php echo Security::sanitize($s['member_name']); ?></td>
                                            <td>
                                                <?php if ($s['type'] === 'due_paid'): ?>
                                                    <span class="badge bg-success"><i class="fas fa-arrow-down me-1"></i> বকেয়া পরিশোধ (Due Collection)</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark"><i class="fas fa-arrow-up me-1"></i> রিফান্ড প্রদান (Refund Paid)</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="badge bg-secondary"><?php echo $s['accounting_month']; ?></span></td>
                                            <td class="fw-bold <?php echo $s['type'] === 'due_paid' ? 'text-success' : 'text-danger'; ?>">
                                                <?php echo FormatHelper::formatTaka($s['amount']); ?>
                                            </td>
                                            <td><span class="badge bg-info text-dark"><?php echo strtoupper($s['payment_method']); ?></span></td>
                                            <td><small class="text-muted"><?php echo Security::sanitize($s['note']); ?></small></td>
                                            <td><small class="text-muted"><?php echo Security::sanitize($s['handler_name'] ?: 'System'); ?></small></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modals -->

<?php if ($showRegularDepositBtn): ?>
    <!-- Add Deposit Modal -->
    <div class="modal fade" id="addDepositModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="deposits.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="form_type" value="deposit">

                    <div class="modal-header bg-primary text-white py-3">
                        <h5 class="modal-title fw-bold fs-6"><i class="fas fa-plus-circle me-1"></i>মেসের জমার টাকা গ্রহণ</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-3">
                        <div class="mb-2">
                            <label class="form-label fw-bold small mb-1">যার কাছ থেকে টাকা গ্রহণ করা হলো <span class="text-danger">*</span></label>
                            <select name="user_id" class="form-select form-select-sm" required>
                                <option value="">-- সদস্য নির্বাচন করুন --</option>
                                <?php foreach ($members as $m): ?>
                                    <option value="<?php echo $m['id']; ?>"><?php echo Security::sanitize($m['full_name']); ?> (<?php echo Security::sanitize($m['role_name']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="form-label fw-bold small mb-1">টাকার পরিমাণ (৳) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="amount" class="form-control form-control-sm" required placeholder="0.00">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label fw-bold small mb-1">জমার তারিখ <span class="text-danger">*</span></label>
                                <input type="date" name="deposit_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="form-label fw-bold small mb-1">হিসাবের মাস <span class="text-danger">*</span></label>
                                <input type="month" name="accounting_month" class="form-control form-control-sm" value="<?php echo date('Y-m'); ?>" required>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label fw-bold small mb-1">পেমেন্ট মেথড</label>
                                <select name="payment_method" class="form-select form-select-sm">
                                    <option value="cash">ক্যাশ (Cash)</option>
                                    <option value="bkash">বিকাশ (bKash)</option>
                                    <option value="nagad">নগদ (Nagad)</option>
                                    <option value="bank">ব্যাংক (Bank)</option>
                                    <option value="other">অন্যান্য</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold small mb-1">ট্রানজেকশন আইডি (যদি অনলাইন হয়)</label>
                            <input type="text" name="transaction_id" class="form-control form-control-sm" placeholder="TrxID">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small mb-1">নোট / বিবরণ</label>
                            <textarea name="note" class="form-control form-control-sm" rows="2" placeholder="জমা সংক্রান্ত নোট"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                        <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check me-1"></i> জমা সেভ করুন</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($showSettlementBtn): ?>
    <!-- Add Settlement Modal -->
    <div class="modal fade" id="addSettlementModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="deposits.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="form_type" value="settlement">

                    <div class="modal-header bg-warning text-dark py-3">
                        <h5 class="modal-title fw-bold fs-6"><i class="fas fa-exchange-alt me-1"></i>বকেয়া আদায় / টাকা ফেরত সেটেলমেন্ট</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-3">
                        <div class="mb-2">
                            <label class="form-label fw-bold small mb-1">সেটেলমেন্টের ধরন <span class="text-danger">*</span></label>
                            <select name="settlement_type" class="form-select form-select-sm" required>
                                <option value="due_paid">মেম্বার বকেয়া টাকা পরিশোধ করেছে (Due Paid -> Member to Mess)</option>
                                <option value="refund_paid">মেস থেকে মেম্বারকে টাকা ফেরত দেওয়া হয়েছে (Refund Paid -> Mess to Member)</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold small mb-1">সদস্য/ব্যবহারকারী নির্বাচন করুন <span class="text-danger">*</span></label>
                            <select name="user_id" class="form-select form-select-sm" required>
                                <option value="">-- সদস্য নির্বাচন করুন --</option>
                                <?php foreach ($members as $m): ?>
                                    <option value="<?php echo $m['id']; ?>"><?php echo Security::sanitize($m['full_name']); ?> (<?php echo Security::sanitize($m['role_name']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="form-label fw-bold small mb-1">টাকার পরিমাণ (৳) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="amount" class="form-control form-control-sm" required placeholder="0.00">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label fw-bold small mb-1">তারিখ <span class="text-danger">*</span></label>
                                <input type="date" name="settlement_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="form-label fw-bold small mb-1">হিসাবের মাস <span class="text-danger">*</span></label>
                                <input type="month" name="accounting_month" class="form-control form-control-sm" value="<?php echo date('Y-m'); ?>" required>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label fw-bold small mb-1">পেমেন্ট মেথড</label>
                                <select name="payment_method" class="form-select form-select-sm">
                                    <option value="cash">ক্যাশ (Cash)</option>
                                    <option value="bkash">বিকাশ (bKash)</option>
                                    <option value="nagad">নগদ (Nagad)</option>
                                    <option value="bank">ব্যাংক (Bank)</option>
                                    <option value="other">অন্যান্য</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small mb-1">নোট / বিবরণ</label>
                            <textarea name="note" class="form-control form-control-sm" rows="2" placeholder="সেটেলমেন্ট নোট"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                        <button type="submit" class="btn btn-warning btn-sm fw-bold"><i class="fas fa-save me-1"></i> রেকর্ড সেভ করুন</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
