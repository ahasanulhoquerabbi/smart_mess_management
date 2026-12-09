<?php
require_once __DIR__ . '/../config/config.php';
use App\Helpers\AuthHelper;
AuthHelper::requireRole(ROLE_MANAGER);
require ROOT_PATH . '/house-admin/reports.php';
