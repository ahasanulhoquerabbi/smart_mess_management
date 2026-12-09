<?php
/**
 * Member Personal Deposit History (View Only)
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;

AuthHelper::requireRole(ROLE_MEMBER);

$pageTitle = "আমার জমাকৃত টাকা";
$db = Database::getInstance();
$userId = AuthHelper::getUserId();
$houseId = AuthHelper::getHouseId();

// Fetch member's deposits
$stmt = $db->prepare("SELECT d.*, r.full_name as receiver_name
                      FROM deposits d
                      LEFT JOIN users r ON d.received_by = r.id
                      WHERE d.house_id = :hid AND d.user_id = :uid AND d.status = 'active'
                      ORDER BY d.deposit_date DESC, d.id DESC");
$stmt->execute([':hid' => $houseId, ':uid' => $userId]);
$myDeposits = $stmt->fetchAll();

$totalDeposited = 0.0;
foreach ($myDeposits as $d) {
    $totalDeposited += (float)$d['amount'];
}

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-hand-holding-usd text-primary me-2"></i>আমার জমাকৃত টাকার হিসাব</h3>
                <p class="text-muted small mb-0">মেসে আপনার দেওয়া সকল ডিপোজিট ও জমাকৃত টাকার স্টেটমেন্ট (রানিং ম্যানেজারকে টাকা জমা দিন)</p>
            </div>
            <div class="stat-card px-3 py-2 bg-success-soft">
                <small class="text-muted">সর্বমোট জমা:</small>
                <span class="fs-5 fw-bold text-success ms-2"><?php echo FormatHelper::formatTaka($totalDeposited); ?></span>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>তারিখ</th>
                            <th>হিসাবের মাস</th>
                            <th>পেমেন্ট মেথড</th>
                            <th>ট্রানজেকশন আইডি</th>
                            <th>টাকার পরিমাণ</th>
                            <th>টাকা গ্রহণকারী (ম্যানেজার)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($myDeposits)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">কোনো জমার রেকর্ড পাওয়া যায়নি। রানিং ম্যানেজারের কাছে ক্যাশ বা অনলাইনে টাকা জমা দিন।</td></tr>
                        <?php else: ?>
                            <?php foreach ($myDeposits as $idx => $d): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td><?php echo FormatHelper::formatDate($d['deposit_date']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo $d['accounting_month']; ?></span></td>
                                    <td><span class="badge bg-info text-dark"><?php echo strtoupper($d['payment_method']); ?></span></td>
                                    <td><code><?php echo htmlspecialchars($d['transaction_id'] ?: '-'); ?></code></td>
                                    <td class="fw-bold text-success"><?php echo FormatHelper::formatTaka($d['amount']); ?></td>
                                    <td><small class="text-muted"><?php echo htmlspecialchars($d['receiver_name'] ?: 'Manager'); ?></small></td>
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
