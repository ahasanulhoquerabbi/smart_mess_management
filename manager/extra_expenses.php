<?php
require_once __DIR__ . '/../config/config.php';
use App\Helpers\AuthHelper;
AuthHelper::requireRole(ROLE_MANAGER);
AuthHelper::requirePermission('extra_expense_view');
require ROOT_PATH . '/house-admin/extra_expenses.php';
