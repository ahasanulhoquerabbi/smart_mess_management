<?php
/**
 * Super Admin - All Members View with Auto Login
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;

AuthHelper::requireRole(ROLE_SUPER_ADMIN);

$pageTitle = "সকল সদস্য তালিকা";
$db = Database::getInstance();

$houseFilter = (int)($_GET['house_id'] ?? 0);
$search = trim($_GET['search'] ?? '');

$query = "SELECT u.*, h.name as house_name
          FROM users u
          LEFT JOIN houses h ON u.house_id = h.id
          WHERE u.role_id = " . ROLE_MEMBER;

$params = [];

if ($houseFilter > 0) {
    $query .= " AND u.house_id = :hid";
    $params[':hid'] = $houseFilter;
}

if (!empty($search)) {
    $query .= " AND (u.full_name LIKE :s OR u.mobile LIKE :s OR u.email LIKE :s OR u.username LIKE :s)";
    $params[':s'] = "%$search%";
}

$query .= " ORDER BY u.id DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$members = $stmt->fetchAll();

$houses = $db->query("SELECT id, name FROM houses ORDER BY name ASC")->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-users text-primary me-2"></i>সকল সদস্যের তালিকা</h3>
                <p class="text-muted small mb-0">সকল মেসের মেম্বারদের তথ্য, অনুসন্ধান এবং ১-ক্লিকে মেম্বার পোর্টাল অটো লগইন</p>
            </div>
        </div>

        <!-- Filter Form -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body">
                <form action="members.php" method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">হাউস ফিল্টার</label>
                        <select name="house_id" class="form-select" onchange="this.form.submit()">
                            <option value="">-- সকল হাউস --</option>
                            <?php foreach ($houses as $h): ?>
                                <option value="<?php echo $h['id']; ?>" <?php echo $houseFilter === (int)$h['id'] ? 'selected' : ''; ?>>
                                    <?php echo Security::sanitize($h['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">মেম্বার সার্চ (নাম / ফোন / ইউজারনেম)</label>
                        <input type="text" name="search" class="form-control" value="<?php echo Security::sanitize($search); ?>" placeholder="Search member...">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i> খুঁজুন</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Member Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-list me-1"></i>মেম্বারদের তালিকা (<?php echo FormatHelper::bnNum(count($members)); ?> জন)</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>সদস্যের নাম</th>
                            <th>হাউসের নাম</th>
                            <th>মোবাইল নম্বর</th>
                            <th>ইউজারনেম</th>
                            <th>যোগদানের তারিখ</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-center">অটো লগইন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($members)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">কোনো সদস্য পাওয়া যায়নি।</td></tr>
                        <?php else: ?>
                            <?php foreach ($members as $idx => $m): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($m['full_name']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo Security::sanitize($m['house_name'] ?: 'N/A'); ?></span></td>
                                    <td><?php echo FormatHelper::bnNum($m['mobile']); ?></td>
                                    <td><code><?php echo Security::sanitize($m['username']); ?></code></td>
                                    <td><?php echo FormatHelper::formatDate($m['joining_date']); ?></td>
                                    <td><?php echo FormatHelper::statusBadge($m['status']); ?></td>
                                    <td class="text-center">
                                        <a href="<?php echo BASE_URL; ?>/admin/impersonate.php?action=start&user_id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-primary fw-bold" title="মেম্বার পোর্টাল ১-ক্লিকে অটো লগইন করুন">
                                            <i class="fas fa-sign-in-alt me-1"></i> অটো লগইন
                                        </a>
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
