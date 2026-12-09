<?php
// Smart House & Mess Management System Database Config
$host = $_SERVER['HTTP_HOST'] ?? '';
if (empty($host) || strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false) {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'smart_mess_db');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    define('DB_HOST', 'sql200.epizy.com');
    define('DB_NAME', 'if0_43644557_smart_mess_db');
    define('DB_USER', 'if0_43644557');
    define('DB_PASS', '');
}
