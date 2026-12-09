<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'smart_mess_db';

try {
    // 1. Connect without dbname to create db if needed
    $pdo0 = new PDO("mysql:host={$host}", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo0->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database created or exists.\n";

    // 2. Connect to smart_mess_db
    $pdo = new PDO("mysql:host={$host};dbname={$dbname};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

    // 3. Import database.sql
    $sqlFile = __DIR__ . '/database.sql';
    if (file_exists($sqlFile)) {
        $sql = file_get_contents($sqlFile);
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        $queries = explode(";\n", $sql);
        foreach ($queries as $q) {
            $q = trim($q);
            if (!empty($q)) {
                try {
                    $pdo->exec($q);
                } catch (Exception $e) {
                    // Ignore duplicate key errors if already seeded
                }
            }
        }
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        echo "Database tables imported successfully.\n";
    }

    // 4. Create or Update Super Admin user with username: test@gmail.com and password: 12345678
    $hashed = password_hash('12345678', PASSWORD_BCRYPT);
    $email = 'test@gmail.com';
    $username = 'test@gmail.com';

    $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1");
    $stmtCheck->execute([':u' => $username, ':e' => $email]);
    $existing = $stmtCheck->fetch();

    if ($existing) {
        $stmtUpdate = $pdo->prepare("UPDATE users SET role_id = 1, full_name = 'Super Admin', mobile = '01700000000', password = :pass, status = 'active' WHERE id = :id");
        $stmtUpdate->execute([':pass' => $hashed, ':id' => $existing['id']]);
        echo "Super Admin updated (User ID: {$existing['id']}).\n";
    } else {
        $stmtIns = $pdo->prepare("INSERT INTO users (role_id, house_id, full_name, mobile, email, username, password, joining_date, status, created_at)
                                  VALUES (1, NULL, 'Super Admin', '01700000000', :email, :username, :pass, CURDATE(), 'active', NOW())");
        $stmtIns->execute([':email' => $email, ':username' => $username, ':pass' => $hashed]);
        $newId = $pdo->lastInsertId();
        echo "Super Admin created (User ID: {$newId}).\n";
    }

    // 5. Write config/database.php
    $dbConfigContent = "<?php\n";
    $dbConfigContent .= "define('DB_HOST', '{$host}');\n";
    $dbConfigContent .= "define('DB_NAME', '{$dbname}');\n";
    $dbConfigContent .= "define('DB_USER', '{$user}');\n";
    $dbConfigContent .= "define('DB_PASS', '{$pass}');\n";

    file_put_contents(__DIR__ . '/config/database.php', $dbConfigContent);
    echo "config/database.php written.\n";

    // 6. Write config/installed.lock
    file_put_contents(__DIR__ . '/config/installed.lock', "Installed on " . date('Y-m-d H:i:s'));
    echo "config/installed.lock written.\n";

    echo "SETUP COMPLETE SUCCESSFULLY!\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
