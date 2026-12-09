<?php
/**
 * Member Extra Expenses & Bazar View
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;

AuthHelper::requireRole(ROLE_MEMBER);

$pageTitle = "আমার বিশেষ খরচ ও বাজার";
$db = Database::getInstance();
$userId = AuthHelper::getUserId();
$houseId = AuthHelper::getHouseId();

// Fetch Extra Expenses assigned to this member
$stmtExtra = $db->prepare("SELECT eem.*, ee.title, ee.expense_date, ee.accounting_month, c.name as category_name
                           FROM extra_expense_members eem
                           JOIN extra_expenses ee ON eem.extra_expense_id = ee.id
                           JOIN expense_categories c ON ee.category_id = c.id
                           WHERE ee.house_id = :hid AND eem.user_id = :uid AND ee.status = 'active'
                           ORDER BY ee.expense_date DESC");
$stmtExtra->execute([':hid' => $houseId, ':uid' => $userId]);
$myExtraExpenses = $stmtExtra->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-file-invoice-dollar text-primary me-2"></i>আমার ওপর বন্টনকৃত বিশেষ খরচ (Extra Expenses)</h3>
                <p class="text-muted small mb-0">ওয়াইফাই, বিদ্যুৎ বিল, গ্যাস বিল বা বাড়ি ভাড়া বাবদ আপনার অংশের খরচ</p>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>তারিখ</th>
                            <th>খরচের বিবরণ</th>
                            <th>ক্যাটাগরি</th>
                            <th>হিসাবের মাস</th>
                            <th>আমার অংশের টাকা (Assigned)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($myExtraExpenses)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">আপনার জন্য কোনো বিশেষ খরচের এন্ট্রি পাওয়া যায়নি।</td></tr>
                        <?php else: ?>
                            <?php foreach ($myExtraExpenses as $idx => $ex): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td><?php echo FormatHelper::formatDate($ex['expense_date']); ?></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($ex['title']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($ex['category_name']); ?></span></td>
                                    <td><span class="badge bg-secondary"><?php echo $ex['accounting_month']; ?></span></td>
                                    <td class="fw-bold text-danger"><?php echo FormatHelper::formatTaka($ex['assigned_amount']); ?></td>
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
