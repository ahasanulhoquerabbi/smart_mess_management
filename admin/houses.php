<?php
/**
 * Super Admin - House Management with Compact Metric Cards & Zero Gaps
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::requireRole(ROLE_SUPER_ADMIN);

$pageTitle = "হাউস পরিচালনা";
$db = Database::getInstance();
$message = '';
$error = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $houseId = (int)($_POST['house_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $openingCash = (float)($_POST['opening_cash_balance'] ?? 0);
        $monthlyFee = (float)($_POST['monthly_fee'] ?? 300);
        $status = $_POST['status'] ?? 'active';

        if (empty($name) || empty($phone)) {
            $error = 'হাউসের নাম এবং ফোন নম্বর প্রদান করুন।';
        } else {
            if ($houseId > 0) {
                // Update
                $stmt = $db->prepare("UPDATE houses SET name = :n, address = :a, phone = :p, description = :d, opening_cash_balance = :oc, monthly_fee = :mf, status = :s WHERE id = :hid");
                $stmt->execute([
                    ':n' => $name, ':a' => $address, ':p' => $phone, ':d' => $description,
                    ':oc' => $openingCash, ':mf' => $monthlyFee, ':s' => $status, ':hid' => $houseId
                ]);
                ActivityLogger::log('house_edit', 'houses', null, ['id' => $houseId, 'name' => $name]);
                $message = 'হাউস তথ্য সফলভাবে আপডেট করা হয়েছে।';
            } else {
                // Insert
                $stmt = $db->prepare("INSERT INTO houses (name, address, phone, description, opening_cash_balance, monthly_fee, status, created_by, created_at)
                                      VALUES (:n, :a, :p, :d, :oc, :mf, :s, :cb, NOW())");
                $stmt->execute([
                    ':n' => $name, ':a' => $address, ':p' => $phone, ':d' => $description,
                    ':oc' => $openingCash, ':mf' => $monthlyFee, ':s' => $status, ':cb' => AuthHelper::getUserId()
                ]);
                $newId = $db->lastInsertId();
                ActivityLogger::log('house_create', 'houses', null, ['id' => $newId, 'name' => $name]);
                $message = 'নতুন হাউস সফলভাবে যোগ করা হয়েছে।';
            }
        }
    }
}

// Fetch Houses List with Stats
$houses = $db->query("SELECT h.*,
    (SELECT COUNT(*) FROM users WHERE house_id = h.id AND role_id = " . ROLE_MEMBER . ") as total_members
    FROM houses h ORDER BY h.id DESC")->fetchAll();

$totalHouseCount = count($houses);
$activeHouseCount = 0;
$totalMemberSum = 0;
foreach ($houses as $h) {
    if ($h['status'] === 'active') $activeHouseCount++;
    $totalMemberSum += (int)$h['total_members'];
}

$editHouse = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmtEdit = $db->prepare("SELECT * FROM houses WHERE id = :id");
    $stmtEdit->execute([':id' => $editId]);
    $editHouse = $stmtEdit->fetch();
}

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <!-- Compact Header Banner -->
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-building text-primary me-2"></i>হাউস পরিচালনা প্যানেল</h3>
                <p class="text-muted small mb-0">নতুন মেস তৈরি করুন, তথ্য সংশোধন ও মেম্বারশিপ পর্যবেক্ষণ</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show mb-3 py-2"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-3 py-2"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- 3 Rich Top Stat Metric Cards -->
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-primary-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">মোট মেস (Registered Messes)</small>
                            <h3 class="fw-bold mb-0 text-primary"><?php echo FormatHelper::bnNum($totalHouseCount); ?> টি</h3>
                            <small class="text-muted">সিস্টেমে যুক্ত মোট মেস</small>
                        </div>
                        <div class="stat-icon bg-primary text-white rounded-circle p-2">
                            <i class="fas fa-building fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-success-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">সক্রিয় মেস (Active Houses)</small>
                            <h3 class="fw-bold mb-0 text-success"><?php echo FormatHelper::bnNum($activeHouseCount); ?> টি</h3>
                            <small class="text-success"><i class="fas fa-check-circle"></i> সচল ও রানিং মেস</small>
                        </div>
                        <div class="stat-icon bg-success text-white rounded-circle p-2">
                            <i class="fas fa-check-double fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-info-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">মোট মেম্বার সংখ্যা</small>
                            <h3 class="fw-bold mb-0 text-info"><?php echo FormatHelper::bnNum($totalMemberSum); ?> জন</h3>
                            <small class="text-muted">সকল মেস মিলিয়ে মেম্বার</small>
                        </div>
                        <div class="stat-icon bg-info text-white rounded-circle p-2">
                            <i class="fas fa-users fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <!-- Add / Edit Form -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-2">
                        <h5 class="fw-bold mb-0 text-primary fs-6">
                            <i class="fas <?php echo $editHouse ? 'fa-edit' : 'fa-plus-circle'; ?> me-1"></i>
                            <?php echo $editHouse ? 'হাউস তথ্য সংশোধন' : 'নতুন হাউস ফর্ম'; ?>
                        </h5>
                    </div>
                    <div class="card-body p-3">
                        <form action="houses.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            <input type="hidden" name="house_id" value="<?php echo $editHouse['id'] ?? 0; ?>">

                            <div class="mb-2">
                                <label class="form-label fw-bold small mb-1">হাউসের নাম <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control form-control-sm" value="<?php echo Security::sanitize($editHouse['name'] ?? ''); ?>" required placeholder="e.g. সোনার বাংলা মেস">
                            </div>

                            <div class="mb-2">
                                <label class="form-label fw-bold small mb-1">ফোন নম্বর <span class="text-danger">*</span></label>
                                <input type="text" name="phone" class="form-control form-control-sm" value="<?php echo Security::sanitize($editHouse['phone'] ?? ''); ?>" required placeholder="01700000000">
                            </div>

                            <div class="mb-2">
                                <label class="form-label fw-bold small mb-1">মাসিক সাবস্ক্রিপশন ফি (৳)</label>
                                <input type="number" step="0.01" name="monthly_fee" class="form-control form-control-sm" value="<?php echo $editHouse['monthly_fee'] ?? '300.00'; ?>" required>
                            </div>

                            <div class="mb-2">
                                <label class="form-label fw-bold small mb-1">ঠিকানা</label>
                                <textarea name="address" class="form-control form-control-sm" rows="2" placeholder="হাউসের বিস্তারিত ঠিকানা"><?php echo Security::sanitize($editHouse['address'] ?? ''); ?></textarea>
                            </div>

                            <div class="mb-2">
                                <label class="form-label fw-bold small mb-1">ওপেনিং ক্যাশ ব্যালেন্স (৳)</label>
                                <input type="number" step="0.01" name="opening_cash_balance" class="form-control form-control-sm" value="<?php echo $editHouse['opening_cash_balance'] ?? '0.00'; ?>">
                            </div>

                            <div class="mb-2">
                                <label class="form-label fw-bold small mb-1">বিবরণ / নোট</label>
                                <textarea name="description" class="form-control form-control-sm" rows="2"><?php echo Security::sanitize($editHouse['description'] ?? ''); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small mb-1">স্ট্যাটাস</label>
                                <select name="status" class="form-select form-select-sm">
                                    <option value="active" <?php echo ($editHouse['status'] ?? '') === 'active' ? 'selected' : ''; ?>>সক্রিয় (Active)</option>
                                    <option value="inactive" <?php echo ($editHouse['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>নিষ্ক্রিয় (Inactive)</option>
                                </select>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="fas fa-save me-1"></i> সেভ করুন</button>
                                <?php if ($editHouse): ?>
                                    <a href="houses.php" class="btn btn-outline-secondary btn-sm">বাতিল</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Houses List -->
            <div class="col-md-8">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-2">
                        <h5 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-list me-1"></i>বিদ্যমান হাউস তালিকা</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>নাম</th>
                                    <th>ফোন</th>
                                    <th>মেম্বার সংখ্যা</th>
                                    <th>মাসিক চার্জ</th>
                                    <th>স্ট্যাটাস</th>
                                    <th class="text-center">অ্যাকশন</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($houses)): ?>
                                    <tr><td colspan="7" class="text-center py-4 text-muted">কোনো হাউস পাওয়া যায়নি।</td></tr>
                                <?php else: ?>
                                    <?php foreach ($houses as $idx => $h): ?>
                                        <tr>
                                            <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                            <td class="fw-bold"><?php echo Security::sanitize($h['name']); ?></td>
                                            <td><?php echo FormatHelper::bnNum($h['phone']); ?></td>
                                            <td><span class="badge bg-secondary"><?php echo FormatHelper::bnNum($h['total_members']); ?> জন</span></td>
                                            <td><span class="badge bg-primary"><?php echo FormatHelper::formatTaka($h['monthly_fee'] ?? 0); ?>/মাস</span></td>
                                            <td><?php echo FormatHelper::statusBadge($h['status']); ?></td>
                                            <td class="text-center">
                                                <a href="houses.php?edit=<?php echo $h['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i> এডিট</a>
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
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
