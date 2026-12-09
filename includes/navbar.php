<?php
/**
 * Top Navbar Component with User Avatar Image & Super Admin Impersonation Banner
 * Smart House & Mess Management System
 */

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\NotificationHelper;
use App\Helpers\Security;

$userId = AuthHelper::getUserId();
$houseId = AuthHelper::getHouseId();
$unreadNotifications = NotificationHelper::getUserUnreadCount($userId, $houseId);

// Fetch user profile image
$userProfileImg = null;
if ($userId > 0) {
    if (!isset($_SESSION['profile_image'])) {
        $db = Database::getInstance();
        $stmtUserImg = $db->prepare("SELECT profile_image FROM users WHERE id = :uid");
        $stmtUserImg->execute([':uid' => $userId]);
        $_SESSION['profile_image'] = $stmtUserImg->fetchColumn() ?: '';
    }
    $userProfileImg = $_SESSION['profile_image'];
}
?>

<?php if (!empty($_SESSION['super_admin_impersonator'])): ?>
    <div class="bg-warning text-dark py-2 px-3 fw-bold border-bottom d-flex align-items-center justify-content-between shadow-sm">
        <span class="small">
            <i class="fas fa-user-secret me-2 fs-6"></i>
            সুপার এডমিন হিসেবে অটো-লগইন: <strong><?php echo Security::sanitize(AuthHelper::getUserFullName()); ?></strong> (ইউজার আইডি: #<?php echo $userId; ?>)
        </span>
        <a href="<?php echo BASE_URL; ?>/admin/impersonate.php?action=stop" class="btn btn-sm btn-dark fw-bold px-3">
            <i class="fas fa-sign-out-alt me-1"></i> সুপার এডমিনে ফিরে যান
        </a>
    </div>
<?php endif; ?>

<nav class="top-navbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
        <span class="fw-bold text-primary d-none d-md-inline">
            <i class="fas fa-building me-1"></i>
            <?php
                $role = AuthHelper::getUserRole();
                if ($role === ROLE_SUPER_ADMIN) echo 'সুপার এডমিন কন্ট্রোল প্যানেল';
                elseif ($role === ROLE_HOUSE_ADMIN) echo 'হাউস এডমিন প্যানেল';
                elseif ($role === ROLE_MANAGER) echo 'মেস ম্যানেজার প্যানেল';
                else echo 'সদস্য ড্যাশবোর্ড';
            ?>
        </span>
    </div>

    <div class="d-flex align-items-center gap-3">
        <!-- Dark Mode Toggle -->
        <div class="form-check form-switch m-0" title="ডার্ক মোড টগল করুন">
            <input class="form-check-input" type="checkbox" id="darkModeToggle">
            <label class="form-check-label text-muted small d-none d-sm-inline" for="darkModeToggle"><i class="fas fa-moon"></i></label>
        </div>

        <!-- Notification Bell -->
        <div class="dropdown">
            <button class="btn btn-light position-relative rounded-circle p-2" type="button" data-bs-toggle="dropdown">
                <i class="fas fa-bell text-secondary"></i>
                <?php if ($unreadNotifications > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem;">
                        <?php echo $unreadNotifications; ?>
                    </span>
                <?php endif; ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 p-2" style="width: 280px; max-height: 350px; overflow-y: auto;">
                <li class="dropdown-header fw-bold text-dark border-bottom pb-2">নোটিফিকেশন</li>
                <?php if ($unreadNotifications === 0): ?>
                    <li class="text-center py-3 text-muted small">নতুন কোনো নোটিফিকেশন নেই</li>
                <?php else: ?>
                    <li class="py-2 text-center"><small class="text-primary fw-bold">নতুন নোটিফিকেশন এসেছে</small></li>
                <?php endif; ?>
            </ul>
        </div>

        <!-- User Profile Dropdown -->
        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-dark" data-bs-toggle="dropdown">
                <?php if (!empty($userProfileImg) && file_exists(ROOT_PATH . '/uploads/' . $userProfileImg)): ?>
                    <img src="<?php echo BASE_URL . '/uploads/' . htmlspecialchars($userProfileImg); ?>" class="rounded-circle me-2 shadow-sm border" style="width: 38px; height: 38px; object-fit: cover;">
                <?php else: ?>
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2 shadow-sm" style="width: 38px; height: 38px; font-weight: 600;">
                        <?php echo mb_substr(AuthHelper::getUserFullName(), 0, 1); ?>
                    </div>
                <?php endif; ?>
                <div class="d-none d-md-block text-start">
                    <div class="fw-bold small lh-1"><?php echo Security::sanitize(AuthHelper::getUserFullName()); ?></div>
                </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                <li><a class="dropdown-header text-muted small" href="#">ইউজার আইডি: #<?php echo AuthHelper::getUserId(); ?></a></li>
                <li>
                    <a class="dropdown-item fw-bold text-primary" href="<?php echo BASE_URL; ?>/member/profile.php">
                        <i class="fas fa-user-circle me-2"></i>আমার প্রোফাইল
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <?php if (!empty($_SESSION['super_admin_impersonator'])): ?>
                    <li><a class="dropdown-item text-dark fw-bold" href="<?php echo BASE_URL; ?>/admin/impersonate.php?action=stop"><i class="fas fa-undo me-2"></i>সুপার এডমিনে ফিরে যান</a></li>
                <?php endif; ?>
                <li><a class="dropdown-item text-danger" href="<?php echo BASE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt me-2"></i>লগআউট করুন</a></li>
            </ul>
        </div>
    </div>
</nav>
