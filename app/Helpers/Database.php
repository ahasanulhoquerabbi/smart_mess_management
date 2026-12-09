<?php
/**
 * Database Singleton Helper with Automatic Live Schema Synchronization
 * Smart House & Mess Management System
 */

namespace App\Helpers;

use PDO;
use PDOException;

class Database {
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            if (!defined('DB_HOST') || empty(DB_HOST) || !defined('DB_NAME') || empty(DB_NAME)) {
                $installerUrl = defined('BASE_URL') ? BASE_URL . "/installation/index.php" : "installation/index.php";
                die("<div style='padding:40px; font-family:sans-serif; color:#0c5460; background:#d1ecf1; border:1px solid #bee5eb; border-radius:8px; margin:50px auto; max-width:600px; text-align:center;'>
                    <h3>ডাটাবেস কনফিগারেশন সেটআপ করা হয়নি!</h3>
                    <p>অনুগ্রহ করে ইনস্টলেশন উইজার্ড থেকে ডাটাবেস সংযোগ কনফিগার করুন।</p>
                    <a href='{$installerUrl}' style='display:inline-block; margin-top:15px; padding:12px 25px; background:#0d6efd; color:#fff; text-decoration:none; border-radius:6px; font-weight:bold;'>ইনস্টলেশন উইজার্ডে যান -></a>
                </div>");
            }

            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
                self::$instance->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
                self::autoSyncSchema(self::$instance);
            } catch (PDOException $e) {
                $installerUrl = defined('BASE_URL') ? BASE_URL . "/installation/index.php" : "installation/index.php";
                die("<div style='padding:40px; font-family:sans-serif; color:#721c24; background:#f8d7da; border:1px solid #f5c6cb; border-radius:8px; margin:50px auto; max-width:650px;'>
                    <h3 style='margin-top:0;'>ডাটাবেস কানেকশন ত্রুটি!</h3>
                    <p>ডাটাবেসের সাথে সংযোগ স্থাপন করা সম্ভব হচ্ছে না। আপনার MySQL Host, Database Name, Username অথবা Password ভুল হতে পারে।</p>
                    <small style='display:block; padding:10px; background:#fff; border-radius:4px; margin:10px 0;'>Error: " . htmlspecialchars($e->getMessage()) . "</small>
                    <a href='{$installerUrl}' style='display:inline-block; margin-top:15px; padding:12px 25px; background:#0d6efd; color:#fff; text-decoration:none; border-radius:6px; font-weight:bold;'>ইনস্টলেশন উইজার্ডে যান -></a>
                </div>");
            }
        }
        return self::$instance;
    }

    /**
     * Auto Sync Live Database Tables Schema (Failsafe for Missing Tables)
     */
    private static function autoSyncSchema(PDO $pdo): void {
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `month_locks` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

            $pdo->exec("CREATE TABLE IF NOT EXISTS `monthly_final_balances` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

            $pdo->exec("CREATE TABLE IF NOT EXISTS `notices` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `house_id` INT NOT NULL,
                `title` VARCHAR(255) NOT NULL,
                `content` TEXT NOT NULL,
                `notice_type` ENUM('info', 'warning', 'danger', 'success') DEFAULT 'info',
                `is_active` TINYINT(1) DEFAULT 1,
                `created_by` INT NOT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (`house_id`) REFERENCES `houses`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        } catch (\Throwable $e) {
            // Silently handle if table already exists or foreign key exists
        }
    }
}
