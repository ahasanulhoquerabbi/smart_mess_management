<?php
/**
 * Super Admin - House Subscription & Monthly Billing Management with New Mess Registration Modal
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::requireRole(ROLE_SUPER_ADMIN);

$pageTitle = "সাবস্ক্রিপশন & মাসিক বিলিং";
$db = Database::getInstance();
$message = '';
$error = '';

$statusFilter = $_GET['status'] ?? '';
$searchQuery = trim($_GET['search'] ?? '');

// Handle Actions (Register Mess, Collect Bill, Update Fee, Toggle Status)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $action = $_POST['action'];

        if ($action === 'register_house_subscription') {
            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $monthlyFee = (float)($_POST['monthly_fee'] ?? 300);
            $address = trim($_POST['address'] ?? '');
            $openingCash = (float)($_POST['opening_cash_balance'] ?? 0);
            $durationMonths = (int)($_POST['duration_months'] ?? 1);
            $description = trim($_POST['description'] ?? '');

            if (empty($name) || empty($phone)) {
                $error = 'মেসের নাম এবং ফোন নম্বর প্রদান করুন।';
            } else {
                $expiryDate = null;
                if ($durationMonths > 0) {
                    $expiryDate = date('Y-m-d', strtotime("+{$durationMonths} months"));
                }

                $stmtIns = $db->prepare("INSERT INTO houses (name, address, phone, description, opening_cash_balance, monthly_fee, subscription_status, subscription_expiry, status, created_by, created_at)
                                        VALUES (:n, :a, :p, :d, :oc, :mf, 'active', :exp, 'active', :cb, NOW())");
                $stmtIns->execute([
                    ':n' => $name,
                    ':a' => $address,
                    ':p' => $phone,
                    ':d' => $description,
                    ':oc' => $openingCash,
                    ':mf' => $monthlyFee,
                    ':exp' => $expiryDate,
                    ':cb' => AuthHelper::getUserId()
                ]);
                $newHouseId = $db->lastInsertId();

                ActivityLogger::log('house_register_subscription', 'houses', null, ['house_id' => $newHouseId, 'name' => $name, 'expiry' => $expiryDate]);
                $message = 'নতুন মেস <strong>' . Security::sanitize($name) . '</strong> সফলভাবে রেজিস্টার করা হয়েছে এবং সাবস্ক্রিপশন চালু হয়েছে।';
            }
        } elseif ($action === 'collect_bill') {
            $houseId = (int)($_POST['house_id'] ?? 0);
            $amount = (float)($_POST['amount'] ?? 0);
            $billingMonth = $_POST['billing_month'] ?? date('Y-m');
            $paymentDate = $_POST['payment_date'] ?? date('Y-m-d');
            $durationMonths = (int)($_POST['duration_months'] ?? 1);
            $method = $_POST['payment_method'] ?? 'cash';
            $trxId = trim($_POST['transaction_id'] ?? '');
            $notes = trim($_POST['notes'] ?? '');

            if ($houseId <= 0 || $amount <= 0) {
                $error = 'হাউস এবং সাবস্ক্রিপশন ফি এর সঠিক পরিমাণ প্রদান করুন।';
            } else {
                $stmtCur = $db->prepare("SELECT subscription_expiry FROM houses WHERE id = :hid");
                $stmtCur->execute([':hid' => $houseId]);
                $currentExpiry = $stmtCur->fetchColumn();

                $baseDate = ($currentExpiry && $currentExpiry > date('Y-m-d')) ? $currentExpiry : $paymentDate;
                $newExpiryDate = date('Y-m-d', strtotime("+{$durationMonths} months", strtotime($baseDate)));

                $stmtPay = $db->prepare("INSERT INTO house_subscription_payments (house_id, amount, billing_month, payment_date, duration_months, new_expiry_date, payment_method, transaction_id, notes, recorded_by, created_at)
                                         VALUES (:hid, :amt, :mth, :pdate, :dur, :nedate, :method, :trx, :notes, :rec, NOW())");
                $stmtPay->execute([
                    ':hid' => $houseId,
                    ':amt' => $amount,
                    ':mth' => $billingMonth,
                    ':pdate' => $paymentDate,
                    ':dur' => $durationMonths,
                    ':nedate' => $newExpiryDate,
                    ':method' => $method,
                    ':trx' => $trxId,
                    ':notes' => $notes,
                    ':rec' => AuthHelper::getUserId()
                ]);

                $stmtUp = $db->prepare("UPDATE houses SET subscription_status = 'active', subscription_expiry = :nex, status = 'active' WHERE id = :hid");
                $stmtUp->execute([':nex' => $newExpiryDate, ':hid' => $houseId]);

                ActivityLogger::log('subscription_collect', 'houses', null, ['house_id' => $houseId, 'amount' => $amount, 'new_expiry' => $newExpiryDate]);
                $message = 'হাউসের সাবস্ক্রিপশন বিল সফলভাবে জমা নেওয়া হয়েছে এবং মেয়াদ ' . FormatHelper::formatDate($newExpiryDate) . ' পর্যন্ত বৃদ্ধি করা হয়েছে।';
            }
        } elseif ($action === 'toggle_status') {
            $houseId = (int)($_POST['house_id'] ?? 0);
            $newStatus = $_POST['new_status'] ?? 'active';

            $stmtStatus = $db->prepare("UPDATE houses SET subscription_status = :s, status = :hs WHERE id = :hid");
            $stmtStatus->execute([':s' => $newStatus, ':hs' => ($newStatus === 'active' ? 'active' : 'suspended'), ':hid' => $houseId]);

            ActivityLogger::log('subscription_status_change', 'houses', null, ['house_id' => $houseId, 'status' => $newStatus]);
            $message = 'হাউসের সাবস্ক্রিপশন স্ট্যাটাস পরিবর্তন করা হয়েছে।';
        } elseif ($action === 'update_monthly_fee') {
            $houseId = (int)($_POST['house_id'] ?? 0);
            $monthlyFee = (float)($_POST['monthly_fee'] ?? 0);

            $stmtFee = $db->prepare("UPDATE houses SET monthly_fee = :fee WHERE id = :hid");
            $stmtFee->execute([':fee' => $monthlyFee, ':hid' => $houseId]);

            $message = 'হাউসের নির্ধারিত মাসিক সাবস্ক্রিপশন ফি আপডেট করা হয়েছে।';
        }
    }
}

// Calculate Revenue & Subscription Metrics
$totalRevenue = (float)($db->query("SELECT SUM(amount) FROM house_subscription_payments")->fetchColumn() ?: 0);
$activeSubCount = (int)($db->query("SELECT COUNT(*) FROM houses WHERE subscription_status = 'active' AND (subscription_expiry IS NULL OR subscription_expiry >= CURDATE())")->fetchColumn() ?: 0);
$expiredSubCount = (int)($db->query("SELECT COUNT(*) FROM houses WHERE subscription_status = 'suspended' OR (subscription_expiry IS NOT NULL AND subscription_expiry < CURDATE())")->fetchColumn() ?: 0);
$currentMonthStr = date('Y-m');
$thisMonthRevenue = (float)($db->query("SELECT SUM(amount) FROM house_subscription_payments WHERE billing_month = '$currentMonthStr'")->fetchColumn() ?: 0);

// Build Query with Filters
$query = "SELECT h.*,
    (SELECT SUM(amount) FROM house_subscription_payments WHERE house_id = h.id) as total_paid_revenue,
    (SELECT COUNT(*) FROM users WHERE house_id = h.id) as total_users
    FROM houses h WHERE 1=1";

$params = [];
if (!empty($searchQuery)) {
    $query .= " AND (h.name LIKE :sq OR h.phone LIKE :sq OR h.contact_person LIKE :sq)";
    $params[':sq'] = "%$searchQuery%";
}

if ($statusFilter === 'active') {
    $query .= " AND h.subscription_status = 'active' AND (h.subscription_expiry IS NULL OR h.subscription_expiry >= CURDATE())";
} elseif ($statusFilter === 'expired') {
    $query .= " AND (h.subscription_status = 'suspended' OR (h.subscription_expiry IS NOT NULL AND h.subscription_expiry < CURDATE()))";
}

$query .= " ORDER BY h.id DESC";
$stmtHouses = $db->prepare($query);
$stmtHouses->execute($params);
$houses = $stmtHouses->fetchAll();

// Fetch Subscription Payments History
$stmtPayments = $db->query("SELECT p.*, h.name as house_name, u.full_name as recorder_name
                            FROM house_subscription_payments p
                            JOIN houses h ON p.house_id = h.id
                            LEFT JOIN users u ON p.recorded_by = u.id
                            ORDER BY p.id DESC LIMIT 50");
$payments = $stmtPayments->fetchAll();

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <!-- Page Title & Header -->
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-crown text-warning me-2"></i>সাবস্ক্রিপশন & মাসিক বিলিং ড্যাশবোর্ড</h3>
                <p class="text-muted small mb-0">সকল মেস/হাউসের সচল সাবস্ক্রিপশন, বিলিং হিস্ট্রি ও মাসিক আয় সম্বলিত কমার্শিয়াল প্যানেল</p>
            </div>
            <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addHouseSubscriptionModal">
                <i class="fas fa-plus-circle me-1"></i> নতুন মেস রেজিস্টার করুন
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show mb-3 py-2"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-3 py-2"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- 4 Rich Subscription Metric Cards -->
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-primary-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">মোট সাবস্ক্রিপশন আয়</small>
                            <h3 class="fw-bold mb-0 text-primary"><?php echo FormatHelper::formatTaka($totalRevenue); ?></h3>
                            <small class="text-muted">সর্বমোট সংগৃহীত বিল</small>
                        </div>
                        <div class="stat-icon bg-primary text-white rounded-circle p-2">
                            <i class="fas fa-hand-holding-usd fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-success-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">সক্রিয় সাবস্ক্রিপশন</small>
                            <h3 class="fw-bold mb-0 text-success"><?php echo FormatHelper::bnNum($activeSubCount); ?> টি</h3>
                            <small class="text-success"><i class="fas fa-check-circle"></i> রানিং পেয়িং মেস</small>
                        </div>
                        <div class="stat-icon bg-success text-white rounded-circle p-2">
                            <i class="fas fa-building-circle-check fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-danger-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">মেয়াদউত্তীর্ণ / বকেয়া মেস</small>
                            <h3 class="fw-bold mb-0 text-danger"><?php echo FormatHelper::bnNum($expiredSubCount); ?> টি</h3>
                            <small class="text-danger"><i class="fas fa-exclamation-circle"></i> বিল পরিশোধ বাকি</small>
                        </div>
                        <div class="stat-icon bg-danger text-white rounded-circle p-2">
                            <i class="fas fa-clock fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-warning-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">চলতি মাসের বিল আদায়</small>
                            <h3 class="fw-bold mb-0 text-warning"><?php echo FormatHelper::formatTaka($thisMonthRevenue); ?></h3>
                            <small class="text-muted">মাস: <?php echo date('F Y'); ?></small>
                        </div>
                        <div class="stat-icon bg-warning text-dark rounded-circle p-2">
                            <i class="fas fa-calendar-check fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Search Control Bar -->
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-3">
                <form action="subscriptions.php" method="GET" class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" name="search" class="form-control border-start-0" value="<?php echo Security::sanitize($searchQuery); ?>" placeholder="মেসের নাম বা ফোন নম্বর দিয়ে অনুসন্ধান করুন...">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- সকল ফিল্টার (All Subscriptions) --</option>
                            <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>সক্রিয় সাবস্ক্রিপশন (Active Only)</option>
                            <option value="expired" <?php echo $statusFilter === 'expired' ? 'selected' : ''; ?>>মেয়াদউত্তীর্ণ ও বকেয়া মেস (Expired/Suspended)</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="fas fa-filter me-1"></i> ফিল্টার</button>
                        <?php if (!empty($searchQuery) || !empty($statusFilter)): ?>
                            <a href="subscriptions.php" class="btn btn-outline-secondary btn-sm">রিসেট</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- House Subscriptions Table -->
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-header bg-white py-2 d-flex align-items-center justify-content-between">
                <h5 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-building me-1"></i>মেস/হাউস সাবস্ক্রিপশন ও বিলিং তালিকা</h5>
                <span class="badge bg-primary">মোট মেস: <?php echo FormatHelper::bnNum(count($houses)); ?> টি</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>মেসের নাম</th>
                            <th>কন্টাক্ট বিবরণ</th>
                            <th>ইউজার সংখ্যা</th>
                            <th>মাসিক সাবস্ক্রিপশন ফি</th>
                            <th>মেয়াদ শেষের তারিখ</th>
                            <th>সাবস্ক্রিপশন স্ট্যাটাস</th>
                            <th>মোট আয়</th>
                            <th class="text-center">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($houses)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">কোনো মেস পাওয়া যায়নি। নতুন মেস রেজিস্টার করতে ওপরের বাটনে চাপ দিন।</td></tr>
                        <?php else: ?>
                            <?php foreach ($houses as $idx => $h): ?>
                                <?php
                                    $isExpired = (!empty($h['subscription_expiry']) && $h['subscription_expiry'] < date('Y-m-d'));
                                ?>
                                <tr class="<?php echo ($isExpired || $h['subscription_status'] === 'suspended') ? 'table-danger' : ''; ?>">
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($h['name']); ?></td>
                                    <td>
                                        <div><?php echo Security::sanitize($h['contact_person'] ?: 'অনির্ধারিত'); ?></div>
                                        <small class="text-muted"><?php echo FormatHelper::bnNum($h['phone'] ?: ''); ?></small>
                                    </td>
                                    <td><span class="badge bg-secondary"><?php echo FormatHelper::bnNum($h['total_users']); ?> জন</span></td>
                                    <td class="fw-bold text-primary"><?php echo FormatHelper::formatTaka($h['monthly_fee']); ?>/মাস</td>
                                    <td class="fw-bold">
                                        <?php
                                            if (empty($h['subscription_expiry'])) echo '<span class="text-success">আনলিমিটেড</span>';
                                            else echo FormatHelper::formatDate($h['subscription_expiry']);
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($h['subscription_status'] === 'suspended'): ?>
                                            <span class="badge bg-dark"><i class="fas fa-ban me-1"></i> সাসপেন্ডড</span>
                                        <?php elseif ($isExpired): ?>
                                            <span class="badge bg-danger"><i class="fas fa-clock me-1"></i> মেয়াদ শেষ (Expired)</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> রানিং (Active)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-bold text-success"><?php echo FormatHelper::formatTaka($h['total_paid_revenue'] ?: 0); ?></td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <button class="btn btn-sm btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#collectBillModal<?php echo $h['id']; ?>">
                                                <i class="fas fa-hand-holding-usd me-1"></i> বিল গ্রহণ
                                            </button>
                                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editFeeModal<?php echo $h['id']; ?>">
                                                <i class="fas fa-edit"></i> ফি সেট
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Collect Bill Modal -->
                                <div class="modal fade" id="collectBillModal<?php echo $h['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="subscriptions.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action" value="collect_bill">
                                                <input type="hidden" name="house_id" value="<?php echo $h['id']; ?>">

                                                <div class="modal-header bg-success text-white py-3">
                                                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-hand-holding-usd me-1"></i>মেস সাবস্ক্রিপশন বিল গ্রহণ</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-3">
                                                    <p class="mb-2"><strong>মেসের নাম:</strong> <?php echo Security::sanitize($h['name']); ?></p>

                                                    <div class="row">
                                                        <div class="col-md-6 mb-2">
                                                            <label class="form-label fw-bold small mb-1">বিলিং মাস <span class="text-danger">*</span></label>
                                                            <input type="month" name="billing_month" class="form-control form-control-sm" value="<?php echo date('Y-m'); ?>" required>
                                                        </div>
                                                        <div class="col-md-6 mb-2">
                                                            <label class="form-label fw-bold small mb-1">টাকার পরিমাণ (৳) <span class="text-danger">*</span></label>
                                                            <input type="number" step="0.01" name="amount" class="form-control form-control-sm" value="<?php echo $h['monthly_fee'] > 0 ? $h['monthly_fee'] : 300; ?>" required>
                                                        </div>
                                                    </div>

                                                    <div class="row">
                                                        <div class="col-md-6 mb-2">
                                                            <label class="form-label fw-bold small mb-1">মেয়াদ বৃদ্ধির মাস <span class="text-danger">*</span></label>
                                                            <select name="duration_months" class="form-select form-select-sm" required>
                                                                <option value="1">১ মাস (+1 Month)</option>
                                                                <option value="3">৩ মাস (+3 Months)</option>
                                                                <option value="6">৬ মাস (+6 Months)</option>
                                                                <option value="12">১ বছর (+1 Year)</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-6 mb-2">
                                                            <label class="form-label fw-bold small mb-1">বিল প্রদানের তারিখ <span class="text-danger">*</span></label>
                                                            <input type="date" name="payment_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required>
                                                        </div>
                                                    </div>

                                                    <div class="row">
                                                        <div class="col-md-6 mb-2">
                                                            <label class="form-label fw-bold small mb-1">পেমেন্ট মেথড</label>
                                                            <select name="payment_method" class="form-select form-select-sm">
                                                                <option value="bkash">বিকাশ (bKash)</option>
                                                                <option value="nagad">নগদ (Nagad)</option>
                                                                <option value="cash">ক্যাশ (Cash)</option>
                                                                <option value="bank">ব্যাংক (Bank)</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-6 mb-2">
                                                            <label class="form-label fw-bold small mb-1">ট্রানজেকশন আইডি</label>
                                                            <input type="text" name="transaction_id" class="form-control form-control-sm" placeholder="TrxID">
                                                        </div>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold small mb-1">নোট (Optional)</label>
                                                        <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="পেমেন্ট সম্পর্কিত বিবরণ..."></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer py-2">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                                                    <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check me-1"></i> বিল সেভ ও মেয়াদ বৃদ্ধি করুন</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Edit Fee Modal -->
                                <div class="modal fade" id="editFeeModal<?php echo $h['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="subscriptions.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action" value="update_monthly_fee">
                                                <input type="hidden" name="house_id" value="<?php echo $h['id']; ?>">

                                                <div class="modal-header bg-primary text-white py-3">
                                                    <h5 class="modal-title fw-bold fs-6">মাসিক সাবস্ক্রিপশন ফি সেট</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-3">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold small mb-1">মাসিক সাবস্ক্রিপশন ফি (৳) <span class="text-danger">*</span></label>
                                                        <input type="number" step="0.01" name="monthly_fee" class="form-control form-control-sm" value="<?php echo $h['monthly_fee']; ?>" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer py-2">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                                                    <button type="submit" class="btn btn-primary btn-sm">ফি আপডেট করুন</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payments History Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-2">
                <h5 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-history me-1"></i>বিলিং ও পেমেন্ট হিস্ট্রি (সর্বশেষ ৫০ টি)</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>বিলিং মাস</th>
                            <th>মেসের নাম</th>
                            <th>পরিশোধের তারিখ</th>
                            <th>মেয়াদ বৃদ্ধি</th>
                            <th>নতুন মেয়াদ শেষের তারিখ</th>
                            <th>টাকার পরিমাণ</th>
                            <th>পেমেন্ট মেথড</th>
                            <th>ট্রানজেকশন আইডি</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">কোনো সাবস্ক্রিপশন বিলিং হিস্ট্রি নেই।</td></tr>
                        <?php else: ?>
                            <?php foreach ($payments as $idx => $p): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo $p['billing_month']; ?></span></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($p['house_name']); ?></td>
                                    <td><?php echo FormatHelper::formatDate($p['payment_date']); ?></td>
                                    <td><?php echo FormatHelper::bnNum($p['duration_months']); ?> মাস</td>
                                    <td class="fw-bold text-success"><?php echo FormatHelper::formatDate($p['new_expiry_date']); ?></td>
                                    <td class="fw-bold text-primary"><?php echo FormatHelper::formatTaka($p['amount']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo strtoupper($p['payment_method']); ?></span></td>
                                    <td><code><?php echo Security::sanitize($p['transaction_id'] ?: '-'); ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Register New Mess & Subscription Modal -->
<div class="modal fade" id="addHouseSubscriptionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="subscriptions.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="register_house_subscription">

                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-plus-circle me-1"></i>নতুন মেস রেজিস্টার ও সাবস্ক্রিপশন চালু করুন</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">মেসের নাম (House Name) <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" required placeholder="e.g. সোনার বাংলা মেস">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ফোন নম্বর <span class="text-danger">*</span></label>
                        <input type="text" name="phone" class="form-control form-control-sm" required placeholder="01700000000">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">মাসিক সাবস্ক্রিপশন ফি (৳) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="monthly_fee" class="form-control form-control-sm" value="300.00" required>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold small mb-1">প্রাথমিক সাবস্ক্রিপশন মেয়াদ</label>
                            <select name="duration_months" class="form-select form-select-sm">
                                <option value="1">১ মাস (+1 Month)</option>
                                <option value="3">৩ মাস (+3 Months)</option>
                                <option value="6">৬ মাস (+6 Months)</option>
                                <option value="12">১ বছর (+1 Year)</option>
                                <option value="0">আনলিমিটেড / পরীক্ষা (Permanent)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ঠিকানা (Address)</label>
                        <textarea name="address" class="form-control form-control-sm" rows="2" placeholder="মেসের স্থান/ঠিকানা..."></textarea>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ওপেনিং ক্যাশ ব্যালেন্স (৳)</label>
                        <input type="number" step="0.01" name="opening_cash_balance" class="form-control form-control-sm" value="0.00">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">বিবরণ / নোট</label>
                        <textarea name="description" class="form-control form-control-sm" rows="2" placeholder="মেসের চুক্তি বা সাবস্ক্রিপশন সম্পর্কিত তথ্য..."></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-check me-1"></i> মেস রেজিস্টার ও সাবস্ক্রিপশন সেভ করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
