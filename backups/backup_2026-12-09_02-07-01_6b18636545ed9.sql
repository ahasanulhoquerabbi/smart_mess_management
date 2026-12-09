-- SMART HOUSE & MESS MANAGEMENT SYSTEM DATABASE BACKUP
-- Generated: 2026-12-09 02:07:01

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `house_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `module` varchar(100) NOT NULL,
  `old_data` longtext DEFAULT NULL,
  `new_data` longtext DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('1', '2', NULL, 'login_success', 'auth', NULL, '{\"user_id\":2}', '127.0.0.1', '2026-12-09 01:13:24');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('2', '2', NULL, 'login_success', 'auth', NULL, '{\"user_id\":2}', '::1', '2026-12-09 01:14:46');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('3', '2', NULL, 'house_create', 'houses', NULL, '{\"id\":\"1\",\"name\":\"test hiuse\"}', '127.0.0.1', '2026-12-09 01:33:37');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('4', '2', NULL, 'house_admin_create', 'users', NULL, '{\"user_id\":\"3\",\"house_id\":1}', '127.0.0.1', '2026-12-09 01:34:40');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('5', '2', NULL, 'logout', 'auth', NULL, '{\"user_id\":2}', '127.0.0.1', '2026-12-09 01:35:05');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('6', '3', '1', 'login_success', 'auth', NULL, '{\"user_id\":3}', '127.0.0.1', '2026-12-09 01:35:21');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('7', '3', '1', 'meal_batch_save', 'meals', NULL, '{\"date\":\"2026-12-09\"}', '127.0.0.1', '2026-12-09 01:36:21');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('8', '3', '1', 'house_settings_update', 'house', NULL, '{\"name\":\"test house\"}', '127.0.0.1', '2026-12-09 01:49:58');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('9', '3', '1', 'member_create', 'members', NULL, '{\"id\":\"4\",\"name\":\"member1@gmail.com\"}', '127.0.0.1', '2026-12-09 01:52:37');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('10', '3', '1', 'meal_batch_save', 'meals', NULL, '{\"date\":\"2026-12-09\"}', '127.0.0.1', '2026-12-09 01:54:16');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('11', '3', '1', 'meal_batch_save', 'meals', NULL, '{\"date\":\"2026-12-09\"}', '127.0.0.1', '2026-12-09 01:54:21');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('12', '3', '1', 'meal_batch_save', 'meals', NULL, '{\"date\":\"2026-12-09\"}', '127.0.0.1', '2026-12-09 01:54:28');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('13', '3', '1', 'manager_create', 'users', NULL, '{\"id\":\"5\"}', '127.0.0.1', '2026-12-09 01:55:52');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('14', '3', '1', 'logout', 'auth', NULL, '{\"user_id\":3}', '127.0.0.1', '2026-12-09 01:57:55');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('15', '5', '1', 'login_success', 'auth', NULL, '{\"user_id\":5}', '127.0.0.1', '2026-12-09 01:58:14');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('16', '5', '1', 'logout', 'auth', NULL, '{\"user_id\":5}', '127.0.0.1', '2026-12-09 01:59:02');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('17', NULL, NULL, 'login_failed', 'auth', NULL, '{\"login_input\":\"member@gmail.com\"}', '127.0.0.1', '2026-12-09 01:59:14');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('18', '4', '1', 'login_success', 'auth', NULL, '{\"user_id\":4}', '127.0.0.1', '2026-12-09 01:59:31');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('19', '4', '1', 'logout', 'auth', NULL, '{\"user_id\":4}', '127.0.0.1', '2026-12-09 02:05:21');
INSERT INTO `activity_logs` (`id`, `user_id`, `house_id`, `action`, `module`, `old_data`, `new_data`, `ip_address`, `created_at`) VALUES ('20', '2', NULL, 'login_success', 'auth', NULL, '{\"user_id\":2}', '127.0.0.1', '2026-12-09 02:05:29');

DROP TABLE IF EXISTS `backups`;
CREATE TABLE `backups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) NOT NULL,
  `filepath` varchar(255) NOT NULL,
  `filesize` varchar(50) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cash_transactions`;
CREATE TABLE `cash_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `type` enum('cash_in','cash_out') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `transaction_date` date NOT NULL,
  `category` varchar(100) NOT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `person_in_charge` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `house_id` (`house_id`),
  CONSTRAINT `cash_transactions_ibfk_1` FOREIGN KEY (`house_id`) REFERENCES `houses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `deposits`;
CREATE TABLE `deposits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `deposit_date` date NOT NULL,
  `accounting_month` varchar(7) NOT NULL,
  `payment_method` enum('cash','bkash','nagad','bank','other') NOT NULL DEFAULT 'cash',
  `transaction_id` varchar(100) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `received_by` int(11) NOT NULL,
  `status` enum('active','cancelled') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `house_id` (`house_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `deposits_ibfk_1` FOREIGN KEY (`house_id`) REFERENCES `houses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `deposits_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `expense_categories`;
CREATE TABLE `expense_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('bazar','general','extra') NOT NULL DEFAULT 'bazar',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `expense_categories` (`id`, `house_id`, `name`, `type`, `created_at`) VALUES ('1', NULL, 'চাল (Rice)', 'bazar', '2026-12-09 01:05:08');
INSERT INTO `expense_categories` (`id`, `house_id`, `name`, `type`, `created_at`) VALUES ('2', NULL, 'মাছ (Fish)', 'bazar', '2026-12-09 01:05:08');
INSERT INTO `expense_categories` (`id`, `house_id`, `name`, `type`, `created_at`) VALUES ('3', NULL, 'মাংস (Meat)', 'bazar', '2026-12-09 01:05:08');
INSERT INTO `expense_categories` (`id`, `house_id`, `name`, `type`, `created_at`) VALUES ('4', NULL, 'সবজি (Vegetables)', 'bazar', '2026-12-09 01:05:08');
INSERT INTO `expense_categories` (`id`, `house_id`, `name`, `type`, `created_at`) VALUES ('5', NULL, 'তেল ও মসলা (Oil & Spices)', 'bazar', '2026-12-09 01:05:08');
INSERT INTO `expense_categories` (`id`, `house_id`, `name`, `type`, `created_at`) VALUES ('6', NULL, 'মুদি সওদা (Grocery)', 'bazar', '2026-12-09 01:05:08');
INSERT INTO `expense_categories` (`id`, `house_id`, `name`, `type`, `created_at`) VALUES ('7', NULL, 'গ্যাস বিল (Gas Bill)', 'extra', '2026-12-09 01:05:08');
INSERT INTO `expense_categories` (`id`, `house_id`, `name`, `type`, `created_at`) VALUES ('8', NULL, 'বিদ্যুৎ বিল (Electricity Bill)', 'extra', '2026-12-09 01:05:08');
INSERT INTO `expense_categories` (`id`, `house_id`, `name`, `type`, `created_at`) VALUES ('9', NULL, 'পানি বিল (Water Bill)', 'extra', '2026-12-09 01:05:08');
INSERT INTO `expense_categories` (`id`, `house_id`, `name`, `type`, `created_at`) VALUES ('10', NULL, 'ইন্টারনেট বিল (Internet Bill)', 'extra', '2026-12-09 01:05:08');
INSERT INTO `expense_categories` (`id`, `house_id`, `name`, `type`, `created_at`) VALUES ('11', NULL, 'বাড়ি ভাড়া (House Rent)', 'extra', '2026-12-09 01:05:08');
INSERT INTO `expense_categories` (`id`, `house_id`, `name`, `type`, `created_at`) VALUES ('12', NULL, 'বুয়া / পরিচ্ছন্নতা (Cleaning/Cook)', 'extra', '2026-12-09 01:05:08');
INSERT INTO `expense_categories` (`id`, `house_id`, `name`, `type`, `created_at`) VALUES ('13', NULL, 'অন্যান্য খরচ (Other Expense)', 'general', '2026-12-09 01:05:08');

DROP TABLE IF EXISTS `expenses`;
CREATE TABLE `expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `expense_date` date NOT NULL,
  `accounting_month` varchar(7) NOT NULL,
  `paid_by` int(11) NOT NULL,
  `bought_by` int(11) DEFAULT NULL,
  `receipt_image` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','cancelled') NOT NULL DEFAULT 'active',
  `created_by` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `house_id` (`house_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`house_id`) REFERENCES `houses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `expenses_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `expense_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `extra_expense_members`;
CREATE TABLE `extra_expense_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `extra_expense_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `assigned_amount` decimal(10,2) NOT NULL,
  `is_paid` tinyint(1) NOT NULL DEFAULT 0,
  `paid_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `extra_expense_id` (`extra_expense_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `extra_expense_members_ibfk_1` FOREIGN KEY (`extra_expense_id`) REFERENCES `extra_expenses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `extra_expense_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `extra_expenses`;
CREATE TABLE `extra_expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `expense_date` date NOT NULL,
  `accounting_month` varchar(7) NOT NULL,
  `distribution_type` enum('equal','fixed','percentage','custom') NOT NULL DEFAULT 'equal',
  `description` text DEFAULT NULL,
  `receipt_image` varchar(255) DEFAULT NULL,
  `status` enum('active','cancelled') NOT NULL DEFAULT 'active',
  `created_by` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `house_id` (`house_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `extra_expenses_ibfk_1` FOREIGN KEY (`house_id`) REFERENCES `houses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `extra_expenses_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `expense_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `house_admins`;
CREATE TABLE `house_admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `assigned_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `house_id` (`house_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `house_admins_ibfk_1` FOREIGN KEY (`house_id`) REFERENCES `houses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `house_admins_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `house_admins` (`id`, `house_id`, `user_id`, `assigned_at`) VALUES ('1', '1', '3', '2026-12-09 01:34:40');

DROP TABLE IF EXISTS `houses`;
CREATE TABLE `houses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `address` text NOT NULL,
  `phone` varchar(20) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `opening_cash_balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `houses` (`id`, `name`, `address`, `phone`, `logo`, `description`, `opening_cash_balance`, `status`, `created_by`, `created_at`, `updated_at`) VALUES ('1', 'test house', 'na', '01700000000', NULL, 'nothing', '0.00', 'active', '2', '2026-12-09 01:33:37', '2026-12-09 01:49:58');

DROP TABLE IF EXISTS `manager_permissions`;
CREATE TABLE `manager_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `house_id` int(11) NOT NULL,
  `permission_key` varchar(100) NOT NULL,
  `is_granted` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_house_perm` (`user_id`,`house_id`,`permission_key`),
  KEY `house_id` (`house_id`),
  CONSTRAINT `manager_permissions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `manager_permissions_ibfk_2` FOREIGN KEY (`house_id`) REFERENCES `houses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('1', '5', '1', 'member_view', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('2', '5', '1', 'member_add', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('3', '5', '1', 'member_edit', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('4', '5', '1', 'member_delete', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('5', '5', '1', 'meal_view', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('6', '5', '1', 'meal_add', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('7', '5', '1', 'meal_edit', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('8', '5', '1', 'meal_delete', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('9', '5', '1', 'deposit_view', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('10', '5', '1', 'deposit_add', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('11', '5', '1', 'deposit_edit', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('12', '5', '1', 'deposit_delete', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('13', '5', '1', 'expense_view', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('14', '5', '1', 'expense_add', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('15', '5', '1', 'expense_edit', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('16', '5', '1', 'expense_delete', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('17', '5', '1', 'extra_expense_view', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('18', '5', '1', 'extra_expense_create', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('19', '5', '1', 'extra_expense_edit', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('20', '5', '1', 'extra_expense_delete', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('21', '5', '1', 'extra_expense_assign', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('22', '5', '1', 'accounting_view', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('23', '5', '1', 'accounting_balance_view', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('24', '5', '1', 'accounting_edit', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('25', '5', '1', 'accounting_lock', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('26', '5', '1', 'accounting_unlock', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('27', '5', '1', 'report_daily', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('28', '5', '1', 'report_monthly', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('29', '5', '1', 'report_member', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('30', '5', '1', 'report_pdf', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('31', '5', '1', 'report_excel', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('32', '5', '1', 'settings_meal', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('33', '5', '1', 'settings_expense_cat', '1');
INSERT INTO `manager_permissions` (`id`, `user_id`, `house_id`, `permission_key`, `is_granted`) VALUES ('34', '5', '1', 'settings_house', '1');

DROP TABLE IF EXISTS `manager_validities`;
CREATE TABLE `manager_validities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `house_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `duration_type` enum('1_month','3_months','6_months','12_months','custom','permanent') NOT NULL DEFAULT '1_month',
  `status` enum('active','expired','extended','suspended') NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `house_id` (`house_id`),
  CONSTRAINT `manager_validities_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `manager_validities_ibfk_2` FOREIGN KEY (`house_id`) REFERENCES `houses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `manager_validities` (`id`, `user_id`, `house_id`, `start_date`, `expiry_date`, `duration_type`, `status`, `notes`, `created_by`, `created_at`) VALUES ('1', '5', '1', '2026-12-09', '2027-01-09', '1_month', 'active', NULL, '3', '2026-12-09 01:55:52');

DROP TABLE IF EXISTS `meal_entries`;
CREATE TABLE `meal_entries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `meal_date` date NOT NULL,
  `breakfast` decimal(5,2) NOT NULL DEFAULT 0.00,
  `lunch` decimal(5,2) NOT NULL DEFAULT 0.00,
  `dinner` decimal(5,2) NOT NULL DEFAULT 0.00,
  `total_meal` decimal(5,2) NOT NULL DEFAULT 0.00,
  `is_vacation` tinyint(1) NOT NULL DEFAULT 0,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_meal_date` (`house_id`,`user_id`,`meal_date`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `meal_entries_ibfk_1` FOREIGN KEY (`house_id`) REFERENCES `houses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `meal_entries_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `meal_entries` (`id`, `house_id`, `user_id`, `meal_date`, `breakfast`, `lunch`, `dinner`, `total_meal`, `is_vacation`, `note`, `created_by`, `created_at`, `updated_at`) VALUES ('1', '1', '4', '2026-12-09', '1.00', '1.00', '1.00', '3.00', '0', '', '3', '2026-12-09 01:54:16', '2026-12-09 01:54:28');

DROP TABLE IF EXISTS `member_monthly_balances`;
CREATE TABLE `member_monthly_balances` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `accounting_month` varchar(7) NOT NULL,
  `total_meals` decimal(10,2) NOT NULL DEFAULT 0.00,
  `meal_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `extra_expense_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `other_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_deposit` decimal(10,2) NOT NULL DEFAULT 0.00,
  `previous_balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `final_balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `house_user_month` (`house_id`,`user_id`,`accounting_month`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `member_monthly_balances_ibfk_1` FOREIGN KEY (`house_id`) REFERENCES `houses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `member_monthly_balances_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `member_monthly_balances` (`id`, `house_id`, `user_id`, `accounting_month`, `total_meals`, `meal_cost`, `extra_expense_cost`, `other_cost`, `total_cost`, `total_deposit`, `previous_balance`, `final_balance`, `updated_at`) VALUES ('1', '1', '4', '2026-12', '3.00', '0.00', '0.00', '0.00', '0.00', '0.00', '0.00', '0.00', '2026-12-09 02:06:31');

DROP TABLE IF EXISTS `member_vacations`;
CREATE TABLE `member_vacations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `house_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `house_id` (`house_id`),
  CONSTRAINT `member_vacations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `member_vacations_ibfk_2` FOREIGN KEY (`house_id`) REFERENCES `houses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `monthly_cycles`;
CREATE TABLE `monthly_cycles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `month` int(11) NOT NULL,
  `month_name` varchar(50) NOT NULL,
  `total_meals` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_bazar_expense` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_general_expense` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_extra_expense` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_deposits` decimal(10,2) NOT NULL DEFAULT 0.00,
  `calculated_meal_rate` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `status` enum('open','locked') NOT NULL DEFAULT 'open',
  `locked_at` datetime DEFAULT NULL,
  `locked_by` int(11) DEFAULT NULL,
  `unlocked_reason` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `house_year_month` (`house_id`,`year`,`month`),
  CONSTRAINT `monthly_cycles_ibfk_1` FOREIGN KEY (`house_id`) REFERENCES `houses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `monthly_cycles` (`id`, `house_id`, `year`, `month`, `month_name`, `total_meals`, `total_bazar_expense`, `total_general_expense`, `total_extra_expense`, `total_deposits`, `calculated_meal_rate`, `status`, `locked_at`, `locked_by`, `unlocked_reason`, `created_at`, `updated_at`) VALUES ('3', '1', '2026', '12', 'ডিসেম্বর ২০২৬', '3.00', '0.00', '0.00', '0.00', '0.00', '0.0000', 'open', NULL, NULL, NULL, '2026-12-09 01:35:29', '2026-12-09 01:54:16');

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `house_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'info',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('1', 'super_admin', 'সুপার এডমিন', 'সিস্টেমের সম্পূর্ণ নিয়ন্ত্রণ ও সকল হাউসের এক্সেস', '2026-12-09 01:05:08');
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('2', 'house_admin', 'হাউস এডমিন', 'নির্দিষ্ট হাউসের প্রশাসনিক দায়িত্ব', '2026-12-09 01:05:08');
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('3', 'manager', 'ম্যানেজার', 'মেস পরিচালনা, মিল ও বাজার হিসাব পরিচালনা', '2026-12-09 01:05:08');
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `created_at`) VALUES ('4', 'member', 'মেম্বার', 'মেসের সাধারণ সদস্য', '2026-12-09 01:05:08');

DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) DEFAULT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `house_key` (`house_id`,`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_id` int(11) NOT NULL,
  `house_id` int(11) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `mobile` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `joining_date` date NOT NULL,
  `leaving_date` date DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `emergency_contact` varchar(50) DEFAULT NULL,
  `opening_balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `username` (`username`),
  KEY `role_id` (`role_id`),
  KEY `house_id` (`house_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `users_ibfk_2` FOREIGN KEY (`house_id`) REFERENCES `houses` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `role_id`, `house_id`, `full_name`, `mobile`, `email`, `username`, `password`, `joining_date`, `leaving_date`, `profile_image`, `emergency_contact`, `opening_balance`, `status`, `created_at`, `updated_at`) VALUES ('1', '1', NULL, 'Super Admin', '01700000000', 'admin@mess.com', 'admin', '$2y$12$izvEfooxVaOQqGSTBS6xuOxFoOuzdZObOepZTZF5TFIKAvA2AB.Bi', '2026-12-09', NULL, NULL, NULL, '0.00', 'active', '2026-12-09 01:06:06', '2026-12-09 01:06:06');
INSERT INTO `users` (`id`, `role_id`, `house_id`, `full_name`, `mobile`, `email`, `username`, `password`, `joining_date`, `leaving_date`, `profile_image`, `emergency_contact`, `opening_balance`, `status`, `created_at`, `updated_at`) VALUES ('2', '1', NULL, 'Super Admin', '01700000000', 'test@gmail.com', 'test@gmail.com', '$2y$12$eG2ZqqFivVmb9T7IWIYm7ODYvYHYT/2dwBXZdCaD1gWPrKOqrFjbq', '2026-12-09', NULL, NULL, NULL, '0.00', 'active', '2026-12-09 01:12:48', '2026-12-09 01:12:48');
INSERT INTO `users` (`id`, `role_id`, `house_id`, `full_name`, `mobile`, `email`, `username`, `password`, `joining_date`, `leaving_date`, `profile_image`, `emergency_contact`, `opening_balance`, `status`, `created_at`, `updated_at`) VALUES ('3', '2', '1', 'rohim', '0170000000', 'admin@gmail.com', 'admin@gmail.com', '$2y$10$BezSf.Um1GI/2Rh7CyNK/.sRfIg9m7WnNiQVTGcWzMMTjvkFKwC2.', '2026-12-09', NULL, NULL, NULL, '0.00', 'active', '2026-12-09 01:34:40', '2026-12-09 01:34:40');
INSERT INTO `users` (`id`, `role_id`, `house_id`, `full_name`, `mobile`, `email`, `username`, `password`, `joining_date`, `leaving_date`, `profile_image`, `emergency_contact`, `opening_balance`, `status`, `created_at`, `updated_at`) VALUES ('4', '4', '1', 'member1@gmail.com', '0170000000', 'member1@gmail.com', 'member1@gmail.com', '$2y$10$tbcDUKq9R1yWMEdSCxJoTeDPwLIMxHDehRKBySKJwbaYTXgRKmCSi', '2026-12-09', NULL, NULL, '', '0.00', 'active', '2026-12-09 01:52:37', '2026-12-09 01:52:37');
INSERT INTO `users` (`id`, `role_id`, `house_id`, `full_name`, `mobile`, `email`, `username`, `password`, `joining_date`, `leaving_date`, `profile_image`, `emergency_contact`, `opening_balance`, `status`, `created_at`, `updated_at`) VALUES ('5', '3', '1', 'manager', '0170000000', 'manager1@gmail.com', 'manager1@gmail.com', '$2y$10$vKQWtAn3udkvSRjZ6ADkU.ZuiTSScK0nEkM4Vqsyk5urHJCVm1RjK', '2026-12-09', NULL, NULL, NULL, '0.00', 'active', '2026-12-09 01:55:52', '2026-12-09 01:55:52');

SET FOREIGN_KEY_CHECKS = 1;
