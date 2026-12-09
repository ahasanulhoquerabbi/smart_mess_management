<?php
/**
 * Application Constants with House Admin Granular Permissions
 * Smart House & Mess Management System
 */

// Timezone & Currency
define('APP_TIMEZONE', 'Asia/Dhaka');
define('CURRENCY_SYMBOL', '৳');
define('CURRENCY_CODE', 'BDT');

// Roles
define('ROLE_SUPER_ADMIN', 1);
define('ROLE_HOUSE_ADMIN', 2);
define('ROLE_MANAGER', 3);
define('ROLE_MEMBER', 4);
define('ROLE_SUPPORT_ADMIN', 5);

// Role Names
define('ROLE_NAME_SUPER_ADMIN', 'super_admin');
define('ROLE_NAME_HOUSE_ADMIN', 'house_admin');
define('ROLE_NAME_MANAGER', 'manager');
define('ROLE_NAME_MEMBER', 'member');
define('ROLE_NAME_SUPPORT_ADMIN', 'support_admin');

// House Admin Permissions List (Controlled by Super Admin & Support Admin)
define('PERMISSIONS_HOUSE_ADMIN', [
    'house_settings_manage' => 'হাউস সেটিংস পরিচালনা (নাম, রুলস)',
    'manager_assign_manage' => 'মেস ম্যানেজার নিয়োগ ও পারমিশন কন্ট্রোল',
    'member_membership_manage' => 'মেম্বারশিপ পরিচালনা (মেম্বার যোগ ও এডিট)',
    'meal_manage' => 'মিল ম্যানেজমেন্ট পরিচালনা',
    'deposit_manage' => 'জমা টাকা গ্রহণ ও সেটেলমেন্ট পরিচালনা',
    'bazar_expense_manage' => 'বাজার ও সাধারণ খরচ পরিচালনা',
    'extra_expense_manage' => 'বিশেষ খরচ (Extra) তৈরি ও বন্টন',
    'cash_book_view' => 'ক্যাশ বুক (Cash Book) পর্যবেক্ষণ',
    'month_lock_manage' => 'মাসিক হিসাব লক ও আনলক পরিচালনা',
    'reports_export_manage' => 'হাউস রিপোর্ট দেখা ও পিডিএফ এক্সপোর্ট'
]);

// Support Admin Permissions List
define('PERMISSIONS_SUPPORT_ADMIN', [
    'house_manage' => 'হাউস (Mess) তৈরি ও পরিচালনা',
    'subscription_manage' => 'সাবস্ক্রিপশন বিল গ্রহণ ও মেয়াদ বৃদ্ধি',
    'house_admin_manage' => 'হাউস এডমিন অ্যাকাউন্ট তৈরি ও পারমিশন',
    'manager_manage' => 'ম্যানেজারদের মেয়াদ ও তথ্য পরিচালনা',
    'member_manage' => 'সকল মেসের সদস্য তথ্য পর্যবেক্ষণ',
    'reports_view' => 'সকল মেস রিপোর্ট ও পিডিএফ প্রিন্ট',
    'combined_accounting_view' => 'কম্বাইন্ড অ্যাকাউন্টিং দেখা',
    'activity_log_view' => 'সিস্টেম অ্যাক্টিভিটি লগ দেখা',
    'backup_manage' => 'ডাটাবেস ব্যাকআপ নেওয়া'
]);

// Manager Permissions List
define('PERMISSIONS_LIST', [
    // Member Management
    'member_view' => 'সদস্য তালিকা দেখুন',
    'member_add' => 'নতুন সদস্য যুক্ত করুন',
    'member_edit' => 'সদস্য তথ্য এডিট করুন',
    'member_delete' => 'সদস্য ডিসেবল / ডিলিট করুন',

    // Meal Management
    'meal_view' => 'মিল হিসাব দেখুন',
    'meal_add' => 'মিল এন্ট্রি করুন',
    'meal_edit' => 'মিল সংশোধন করুন',
    'meal_delete' => 'মিল মুছুন',

    // Deposit Management
    'deposit_view' => 'জমা তালিকা দেখুন',
    'deposit_add' => 'জমা যুক্ত করুন',
    'deposit_edit' => 'জমা এডিট করুন',
    'deposit_delete' => 'জমা বাতিল করুন',

    // Expense Management
    'expense_view' => 'বাজার/খরচ দেখুন',
    'expense_add' => 'বাজার/খরচ এন্ট্রি করুন',
    'expense_edit' => 'খরচ এডিট করুন',
    'expense_delete' => 'খরচ বাতিল করুন',

    // Extra Expense
    'extra_expense_view' => 'বিশেষ খরচ দেখুন',
    'extra_expense_create' => 'বিশেষ খরচ তৈরি করুন',
    'extra_expense_edit' => 'বিশেষ খরচ এডিট করুন',
    'extra_expense_delete' => 'বিশেষ খরচ বাতিল করুন',
    'extra_expense_assign' => 'সদস্যদের খরচ বন্টন করুন',

    // Accounting
    'accounting_view' => 'মাসিক হিসাব দেখুন',
    'accounting_balance_view' => 'সদস্যদের ব্যালেন্স দেখুন',
    'accounting_edit' => 'হিসাব এডিট করুন',
    'accounting_lock' => 'মাসিক হিসাব লক করুন',
    'accounting_unlock' => 'মাসিক হিসাব আনলক করুন',

    // Reports
    'report_daily' => 'দৈনিক রিপোর্ট',
    'report_monthly' => 'মাসিক রিপোর্ট',
    'report_member' => 'সদস্য ভিত্তিক রিপোর্ট',
    'report_pdf' => 'পিডিএফ ডাউনলোড',
    'report_excel' => 'এক্সেল এক্সপোর্ট',

    // Settings
    'settings_meal' => 'মিল সেটিং পরিচালনা',
    'settings_expense_cat' => 'খরচ ক্যাটাগরি পরিচালনা',
    'settings_house' => 'হাউস সেটিংস পরিচালনা'
]);

// Default Session Timeout (30 Minutes)
define('SESSION_TIMEOUT', 1800);
