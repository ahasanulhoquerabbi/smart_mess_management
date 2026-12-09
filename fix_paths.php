<?php
/**
 * InfinityFree Automatic Path Fixer & Configuration Helper
 * Smart House & Mess Management System
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$dir = __DIR__;
$files = scandir($dir);
$fixedCount = 0;

foreach ($files as $file) {
    if (strpos($file, '\\') !== false) {
        $realPath = str_replace('\\', '/', $file);
        $targetDir = dirname($realPath);
        if ($targetDir !== '.' && !is_dir($dir . '/' . $targetDir)) {
            mkdir($dir . '/' . $targetDir, 0755, true);
        }
        rename($dir . '/' . $file, $dir . '/' . $realPath);
        $fixedCount++;
    }
}

// Handle Database Connection Setup if Form Submitted
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_db'])) {
    $dbHost = trim($_POST['db_host'] ?? '');
    $dbName = trim($_POST['db_name'] ?? '');
    $dbUser = trim($_POST['db_user'] ?? '');
    $dbPass = $_POST['db_pass'] ?? '';

    if (!empty($dbHost) && !empty($dbName) && !empty($dbUser)) {
        try {
            $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);

            // Save config/database.php
            $dbContent = "<?php\n";
            $dbContent .= "define('DB_HOST', " . var_export($dbHost, true) . ");\n";
            $dbContent .= "define('DB_NAME', " . var_export($dbName, true) . ");\n";
            $dbContent .= "define('DB_USER', " . var_export($dbUser, true) . ");\n";
            $dbContent .= "define('DB_PASS', " . var_export($dbPass, true) . ");\n";

            file_put_contents(__DIR__ . '/config/database.php', $dbContent);
            file_put_contents(__DIR__ . '/config/installed.lock', date('Y-m-d H:i:s'));

            $msg = "<div style='color:green; font-weight:bold; padding:15px; background:#d4edda; border-radius:5px;'>✓ ডাটাবেস সংযোগ সফল হয়েছে! <a href='login.php' style='color:#155724; text-decoration:underline;'>এখানে ক্লিক করে সাইটে লগইন করুন -></a></div>";
        } catch (PDOException $e) {
            $msg = "<div style='color:red; font-weight:bold; padding:15px; background:#f8d7da; border-radius:5px;'>✗ ডাটাবেস সংযোগ ব্যর্থ: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>InfinityFree অটো ফিক্সার & কানেকশন</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f4f6f9; padding: 40px; margin: 0; }
        .card { max-width: 550px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); }
        h2 { color: #0d6efd; margin-top: 0; }
        label { font-weight: bold; display: block; margin-top: 15px; margin-bottom: 5px; }
        input[type=text], input[type=password] { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #0d6efd; color: white; border: none; border-radius: 5px; font-size: 16px; font-weight: bold; margin-top: 20px; cursor: pointer; }
        button:hover { background: #0b5ed7; }
        .status { padding: 10px; background: #e7f1ff; color: #084298; border-radius: 5px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="card">
        <h2><i class="fas fa-magic"></i> InfinityFree অটো ফিক্সার</h2>

        <?php if ($fixedCount > 0): ?>
            <div class="status">✓ সফলভাবে <?php echo $fixedCount; ?> টি ফোল্ডার পাথ লিনাক্স ফরম্যাটে ফিক্স করা হয়েছে!</div>
        <?php else: ?>
            <div class="status">✓ সকল লিনাক্স ফোল্ডার পাথ সঠিক রয়েছে।</div>
        <?php endif; ?>

        <?php echo $msg; ?>

        <form method="POST">
            <input type="hidden" name="save_db" value="1">

            <label>MySQL Host Name</label>
            <input type="text" name="db_host" placeholder="e.g. sql200.epizy.com" value="<?php echo $_POST['db_host'] ?? ''; ?>" required>
            <small style="color:#6c757d;">(InfinityFree MySQL Databases পেজের ওপরের Host Name)</small>

            <label>Database Name</label>
            <input type="text" name="db_name" value="if0_43644557_smart_mess_db" required>

            <label>Database Username</label>
            <input type="text" name="db_user" value="if0_43644557" required>

            <label>Database Password</label>
            <input type="password" name="db_pass" placeholder="আপনার InfinityFree/cPanel পাসওয়ার্ড" required>

            <button type="submit">কানেক্ট করুন & সাইট রান করুন 🚀</button>
        </form>
    </div>
</body>
</html>
