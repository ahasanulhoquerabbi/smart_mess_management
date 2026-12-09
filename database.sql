<?php exit; ?>
-- Smart House & Mess Management System Schema
-- Core PHP (PDO) & MySQL Database Schema

-- 1. Roles Table
CREATE TABLE IF NOT EXISTS `roles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `display_name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `roles` (`id`, `name`, `display_name`, `description`) VALUES
(1, 'super_admin', 'সুপার এডমিন (Super Admin)', 'সার্বিক সিস্টেম ও মেস সাবস্ক্রিপশন নিয়ন্ত্রক'),
(2, 'house_admin', 'হাউস এডমিন (House Admin)', 'নির্দিষ্ট হাউসের প্রধান পলিসি ও ম্যানেজার নিয়ন্ত্রক'),
(3, 'manager', 'মেস ম্যানেজার (Manager)', 'দৈনিক মিল, জমা ও বাজার খরচ পরিচালনাকারী'),
(4, 'member', 'মেস সদস্য (Member)', 'সাধারণ মেস মেম্বার'),
(5, 'support_admin', 'সাপোর্ট এডমিন (Support Admin)', 'সুপার এডমিনের বিশেষ পারমিশনপ্রাপ্ত হেল্পডেস্ক এডমিন');

-- 2. Houses Table
CREATE TABLE IF NOT EXISTS `houses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `address` TEXT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `contact_person` VARCHAR(100) NULL,
  `description` TEXT NULL,
  `opening_cash_balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `monthly_fee` DECIMAL(10,2) NOT NULL DEFAULT 300.00,
  `subscription_status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  `subscription_expiry` DATE NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_by` INT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `role_id` INT NOT NULL,
  `house_id` INT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `mobile` VARCHAR(20) NOT NULL,
  `email` VARCHAR(100) NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `profile_image` VARCHAR(255) NULL,
  `joining_date` DATE NOT NULL,
  `blood_group` VARCHAR(5) NULL,
  `last_donation_date` DATE NULL,
  `emergency_contact` VARCHAR(100) NULL,
  `opening_balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Support Admin Permissions Table
CREATE TABLE IF NOT EXISTS `support_admin_permissions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `permission_key` VARCHAR(100) NOT NULL,
  `is_granted` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `user_perm` (`user_id`, `permission_key`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. House Admin Permissions Table
CREATE TABLE IF NOT EXISTS `house_admin_permissions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `house_id` INT NOT NULL,
  `permission_key` VARCHAR(100) NOT NULL,
  `is_granted` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `user_house_perm` (`user_id`, `house_id`, `permission_key`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Manager Permissions Table
CREATE TABLE IF NOT EXISTS `manager_permissions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `house_id` INT NOT NULL,
  `permission_key` VARCHAR(100) NOT NULL,
  `is_granted` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `user_mgr_perm` (`user_id`, `house_id`, `permission_key`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Manager Validities Table
CREATE TABLE IF NOT EXISTS `manager_validities` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `house_id` INT NOT NULL,
  `start_date` DATE NOT NULL,
  `expiry_date` DATE NULL,
  `duration_type` VARCHAR(50) NOT NULL DEFAULT '1_month',
  `status` ENUM('active', 'expired', 'settled') NOT NULL DEFAULT 'active',
  `notes` TEXT NULL,
  `created_by` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Meal Entries Table
CREATE TABLE IF NOT EXISTS `meal_entries` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `meal_date` DATE NOT NULL,
  `breakfast` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `lunch` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `dinner` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `total_meal` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `is_vacation` TINYINT(1) NOT NULL DEFAULT 0,
  `note` VARCHAR(255) NULL,
  `created_by` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `user_meal_date` (`house_id`, `user_id`, `meal_date`),
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Deposits Table
CREATE TABLE IF NOT EXISTS `deposits` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `deposit_date` DATE NOT NULL,
  `accounting_month` VARCHAR(7) NOT NULL,
  `payment_method` ENUM('cash', 'bkash', 'nagad', 'bank', 'other') NOT NULL DEFAULT 'cash',
  `transaction_id` VARCHAR(100) NULL,
  `note` TEXT NULL,
  `received_by` INT NOT NULL,
  `status` ENUM('active', 'cancelled') NOT NULL DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Due Settlements & Refund Table
CREATE TABLE IF NOT EXISTS `due_settlements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `type` ENUM('due_paid', 'refund_paid') NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `settlement_date` DATE NOT NULL,
  `accounting_month` VARCHAR(7) NOT NULL,
  `payment_method` ENUM('cash', 'bkash', 'nagad', 'bank', 'other') NOT NULL DEFAULT 'cash',
  `transaction_id` VARCHAR(100) NULL,
  `note` TEXT NULL,
  `handled_by` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Expense Categories Table
CREATE TABLE IF NOT EXISTS `expense_categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NULL,
  `name` VARCHAR(100) NOT NULL,
  `type` ENUM('bazar', 'general', 'extra') NOT NULL DEFAULT 'bazar',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `expense_categories` (`id`, `house_id`, `name`, `type`) VALUES
(1, NULL, 'চাল (Rice)', 'bazar'),
(2, NULL, 'মাছ (Fish)', 'bazar'),
(3, NULL, 'মাংস (Meat)', 'bazar'),
(4, NULL, 'সবজি (Vegetables)', 'bazar'),
(5, NULL, 'তেল ও মসলা (Oil & Spices)', 'bazar'),
(6, NULL, 'মুদি সওদা (Grocery)', 'bazar'),
(7, NULL, 'গ্যাস বিল (Gas Bill)', 'extra'),
(8, NULL, 'বিদ্যুৎ বিল (Electricity Bill)', 'extra'),
(9, NULL, 'পানি বিল (Water Bill)', 'extra'),
(10, NULL, 'ইন্টারনেট বিল (Internet Bill)', 'extra'),
(11, NULL, 'বাড়ি ভাড়া (House Rent)', 'extra'),
(12, NULL, 'বুয়া / পরিচ্ছন্নতা (Cleaning/Cook)', 'extra'),
(13, NULL, 'অন্যান্য খরচ (Other Expense)', 'general');

-- 12. Expenses Table
CREATE TABLE IF NOT EXISTS `expenses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NOT NULL,
  `category_id` INT NULL,
  `title` VARCHAR(150) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `expense_date` DATE NOT NULL,
  `accounting_month` VARCHAR(7) NOT NULL,
  `type` ENUM('bazar', 'general', 'extra') NOT NULL DEFAULT 'bazar',
  `bought_by` INT NULL,
  `voucher_no` VARCHAR(50) NULL,
  `note` TEXT NULL,
  `created_by` INT NOT NULL,
  `status` ENUM('active', 'cancelled') NOT NULL DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `expense_categories`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`bought_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Month Locks Table
CREATE TABLE IF NOT EXISTS `month_locks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NOT NULL,
  `accounting_month` VARCHAR(7) NOT NULL,
  `is_locked` TINYINT(1) NOT NULL DEFAULT 1,
  `total_meal_count` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_bazar_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `meal_rate` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
  `total_deposits` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_extra_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `locked_by` INT NOT NULL,
  `locked_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `house_month` (`house_id`, `accounting_month`),
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Monthly Final Balances Table
CREATE TABLE IF NOT EXISTS `monthly_final_balances` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `accounting_month` VARCHAR(7) NOT NULL,
  `total_meals` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `meal_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `extra_cost_share` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_deposit` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `previous_balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `final_balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('due', 'refund', 'zero') NOT NULL DEFAULT 'zero',
  `is_settled` TINYINT(1) NOT NULL DEFAULT 0,
  `settled_at` DATETIME NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `user_month_balance` (`house_id`, `user_id`, `accounting_month`),
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Activity Logs Table
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NULL,
  `user_id` INT NOT NULL,
  `action` VARCHAR(100) NOT NULL,
  `target_table` VARCHAR(50) NULL,
  `target_id` INT NULL,
  `details` TEXT NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. House Subscription Payments Table
CREATE TABLE IF NOT EXISTS `house_subscription_payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `billing_month` VARCHAR(7) NOT NULL,
  `payment_date` DATE NOT NULL,
  `duration_months` INT NOT NULL DEFAULT 1,
  `new_expiry_date` DATE NOT NULL,
  `payment_method` VARCHAR(50) NOT NULL DEFAULT 'cash',
  `transaction_id` VARCHAR(100) NULL,
  `notes` TEXT NULL,
  `recorded_by` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Notices Table
CREATE TABLE IF NOT EXISTS `notices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `content` TEXT NOT NULL,
  `notice_type` ENUM('info', 'warning', 'danger', 'success') DEFAULT 'info',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_by` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
