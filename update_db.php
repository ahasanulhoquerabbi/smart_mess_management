<?php
require_once __DIR__ . '/config/config.php';
$db = App\Helpers\Database::getInstance();

try {
    $db->exec("ALTER TABLE users ADD COLUMN blood_group VARCHAR(10) NULL AFTER profile_image");
} catch (\Exception $e) {}

try {
    $db->exec("ALTER TABLE users ADD COLUMN last_donation_date DATE NULL AFTER blood_group");
} catch (\Exception $e) {}

echo "Database users table updated with blood_group and last_donation_date columns successfully!\n";
