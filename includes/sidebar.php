<?php
/**
 * Sidebar Navigation Component with Category Section Headers & Glowing Icon Badges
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
            <div class="brand-logo-badge">
                <i class="fas fa-home"></i>
            </div>
            <div class="d-flex flex-column">
                <span class="lh-1 fw-bold">স্মার্ট মেস সিস্টেম</span>
                <small class="text-muted" style="font-size: 0.72rem; letter-spacing: 0.5px;">COMMERCIAL SAAS</small>
            </div>
        </a>
    </div>

    <ul class="nav flex-column py-2">
        <?php if ($role === ROLE_SUPER_ADMIN): ?>
            <!-- SUPER ADMIN MENU -->
            <li class="nav-item sidebar-section-title">প্রধান নেভিগেশন</li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/dashboard.php" class="nav-link <?php echo $currentScript==='dashboard.php'?'active':''; ?>">
                    <i class="fas fa-tachometer-alt"></i> <span>ড্যাশবোর্ড</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/houses.php" class="nav-link <?php echo $currentScript==='houses.php'?'active':''; ?>">
                    <i class="fas fa-building"></i> <span>সকল হাউস (Mess)</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/subscriptions.php" class="nav-link <?php echo $currentScript==='subscriptions.php'?'active':''; ?>">
                    <i class="fas fa-crown"></i> <span>সাবস্ক্রিপশন & বিলিং</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/ad_settings.php" class="nav-link <?php echo $currentScript==='ad_settings.php'?'active':''; ?>">
                    <i class="fas fa-ad"></i> <span>অ্যাড সেটিংস (Ads)</span>
                </a>
            </li>

            <li class="nav-item sidebar-section-title mt-2">ব্যবহারকারী & পারমিশন</li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/support_admins.php" class="nav-link <?php echo $currentScript==='support_admins.php'?'active':''; ?>">
                    <i class="fas fa-headset"></i> <span>সাপোর্ট এডমিন & পারমিশন</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/house_admins.php" class="nav-link <?php echo $currentScript==='house_admins.php'?'active':''; ?>">
                    <i class="fas fa-user-shield"></i> <span>হাউস এডমিনসমূহ</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/managers.php" class="nav-link <?php echo $currentScript==='managers.php'?'active':''; ?>">
                    <i class="fas fa-user-tie"></i> <span>ম্যানেজার তালিকা</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/members.php" class="nav-link <?php echo $currentScript==='members.php'?'active':''; ?>">
                    <i class="fas fa-users"></i> <span>সকল মেম্বার</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/blood_donors.php" class="nav-link <?php echo $currentScript==='blood_donors.php'?'active':''; ?>">
                    <i class="fas fa-hand-holding-medical"></i> <span>ব্লাড ডোনার ডিরেক্টরি</span>
                </a>
            </li>

            <li class="nav-item sidebar-section-title mt-2">আর্থিক & সিস্টেম ম্যানেজমেন্ট</li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/reports.php" class="nav-link <?php echo $currentScript==='reports.php'?'active':''; ?>">
                    <i class="fas fa-chart-line"></i> <span>সকল রিপোর্ট</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/combined_accounting.php" class="nav-link <?php echo $currentScript==='combined_accounting.php'?'active':''; ?>">
                    <i class="fas fa-calculator"></i> <span>কম্বাইন্ড অ্যাকাউন্টিং</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/activity_logs.php" class="nav-link <?php echo $currentScript==='activity_logs.php'?'active':''; ?>">
                    <i class="fas fa-history"></i> <span>অ্যাক্টিভিটি লগ</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/backups.php" class="nav-link <?php echo $currentScript==='backups.php'?'active':''; ?>">
                    <i class="fas fa-database"></i> <span>ডাটাবেস ব্যাকআপ</span>
                </a>
            </li>

        <?php elseif ($role === ROLE_SUPPORT_ADMIN): ?>
            <!-- SUPPORT ADMIN MENU -->
            <li class="nav-item sidebar-section-title">প্রধান নেভিগেশন</li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/dashboard.php" class="nav-link <?php echo $currentScript==='dashboard.php'?'active':''; ?>">
                    <i class="fas fa-tachometer-alt"></i> <span>ড্যাশবোর্ড</span>
                </a>
            </li>
            <?php if (AuthHelper::hasSupportPermission($userId, 'house_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/houses.php" class="nav-link <?php echo $currentScript==='houses.php'?'active':''; ?>">
                    <i class="fas fa-building"></i> <span>সকল হাউস (Mess)</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasSupportPermission($userId, 'subscription_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/subscriptions.php" class="nav-link <?php echo $currentScript==='subscriptions.php'?'active':''; ?>">
                    <i class="fas fa-crown"></i> <span>সাবস্ক্রিপশন & বিলিং</span>
                </a>
            </li>
            <?php endif; ?>

            <li class="nav-item sidebar-section-title mt-2">ব্যবহারকারী & সাহায্য</li>
            <?php if (AuthHelper::hasSupportPermission($userId, 'house_admin_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/house_admins.php" class="nav-link <?php echo $currentScript==='house_admins.php'?'active':''; ?>">
                    <i class="fas fa-user-shield"></i> <span>হাউস এডমিনসমূহ</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasSupportPermission($userId, 'manager_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/managers.php" class="nav-link <?php echo $currentScript==='managers.php'?'active':''; ?>">
                    <i class="fas fa-user-tie"></i> <span>ম্যানেজার তালিকা</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasSupportPermission($userId, 'member_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/members.php" class="nav-link <?php echo $currentScript==='members.php'?'active':''; ?>">
                    <i class="fas fa-users"></i> <span>সকল মেম্বার</span>
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/blood_donors.php" class="nav-link <?php echo $currentScript==='blood_donors.php'?'active':''; ?>">
                    <i class="fas fa-hand-holding-medical"></i> <span>ব্লাড ডোনার ডিরেক্টরি</span>
                </a>
            </li>

            <li class="nav-item sidebar-section-title mt-2">রিপোর্ট & হিসেব</li>
            <?php if (AuthHelper::hasSupportPermission($userId, 'reports_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/reports.php" class="nav-link <?php echo $currentScript==='reports.php'?'active':''; ?>">
                    <i class="fas fa-chart-line"></i> <span>সকল রিপোর্ট</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasSupportPermission($userId, 'combined_accounting_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/combined_accounting.php" class="nav-link <?php echo $currentScript==='combined_accounting.php'?'active':''; ?>">
                    <i class="fas fa-calculator"></i> <span>কম্বাইন্ড অ্যাকাউন্টিং</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasSupportPermission($userId, 'activity_log_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/activity_logs.php" class="nav-link <?php echo $currentScript==='activity_logs.php'?'active':''; ?>">
                    <i class="fas fa-history"></i> <span>অ্যাক্টিভিটি লগ</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasSupportPermission($userId, 'backup_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/backups.php" class="nav-link <?php echo $currentScript==='backups.php'?'active':''; ?>">
                    <i class="fas fa-database"></i> <span>ডাটাবেস ব্যাকআপ</span>
                </a>
            </li>
            <?php endif; ?>

        <?php elseif ($role === ROLE_HOUSE_ADMIN): ?>
            <!-- HOUSE ADMIN MENU -->
            <li class="nav-item sidebar-section-title">মেস ওভারভিউ</li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/dashboard.php" class="nav-link <?php echo $currentScript==='dashboard.php'?'active':''; ?>">
                    <i class="fas fa-tachometer-alt"></i> <span>ড্যাশবোর্ড</span>
                </a>
            </li>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'house_settings_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/house_settings.php" class="nav-link <?php echo $currentScript==='house_settings.php'?'active':''; ?>">
                    <i class="fas fa-sliders-h"></i> <span>হাউস সেটিংস</span>
                </a>
            </li>
            <?php endif; ?>

            <li class="nav-item sidebar-section-title mt-2">সদস্য & ম্যানেজার</li>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'manager_assign_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/managers.php" class="nav-link <?php echo $currentScript==='managers.php'?'active':''; ?>">
                    <i class="fas fa-user-tie"></i> <span>ম্যানেজার ও পারমিশন</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'member_membership_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/members.php" class="nav-link <?php echo $currentScript==='members.php'?'active':''; ?>">
                    <i class="fas fa-users"></i> <span>মেম্বারশিপ পরিচালনা</span>
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/blood_donors.php" class="nav-link <?php echo $currentScript==='blood_donors.php'?'active':''; ?>">
                    <i class="fas fa-hand-holding-medical"></i> <span>ব্লাড ডোনার ডিরেক্টরি</span>
                </a>
            </li>

            <li class="nav-item sidebar-section-title mt-2">দৈনিক মেস পরিচালনা</li>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'meal_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/meals.php" class="nav-link <?php echo $currentScript==='meals.php'?'active':''; ?>">
                    <i class="fas fa-utensils"></i> <span>মিল ম্যানেজমেন্ট</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'deposit_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/deposits.php" class="nav-link <?php echo $currentScript==='deposits.php'?'active':''; ?>">
                    <i class="fas fa-money-bill-wave"></i> <span>জমা তালিকা (Deposit)</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'bazar_expense_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/expenses.php" class="nav-link <?php echo $currentScript==='expenses.php'?'active':''; ?>">
                    <i class="fas fa-shopping-cart"></i> <span>বাজার ও সাধারণ খরচ</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'extra_expense_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/extra_expenses.php" class="nav-link <?php echo $currentScript==='extra_expenses.php'?'active':''; ?>">
                    <i class="fas fa-file-invoice-dollar"></i> <span>বিশেষ খরচ (Extra)</span>
                </a>
            </li>
            <?php endif; ?>

            <li class="nav-item sidebar-section-title mt-2">হিসাব-নিকাশ & এক্সপোর্ট</li>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'cash_book_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/cash_book.php" class="nav-link <?php echo $currentScript==='cash_book.php'?'active':''; ?>">
                    <i class="fas fa-book"></i> <span>ক্যাশ বুক (Cash Book)</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'month_lock_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/accounting.php" class="nav-link <?php echo $currentScript==='accounting.php'?'active':''; ?>">
                    <i class="fas fa-calculator"></i> <span>মাসিক হিসাব ও লক</span>
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/activity_logs.php" class="nav-link <?php echo $currentScript==='activity_logs.php'?'active':''; ?>">
                    <i class="fas fa-history"></i> <span>অ্যাক্টিভিটি লগ & IP</span>
                </a>
            </li>
            <?php if (AuthHelper::hasHouseAdminPermission($userId, $houseId, 'reports_export_manage')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/reports.php" class="nav-link <?php echo $currentScript==='reports.php'?'active':''; ?>">
                    <i class="fas fa-print"></i> <span>রিপোর্ট ও এক্সপোর্ট</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/house-admin/data_export.php" class="nav-link <?php echo $currentScript==='data_export.php'?'active':''; ?>">
                    <i class="fas fa-file-export"></i> <span>ডাটা ব্যাকআপ & এক্সপোর্ট</span>
                </a>
            </li>
            <?php endif; ?>

        <?php elseif ($role === ROLE_MANAGER): ?>
            <!-- MANAGER MENU -->
            <li class="nav-item sidebar-section-title">ম্যানেজার কন্ট্রোল</li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/dashboard.php" class="nav-link <?php echo $currentScript==='dashboard.php'?'active':''; ?>">
                    <i class="fas fa-tachometer-alt"></i> <span>ড্যাশবোর্ড</span>
                </a>
            </li>
            <?php if (AuthHelper::hasPermission($userId, $houseId, 'member_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/members.php" class="nav-link <?php echo $currentScript==='members.php'?'active':''; ?>">
                    <i class="fas fa-users"></i> <span>সদস্য তালিকা</span>
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/blood_donors.php" class="nav-link <?php echo $currentScript==='blood_donors.php'?'active':''; ?>">
                    <i class="fas fa-hand-holding-medical"></i> <span>ব্লাড ডোনার ডিরেক্টরি</span>
                </a>
            </li>

            <li class="nav-item sidebar-section-title mt-2">দৈনিক কাজ</li>
            <?php if (AuthHelper::hasPermission($userId, $houseId, 'meal_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/meals.php" class="nav-link <?php echo $currentScript==='meals.php'?'active':''; ?>">
                    <i class="fas fa-utensils"></i> <span>মিল এন্ট্রি</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasPermission($userId, $houseId, 'deposit_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/deposits.php" class="nav-link <?php echo $currentScript==='deposits.php'?'active':''; ?>">
                    <i class="fas fa-hand-holding-usd"></i> <span>জমা টাকা</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasPermission($userId, $houseId, 'expense_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/expenses.php" class="nav-link <?php echo $currentScript==='expenses.php'?'active':''; ?>">
                    <i class="fas fa-shopping-basket"></i> <span>বাজার হিসাব</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (AuthHelper::hasPermission($userId, $houseId, 'extra_expense_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/extra_expenses.php" class="nav-link <?php echo $currentScript==='extra_expenses.php'?'active':''; ?>">
                    <i class="fas fa-receipt"></i> <span>বিশেষ খরচ</span>
                </a>
            </li>
            <?php endif; ?>

            <li class="nav-item sidebar-section-title mt-2">হিসাব & ইতিহাস</li>
            <?php if (AuthHelper::hasPermission($userId, $houseId, 'accounting_view')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/accounting.php" class="nav-link <?php echo $currentScript==='accounting.php'?'active':''; ?>">
                    <i class="fas fa-calculator"></i> <span>মাসিক হিসাব</span>
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/activity_logs.php" class="nav-link <?php echo $currentScript==='activity_logs.php'?'active':''; ?>">
                    <i class="fas fa-history"></i> <span>অ্যাক্টিভিটি লগ & IP</span>
                </a>
            </li>
            <?php if (AuthHelper::hasPermission($userId, $houseId, 'report_daily') || AuthHelper::hasPermission($userId, $houseId, 'report_monthly')): ?>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/manager/reports.php" class="nav-link <?php echo $currentScript==='reports.php'?'active':''; ?>">
                    <i class="fas fa-file-alt"></i> <span>রিপোর্ট</span>
                </a>
            </li>
            <?php endif; ?>

        <?php elseif ($role === ROLE_MEMBER): ?>
            <!-- NORMAL MEMBER MENU -->
            <li class="nav-item sidebar-section-title">সদস্য নেভিগেশন</li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/member/dashboard.php" class="nav-link <?php echo $currentScript==='dashboard.php'?'active':''; ?>">
                    <i class="fas fa-home"></i> <span>আমার ড্যাশবোর্ড</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/member/profile.php" class="nav-link <?php echo $currentScript==='profile.php'?'active':''; ?>">
                    <i class="fas fa-user-circle"></i> <span>আমার প্রোফাইল</span>
                </a>
            </li>

            <li class="nav-item sidebar-section-title mt-2">আমার হিসাব-নিকাশ</li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/member/meals.php" class="nav-link <?php echo $currentScript==='meals.php'?'active':''; ?>">
                    <i class="fas fa-utensils"></i> <span>আমার মিল হিসাব</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/member/deposits.php" class="nav-link <?php echo $currentScript==='deposits.php'?'active':''; ?>">
                    <i class="fas fa-money-check-alt"></i> <span>আমার জমাকৃত টাকা</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/member/expenses.php" class="nav-link <?php echo $currentScript==='expenses.php'?'active':''; ?>">
                    <i class="fas fa-receipt"></i> <span>বাজার ও বিশেষ খরচ</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/member/balance.php" class="nav-link <?php echo $currentScript==='balance.php'?'active':''; ?>">
                    <i class="fas fa-balance-scale"></i> <span>আমার ফাইনাল ব্যালেন্স</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/member/report.php" class="nav-link <?php echo $currentScript==='report.php'?'active':''; ?>">
                    <i class="fas fa-file-pdf"></i> <span>রিপোর্ট ডাউনলোড</span>
                </a>
            </li>
        <?php endif; ?>
    </ul>
</aside>
