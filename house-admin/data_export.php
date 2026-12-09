<?php
/**
 * House Admin - Full House Data Backup & CSV/JSON Export
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::requireLogin();
$userRole = AuthHelper::getUserRole();
$houseId = AuthHelper::getHouseId();

if ($userRole === ROLE_MANAGER) {
    AuthHelper::requirePermission('report_monthly');
} else {
    AuthHelper::requireHouseAdminPermission('reports_export_manage');
}

$db = Database::getInstance();

// Handle Export Requests
if (isset($_GET['export_type'])) {
    $exportType = $_GET['export_type'];

    if ($exportType === 'json') {
        // Complete House Structured Backup (JSON)
        $houseInfo = $db->query("SELECT * FROM houses WHERE id = {$houseId}")->fetch();
        $members = $db->query("SELECT id, role_id, full_name, mobile, email, username, joining_date, leaving_date, blood_group, last_donation_date, emergency_contact, opening_balance, status FROM users WHERE house_id = {$houseId}")->fetchAll();
        $meals = $db->query("SELECT * FROM meal_entries WHERE house_id = {$houseId}")->fetchAll();
        $deposits = $db->query("SELECT * FROM deposits WHERE house_id = {$houseId}")->fetchAll();
        $expenses = $db->query("SELECT * FROM expenses WHERE house_id = {$houseId}")->fetchAll();
        $extraExpenses = $db->query("SELECT * FROM extra_expenses WHERE house_id = {$houseId}")->fetchAll();
        $settlements = $db->query("SELECT * FROM due_settlements WHERE house_id = {$houseId}")->fetchAll();
        $cashTrans = $db->query("SELECT * FROM cash_transactions WHERE house_id = {$houseId}")->fetchAll();
        $accountingCycles = $db->query("SELECT * FROM monthly_accounting_cycles WHERE house_id = {$houseId}")->fetchAll();

        $backupData = [
            'system' => 'Smart House & Mess Management System',
            'exported_at' => date('Y-m-d H:i:s'),
            'house_info' => $houseInfo,
            'members' => $members,
            'meals' => $meals,
            'deposits' => $deposits,
            'expenses' => $expenses,
            'extra_expenses' => $extraExpenses,
            'due_settlements' => $settlements,
            'cash_transactions' => $cashTrans,
            'accounting_cycles' => $accountingCycles
        ];

        $filename = "house_" . $houseId . "_full_backup_" . date('Y-m-d_H-i-s') . ".json";
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo json_encode($backupData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        ActivityLogger::log('data_export_json', 'houses', null, ['filename' => $filename], $houseId);
        exit;

    } elseif ($exportType === 'csv_members') {
        // Members Financial Summary CSV
        $filename = "house_" . $houseId . "_members_summary_" . date('Y-m-d') . ".csv";
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');
        // Add UTF-8 BOM
        fputs($output, "\xEF\xBB\xBF");

        fputcsv($output, ['ID', 'Full Name', 'Mobile', 'Email', 'Blood Group', 'Joining Date', 'Status', 'Total Deposits (BDT)', 'Opening Balance (BDT)']);

        $stmtM = $db->prepare("SELECT u.*,
                               (SELECT SUM(amount) FROM deposits WHERE user_id = u.id AND status = 'active') as total_dep
                               FROM users u WHERE u.house_id = :hid ORDER BY u.id ASC");
        $stmtM->execute([':hid' => $houseId]);
        while ($row = $stmtM->fetch()) {
            fputcsv($output, [
                $row['id'],
                $row['full_name'],
                $row['mobile'],
                $row['email'],
                $row['blood_group'] ?: '-',
                $row['joining_date'],
                $row['status'],
                number_format($row['total_dep'] ?: 0, 2, '.', ''),
                number_format($row['opening_balance'] ?: 0, 2, '.', '')
            ]);
        }
        fclose($output);
        ActivityLogger::log('data_export_csv_members', 'houses', null, ['filename' => $filename], $houseId);
        exit;

    } elseif ($exportType === 'csv_cashbook') {
        // Cash Book CSV
        $filename = "house_" . $houseId . "_cashbook_" . date('Y-m-d') . ".csv";
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');
        fputs($output, "\xEF\xBB\xBF");

        fputcsv($output, ['Transaction ID', 'Date', 'Type', 'Category', 'Amount (BDT)', 'Description']);

        $stmtC = $db->prepare("SELECT * FROM cash_transactions WHERE house_id = :hid ORDER BY transaction_date DESC, id DESC");
        $stmtC->execute([':hid' => $houseId]);
        while ($row = $stmtC->fetch()) {
            fputcsv($output, [
                '#' . $row['id'],
                $row['transaction_date'],
                strtoupper($row['type']),
                $row['category'],
                number_format($row['amount'], 2, '.', ''),
                $row['description']
            ]);
        }
        fclose($output);
        ActivityLogger::log('data_export_csv_cashbook', 'houses', null, ['filename' => $filename], $houseId);
        exit;
    }
}

// Fetch Data Statistics for Display
$houseInfo = $db->query("SELECT * FROM houses WHERE id = {$houseId}")->fetch();
$countMembers = $db->query("SELECT COUNT(*) FROM users WHERE house_id = {$houseId}")->fetchColumn();
$countMeals = $db->query("SELECT COUNT(*) FROM meal_entries WHERE house_id = {$houseId}")->fetchColumn();
$countDeposits = $db->query("SELECT COUNT(*) FROM deposits WHERE house_id = {$houseId}")->fetchColumn();
$countExpenses = $db->query("SELECT COUNT(*) FROM expenses WHERE house_id = {$houseId}")->fetchColumn();
$countCashTrans = $db->query("SELECT COUNT(*) FROM cash_transactions WHERE house_id = {$houseId}")->fetchColumn();

$pageTitle = "ডাটা এক্সপোর্ট & ব্যাকআপ";

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-file-export text-primary me-2"></i>হাউসের ডাটা ব্যাকআপ & এক্সপোর্ট</h3>
                <p class="text-muted small mb-0"><?php echo Security::sanitize($houseInfo['name'] ?? 'মেস'); ?> এর সকল হিসাব, মিল, জমা ও খরচের ডাটা সেভ করুন</p>
            </div>
        </div>

        <!-- Summary Stat Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-2 col-6">
                <div class="card border-0 shadow-sm p-3 text-center bg-white rounded-3">
                    <small class="text-muted d-block fw-bold mb-1">মোট ইউজার</small>
                    <span class="fs-4 fw-bold text-primary"><?php echo FormatHelper::bnNum($countMembers); ?> জন</span>
                </div>
            </div>
            <div class="col-md-2 col-6">
                <div class="card border-0 shadow-sm p-3 text-center bg-white rounded-3">
                    <small class="text-muted d-block fw-bold mb-1">মিল রেকর্ড</small>
                    <span class="fs-4 fw-bold text-success"><?php echo FormatHelper::bnNum($countMeals); ?> টি</span>
                </div>
            </div>
            <div class="col-md-2 col-6">
                <div class="card border-0 shadow-sm p-3 text-center bg-white rounded-3">
                    <small class="text-muted d-block fw-bold mb-1">জমা এন্ট্রি</small>
                    <span class="fs-4 fw-bold text-info"><?php echo FormatHelper::bnNum($countDeposits); ?> টি</span>
                </div>
            </div>
            <div class="col-md-2 col-6">
                <div class="card border-0 shadow-sm p-3 text-center bg-white rounded-3">
                    <small class="text-muted d-block fw-bold mb-1">বাজার/খরচ</small>
                    <span class="fs-4 fw-bold text-danger"><?php echo FormatHelper::bnNum($countExpenses); ?> টি</span>
                </div>
            </div>
            <div class="col-md-4 col-12">
                <div class="card border-0 shadow-sm p-3 text-center bg-white rounded-3">
                    <small class="text-muted d-block fw-bold mb-1">ক্যাশ বুক লেনদেন</small>
                    <span class="fs-4 fw-bold text-warning"><?php echo FormatHelper::bnNum($countCashTrans); ?> টি রেকর্ড</span>
                </div>
            </div>
        </div>

        <!-- Export Options Card Grid -->
        <div class="row g-4">
            <!-- Full JSON Backup -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 h-100 p-4 text-center">
                    <div class="mb-3 text-primary">
                        <i class="fas fa-database fa-3x"></i>
                    </div>
                    <h5 class="fw-bold mb-2">১-ক্লিক সম্পূর্ণ ডাটা ব্যাকআপ</h5>
                    <p class="text-muted small mb-4">হাউসের সকল মেম্বার, মিল, জমা, বাজার খরচ, ক্যাশ বুক ও মান্থলি হিসাবের কমপ্লিট JSON ব্যাকআপ ব্যাকআপ ফাইল ডাউনলোড করুন।</p>
                    <a href="data_export.php?export_type=json" class="btn btn-primary btn-lg mt-auto shadow-sm">
                        <i class="fas fa-download me-2"></i>JSON ব্যাকআপ ডাউনলোড
                    </a>
                </div>
            </div>

            <!-- Members Financial CSV -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 h-100 p-4 text-center">
                    <div class="mb-3 text-success">
                        <i class="fas fa-file-excel fa-3x"></i>
                    </div>
                    <h5 class="fw-bold mb-2">মেম্বার জমা & তথ্য CSV</h5>
                    <p class="text-muted small mb-4">সকল মেম্বারের নাম, কন্টাক্ট, রক্তের গ্রুপ, যোগদানের তারিখ এবং মোট জমাকৃত টাকার হিসাব Excel/CSV ফরম্যাটে ডাউনলোড করুন।</p>
                    <a href="data_export.php?export_type=csv_members" class="btn btn-success btn-lg mt-auto shadow-sm">
                        <i class="fas fa-file-csv me-2"></i>মেম্বার স্টেটমেন্ট CSV
                    </a>
                </div>
            </div>

            <!-- Cash Book Transactions CSV -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 h-100 p-4 text-center">
                    <div class="mb-3 text-warning">
                        <i class="fas fa-book fa-3x"></i>
                    </div>
                    <h5 class="fw-bold mb-2">ক্যাশ বুক লেনদেন CSV</h5>
                    <p class="text-muted small mb-4">মেসের ক্যাশ-ইন ও ক্যাশ-আউট লেনদেনের সম্পূর্ণ ক্যাশ বুক স্টেটমেন্ট Excel/CSV ফরম্যাটে ডাউনলোড করুন।</p>
                    <a href="data_export.php?export_type=csv_cashbook" class="btn btn-warning btn-lg text-dark mt-auto shadow-sm">
                        <i class="fas fa-file-invoice me-2"></i>ক্যাশ বুক এক্সপোর্ট CSV
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
