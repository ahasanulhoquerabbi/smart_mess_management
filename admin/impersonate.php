<?php
/**
 * Super Admin Impersonation / One-Click Auto-Login Helper
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::initSession();

$action = $_GET['action'] ?? 'start';
$targetUserId = (int)($_GET['user_id'] ?? 0);

$db = Database::getInstance();

if ($action === 'start') {
    // Only Super Admin or someone already impersonating can start impersonation
    $currentRole = AuthHelper::getUserRole();
    $hasImpersonator = !empty($_SESSION['super_admin_impersonator']);

    if ($currentRole !== ROLE_SUPER_ADMIN && !$hasImpersonator) {
        die("Permission Denied: Only Super Admin can auto-login into user accounts.");
    }

    if ($targetUserId <= 0) {
        die("Invalid Target User ID.");
    }

    // Fetch target user details
    $stmt = $db->prepare("SELECT * FROM users WHERE id = :uid LIMIT 1");
    $stmt->execute([':uid' => $targetUserId]);
    $targetUser = $stmt->fetch();

    if (!$targetUser) {
        die("Target user not found.");
    }

    // Save original Super Admin session if not already impersonating
    if (!$hasImpersonator) {
        $_SESSION['super_admin_impersonator'] = [
            'id' => $_SESSION['user_id'],
            'role' => $_SESSION['user_role'],
            'full_name' => $_SESSION['full_name'],
            'house_id' => $_SESSION['house_id'] ?? 0
        ];
    }

    // Switch session to target user
    $_SESSION['user_id'] = (int)$targetUser['id'];
    $_SESSION['user_role'] = (int)$targetUser['role_id'];
    $_SESSION['house_id'] = (int)$targetUser['house_id'];
    $_SESSION['full_name'] = $targetUser['full_name'];
    $_SESSION['is_settlement_mode'] = false;
    $_SESSION['last_activity'] = time();

    ActivityLogger::log('impersonate_start', 'auth', null, ['target_user' => $targetUser['id']], (int)$targetUser['house_id'], (int)$targetUser['id']);

    // Redirect based on role
    $roleId = (int)$targetUser['role_id'];
    if ($roleId === ROLE_SUPER_ADMIN) {
        header("Location: " . BASE_URL . "/admin/dashboard.php");
    } elseif ($roleId === ROLE_HOUSE_ADMIN) {
        header("Location: " . BASE_URL . "/house-admin/dashboard.php");
    } elseif ($roleId === ROLE_MANAGER) {
        header("Location: " . BASE_URL . "/manager/dashboard.php");
    } else {
        header("Location: " . BASE_URL . "/member/dashboard.php");
    }
    exit;

} elseif ($action === 'stop') {
    // Restore Super Admin session
    if (empty($_SESSION['super_admin_impersonator'])) {
        header("Location: " . BASE_URL . "/login.php");
        exit;
    }

    $impersonator = $_SESSION['super_admin_impersonator'];

    $_SESSION['user_id'] = $impersonator['id'];
    $_SESSION['user_role'] = $impersonator['role'];
    $_SESSION['house_id'] = $impersonator['house_id'];
    $_SESSION['full_name'] = $impersonator['full_name'];
    $_SESSION['is_settlement_mode'] = false;
    $_SESSION['last_activity'] = time();

    unset($_SESSION['super_admin_impersonator']);

    ActivityLogger::log('impersonate_stop', 'auth', null, ['restored_admin' => $impersonator['id']]);

    header("Location: " . BASE_URL . "/admin/dashboard.php");
    exit;
}
