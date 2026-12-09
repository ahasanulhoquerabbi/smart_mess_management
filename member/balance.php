<?php
/**
 * Member Monthly Balance Statement
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;

AuthHelper::requireRole(ROLE_MEMBER);

$pageTitle = "আমার ব্যালেন্স স্টেটমেন্ট";
$db = Database::getInstance();
$userId = AuthHelper::getUserId();
$houseId = AuthHelper::getHouseId();

$stmtBals = $db->prepare("SELECT * FROM member_monthly_balances WHERE house_id = :hid AND user_id = :uid ORDER BY accounting_month DESC");
$stmtBals->execute([':hid' => $houseId, ':uid' => $userId]);
$history = $stmtBals->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-balance-scale text-primary me-2"></i>মাস ভিত্তিক ব্যালেন্স স্টেটমেন্ট</h3>
                <p class="text-muted small mb-0">প্রতি মাসের আপনার মোট মিল, জমা, খরচ ও ফাইনাল জেরের তালিকা</p>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>মাস</th>
                            <th>মোট মিল</th>
                            <th>মিল খরচ</th>
                            <th>বিশেষ খরচ</th>
                            <th>মোট খরচ</th>
                            <th>মোট জমা</th>
                            <th>পূর্বের জের</th>
                            <th>ফাইনাল ব্যালেন্স</th>
                            <th>অবস্থা</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">কোনো ইতিহাস পাওয়া যায়নি।</td></tr>
                        <?php else: ?>
                            <?php foreach ($history as $h): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo $h['accounting_month']; ?></td>
                                    <td><?php echo FormatHelper::bnNum($h['total_meals']); ?></td>
                                    <td><?php echo FormatHelper::formatTaka($h['meal_cost']); ?></td>
                                    <td><?php echo FormatHelper::formatTaka($h['extra_expense_cost']); ?></td>
                                    <td class="fw-bold text-danger"><?php echo FormatHelper::formatTaka($h['total_cost']); ?></td>
                                    <td class="fw-bold text-success"><?php echo FormatHelper::formatTaka($h['total_deposit']); ?></td>
                                    <td><?php echo FormatHelper::formatTaka($h['previous_balance']); ?></td>
                                    <td class="fw-bold <?php echo $h['final_balance'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo FormatHelper::formatTaka($h['final_balance']); ?>
                                    </td>
                                    <td>
                                        <?php if ($h['final_balance'] >= 0): ?>
                                            <span class="badge bg-success">পাওনা</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">বকেয়া</span>
                                        <?php endif; ?>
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
