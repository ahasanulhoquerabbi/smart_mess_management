<?php
/**
 * Installation Wizard Process Handler
 * Smart House & Mess Management System
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

require_once __DIR__ . '/../config/constants.php';

// Define ROOT_PATH
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', str_replace('\\', '/', dirname(__DIR__)));
}

// Protocol & Base URL
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' || isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
$rootPath = str_replace('\\', '/', ROOT_PATH);

if (!empty($docRoot) && strpos($rootPath, $docRoot) === 0) {
    $relativeWebPath = substr($rootPath, strlen($docRoot));
} else {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $relativeWebPath = dirname(dirname($scriptName));
}
$baseUrl = rtrim($protocol . $host . '/' . ltrim($relativeWebPath, '/'), '/');

$lockFile = ROOT_PATH . '/config/installed.lock';
if (file_exists($lockFile)) {
    echo json_encode(['success' => false, 'message' => 'সিস্টেম ইতিমধ্যে ইনস্টল করা আছে।']);
    exit;
}

$action = $_GET['action'] ?? '';

if ($action === 'test_and_import') {
    $dbHost = trim($_POST['db_host'] ?? '');
    $dbName = trim($_POST['db_name'] ?? '');
    $dbUser = trim($_POST['db_user'] ?? '');
    $dbPass = $_POST['db_pass'] ?? '';

    if (empty($dbHost) || empty($dbName) || empty($dbUser)) {
        echo json_encode(['success' => false, 'message' => 'সবগুলো ফিল্ড পূরণ করুন।']);
        exit;
    }

    try {
        $dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

        // Read and Execute SQL file
        $sqlFile = ROOT_PATH . '/database.sql';
        if (!file_exists($sqlFile)) {
            echo json_encode(['success' => false, 'message' => 'database.sql ফাইলটি পাওয়া যায়নি।']);
            exit;
        }

        $sql = file_get_contents($sqlFile);
        $queries = explode(";\n", $sql);

        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        foreach ($queries as $q) {
            $q = trim($q);
            if (!empty($q)) {
                $pdo->exec($q);
            }
        }
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

        // Save DB credentials temporarily in session
        $_SESSION['temp_db_config'] = [
            'host' => $dbHost,
            'name' => $dbName,
            'user' => $dbUser,
            'pass' => $dbPass
        ];

        echo json_encode(['success' => true, 'message' => 'ডাটাবেস কানেকশন সফল এবং টেবিল তৈরি করা হয়েছে।']);
        exit;

    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'ডাটাবেস কানেকশন ত্রুটি: ' . $e->getMessage()]);
        exit;
    }
}

if ($action === 'create_admin') {
    $dbConfig = $_SESSION['temp_db_config'] ?? null;
    if (!$dbConfig) {
        echo json_encode(['success' => false, 'message' => 'ডাটাবেস কনফিগারেশন সেশন পাওয়া যায়নি। পুনরায় ধাপ ২ অনুসরণ করুন।']);
        exit;
    }

    $adminName = trim($_POST['admin_name'] ?? '');
    $adminMobile = trim($_POST['admin_mobile'] ?? '');
    $adminEmail = trim($_POST['admin_email'] ?? '');
    $adminUsername = trim($_POST['admin_username'] ?? '');
    $adminPass = $_POST['admin_password'] ?? '';
    $adminPassConfirm = $_POST['admin_password_confirm'] ?? '';

    if (empty($adminName) || empty($adminMobile) || empty($adminEmail) || empty($adminUsername) || empty($adminPass)) {
        echo json_encode(['success' => false, 'message' => 'সবগুলো ফিল্ড সঠিকভাবে পূরণ করুন।']);
        exit;
    }

    if ($adminPass !== $adminPassConfirm) {
        echo json_encode(['success' => false, 'message' => 'পাসওয়ার্ড এবং কনফার্ম পাসওয়ার্ড মিলছে না।']);
        exit;
    }

    try {
        $dsn = "mysql:host={$dbConfig['host']};dbname={$dbConfig['name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $dbConfig['user'], $dbConfig['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

        $hashedPass = password_hash($adminPass, PASSWORD_BCRYPT);

        // Check if admin user already exists
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1");
        $checkStmt->execute([':u' => $adminUsername, ':e' => $adminEmail]);
        $existingAdmin = $checkStmt->fetch();

        if ($existingAdmin) {
            $newAdminId = (int)$existingAdmin['id'];
            $stmt = $pdo->prepare("UPDATE users SET role_id = 1, full_name = :name, mobile = :mobile, password = :password, status = 'active' WHERE id = :id");
            $stmt->execute([
                ':name' => $adminName,
                ':mobile' => $adminMobile,
                ':password' => $hashedPass,
                ':id' => $newAdminId
            ]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (role_id, house_id, full_name, mobile, email, username, password, joining_date, status, created_at)
                                   VALUES (1, NULL, :name, :mobile, :email, :username, :password, CURDATE(), 'active', NOW())");
            $stmt->execute([
                ':name' => $adminName,
                ':mobile' => $adminMobile,
                ':email' => $adminEmail,
                ':username' => $adminUsername,
                ':password' => $hashedPass
            ]);
            $newAdminId = (int)$pdo->lastInsertId();
        }

        // Write config/database.php
        $dbPhpContent = "<?php\n";
        $dbPhpContent .= "/**\n * Database Configuration\n * Auto-generated by Installation Wizard\n */\n";
        $dbPhpContent .= "define('DB_HOST', '" . addslashes($dbConfig['host']) . "');\n";
        $dbPhpContent .= "define('DB_NAME', '" . addslashes($dbConfig['name']) . "');\n";
        $dbPhpContent .= "define('DB_USER', '" . addslashes($dbConfig['user']) . "');\n";
        $dbPhpContent .= "define('DB_PASS', '" . addslashes($dbConfig['pass']) . "');\n";

        $dbConfigFile = ROOT_PATH . '/config/database.php';
        if (@file_put_contents($dbConfigFile, $dbPhpContent) === false) {
            echo json_encode(['success' => false, 'message' => 'config/database.php ফাইলে ফাইল লিখতে সমস্যা হয়েছে।']);
            exit;
        }

        // Write config/installed.lock
        if (@file_put_contents($lockFile, "Installed on " . date('Y-m-d H:i:s')) === false) {
            echo json_encode(['success' => false, 'message' => 'config/installed.lock ফাইলে লিখতে সমস্যা হয়েছে।']);
            exit;
        }

        // Auto Login Super Admin
        $_SESSION['user_id'] = $newAdminId;
        $_SESSION['user_role'] = 1; // ROLE_SUPER_ADMIN
        $_SESSION['house_id'] = 0;
        $_SESSION['full_name'] = $adminName;
        $_SESSION['last_activity'] = time();

        unset($_SESSION['temp_db_config']);

        echo json_encode([
            'success' => true,
            'message' => 'ইনস্টলেশন সফলভাবে সম্পন্ন হয়েছে।',
            'redirect' => $baseUrl . '/admin/dashboard.php'
        ]);
        exit;

    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'এডমিন তৈরিতে ত্রুটি: ' . $e->getMessage()]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid action.']);
