<?php
/**
 * Super Admin - Database Backup & Restore
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\BackupHelper;
use App\Helpers\ActivityLogger;

AuthHelper::requireRole(ROLE_SUPER_ADMIN);

$pageTitle = "ডাটাবেস ব্যাকআপ & রিস্টোর";
$db = Database::getInstance();
$message = '';
$error = '';

// Handle Create Backup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        if ($_POST['action'] === 'create_backup') {
            $result = BackupHelper::createBackup(AuthHelper::getUserId());
            if ($result['success']) {
                ActivityLogger::log('backup_create', 'database', null, ['filename' => $result['filename']]);
                $message = 'ডাটাবেস ব্যাকআপ সফলভাবে তৈরি করা হয়েছে: ' . $result['filename'];
            } else {
                $error = 'ডাটাবেস ব্যাকআপ তৈরিতে ত্রুটি হয়েছে।';
            }
        } elseif ($_POST['action'] === 'restore_backup') {
            $filename = $_POST['filename'] ?? '';
            $filePath = ROOT_PATH . '/backups/' . basename($filename);
            if (file_exists($filePath)) {
                if (BackupHelper::restoreBackup($filePath)) {
                    ActivityLogger::log('backup_restore', 'database', null, ['filename' => $filename]);
                    $message = 'ডাটাবেস সফলভাবে রিস্টোর করা হয়েছে।';
                } else {
                    $error = 'ডাটাবেস রিস্টোর করতে ব্যর্থ হয়েছে।';
                }
            } else {
                $error = 'ব্যাকআপ ফাইলটি পাওয়া যায়নি।';
            }
        }
    }
}

// Fetch Backups History
$backups = $db->query("SELECT b.*, u.full_name
                       FROM backups b
                       LEFT JOIN users u ON b.created_by = u.id
                       ORDER BY b.id DESC")->fetchAll();

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-database text-primary me-2"></i>ডাটাবেস ব্যাকআপ & রিস্টোর</h3>
                <p class="text-muted small mb-0">সম্পূর্ণ ডাটাবেসের SQL ব্যাকআপ ফাইল তৈরি করুন ও প্রয়োজন অনুযায়ী রিস্টোর করুন</p>
            </div>
            <form action="backups.php" method="POST" class="m-0">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="create_backup">
                <button type="submit" class="btn btn-primary btn-lg shadow-sm">
                    <i class="fas fa-download me-2"></i>নতুন ব্যাকআপ ফাইল তৈরি করুন
                </button>
            </form>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- Backup List Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-history me-2"></i>সংরক্ষিত ব্যাকআপ ফাইলসমূহ</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>ফাইলের নাম</th>
                            <th>ফাইলের সাইজ</th>
                            <th>তৈরির সময়</th>
                            <th>তৈরি করেছেন</th>
                            <th class="text-center">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($backups)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">কোনো ব্যাকআপ ফাইল পাওয়া যায়নি। নতুন ব্যাকআপ তৈরি করতে ওপরের বাটনে ক্লিক করুন।</td></tr>
                        <?php else: ?>
                            <?php foreach ($backups as $idx => $b): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td><code><?php echo Security::sanitize($b['filename']); ?></code></td>
                                    <td><span class="badge bg-secondary"><?php echo $b['filesize']; ?></span></td>
                                    <td><?php echo FormatHelper::formatDate($b['created_at']); ?> <?php echo date('h:i A', strtotime($b['created_at'])); ?></td>
                                    <td><?php echo Security::sanitize($b['full_name'] ?: 'System'); ?></td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <a href="<?php echo BASE_URL . '/' . htmlspecialchars($b['filepath']); ?>" download class="btn btn-sm btn-outline-success">
                                                <i class="fas fa-download"></i> ডাউনলোড
                                            </a>
                                            <button class="btn btn-sm btn-outline-danger" onclick="confirmRestore('<?php echo $b['filename']; ?>')">
                                                <i class="fas fa-undo"></i> রিস্টোর
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<form id="restore-form" action="backups.php" method="POST" class="d-none">
    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
    <input type="hidden" name="action" value="restore_backup">
    <input type="hidden" name="filename" id="restore-filename">
</form>

<script>
function confirmRestore(filename) {
    if (confirm('সতর্কতা! ডাটাবেস রিস্টোর করলে বর্তমানের সকল নতুন পরিবর্তন মুছে যেতে পারে। আপনি কি রিস্টোর করতে নিশ্চিত?')) {
        document.getElementById('restore-filename').value = filename;
        document.getElementById('restore-form').submit();
    }
}
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
