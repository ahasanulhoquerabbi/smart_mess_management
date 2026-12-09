<?php
/**
 * House Admin & Super Admin - Manager & Custom Permission Management
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::requireRole(ROLE_SUPER_ADMIN, ROLE_HOUSE_ADMIN);

$pageTitle = "ম্যানেজার ও পারমিশন";
$db = Database::getInstance();

$houseId = AuthHelper::getHouseId();
if ($houseId === 0) {
    $houseId = (int)($_GET['house_id'] ?? $_POST['house_id'] ?? $db->query("SELECT id FROM houses WHERE status = 'active' LIMIT 1")->fetchColumn() ?: 0);
}

$message = '';
$error = '';

// Handle Manager Creation / Permission Update / Validity Extension
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $actionType = $_POST['action_type'] ?? '';

        if ($actionType === 'create_manager') {
            $fullName = trim($_POST['full_name'] ?? '');
            $mobile = trim($_POST['mobile'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $durationType = $_POST['duration_type'] ?? '1_month';
            $startDate = $_POST['start_date'] ?? date('Y-m-d');
            $customExpiry = $_POST['custom_expiry_date'] ?? null;
            $targetHouse = (int)($_POST['house_id'] ?? $houseId);

            if (empty($targetHouse) || empty($fullName) || empty($mobile) || empty($email) || empty($username) || empty($password)) {
                $error = 'মেস নির্বাচনসহ সবগুলো তথ্য সঠিকভাবে প্রদান করুন।';
            } else {
                $check = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :u OR email = :e");
                $check->execute([':u' => $username, ':e' => $email]);
                if ($check->fetchColumn() > 0) {
                    $error = 'ইউজারনেম বা ইমেইল আগে থেকেই বিদ্যমান।';
                } else {
                    $hashed = Security::hashPassword($password);
                    $stmtUser = $db->prepare("INSERT INTO users (role_id, house_id, full_name, mobile, email, username, password, joining_date, status, created_at)
                                              VALUES (:rid, :hid, :name, :mobile, :email, :username, :pass, CURDATE(), 'active', NOW())");
                    $stmtUser->execute([
                        ':rid' => ROLE_MANAGER,
                        ':hid' => $targetHouse,
                        ':name' => $fullName,
                        ':mobile' => $mobile,
                        ':email' => $email,
                        ':username' => $username,
                        ':pass' => $hashed
                    ]);
                    $newManagerId = $db->lastInsertId();

                    // Calculate expiry
                    $expiryDate = null;
                    if ($durationType === '1_month') $expiryDate = date('Y-m-d', strtotime('+1 month', strtotime($startDate)));
                    elseif ($durationType === '3_months') $expiryDate = date('Y-m-d', strtotime('+3 months', strtotime($startDate)));
                    elseif ($durationType === '6_months') $expiryDate = date('Y-m-d', strtotime('+6 months', strtotime($startDate)));
                    elseif ($durationType === '12_months') $expiryDate = date('Y-m-d', strtotime('+12 months', strtotime($startDate)));
                    elseif ($durationType === 'custom') $expiryDate = $customExpiry;

                    // Insert Validity
                    $stmtVal = $db->prepare("INSERT INTO manager_validities (user_id, house_id, start_date, expiry_date, duration_type, status, created_by, created_at)
                                             VALUES (:uid, :hid, :sdate, :edate, :dtype, 'active', :cb, NOW())");
                    $stmtVal->execute([
                        ':uid' => $newManagerId,
                        ':hid' => $targetHouse,
                        ':sdate' => $startDate,
                        ':edate' => $expiryDate,
                        ':dtype' => $durationType,
                        ':cb' => AuthHelper::getUserId()
                    ]);

                    // Grant all default permissions initially
                    $insertPerm = $db->prepare("INSERT INTO manager_permissions (user_id, house_id, permission_key, is_granted) VALUES (:uid, :hid, :pkey, 1)");
                    foreach (array_keys(PERMISSIONS_LIST) as $pkey) {
                        $insertPerm->execute([':uid' => $newManagerId, ':hid' => $targetHouse, ':pkey' => $pkey]);
                    }

                    ActivityLogger::log('manager_create', 'users', null, ['id' => $newManagerId], $targetHouse);
                    $message = 'নতুন ম্যানেজার সফলভাবে তৈরি করা হয়েছে এবং ডিফল্ট পারমিশন প্রদান করা হয়েছে।';
                }
            }
        } elseif ($actionType === 'update_permissions') {
            $managerId = (int)($_POST['user_id'] ?? 0);
            $selectedPerms = $_POST['permissions'] ?? [];
            $targetHouse = (int)($_POST['house_id'] ?? $houseId);

            if ($managerId > 0 && $targetHouse > 0) {
                foreach (array_keys(PERMISSIONS_LIST) as $pkey) {
                    $isGranted = in_array($pkey, $selectedPerms) ? 1 : 0;
                    $upsert = $db->prepare("INSERT INTO manager_permissions (user_id, house_id, permission_key, is_granted)
                                            VALUES (:uid, :hid, :pkey, :g)
                                            ON DUPLICATE KEY UPDATE is_granted = VALUES(is_granted)");
                    $upsert->execute([':uid' => $managerId, ':hid' => $targetHouse, ':pkey' => $pkey, ':g' => $isGranted]);
                }
                ActivityLogger::log('manager_permission_update', 'permissions', null, ['manager_id' => $managerId], $targetHouse);
                $message = 'ম্যানেজারের পারমিশন ম্যাট্রিক্স সফলভাবে আপডেট করা হয়েছে।';
            }
        }
    }
}

// Fetch Houses for Super Admin selection
$housesList = $db->query("SELECT id, name FROM houses WHERE status = 'active' ORDER BY name ASC")->fetchAll();

// Fetch House Managers safely
if ($houseId > 0) {
    $stmtManagers = $db->prepare("SELECT u.*, h.name as house_name,
        (SELECT duration_type FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as duration_type,
        (SELECT start_date FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as start_date,
        (SELECT expiry_date FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as expiry_date
        FROM users u
        LEFT JOIN houses h ON u.house_id = h.id
        WHERE u.house_id = :hid AND u.role_id = " . ROLE_MANAGER . "
        ORDER BY u.id DESC");
    $stmtManagers->execute([':hid' => $houseId]);
} else {
    $stmtManagers = $db->prepare("SELECT u.*, h.name as house_name,
        (SELECT duration_type FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as duration_type,
        (SELECT start_date FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as start_date,
        (SELECT expiry_date FROM manager_validities WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as expiry_date
        FROM users u
        LEFT JOIN houses h ON u.house_id = h.id
        WHERE u.role_id = " . ROLE_MANAGER . "
        ORDER BY u.id DESC");
    $stmtManagers->execute();
}
$managers = $stmtManagers->fetchAll();

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-user-tie text-primary me-2"></i>ম্যানেজার ও পারমিশন কন্ট্রোল</h3>
                <p class="text-muted small mb-0">হাউসের জন্য মেস ম্যানেজার তৈরি করুন এবং কাস্টম পারমিশন নির্ধারণ করুন</p>
            </div>
            <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#createManagerModal">
                <i class="fas fa-plus-circle me-1"></i> নতুন ম্যানেজার তৈরি করুন
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- Manager Cards / Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-list me-1"></i>বর্তমান ম্যানেজার তালিকা</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>ম্যানেজারের নাম</th>
                            <th>মেস (House)</th>
                            <th>মোবাইল / ইউজারনেম</th>
                            <th>মেয়াদের অপশন</th>
                            <th>মেয়াদ শেষ</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-center">পারমিশন সেটিং</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($managers)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">কোনো ম্যানেজার পাওয়া যায়নি। নতুন ম্যানেজার তৈরি করতে ওপরের বাটনে ক্লিক করুন।</td></tr>
                        <?php else: ?>
                            <?php foreach ($managers as $idx => $m): ?>
                                <?php
                                    $mHouseId = (int)$m['house_id'];
                                    $isExpired = AuthHelper::isManagerExpired((int)$m['id'], $mHouseId);

                                    // Fetch permissions
                                    $stmtP = $db->prepare("SELECT permission_key FROM manager_permissions WHERE user_id = :uid AND house_id = :hid AND is_granted = 1");
                                    $stmtP->execute([':uid' => $m['id'], ':hid' => $mHouseId]);
                                    $grantedKeys = $stmtP->fetchAll(PDO::FETCH_COLUMN);
                                ?>
                                <tr class="<?php echo $isExpired ? 'table-danger' : ''; ?>">
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td class="fw-bold"><?php echo Security::sanitize($m['full_name']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo Security::sanitize($m['house_name'] ?: 'N/A'); ?></span></td>
                                    <td>
                                        <div><?php echo FormatHelper::bnNum($m['mobile']); ?></div>
                                        <small class="text-muted"><code><?php echo Security::sanitize($m['username']); ?></code></small>
                                    </td>
                                    <td><span class="badge bg-secondary"><?php echo Security::sanitize($m['duration_type'] ?? '1_month'); ?></span></td>
                                    <td class="fw-bold">
                                        <?php
                                            if (empty($m['expiry_date'])) echo '<span class="text-success">স্থায়ী</span>';
                                            else echo FormatHelper::formatDate($m['expiry_date']);
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($isExpired): ?>
                                            <span class="badge bg-danger"><i class="fas fa-lock me-1"></i> মেয়াদ শেষ</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> সক্রিয়</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#permModal<?php echo $m['id']; ?>">
                                            <i class="fas fa-sliders-h me-1"></i> পারমিশন কাস্টমাইজ
                                        </button>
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

<!-- Modals Placed Outside Main Container to Prevent Sidebar Overlapping & Z-Index Offset -->

<!-- Create Manager Modal -->
<div class="modal fade" id="createManagerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="managers.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action_type" value="create_manager">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-1"></i>নতুন মেস ম্যানেজার তৈরি</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if ($houseId === 0): ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold">মেস (House) নির্বাচন করুন <span class="text-danger">*</span></label>
                            <select name="house_id" class="form-select" required>
                                <option value="">-- মেস নির্বাচন --</option>
                                <?php foreach ($housesList as $hl): ?>
                                    <option value="<?php echo $hl['id']; ?>"><?php echo Security::sanitize($hl['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="house_id" value="<?php echo $houseId; ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label fw-bold">ম্যানেজারের নাম <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" required placeholder="e.g. তানভীর হাসান">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">মোবাইল নম্বর <span class="text-danger">*</span></label>
                            <input type="text" name="mobile" class="form-control" required placeholder="01700000000">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">ইমেইল <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required placeholder="manager@example.com">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">ইউজারনেম <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" required placeholder="manager_tanvir">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">পাসওয়ার্ড <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required placeholder="******">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">মেয়াদের অপশন (Validity)</label>
                        <select name="duration_type" class="form-select" required>
                            <option value="1_month">১ মাস (1 Month)</option>
                            <option value="3_months">৩ মাস (3 Months)</option>
                            <option value="6_months">৬ মাস (6 Months)</option>
                            <option value="12_months">১ বছর (12 Months)</option>
                            <option value="custom">কাস্টম মেয়াদ</option>
                            <option value="permanent">স্থায়ী (Permanent)</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">শুরুর তারিখ</label>
                            <input type="date" name="start_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">কাস্টম মেয়াদ শেষের তারিখ</label>
                            <input type="date" name="custom_expiry_date" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check me-1"></i> তৈরি করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Permission Customize Modals -->
<?php foreach ($managers as $m): ?>
    <?php
        $mHouseId = (int)$m['house_id'];
        $stmtP = $db->prepare("SELECT permission_key FROM manager_permissions WHERE user_id = :uid AND house_id = :hid AND is_granted = 1");
        $stmtP->execute([':uid' => $m['id'], ':hid' => $mHouseId]);
        $grantedKeys = $stmtP->fetchAll(PDO::FETCH_COLUMN);
    ?>
    <div class="modal fade" id="permModal<?php echo $m['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form action="managers.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="action_type" value="update_permissions">
                    <input type="hidden" name="user_id" value="<?php echo $m['id']; ?>">
                    <input type="hidden" name="house_id" value="<?php echo $mHouseId; ?>">

                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title fw-bold"><i class="fas fa-user-shield me-2"></i>পারমিশন কাস্টমাইজেশন - <?php echo Security::sanitize($m['full_name']); ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small mb-3">যেসব ফিচারের টিক চিহ্ন (Checked) দেওয়া থাকবে ম্যানেজার শুধুমাত্র সেই ফিচারগুলো ব্যবহার করতে পারবেন। ব্যাকএন্ড থেকে এগুলো ভেরিফাই করা হবে।</p>
                        <div class="row g-3">
                            <?php foreach (PERMISSIONS_LIST as $pkey => $label): ?>
                                <div class="col-md-6">
                                    <div class="form-check form-switch border p-2 rounded">
                                        <input class="form-check-input ms-0 me-2" type="checkbox" name="permissions[]" value="<?php echo $pkey; ?>" id="p_<?php echo $m['id'] . '_' . $pkey; ?>" <?php echo in_array($pkey, $grantedKeys) ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-bold" for="p_<?php echo $m['id'] . '_' . $pkey; ?>"><?php echo $label; ?></label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">বাতিল</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> পারমিশন সেভ করুন</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
