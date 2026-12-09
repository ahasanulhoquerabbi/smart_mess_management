<?php
/**
 * Super Admin - Activity Logs Viewer
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;

AuthHelper::requireRole(ROLE_SUPER_ADMIN);

$pageTitle = "অ্যাক্টিভিটি লগ (Audit Log)";
$db = Database::getInstance();

$stmt = $db->query("SELECT l.*, u.full_name, h.name as house_name
                    FROM activity_logs l
                    LEFT JOIN users u ON l.user_id = u.id
                    LEFT JOIN houses h ON l.house_id = h.id
                    ORDER BY l.id DESC LIMIT 100");
$logs = $stmt->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-history text-primary me-2"></i>অ্যাক্টিভিটি লগ ও অডিট হিস্ট্রি</h3>
                <p class="text-muted small mb-0">সিস্টেমে সংঘটিত সকল এন্ট্রি, এডিট, ডিলিট ও আনলক কার্যক্রমের ইতিহাস (সর্বশেষ ১০০ টি)</p>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>সময়</th>
                            <th>ব্যবহারকারী</th>
                            <th>হাউস</th>
                            <th>মডিউল</th>
                            <th>অ্যাকশন</th>
                            <th>IP এড্রেস</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">কোনো অ্যাক্টিভিটি লগ পাওয়া যায়নি।</td></tr>
                        <?php else: ?>
                            <?php foreach ($logs as $idx => $l): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td><small class="text-muted"><?php echo FormatHelper::formatDate($l['created_at']); ?> <?php echo date('h:i A', strtotime($l['created_at'])); ?></small></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($l['full_name'] ?: 'System'); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo Security::sanitize($l['house_name'] ?: 'Global'); ?></span></td>
                                    <td><code><?php echo Security::sanitize($l['module']); ?></code></td>
                                    <td><span class="badge bg-info text-dark"><?php echo Security::sanitize($l['action']); ?></span></td>
                                    <td><small class="text-muted"><?php echo Security::sanitize($l['ip_address']); ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
