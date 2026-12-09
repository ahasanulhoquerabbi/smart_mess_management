<?php
/**
 * Internal Notification System Helper
 * Smart House & Mess Management System
 */

namespace App\Helpers;

use PDO;

class NotificationHelper {

    public static function create(?int $userId, ?int $houseId, string $title, string $message, string $type = 'info'): void {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("INSERT INTO notifications (user_id, house_id, title, message, type, is_read, created_at)
                                  VALUES (:uid, :hid, :title, :msg, :type, 0, NOW())");
            $stmt->execute([
                ':uid' => $userId,
                ':hid' => $houseId,
                ':title' => $title,
                ':msg' => $message,
                ':type' => $type
            ]);
        } catch (\Exception $e) {
            error_log("NotificationHelper Error: " . $e->getMessage());
        }
    }

    public static function getUserUnreadCount(int $userId, ?int $houseId = null): int {
        $db = Database::getInstance();
        $sql = "SELECT COUNT(*) as unread FROM notifications WHERE (user_id = :uid OR user_id IS NULL)";
        $params = [':uid' => $userId];
        if ($houseId) {
            $sql .= " AND (house_id = :hid OR house_id IS NULL)";
            $params[':hid'] = $houseId;
        }
        $sql .= " AND is_read = 0";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return (int)($stmt->fetch()['unread'] ?? 0);
    }
}
