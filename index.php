<?php
/**
 * Main Index Router
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/config/config.php';

use App\Helpers\AuthHelper;

if (AuthHelper::isLoggedIn()) {
    $role = AuthHelper::getUserRole();
    if ($role === ROLE_SUPER_ADMIN) {
        header("Location: " . BASE_URL . "/admin/dashboard.php");
    } elseif ($role === ROLE_HOUSE_ADMIN) {
        header("Location: " . BASE_URL . "/house-admin/dashboard.php");
    } elseif ($role === ROLE_MANAGER) {
        header("Location: " . BASE_URL . "/manager/dashboard.php");
    } elseif ($role === ROLE_MEMBER) {
        header("Location: " . BASE_URL . "/member/dashboard.php");
    } else {
        header("Location: " . BASE_URL . "/login.php");
    }
    exit;
} else {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}
