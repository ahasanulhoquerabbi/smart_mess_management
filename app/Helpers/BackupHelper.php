<?php
/**
 * Pure PHP Database Backup & Restore Helper
 * Smart House & Mess Management System (InfinityFree Compatible)
 */

namespace App\Helpers;

use PDO;

class BackupHelper {

    // Create Backup SQL File
    public static function createBackup(int $userId): array {
        $db = Database::getInstance();
        $tables = [];

        $result = $db->query("SHOW TABLES");
        while ($row = $result->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }

        $sql = "-- SMART HOUSE & MESS MANAGEMENT SYSTEM DATABASE BACKUP\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

        foreach ($tables as $table) {
            // Drop & Create Table Structure
            $sql .= "DROP TABLE IF EXISTS `$table`;\n";
            $createTableStmt = $db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
            $sql .= $createTableStmt[1] . ";\n\n";

            // Insert Data Rows
            $rows = $db->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
            if (count($rows) > 0) {
                foreach ($rows as $row) {
                    $keys = array_keys($row);
                    $escapedKeys = array_map(fn($k) => "`$k`", $keys);
                    $values = array_values($row);
                    $escapedValues = array_map(function($v) use ($db) {
                        if ($v === null) return 'NULL';
                        return $db->quote($v);
                    }, $values);

                    $sql .= "INSERT INTO `$table` (" . implode(', ', $escapedKeys) . ") VALUES (" . implode(', ', $escapedValues) . ");\n";
                }
                $sql .= "\n";
            }
        }

        $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";

        // Save File
        $backupDir = ROOT_PATH . '/backups';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $filename = 'backup_' . date('Y-m-d_H-i-s') . '_' . uniqid() . '.sql';
        $filePath = $backupDir . '/' . $filename;

        file_put_contents($filePath, $sql);
        $fileSize = FormatHelper::bnNum(round(filesize($filePath) / 1024, 2)) . ' KB';

        // Log in DB
        $stmt = $db->prepare("INSERT INTO backups (filename, filepath, filesize, created_by, created_at) VALUES (:fn, :fp, :fs, :cb, NOW())");
        $stmt->execute([
            ':fn' => $filename,
            ':fp' => 'backups/' . $filename,
            ':fs' => $fileSize,
            ':cb' => $userId
        ]);

        return [
            'success' => true,
            'filename' => $filename,
            'filesize' => $fileSize
        ];
    }

    // Restore Backup SQL File
    public static function restoreBackup(string $filePath): bool {
        if (!file_exists($filePath)) {
            return false;
        }

        $sql = file_get_contents($filePath);
        if (empty($sql)) {
            return false;
        }

        $db = Database::getInstance();
        $db->exec("SET FOREIGN_KEY_CHECKS = 0");

        // Split SQL statements
        $queries = explode(";\n", $sql);
        foreach ($queries as $query) {
            $query = trim($query);
            if (!empty($query)) {
                $db->exec($query);
            }
        }

        $db->exec("SET FOREIGN_KEY_CHECKS = 1");
        return true;
    }
}
