<?php
/**
 * Super Admin Dashboard
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;

AuthHelper::requireRole(ROLE_SUPER_ADMIN);

$pageTitle = "সুপার এডমিন ড্যাশবোর্ড";
$db = Database::getInstance();

// Stats Queries
$totalHouses = $db->query("SELECT COUNT(*) FROM houses")->fetchColumn();
$activeHouses = $db->query("SELECT COUNT(*) FROM houses WHERE status = 'active'")->fetchColumn();
$totalAdmins = $db->query("SELECT COUNT(*) FROM users WHERE role_id = " . ROLE_HOUSE_ADMIN)->fetchColumn();
$totalManagers = $db->query("SELECT COUNT(*) FROM users WHERE role_id = " . ROLE_MANAGER)->fetchColumn();
$totalMembers = $db->query("SELECT COUNT(*) FROM users WHERE role_id = " . ROLE_MEMBER)->fetchColumn();

// Total Meals, Deposits, Expenses across all houses
$totalMeals = $db->query("SELECT SUM(total_meal) FROM meal_entries")->fetchColumn() ?: 0;
$totalDeposits = $db->query("SELECT SUM(amount) FROM deposits WHERE status = 'active'")->fetchColumn() ?: 0;
$totalExpenses = $db->query("SELECT SUM(amount) FROM expenses WHERE status = 'active'")->fetchColumn() ?: 0;
$totalExtra = $db->query("SELECT SUM(total_amount) FROM extra_expenses WHERE status = 'active'")->fetchColumn() ?: 0;

// All Houses Summary Table
$stmtHouseList = $db->prepare("SELECT h.*, u.full_name as admin_name,
    (SELECT COUNT(*) FROM users WHERE house_id = h.id AND role_id = " . ROLE_MEMBER . ") as member_count
    FROM houses h
    LEFT JOIN house_admins ha ON h.id = ha.house_id
    LEFT JOIN users u ON ha.user_id = u.id
    ORDER BY h.id DESC");
$stmtHouseList->execute();
$houses = $stmtHouseList->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-crown text-warning me-2"></i>সুপার এডমিন ওভারভিউ</h3>
                <p class="text-muted small mb-0">সকল মেস ও সিস্টেমের সার্বিক পরিসংখ্যান</p>
            </div>
            <a href="houses.php" class="btn btn-primary"><i class="fas fa-plus-circle me-1"></i> নতুন হাউস যুক্ত করুন</a>
        </div>

        <!-- Stat Cards Grid -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">মোট মেস / হাউস</div>
                            <h4 class="fw-bold m-0"><?php echo FormatHelper::bnNum($totalHouses); ?> টি</h4>
                            <small class="text-success"><?php echo FormatHelper::bnNum($activeHouses); ?> টি সক্রিয়</small>
                        </div>
                        <div class="stat-icon bg-primary-soft"><i class="fas fa-building"></i></div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">হাউস এডমিন ও ম্যানেজার</div>
                            <h4 class="fw-bold m-0"><?php echo FormatHelper::bnNum($totalAdmins + $totalManagers); ?> জন</h4>
                            <small class="text-muted"><?php echo FormatHelper::bnNum($totalAdmins); ?> এডমিন, <?php echo FormatHelper::bnNum($totalManagers); ?> ম্যানেজার</small>
                        </div>
                        <div class="stat-icon bg-info-soft"><i class="fas fa-user-shield"></i></div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">মোট মেম্বার (সদস্য)</div>
                            <h4 class="fw-bold m-0"><?php echo FormatHelper::bnNum($totalMembers); ?> জন</h4>
                            <small class="text-success"><i class="fas fa-users"></i> মেস সদস্য</small>
                        </div>
                        <div class="stat-icon bg-success-soft"><i class="fas fa-users"></i></div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">মোট মিল সংখ্যা</div>
                            <h4 class="fw-bold m-0"><?php echo FormatHelper::bnNum($totalMeals); ?> টি</h4>
                            <small class="text-muted">সর্বমোট এন্ট্রি করা মিল</small>
                        </div>
                        <div class="stat-icon bg-warning-soft"><i class="fas fa-utensils"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Financial Summary Grid -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card p-3 border-start border-success border-4">
                    <div class="text-muted small">সর্বমোট জমার পরিমাণ</div>
                    <h3 class="fw-bold text-success mb-0"><?php echo FormatHelper::formatTaka($totalDeposits); ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card p-3 border-start border-danger border-4">
                    <div class="text-muted small">সর্বমোট বাজার ও খরচের পরিমাণ</div>
                    <h3 class="fw-bold text-danger mb-0"><?php echo FormatHelper::formatTaka($totalExpenses); ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card p-3 border-start border-warning border-4">
                    <div class="text-muted small">সর্বমোট বিশেষ খরচ (Extra)</div>
                    <h3 class="fw-bold text-warning mb-0"><?php echo FormatHelper::formatTaka($totalExtra); ?></h3>
                </div>
            </div>
        </div>

        <!-- Houses Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-list me-2"></i>সকল হাউস ও মেসের তালিকা</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>হাউসের নাম</th>
                            <th>ঠিকানা</th>
                            <th>ফোন</th>
                            <th>হাউস এডমিন</th>
                            <th>মোট মেম্বার</th>
                            <th>ওপেনিং ক্যাশ</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-center">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($houses)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">কোনো হাউস এখনো তৈরি করা হয়নি।</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($houses as $index => $h): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($index + 1); ?></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($h['name']); ?></td>
                                    <td><?php echo htmlspecialchars($h['address']); ?></td>
                                    <td><?php echo FormatHelper::bnNum($h['phone']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($h['admin_name'] ?: 'নির্ধারিত হয়নি'); ?></span></td>
                                    <td><span class="badge bg-secondary"><?php echo FormatHelper::bnNum($h['member_count']); ?> জন</span></td>
                                    <td><?php echo FormatHelper::formatTaka($h['opening_cash_balance']); ?></td>
                                    <td><?php echo FormatHelper::statusBadge($h['status']); ?></td>
                                    <td class="text-center">
                                        <a href="houses.php?edit=<?php echo $h['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i> এডিট</a>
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
