<?php
/**
 * Main Application Configuration
 * Smart House & Mess Management System
 */

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/constants.php';

// Set Timezone
date_default_timezone_set(APP_TIMEZONE);

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Define Root Path
define('ROOT_PATH', str_replace('\\', '/', dirname(__DIR__)));

// Robust BASE_URL Calculation
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' || isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

$docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
$rootPath = str_replace('\\', '/', ROOT_PATH);

if (!empty($docRoot) && strpos($rootPath, $docRoot) === 0) {
    $relativeWebPath = substr($rootPath, strlen($docRoot));
} else {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $relativeWebPath = dirname($scriptName);
    if ($relativeWebPath === '/' || $relativeWebPath === '\\') {
        $relativeWebPath = '';
    }
}

$baseUrl = rtrim($protocol . $host . '/' . ltrim($relativeWebPath, '/'), '/');
define('BASE_URL', $baseUrl);

// Autoload App Namespace Classes (No Composer Required)
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = ROOT_PATH . '/app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// Check Installation Lock & Load Database Config
$lockFile = __DIR__ . '/installed.lock';
$databaseConfigFile = __DIR__ . '/database.php';

if (file_exists($databaseConfigFile)) {
    require_once $databaseConfigFile;
} else {
    if (!defined('DB_HOST')) define('DB_HOST', '');
    if (!defined('DB_NAME')) define('DB_NAME', '');
    if (!defined('DB_USER')) define('DB_USER', '');
    if (!defined('DB_PASS')) define('DB_PASS', '');
}

// Redirect to Installation Wizard if not installed yet
$currentScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
if ((!file_exists($lockFile) || !file_exists($databaseConfigFile)) && strpos($currentScript, '/installation/') === false) {
    header("Location: " . BASE_URL . "/installation/index.php");
    exit;
}
