<?php
// Smart House & Mess Management System
// InfinityFree & Localhost Database Configuration

if (strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || strpos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false) {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'smart_mess_db');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    // InfinityFree Credentials
    define('DB_HOST', 'sql200.epizy.com'); // Change to your InfinityFree MySQL Host Name if different
    define('DB_NAME', 'if0_43644557_smart_mess_db');
    define('DB_USER', 'if0_43644557');
    define('DB_PASS', ''); // Set your InfinityFree Password in config/database.php
}
