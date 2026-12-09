<?php
/**
 * Super Admin - House Management
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::requireRole(ROLE_SUPER_ADMIN);

$pageTitle = "হাউস ম্যানেজমেন্ট";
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
        $status = $_POST['status'] ?? 'active';

        if (empty($name) || empty($phone)) {
            $error = 'হাউসের নাম এবং ফোন নম্বর প্রদান করুন।';
        } else {
            if ($houseId > 0) {
                // Update
                $stmt = $db->prepare("UPDATE houses SET name = :n, address = :a, phone = :p, description = :d, opening_cash_balance = :oc, status = :s WHERE id = :hid");
                $stmt->execute([
                    ':n' => $name, ':a' => $address, ':p' => $phone, ':d' => $description,
                    ':oc' => $openingCash, ':s' => $status, ':hid' => $houseId
                ]);
                ActivityLogger::log('house_edit', 'houses', null, ['id' => $houseId, 'name' => $name]);
                $message = 'হাউস তথ্য সফলভাবে আপডেট করা হয়েছে।';
            } else {
                // Insert
                $stmt = $db->prepare("INSERT INTO houses (name, address, phone, description, opening_cash_balance, status, created_by, created_at)
                                      VALUES (:n, :a, :p, :d, :oc, :s, :cb, NOW())");
                $stmt->execute([
                    ':n' => $name, ':a' => $address, ':p' => $phone, ':d' => $description,
                    ':oc' => $openingCash, ':s' => $status, ':cb' => AuthHelper::getUserId()
                ]);
                $newId = $db->lastInsertId();
                ActivityLogger::log('house_create', 'houses', null, ['id' => $newId, 'name' => $name]);
                $message = 'নতুন হাউস সফলভাবে যোগ করা হয়েছে।';
            }
        }
    }
}

// Fetch Houses List
$houses = $db->query("SELECT * FROM houses ORDER BY id DESC")->fetchAll();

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

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-building text-primary me-2"></i>হাউস পরিচালনা</h3>
                <p class="text-muted small mb-0">নতুন হাউস যোগ করুন বা বিদ্যমান হাউস এডিট করুন</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Add / Edit Form -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-primary">
                            <i class="fas <?php echo $editHouse ? 'fa-edit' : 'fa-plus-circle'; ?> me-1"></i>
                            <?php echo $editHouse ? 'হাউস তথ্য সংশোধন' : 'নতুন হাউস ফর্ম'; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <form action="houses.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            <input type="hidden" name="house_id" value="<?php echo $editHouse['id'] ?? 0; ?>">

                            <div class="mb-3">
                                <label class="form-label fw-bold">হাউসের নাম <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" value="<?php echo Security::sanitize($editHouse['name'] ?? ''); ?>" required placeholder="e.g. সোনার বাংলা মেস">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">ফোন নম্বর <span class="text-danger">*</span></label>
                                <input type="text" name="phone" class="form-control" value="<?php echo Security::sanitize($editHouse['phone'] ?? ''); ?>" required placeholder="01700000000">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">ঠিকানা</label>
                                <textarea name="address" class="form-control" rows="2" placeholder="হাউসের বিস্তারিত ঠিকানা"><?php echo Security::sanitize($editHouse['address'] ?? ''); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">ওপেনিং ক্যাশ ব্যালেন্স (৳)</label>
                                <input type="number" step="0.01" name="opening_cash_balance" class="form-control" value="<?php echo $editHouse['opening_cash_balance'] ?? '0.00'; ?>">
                                <small class="text-muted">হাউস চালুর সময় ক্যাশে জমা থাকা শুরুর টাকা</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">বিবরণ / নোট</label>
                                <textarea name="description" class="form-control" rows="2"><?php echo Security::sanitize($editHouse['description'] ?? ''); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">স্ট্যাটাস</label>
                                <select name="status" class="form-select">
                                    <option value="active" <?php echo ($editHouse['status'] ?? '') === 'active' ? 'selected' : ''; ?>>সক্রিয় (Active)</option>
                                    <option value="inactive" <?php echo ($editHouse['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>নিষ্ক্রিয় (Inactive)</option>
                                </select>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary flex-grow-1"><i class="fas fa-save me-1"></i> সেভ করুন</button>
                                <?php if ($editHouse): ?>
                                    <a href="houses.php" class="btn btn-outline-secondary">বাতিল</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Houses List -->
            <div class="col-md-8">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-list me-1"></i>বিদ্যমান হাউস তালিকা</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>নাম</th>
                                    <th>ফোন</th>
                                    <th>ওপেনিং ক্যাশ</th>
                                    <th>স্ট্যাটাস</th>
                                    <th>তৈরির তারিখ</th>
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
                                            <td><?php echo FormatHelper::formatTaka($h['opening_cash_balance']); ?></td>
                                            <td><?php echo FormatHelper::statusBadge($h['status']); ?></td>
                                            <td><?php echo FormatHelper::formatDate($h['created_at']); ?></td>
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
