-- SMART HOUSE & MESS MANAGEMENT SYSTEM
-- Database Schema for MySQL / MariaDB (PDO Compatible)

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Roles Table
CREATE TABLE IF NOT EXISTS `roles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `display_name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `roles` (`id`, `name`, `display_name`, `description`) VALUES
(1, 'super_admin', 'সুপার এডমিন', 'সিস্টেমের সম্পূর্ণ নিয়ন্ত্রণ ও সকল হাউসের এক্সেস'),
(2, 'house_admin', 'হাউস এডমিন', 'নির্দিষ্ট হাউসের প্রশাসনিক দায়িত্ব'),
(3, 'manager', 'ম্যানেজার', 'মেস পরিচালনা, মিল ও বাজার হিসাব পরিচালনা'),
(4, 'member', 'মেম্বার', 'মেসের সাধারণ সদস্য');

-- 2. Houses Table
CREATE TABLE IF NOT EXISTS `houses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `address` TEXT NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `logo` VARCHAR(255) NULL,
  `description` TEXT NULL,
  `opening_cash_balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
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
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `joining_date` DATE NOT NULL,
  `leaving_date` DATE NULL,
  `profile_image` VARCHAR(255) NULL,
  `blood_group` VARCHAR(10) NULL,
  `last_donation_date` DATE NULL,
  `emergency_contact` VARCHAR(50) NULL,
  `opening_balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. House Admins Mapping
CREATE TABLE IF NOT EXISTS `house_admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `assigned_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Manager Validities Table
CREATE TABLE IF NOT EXISTS `manager_validities` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `house_id` INT NOT NULL,
  `start_date` DATE NOT NULL,
  `expiry_date` DATE NULL,
  `duration_type` ENUM('1_month', '3_months', '6_months', '12_months', 'custom', 'permanent') NOT NULL DEFAULT '1_month',
  `status` ENUM('active', 'expired', 'extended', 'suspended') NOT NULL DEFAULT 'active',
  `notes` TEXT NULL,
  `created_by` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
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
  UNIQUE KEY `user_house_perm` (`user_id`, `house_id`, `permission_key`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Monthly Cycles Table
CREATE TABLE IF NOT EXISTS `monthly_cycles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NOT NULL,
  `year` INT NOT NULL,
  `month` INT NOT NULL,
  `month_name` VARCHAR(50) NOT NULL,
  `total_meals` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_bazar_expense` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_general_expense` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_extra_expense` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_deposits` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `calculated_meal_rate` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
  `status` ENUM('open', 'locked') NOT NULL DEFAULT 'open',
  `locked_at` DATETIME NULL,
  `locked_by` INT NULL,
  `unlocked_reason` TEXT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `house_year_month` (`house_id`, `year`, `month`),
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
  `category_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `expense_date` DATE NOT NULL,
  `accounting_month` VARCHAR(7) NOT NULL,
  `paid_by` INT NOT NULL,
  `bought_by` INT NULL,
  `receipt_image` VARCHAR(255) NULL,
  `description` TEXT NULL,
  `status` ENUM('active', 'cancelled') NOT NULL DEFAULT 'active',
  `created_by` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `expense_categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Extra Expenses Table
CREATE TABLE IF NOT EXISTS `extra_expenses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NOT NULL,
  `category_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `expense_date` DATE NOT NULL,
  `accounting_month` VARCHAR(7) NOT NULL,
  `distribution_type` ENUM('equal', 'fixed', 'percentage', 'custom') NOT NULL DEFAULT 'equal',
  `description` TEXT NULL,
  `receipt_image` VARCHAR(255) NULL,
  `status` ENUM('active', 'cancelled') NOT NULL DEFAULT 'active',
  `created_by` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `expense_categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Extra Expense Member Assignments
CREATE TABLE IF NOT EXISTS `extra_expense_members` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `extra_expense_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `assigned_amount` DECIMAL(10,2) NOT NULL,
  `is_paid` TINYINT(1) NOT NULL DEFAULT 0,
  `paid_date` DATE NULL,
  FOREIGN KEY (`extra_expense_id`) REFERENCES `extra_expenses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Cash Transactions Table
CREATE TABLE IF NOT EXISTS `cash_transactions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NOT NULL,
  `type` ENUM('cash_in', 'cash_out') NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `transaction_date` DATE NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `reference_id` INT NULL,
  `reference_type` VARCHAR(50) NULL,
  `person_in_charge` INT NOT NULL,
  `description` TEXT NULL,
  `created_by` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Member Vacations Table
CREATE TABLE IF NOT EXISTS `member_vacations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `house_id` INT NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `reason` TEXT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Member Monthly Balances Table
CREATE TABLE IF NOT EXISTS `member_monthly_balances` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `accounting_month` VARCHAR(7) NOT NULL,
  `total_meals` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `meal_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `extra_expense_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `other_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_deposit` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `previous_balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `final_balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `house_user_month` (`house_id`, `user_id`, `accounting_month`),
  FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Notifications Table
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `house_id` INT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `type` VARCHAR(50) NOT NULL DEFAULT 'info',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Activity Logs Table
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `house_id` INT NULL,
  `action` VARCHAR(100) NOT NULL,
  `module` VARCHAR(100) NOT NULL,
  `old_data` LONGTEXT NULL,
  `new_data` LONGTEXT NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. Settings Table
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `house_id` INT NULL,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `house_key` (`house_id`, `setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. Backups Table
CREATE TABLE IF NOT EXISTS `backups` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `filename` VARCHAR(255) NOT NULL,
  `filepath` VARCHAR(255) NOT NULL,
  `filesize` VARCHAR(50) NOT NULL,
  `created_by` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
