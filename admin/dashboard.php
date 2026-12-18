<?php
/**
 * Super Admin Dashboard View with Modal Popup Support
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::requireRole(ROLE_SUPER_ADMIN);

$pageTitle = "সুপার এডমিন ড্যাশবোর্ড";
$db = Database::getInstance();
$message = '';
$error = '';

// Handle Form Submission for Quick House Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_house') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $monthlyFee = (float)($_POST['monthly_fee'] ?? 300);
        $address = trim($_POST['address'] ?? '');
        $openingCash = (float)($_POST['opening_cash_balance'] ?? 0);
        $status = $_POST['status'] ?? 'active';

        if (empty($name) || empty($phone)) {
            $error = 'হাউসের নাম এবং ফোন নম্বর প্রদান করুন।';
        } else {
            $stmt = $db->prepare("INSERT INTO houses (name, address, phone, opening_cash_balance, monthly_fee, status, created_by, created_at)
                                  VALUES (:n, :a, :p, :oc, :mf, :s, :cb, NOW())");
            $stmt->execute([
                ':n' => $name, ':a' => $address, ':p' => $phone,
                ':oc' => $openingCash, ':mf' => $monthlyFee, ':s' => $status, ':cb' => AuthHelper::getUserId()
            ]);
            $newId = $db->lastInsertId();
            ActivityLogger::log('house_create', 'houses', null, ['id' => $newId, 'name' => $name]);
            $message = 'নতুন মেস/হাউস <strong>' . Security::sanitize($name) . '</strong> সফলভাবে যোগ করা হয়েছে।';
        }
    }
}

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

// All Houses Summary Table (MariaDB Compatible ANSI SQL)
$stmtHouseList = $db->prepare("SELECT h.id, h.name, h.address, h.phone, h.status, h.monthly_fee, h.subscription_status, h.subscription_expiry, h.created_at, u.full_name as admin_name,
    COUNT(m.id) as member_count
    FROM houses h
    LEFT JOIN house_admins ha ON h.id = ha.house_id
    LEFT JOIN users u ON ha.user_id = u.id
    LEFT JOIN users m ON (h.id = m.house_id AND m.role_id = " . ROLE_MEMBER . ")
    GROUP BY h.id, h.name, h.address, h.phone, h.status, h.monthly_fee, h.subscription_status, h.subscription_expiry, h.created_at, u.full_name
    ORDER BY h.id DESC");
$stmtHouseList->execute();
$houses = $stmtHouseList->fetchAll();

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <!-- Overview Banner -->
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-chart-pie text-primary me-2"></i>সিস্টেম ওভারভিউ ও পরিসংখ্যান</h3>
                <p class="text-muted small mb-0">সকল মেসের সামগ্রিক অ্যাক্টিভিটি ও ডাটা সামারি</p>
            </div>
            <button class="btn btn-primary shadow-sm btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addHouseDashboardModal">
                <i class="fas fa-plus-circle me-1"></i> নতুন মেস তৈরি করুন
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show mb-3 py-2"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-3 py-2"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- 4 Key Stat Cards -->
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-primary-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">মোট মেস (Houses)</small>
                            <h3 class="fw-bold mb-0 text-primary"><?php echo FormatHelper::bnNum($totalHouses); ?> টি</h3>
                            <small class="text-success"><i class="fas fa-check-circle"></i> <?php echo FormatHelper::bnNum($activeHouses); ?> টি সক্রিয়</small>
                        </div>
                        <div class="stat-icon bg-primary text-white rounded-circle p-2">
                            <i class="fas fa-building fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-info-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">হাউস এডমিন</small>
                            <h3 class="fw-bold mb-0 text-info"><?php echo FormatHelper::bnNum($totalAdmins); ?> জন</h3>
                            <small class="text-muted">দায়িত্বপ্রাপ্ত এডমিন</small>
                        </div>
                        <div class="stat-icon bg-info text-white rounded-circle p-2">
                            <i class="fas fa-user-shield fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-warning-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">মেস ম্যানেজার</small>
                            <h3 class="fw-bold mb-0 text-warning"><?php echo FormatHelper::bnNum($totalManagers); ?> জন</h3>
                            <small class="text-muted">চলতি ম্যানেজারসমূহ</small>
                        </div>
                        <div class="stat-icon bg-warning text-dark rounded-circle p-2">
                            <i class="fas fa-user-tie fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-success-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">মোট মেস সদস্য</small>
                            <h3 class="fw-bold mb-0 text-success"><?php echo FormatHelper::bnNum($totalMembers); ?> জন</h3>
                            <small class="text-muted">রেজিস্টার্ড মেম্বার</small>
                        </div>
                        <div class="stat-icon bg-success text-white rounded-circle p-2">
                            <i class="fas fa-users fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Financial Overview Cards -->
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3 rounded-3 bg-white border-start border-4 border-primary">
                    <small class="text-muted d-block fw-bold mb-1">সর্বমোট মিল খরচ</small>
                    <h4 class="fw-bold mb-0 text-primary"><?php echo FormatHelper::formatTaka($totalExpenses); ?></h4>
                    <small class="text-muted"><?php echo FormatHelper::bnNum($totalMeals); ?> টি মিল খাওয়া হয়েছে</small>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3 rounded-3 bg-white border-start border-4 border-success">
                    <small class="text-muted d-block fw-bold mb-1">সর্বমোট মেম্বার জমা</small>
                    <h4 class="fw-bold mb-0 text-success"><?php echo FormatHelper::formatTaka($totalDeposits); ?></h4>
                    <small class="text-muted">সকল মেসের মোট জমা</small>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3 rounded-3 bg-white border-start border-4 border-warning">
                    <small class="text-muted d-block fw-bold mb-1">সর্বমোট বিশেষ খরচ</small>
                    <h4 class="fw-bold mb-0 text-warning"><?php echo FormatHelper::formatTaka($totalExtra); ?></h4>
                    <small class="text-muted">Extra Expenses Total</small>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3 rounded-3 bg-white border-start border-4 border-danger">
                    <small class="text-muted d-block fw-bold mb-1">মেস ক্যাশ স্টেটমেন্ট</small>
                    <?php $netCashPool = $totalDeposits - ($totalExpenses + $totalExtra); ?>
                    <h4 class="fw-bold mb-0 <?php echo $netCashPool >= 0 ? 'text-success' : 'text-danger'; ?>">
                        <?php echo FormatHelper::formatTaka($netCashPool); ?>
                    </h4>
                    <small class="text-muted">মেসের নিট ক্যাশ স্থিতি</small>
                </div>
            </div>
        </div>

        <!-- Registered Houses Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-2 d-flex align-items-center justify-content-between">
                <h5 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-building me-1"></i>নিবন্ধিত মেস/হাউস তালিকা</h5>
                <a href="houses.php" class="btn btn-sm btn-outline-primary fw-bold">সকল হাউস পরিচালনা <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>মেসের নাম</th>
                            <th>দায়িত্বপ্রাপ্ত এডমিন</th>
                            <th>ফোন নম্বর</th>
                            <th>মেম্বার সংখ্যা</th>
                            <th>মাসিক সাবস্ক্রিপশন</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-center">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($houses)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">কোনো নিবন্ধিত মেস পাওয়া যায়নি।</td></tr>
                        <?php else: ?>
                            <?php foreach ($houses as $idx => $h): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($h['name']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo Security::sanitize($h['admin_name'] ?: 'অনির্ধারিত'); ?></span></td>
                                    <td><?php echo FormatHelper::bnNum($h['phone']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo FormatHelper::bnNum($h['member_count']); ?> জন</span></td>
                                    <td><span class="badge bg-primary"><?php echo FormatHelper::formatTaka($h['monthly_fee'] ?? 0); ?>/মাস</span></td>
                                    <td><?php echo FormatHelper::statusBadge($h['status']); ?></td>
                                    <td class="text-center">
                                        <a href="houses.php?edit=<?php echo $h['id']; ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fas fa-edit"></i> এডিট</a>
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

<!-- Add House Modal -->
<div class="modal fade" id="addHouseDashboardModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="dashboard.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="create_house">

                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-plus-circle me-1"></i>নতুন মেস/হাউস তৈরি করুন</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">হাউসের নাম <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" required placeholder="e.g. সোনার বাংলা মেস">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ফোন নম্বর <span class="text-danger">*</span></label>
                        <input type="text" name="phone" class="form-control form-control-sm" required placeholder="01700000000">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">মাসিক সাবস্ক্রিপশন ফি (৳)</label>
                        <input type="number" step="0.01" name="monthly_fee" class="form-control form-control-sm" value="300.00" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ঠিকানা</label>
                        <textarea name="address" class="form-control form-control-sm" rows="2" placeholder="হাউসের বিস্তারিত ঠিকানা"></textarea>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ওপেনিং ক্যাশ ব্যালেন্স (৳)</label>
                        <input type="number" step="0.01" name="opening_cash_balance" class="form-control form-control-sm" value="0.00">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">স্ট্যাটাস</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="active">সক্রিয় (Active)</option>
                            <option value="inactive">নিষ্ক্রিয় (Inactive)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-check me-1"></i> মেস তৈরি করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
