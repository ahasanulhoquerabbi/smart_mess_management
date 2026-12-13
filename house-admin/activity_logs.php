<?php
/**
 * House Admin - Member Activity Logs & IP Audit Trail (Read-Only)
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;

AuthHelper::requireLogin();
$userRole = AuthHelper::getUserRole();
$userId = AuthHelper::getUserId();
$houseId = AuthHelper::getHouseId();

if ($userRole === ROLE_HOUSE_ADMIN) {
    if (!AuthHelper::hasHouseAdminPermission($userId, $houseId, 'activity_log_view')) {
        die("<div style='padding:30px; text-align:center;'>আপনাকে অ্যাক্টিভিটি লগ দেখার অনুমতি দেওয়া হয়নি।</div>");
    }
} elseif ($userRole !== ROLE_SUPER_ADMIN) {
    AuthHelper::requireRole(ROLE_SUPER_ADMIN);
}

$pageTitle = "অ্যাক্টিভিটি লগ & আইপি ট্র্যাকার";
$db = Database::getInstance();

// Filters
$userFilter = (int)($_GET['user_id'] ?? 0);
$actionFilter = trim($_GET['action_type'] ?? '');
$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';
$search = trim($_GET['search'] ?? '');

$query = "SELECT l.*, u.full_name, u.username, u.mobile, r.display_name as role_display
          FROM activity_logs l
          LEFT JOIN users u ON l.user_id = u.id
          LEFT JOIN roles r ON u.role_id = r.id
          WHERE l.house_id = :hid";

$params = [':hid' => $houseId];

if ($userFilter > 0) {
    $query .= " AND l.user_id = :uid";
    $params[':uid'] = $userFilter;
}

if (!empty($actionFilter)) {
    $query .= " AND l.action LIKE :act";
    $params[':act'] = "%$actionFilter%";
}

if (!empty($fromDate)) {
    $query .= " AND DATE(l.created_at) >= :fdate";
    $params[':fdate'] = $fromDate;
}

if (!empty($toDate)) {
    $query .= " AND DATE(l.created_at) <= :tdate";
    $params[':tdate'] = $toDate;
}

if (!empty($search)) {
    $query .= " AND (u.full_name LIKE :s OR u.username LIKE :s OR l.action LIKE :s OR l.ip_address LIKE :s OR l.details LIKE :s)";
    $params[':s'] = "%$search%";
}

$query .= " ORDER BY l.id DESC LIMIT 200";
$stmt = $db->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Fetch House Users for Filter
$stmtUsers = $db->prepare("SELECT id, full_name, username, role_id FROM users WHERE house_id = :hid ORDER BY full_name ASC");
$stmtUsers->execute([':hid' => $houseId]);
$houseUsers = $stmtUsers->fetchAll();

// Translate Action Keys to Friendly Bengali
function translateActionName(string $action): string {
    $map = [
        'user_login' => '🔑 সিস্টেমে লগইন',
        'user_logout' => '🚪 সিস্টেম থেকে লগআউট',
        'meal_add' => '🍲 নতুন মিল এন্ট্রি',
        'meal_edit' => '✏️ মিল সংশোধন',
        'meal_save' => '💾 মিল হিসাব সেভ',
        'deposit_add' => '💰 জমা টাকা এন্ট্রি',
        'deposit_cancel' => '❌ জমা বাতিল',
        'bazar_expense_add' => '🛒 বাজার খরচ এন্ট্রি',
        'extra_expense_add' => '🧾 বিশেষ খরচ এন্ট্রি',
        'profile_update' => '👤 প্রোফাইল আপডেট',
        'password_change' => '🔒 পাসওয়ার্ড পরিবর্তন',
        'month_lock' => '🔐 মাস লক ও ফাইনাল হিসাব',
        'month_unlock' => '🔓 মাস আনলক',
        'settlement_add' => '💳 বকেয়া/ফেরত সেটেলমেন্ট',
        'member_create' => '➕ নতুন মেম্বার যুক্ত',
        'member_edit' => '✏️ মেম্বার তথ্য সংশোধন',
        'member_delete' => '🗑️ মেম্বার ডিলিট'
    ];
    return $map[$action] ?? '⚙️ ' . ucfirst(str_replace('_', ' ', $action));
}

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <!-- Header Banner -->
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-history text-primary me-2"></i>অ্যাক্টিভিটি লগ & আইপি ট্র্যাকার (Audit Trail)</h3>
                <p class="text-muted small mb-0">মেসের সদস্যদের লগইন, আইপি এড্রেস এবং সফটওয়্যারে সম্পাদিত কাজের ইতিহাস (Read-Only)</p>
            </div>
            <span class="badge bg-secondary p-2 fs-6"><i class="fas fa-shield-alt me-1"></i> সুরক্ষিত অপঠিত ট্র্যাকার</span>
        </div>

        <!-- Filter Bar -->
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-3">
                <form action="activity_logs.php" method="GET" class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label fw-bold small mb-1">মেম্বার নির্বাচন করুন</label>
                        <select name="user_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- সকল ইউজার/মেম্বার --</option>
                            <?php foreach ($houseUsers as $u): ?>
                                <option value="<?php echo $u['id']; ?>" <?php echo $userFilter === (int)$u['id'] ? 'selected' : ''; ?>>
                                    <?php echo Security::sanitize($u['full_name']); ?> (<?php echo Security::sanitize($u['username']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold small mb-1">কাজের ধরন (Action Type)</label>
                        <select name="action_type" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- সকল অ্যাক্টিভিটি --</option>
                            <option value="login" <?php echo $actionFilter === 'login' ? 'selected' : ''; ?>>🔑 লগইন & লগআউট</option>
                            <option value="meal" <?php echo $actionFilter === 'meal' ? 'selected' : ''; ?>>🍲 মিল এন্ট্রি & হিসেব</option>
                            <option value="deposit" <?php echo $actionFilter === 'deposit' ? 'selected' : ''; ?>>💰 জমা সংক্রান্ত</option>
                            <option value="expense" <?php echo $actionFilter === 'expense' ? 'selected' : ''; ?>>🛒 বাজার & খরচের হিসেব</option>
                            <option value="profile" <?php echo $actionFilter === 'profile' ? 'selected' : ''; ?>>👤 প্রোফাইল & পাসওয়ার্ড</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold small mb-1">হতে (From Date)</label>
                        <input type="date" name="from_date" class="form-control form-control-sm" value="<?php echo Security::sanitize($fromDate); ?>">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold small mb-1">পর্যন্ত (To Date)</label>
                        <input type="date" name="to_date" class="form-control form-control-sm" value="<?php echo Security::sanitize($toDate); ?>">
                    </div>

                    <div class="col-md-2 d-flex align-items-end gap-1">
                        <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="fas fa-search me-1"></i> খুঁজুন</button>
                        <?php if ($userFilter > 0 || !empty($actionFilter) || !empty($fromDate) || !empty($toDate) || !empty($search)): ?>
                            <a href="activity_logs.php" class="btn btn-outline-secondary btn-sm">রিসেট</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Audit Trail Logs Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-2 d-flex align-items-center justify-content-between">
                <h5 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-list me-1"></i>অ্যাক্টিভিটি রেকর্ডসমূহ (সর্বশেষ <?php echo FormatHelper::bnNum(count($logs)); ?> টি)</h5>
                <small class="text-muted"><i class="fas fa-info-circle me-1"></i> লগসমূহ শুধুমাত্র প্রদর্শনযোগ্য (Read-Only)</small>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>তারিখ ও সময়</th>
                            <th>সদস্য / ব্যবহারকারী</th>
                            <th>আইপি এড্রেস (IP)</th>
                            <th>সম্পাদিত কাজ / অ্যাকশন</th>
                            <th>বিস্তারিত বিবরণ (Details)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">কোনো অ্যাক্টিভিটি লগ রেকর্ড পাওয়া যায়নি।</td></tr>
                        <?php else: ?>
                            <?php foreach ($logs as $idx => $l): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td class="fw-bold">
                                        <div><?php echo FormatHelper::formatDate(date('Y-m-d', strtotime($l['created_at']))); ?></div>
                                        <small class="text-muted"><?php echo date('h:i:s A', strtotime($l['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo Security::sanitize($l['full_name'] ?: 'সিস্টেম ইউজার'); ?></div>
                                        <small class="text-muted"><code><?php echo Security::sanitize($l['username'] ?: '-'); ?></code> (<?php echo Security::sanitize($l['role_display'] ?: 'সদস্য'); ?>)</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border"><i class="fas fa-network-wired me-1 text-primary"></i> <?php echo Security::sanitize($l['ip_address'] ?: '127.0.0.1'); ?></span>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-primary"><?php echo translateActionName($l['action']); ?></span>
                                    </td>
                                    <td class="small text-secondary">
                                        <?php
                                            $details = $l['details'];
                                            if (!empty($details)) {
                                                $decoded = @json_decode($details, true);
                                                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                                    echo '<code>' . Security::sanitize(json_encode($decoded, JSON_UNESCAPED_UNICODE)) . '</code>';
                                                } else {
                                                    echo Security::sanitize($details);
                                                }
                                            } else {
                                                echo '<span class="text-muted">-</span>';
                                            }
                                        ?>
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
