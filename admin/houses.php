<?php
/**
 * Super Admin - House Management with Modal Popup Forms & Full Width Table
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

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <!-- Header Banner with Add Button -->
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-building text-primary me-2"></i>হাউস পরিচালনা প্যানেল</h3>
                <p class="text-muted small mb-0">সকল নিবন্ধিত মেস/হাউসের তালিকা, তথ্য সংশোধন ও নতুন মেস তৈরি</p>
            </div>
            <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addHouseModal">
                <i class="fas fa-plus-circle me-1"></i> নতুন মেস তৈরি করুন
            </button>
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

        <!-- Full Width Houses List Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-2">
                <h5 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-list me-1"></i>বিদ্যমান হাউস তালিকা (<?php echo FormatHelper::bnNum(count($houses)); ?> টি)</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>নাম</th>
                            <th>ফোন নম্বর</th>
                            <th>মেম্বার সংখ্যা</th>
                            <th>মাসিক চার্জ</th>
                            <th>ওপেনিং ক্যাশ</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-center">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($houses)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">কোনো হাউস পাওয়া যায়নি। নতুন হাউস তৈরি করতে ওপরের বাটনে চাপ দিন।</td></tr>
                        <?php else: ?>
                            <?php foreach ($houses as $idx => $h): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($h['name']); ?></td>
                                    <td><?php echo FormatHelper::bnNum($h['phone']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo FormatHelper::bnNum($h['total_members']); ?> জন</span></td>
                                    <td><span class="badge bg-primary"><?php echo FormatHelper::formatTaka($h['monthly_fee'] ?? 0); ?>/মাস</span></td>
                                    <td><?php echo FormatHelper::formatTaka($h['opening_cash_balance']); ?></td>
                                    <td><?php echo FormatHelper::statusBadge($h['status']); ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editHouseModal<?php echo $h['id']; ?>">
                                            <i class="fas fa-edit"></i> এডিট
                                        </button>
                                    </td>
                                </tr>

                                <!-- Edit House Modal -->
                                <div class="modal fade" id="editHouseModal<?php echo $h['id']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="houses.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="house_id" value="<?php echo $h['id']; ?>">

                                                <div class="modal-header bg-primary text-white py-3">
                                                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-edit me-1"></i>হাউস তথ্য সংশোধন</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-3">
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold small mb-1">হাউসের নাম <span class="text-danger">*</span></label>
                                                        <input type="text" name="name" class="form-control form-control-sm" value="<?php echo Security::sanitize($h['name']); ?>" required>
                                                    </div>

                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold small mb-1">ফোন নম্বর <span class="text-danger">*</span></label>
                                                        <input type="text" name="phone" class="form-control form-control-sm" value="<?php echo Security::sanitize($h['phone']); ?>" required>
                                                    </div>

                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold small mb-1">মাসিক সাবস্ক্রিপশন ফি (৳)</label>
                                                        <input type="number" step="0.01" name="monthly_fee" class="form-control form-control-sm" value="<?php echo $h['monthly_fee']; ?>" required>
                                                    </div>

                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold small mb-1">ঠিকানা</label>
                                                        <textarea name="address" class="form-control form-control-sm" rows="2"><?php echo Security::sanitize($h['address']); ?></textarea>
                                                    </div>

                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold small mb-1">ওপেনিং ক্যাশ ব্যালেন্স (৳)</label>
                                                        <input type="number" step="0.01" name="opening_cash_balance" class="form-control form-control-sm" value="<?php echo $h['opening_cash_balance']; ?>">
                                                    </div>

                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold small mb-1">বিবরণ / নোট</label>
                                                        <textarea name="description" class="form-control form-control-sm" rows="2"><?php echo Security::sanitize($h['description']); ?></textarea>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold small mb-1">স্ট্যাটাস</label>
                                                        <select name="status" class="form-select form-select-sm">
                                                            <option value="active" <?php echo $h['status'] === 'active' ? 'selected' : ''; ?>>সক্রিয় (Active)</option>
                                                            <option value="inactive" <?php echo $h['status'] === 'inactive' ? 'selected' : ''; ?>>নিষ্ক্রিয় (Inactive)</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer py-2">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save me-1"></i> আপডেট করুন</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add New House Modal -->
<div class="modal fade" id="addHouseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="houses.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title fw-bold fs-6"><i class="fas fa-plus-circle me-1"></i>নতুন মেস/হাউস তৈরি করুন</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">হাউসের নাম <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" required placeholder="e.g. সোনার বাংলা মেস">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ফোন নম্বর <span class="text-danger">*</span></label>
                        <input type="text" name="phone" class="form-control form-control-sm" required placeholder="01700000000">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">মাসিক সাবস্ক্রিপশন ফি (৳)</label>
                        <input type="number" step="0.01" name="monthly_fee" class="form-control form-control-sm" value="300.00" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ঠিকানা</label>
                        <textarea name="address" class="form-control form-control-sm" rows="2" placeholder="হাউসের বিস্তারিত ঠিকানা"></textarea>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ওপেনিং ক্যাশ ব্যালেন্স (৳)</label>
                        <input type="number" step="0.01" name="opening_cash_balance" class="form-control form-control-sm" value="0.00">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">বিবরণ / নোট</label>
                        <textarea name="description" class="form-control form-control-sm" rows="2" placeholder="মেসের সংক্ষিপ্ত বর্ণনা..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">স্ট্যাটাস</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="active">সক্রিয় (Active)</option>
                            <option value="inactive">নিষ্ক্রিয় (Inactive)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-check me-1"></i> মেস তৈরি করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
