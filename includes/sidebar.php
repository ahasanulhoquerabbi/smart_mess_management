<?php
/**
 * Sidebar Navigation Component with Support Admin & House Admin Granular Permission Filtering
 * Smart House & Mess Management System
 */

use App\Helpers\AuthHelper;

$role = AuthHelper::getUserRole();
$userId = AuthHelper::getUserId();
$houseId = AuthHelper::getHouseId();
$currentScript = basename($_SERVER['SCRIPT_NAME']);
?>
<aside id="sidebar">
    <div class="sidebar-header">
        <a href="<?php echo BASE_URL; ?>" class="sidebar-brand">
            <i class="fas fa-home fa-lg"></i>
            <span>স্মার্ট মেস সিস্টেম</span>
        </a>
    </div>

    <ul class="nav flex-column py-3">
        <?php if ($role === ROLE_SUPER_ADMIN): ?>
            <!-- SUPER ADMIN MENU -->
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/dashboard.php" class="nav-link <?php echo $currentScript==='dashboard.php'?'active':''; ?>">
                    <i class="fas fa-tachometer-alt"></i> ড্যাশবোর্ড
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/houses.php" class="nav-link <?php echo $currentScript==='houses.php'?'active':''; ?>">
                    <i class="fas fa-building"></i> সকল হাউস (Mess)
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/subscriptions.php" class="nav-link <?php echo $currentScript==='subscriptions.php'?'active':''; ?>">
                    <i class="fas fa-crown"></i> সাবস্ক্রিপশন & বিলিং
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/support_admins.php" class="nav-link <?php echo $currentScript==='support_admins.php'?'active':''; ?>">
                    <i class="fas fa-headset"></i> সাপোর্ট এডমিন & পারমিশন
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/house_admins.php" class="nav-link <?php echo $currentScript==='house_admins.php'?'active':''; ?>">
                    <i class="fas fa-user-shield"></i> হাউস এডমিনসমূহ
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/managers.php" class="nav-link <?php echo $currentScript==='managers.php'?'active':''; ?>">
                    <i class="fas fa-user-tie"></i> ম্যানেজার তালিকা
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/members.php" class="nav-link <?php echo $currentScript==='members.php'?'active':''; ?>">
                    <i class="fas fa-users"></i> সকল মেম্বার
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/reports.php" class="nav-link <?php echo $currentScript==='reports.php'?'active':''; ?>">
                    <i class="fas fa-chart-line"></i> সকল রিপোর্ট
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/combined_accounting.php" class="nav-link <?php echo $currentScript==='combined_accounting.php'?'active':''; ?>">
                    <i class="fas fa-calculator"></i> কম্বাইন্ড অ্যাকাউন্টিং
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/activity_logs.php" class="nav-link <?php echo $currentScript==='activity_logs.php'?'active':''; ?>">
                    <i class="fas fa-history"></i> অ্যাক্টিভিটি লগ
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/backups.php" class="nav-link <?php echo $currentScript==='backups.php'?'active':''; ?>">
                    <i class="fas fa-database"></i> ডাটাবেস ব্যাকআপ
                </a>
            </li>

        <?php elseif ($role === ROLE_SUPPORT_ADMIN): ?>
            <!-- SUPPORT ADMIN MENU (Filtered by Granted Permissions) -->
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/dashboard.php" class="nav-link <?php echo $currentScript==='dashboard.php'?'active':''; ?>">
                    <i class="fas fa-tachometer-alt"></i> ড্যাশবোর্ড
                </a>
            </li>
            <?php if (AuthHelper::hasSupportPermission($userId, 'house_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/houses.php" class="nav-link <?php echo $currentScript==='houses.php'?'active':''; ?>">
                    <i class="fas fa-building"></i> সকল হাউস (Mess)
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasSupportPermission($userId, 'subscription_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/subscriptions.php" class="nav-link <?php echo $currentScript==='subscriptions.php'?'active':''; ?>">
                    <i class="fas fa-crown"></i> সাবস্ক্রিপশন & বিলিং
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasSupportPermission($userId, 'house_admin_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/house_admins.php" class="nav-link <?php echo $currentScript==='house_admins.php'?'active':''; ?>">
                    <i class="fas fa-user-shield"></i> হাউস এডমিনসমূহ
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasSupportPermission($userId, 'manager_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/managers.php" class="nav-link <?php echo $currentScript==='managers.php'?'active':''; ?>">
                    <i class="fas fa-user-tie"></i> ম্যানেজার তালিকা
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasSupportPermission($userId, 'member_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/members.php" class="nav-link <?php echo $currentScript==='members.php'?'active':''; ?>">
                    <i class="fas fa-users"></i> সকল মেম্বার
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasSupportPermission($userId, 'reports_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/reports.php" class="nav-link <?php echo $currentScript==='reports.php'?'active':''; ?>">
                    <i class="fas fa-chart-line"></i> সকল রিপোর্ট
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasSupportPermission($userId, 'combined_accounting_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/combined_accounting.php" class="nav-link <?php echo $currentScript==='combined_accounting.php'?'active':''; ?>">
                    <i class="fas fa-calculator"></i> কম্বাইন্ড অ্যাকাউন্টিং
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasSupportPermission($userId, 'activity_log_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/activity_logs.php" class="nav-link <?php echo $currentScript==='activity_logs.php'?'active':''; ?>">
                    <i class="fas fa-history"></i> অ্যাক্টিভিটি লগ
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasSupportPermission($userId, 'backup_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/backups.php" class="nav-link <?php echo $currentScript==='backups.php'?'active':''; ?>">
                    <i class="fas fa-database"></i> ডাটাবেস ব্যাকআপ
                </a>
            </li>
            <?php endif; ?>

        <?php elseif ($role === ROLE_HOUSE_ADMIN): ?>
            <!-- HOUSE ADMIN MENU (Filtered by House Admin Granular Permissions) -->
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/dashboard.php" class="nav-link <?php echo $currentScript==='dashboard.php'?'active':''; ?>">
                    <i class="fas fa-tachometer-alt"></i> ড্যাশবোর্ড
                </a>
            </li>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'house_settings_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/house_settings.php" class="nav-link <?php echo $currentScript==='house_settings.php'?'active':''; ?>">
                    <i class="fas fa-sliders-h"></i> হাউস সেটিংস
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'manager_assign_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/managers.php" class="nav-link <?php echo $currentScript==='managers.php'?'active':''; ?>">
                    <i class="fas fa-user-tie"></i> ম্যানেজার ও পারমিশন
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'member_membership_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/members.php" class="nav-link <?php echo $currentScript==='members.php'?'active':''; ?>">
                    <i class="fas fa-users"></i> মেম্বারশিপ পরিচালনা
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'meal_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/meals.php" class="nav-link <?php echo $currentScript==='meals.php'?'active':''; ?>">
                    <i class="fas fa-utensils"></i> মিল ম্যানেজমেন্ট
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'deposit_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/deposits.php" class="nav-link <?php echo $currentScript==='deposits.php'?'active':''; ?>">
                    <i class="fas fa-money-bill-wave"></i> জমা তালিকা (Deposit)
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'bazar_expense_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/expenses.php" class="nav-link <?php echo $currentScript==='expenses.php'?'active':''; ?>">
                    <i class="fas fa-shopping-cart"></i> বাজার ও সাধারণ খরচ
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'extra_expense_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/extra_expenses.php" class="nav-link <?php echo $currentScript==='extra_expenses.php'?'active':''; ?>">
                    <i class="fas fa-file-invoice-dollar"></i> বিশেষ খরচ (Extra)
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'cash_book_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/cash_book.php" class="nav-link <?php echo $currentScript==='cash_book.php'?'active':''; ?>">
                    <i class="fas fa-book"></i> ক্যাশ বুক (Cash Book)
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'month_lock_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/accounting.php" class="nav-link <?php echo $currentScript==='accounting.php'?'active':''; ?>">
                    <i class="fas fa-calculator"></i> মাসিক হিসাব ও লক
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'reports_export_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/reports.php" class="nav-link <?php echo $currentScript==='reports.php'?'active':''; ?>">
                    <i class="fas fa-print"></i> রিপোর্ট ও এক্সপোর্ট
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/data_export.php" class="nav-link <?php echo $currentScript==='data_export.php'?'active':''; ?>">
                    <i class="fas fa-file-export"></i> ডাটা ব্যাকআপ & এক্সপোর্ট
                </a>
            </li>
            <?php endif; ?>

        <?php elseif ($role === ROLE_MANAGER): ?>
            <!-- MANAGER MENU (Filtered by Backend Permissions) -->
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/dashboard.php" class="nav-link <?php echo $currentScript==='dashboard.php'?'active':''; ?>">
                    <i class="fas fa-tachometer-alt"></i> ড্যাশবোর্ড
                </a>
            </li>
            <?php if (AuthHelper::hasPermission($userId, $houseId, 'member_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/members.php" class="nav-link <?php echo $currentScript==='members.php'?'active':''; ?>">
                    <i class="fas fa-users"></i> সদস্য তালিকা
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasPermission($userId, $houseId, 'meal_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/meals.php" class="nav-link <?php echo $currentScript==='meals.php'?'active':''; ?>">
                    <i class="fas fa-utensils"></i> মিল এন্ট্রি
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasPermission($userId, $houseId, 'deposit_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/deposits.php" class="nav-link <?php echo $currentScript==='deposits.php'?'active':''; ?>">
                    <i class="fas fa-hand-holding-usd"></i> জমা টাকা
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasPermission($userId, $houseId, 'expense_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/expenses.php" class="nav-link <?php echo $currentScript==='expenses.php'?'active':''; ?>">
                    <i class="fas fa-shopping-basket"></i> বাজার হিসাব
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasPermission($userId, $houseId, 'extra_expense_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/extra_expenses.php" class="nav-link <?php echo $currentScript==='extra_expenses.php'?'active':''; ?>">
                    <i class="fas fa-receipt"></i> বিশেষ খরচ
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasPermission($userId, $houseId, 'accounting_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/accounting.php" class="nav-link <?php echo $currentScript==='accounting.php'?'active':''; ?>">
                    <i class="fas fa-calculator"></i> মাসিক হিসাব
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasPermission($userId, $houseId, 'report_daily') || AuthHelper::hasPermission($userId, $houseId, 'report_monthly')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/reports.php" class="nav-link <?php echo $currentScript==='reports.php'?'active':''; ?>">
                    <i class="fas fa-file-alt"></i> রিপোর্ট
                </a>
            </li>
            <?php endif; ?>

        <?php elseif ($role === ROLE_MEMBER): ?>
            <!-- NORMAL MEMBER MENU -->
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/member/dashboard.php" class="nav-link <?php echo $currentScript==='dashboard.php'?'active':''; ?>">
                    <i class="fas fa-home"></i> আমার ড্যাশবোর্ড
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/member/profile.php" class="nav-link <?php echo $currentScript==='profile.php'?'active':''; ?>">
                    <i class="fas fa-user-circle"></i> আমার প্রোফাইল
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/member/meals.php" class="nav-link <?php echo $currentScript==='meals.php'?'active':''; ?>">
                    <i class="fas fa-utensils"></i> আমার মিল হিসাব
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/member/deposits.php" class="nav-link <?php echo $currentScript==='deposits.php'?'active':''; ?>">
                    <i class="fas fa-money-check-alt"></i> আমার জমাকৃত টাকা
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/member/expenses.php" class="nav-link <?php echo $currentScript==='expenses.php'?'active':''; ?>">
                    <i class="fas fa-receipt"></i> বাজার ও বিশেষ খরচ
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/member/balance.php" class="nav-link <?php echo $currentScript==='balance.php'?'active':''; ?>">
                    <i class="fas fa-balance-scale"></i> আমার ফাইনাল ব্যালেন্স
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/member/report.php" class="nav-link <?php echo $currentScript==='report.php'?'active':''; ?>">
                    <i class="fas fa-file-pdf"></i> রিপোর্ট ডাউনলোড
                </a>
            </li>
        <?php endif; ?>
    </ul>
</aside>
