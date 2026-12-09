<?php
require_once __DIR__ . '/../config/config.php';
use App\Helpers\AuthHelper;
AuthHelper::requireRole(ROLE_MANAGER);
AuthHelper::requirePermission('deposit_view');
require ROOT_PATH . '/house-admin/deposits.php';
