<?php
/**
 * Security Helper with Strict Image Upload File Size & Extension Limits
 * Smart House & Mess Management System
 */

namespace App\Helpers;

class Security {

    // Generate CSRF Token
    public static function generateCsrfToken(): string {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // Verify CSRF Token
    public static function verifyCsrfToken(?string $token): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    // Sanitize Output / Input String
    public static function sanitize(?string $data): string {
        if ($data === null) return '';
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }

    // Hash Password
    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
    }

    // Verify Password
    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }

    /**
     * Validate and Handle File Upload (Strict < 1MB / 1024KB Limit for Profile Images)
     */
    public static function uploadFile(array $file, string $targetDir, array $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'], int $maxSizeBytes = 1048576): ?string {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        // Enforce 1MB (1,048,576 bytes / 1024 KB) Limit
        if ($file['size'] > $maxSizeBytes) {
            return null;
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions)) {
            return null;
        }

        // Verify valid image MIME type
        $imageInfo = @getimagesize($file['tmp_name']);
        if ($imageInfo === false && in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
            return null;
        }

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $newFileName = uniqid('img_', true) . '.' . $extension;
        $destination = rtrim($targetDir, '/') . '/' . $newFileName;

        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return $newFileName;
        }

        return null;
    }
}
