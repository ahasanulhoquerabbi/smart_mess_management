<?php
/**
 * Logout Handler
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\ActivityLogger;

if (AuthHelper::isLoggedIn()) {
    ActivityLogger::log('logout', 'auth', null, ['user_id' => AuthHelper::getUserId()]);
    AuthHelper::logout();
}

header("Location: " . BASE_URL . "/login.php");
exit;
