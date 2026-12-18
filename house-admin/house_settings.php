<?php
/**
 * House Admin - House Settings
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::requireRole(ROLE_HOUSE_ADMIN);

$pageTitle = "হাউস সেটিংস";
$db = Database::getInstance();
$houseId = AuthHelper::getHouseId();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $name = trim($_POST['name'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $openingCash = (float)($_POST['opening_cash_balance'] ?? 0);

        if (empty($name) || empty($phone)) {
            $error = 'হাউসের নাম এবং ফোন নম্বর প্রদান করুন।';
        } else {
            $stmt = $db->prepare("UPDATE houses SET name = :n, address = :a, phone = :p, description = :d, opening_cash_balance = :oc WHERE id = :hid");
            $stmt->execute([
                ':n' => $name,
                ':a' => $address,
                ':p' => $phone,
                ':d' => $description,
                ':oc' => $openingCash,
                ':hid' => $houseId
            ]);
            ActivityLogger::log('house_settings_update', 'house', null, ['name' => $name], $houseId);
            $message = 'হাউস তথ্য সফলভাবে আপডেট করা হয়েছে।';
        }
    }
}

// Fetch current house
$stmtHouse = $db->prepare("SELECT * FROM houses WHERE id = :hid");
$stmtHouse->execute([':hid' => $houseId]);
$house = $stmtHouse->fetch();

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-sliders-h text-primary me-2"></i>হাউস সেটিংস</h3>
                <p class="text-muted small mb-0">আপনার মেসের মৌলিক তথ্য ও ওপেনিং ক্যাশ পরিবর্তন করুন</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show mb-3 py-2"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-3 py-2"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-3 col-md-8">
            <div class="card-body p-3">
                <form action="house_settings.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">মেস / হাউসের নাম <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" value="<?php echo Security::sanitize($house['name'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">যোগাযোগের ফোন নম্বর <span class="text-danger">*</span></label>
                        <input type="text" name="phone" class="form-control form-control-sm" value="<?php echo Security::sanitize($house['phone'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ঠিকানা</label>
                        <textarea name="address" class="form-control form-control-sm" rows="2"><?php echo Security::sanitize($house['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">ওপেনিং ক্যাশ ব্যালেন্স (৳)</label>
                        <input type="number" step="0.01" name="opening_cash_balance" class="form-control form-control-sm" value="<?php echo $house['opening_cash_balance'] ?? '0.00'; ?>">
                        <small class="text-muted d-block mt-1">ক্যাশ বুকের ওপেনিং প্রারম্ভিক ক্যাশ টাকা</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">হাউসের বর্ণনা / সাধারণ নির্দেশনা</label>
                        <textarea name="description" class="form-control form-control-sm" rows="3"><?php echo Security::sanitize($house['description'] ?? ''); ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm px-4"><i class="fas fa-save me-1"></i> সেভ সেটিংস</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
