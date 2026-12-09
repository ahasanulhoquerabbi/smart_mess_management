<?php
/**
 * Activity Log Helper
 * Smart House & Mess Management System
 */

namespace App\Helpers;

use PDO;

class ActivityLogger {

    public static function log(string $action, string $module, $oldData = null, $newData = null, ?int $houseId = null, ?int $userId = null): void {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("INSERT INTO activity_logs (user_id, house_id, action, module, old_data, new_data, ip_address, created_at)
                                  VALUES (:user_id, :house_id, :action, :module, :old_data, :new_data, :ip_address, NOW())");

            $uid = $userId ?? AuthHelper::getUserId();
            $hid = $houseId ?? AuthHelper::getHouseId();
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

            $stmt->execute([
                ':user_id' => $uid > 0 ? $uid : null,
                ':house_id' => $hid > 0 ? $hid : null,
                ':action' => $action,
                ':module' => $module,
                ':old_data' => $oldData !== null ? json_encode($oldData, JSON_UNESCAPED_UNICODE) : null,
                ':new_data' => $newData !== null ? json_encode($newData, JSON_UNESCAPED_UNICODE) : null,
                ':ip_address' => $ip
            ]);
        } catch (\Exception $e) {
            // Silence logger errors to prevent breaking main transaction
            error_log("ActivityLogger Error: " . $e->getMessage());
        }
    }
}
