<?php
require_once __DIR__ . '/../config/config.php';
use App\Helpers\AuthHelper;
AuthHelper::requireRole(ROLE_MANAGER);
AuthHelper::requirePermission('expense_view');
require ROOT_PATH . '/house-admin/expenses.php';
