<?php
/**
 * User Profile & Blood Donor Information with Strict Image Size Validation
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;

AuthHelper::requireLogin();

$pageTitle = "আমার প্রোফাইল & ব্লাড ডোনার কার্ড";
$db = Database::getInstance();
$userId = AuthHelper::getUserId();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর।';
    } else {
        $actionType = $_POST['action_type'] ?? 'profile_update';

        if ($actionType === 'profile_update') {
            $fullName = trim($_POST['full_name'] ?? '');
            $mobile = trim($_POST['mobile'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $bloodGroup = trim($_POST['blood_group'] ?? '');
            $lastDonationDate = $_POST['last_donation_date'] ?: null;
            $emergencyContact = trim($_POST['emergency_contact'] ?? '');

            if (empty($fullName) || empty($mobile)) {
                $error = 'নাম ও মোবাইল নম্বর প্রদান করুন।';
            } else {
                // Profile Image Upload Handling with Strict 1MB / 1024KB Validation
                $profileImageName = null;
                $uploadError = false;

                if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                    if ($_FILES['profile_image']['size'] > 1048576) {
                        $error = 'ছবিটির সাইজ ১ মেগাবাইটের (1MB / 1024KB) বেশি! অনুগ্রহ করে ১ মেগাবাইটের কম সাইজের ছবি আপলোড করুন।';
                        $uploadError = true;
                    } else {
                        $profileImageName = Security::uploadFile($_FILES['profile_image'], ROOT_PATH . '/uploads');
                        if (!$profileImageName) {
                            $error = 'ছবিটি আপলোড করা সম্ভব হয়নি। সঠিক ফরম্যাটের ছবি (JPG, PNG, WEBP) নির্বাচন করুন।';
                            $uploadError = true;
                        }
                    }
                }

                if (!$uploadError) {
                    $sql = "UPDATE users SET full_name = :name, mobile = :mobile, email = :email, blood_group = :bg, last_donation_date = :ldate, emergency_contact = :em";
                    $params = [
                        ':name' => $fullName,
                        ':mobile' => $mobile,
                        ':email' => $email,
                        ':bg' => $bloodGroup,
                        ':ldate' => $lastDonationDate,
                        ':em' => $emergencyContact,
                        ':uid' => $userId
                    ];

                    if ($profileImageName) {
                        $sql .= ", profile_image = :img";
                        $params[':img'] = $profileImageName;
                        $_SESSION['profile_image'] = $profileImageName;
                    }

                    $sql .= " WHERE id = :uid";
                    $stmt = $db->prepare($sql);
                    $stmt->execute($params);

                    $_SESSION['user_fullname'] = $fullName;

                    ActivityLogger::log('profile_update', 'users', null, ['user_id' => $userId]);
                    $message = 'প্রোফাইল ও রক্তদানের তথ্য সফলভাবে আপডেট করা হয়েছে।';
                }
            }
        } elseif ($actionType === 'password_change') {
            $currentPass = $_POST['current_password'] ?? '';
            $newPass = $_POST['new_password'] ?? '';
            $confirmPass = $_POST['confirm_password'] ?? '';

            if (empty($currentPass) || empty($newPass)) {
                $error = 'সবগুলো পাসওয়ার্ড ফিল্ড পূরণ করুন।';
            } elseif ($newPass !== $confirmPass) {
                $error = 'নতুন পাসওয়ার্ড এবং কনফার্ম পাসওয়ার্ড মিলছে না।';
            } else {
                $stmt = $db->prepare("SELECT password FROM users WHERE id = :uid");
                $stmt->execute([':uid' => $userId]);
                $user = $stmt->fetch();

                if (Security::verifyPassword($currentPass, $user['password'])) {
                    $update = $db->prepare("UPDATE users SET password = :pass WHERE id = :uid");
                    $update->execute([':pass' => Security::hashPassword($newPass), ':uid' => $userId]);
                    $message = 'পাসওয়ার্ড সফলভাবে পরিবর্তন করা হয়েছে।';
                } else {
                    $error = 'বর্তমান পাসওয়ার্ড ভুল হয়েছে।';
                }
            }
        }
    }
}

// Fetch member details
$stmtUser = $db->prepare("SELECT u.*, h.name as house_name FROM users u LEFT JOIN houses h ON u.house_id = h.id WHERE u.id = :uid");
$stmtUser->execute([':uid' => $userId]);
$user = $stmtUser->fetch();

$_SESSION['profile_image'] = $user['profile_image'] ?? '';

$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-id-card text-primary me-2"></i>আমার প্রোফাইল & ব্লাড ডোনার বিবরণ</h3>
                <p class="text-muted small mb-0">ব্যক্তিগত তথ্য, ছবি (সর্বোচ্চ ১ মেগাবাইট / 1MB), রক্তের গ্রুপ ও ইতিহাস আপডেট করুন</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show mb-3 py-2"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-3 py-2"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <div class="row g-3">
            <!-- Left Card: Profile Image & Donor Summary -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="position-relative d-inline-block mx-auto mb-2">
                        <?php if (!empty($user['profile_image']) && file_exists(ROOT_PATH . '/uploads/' . $user['profile_image'])): ?>
                            <img src="<?php echo BASE_URL . '/uploads/' . htmlspecialchars($user['profile_image']); ?>" class="rounded-circle img-thumbnail shadow-sm" style="width: 120px; height: 120px; object-fit: cover;">
                        <?php else: ?>
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto shadow-sm" style="width: 120px; height: 120px; font-size: 3rem; font-weight: 700;">
                                <?php echo mb_substr($user['full_name'], 0, 1); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <h4 class="fw-bold mb-1 fs-5"><?php echo Security::sanitize($user['full_name']); ?></h4>
                    <p class="text-muted small mb-2"><i class="fas fa-building me-1"></i> <?php echo Security::sanitize($user['house_name'] ?: 'সিস্টেম এডমিন'); ?></p>

                    <div class="d-flex justify-content-center gap-2 mb-3">
                        <?php if (!empty($user['blood_group'])): ?>
                            <span class="badge bg-danger fs-6 px-3 py-2"><i class="fas fa-tint me-1"></i> ব্লাড গ্রুপ: <?php echo Security::sanitize($user['blood_group']); ?></span>
                        <?php else: ?>
                            <span class="badge bg-secondary fs-6 px-3 py-2"><i class="fas fa-tint me-1"></i> ব্লাড গ্রুপ সেট করা নেই</span>
                        <?php endif; ?>
                    </div>

                    <div class="p-3 bg-light rounded-3 text-start border">
                        <small class="text-muted d-block fw-bold mb-1">সর্বশেষ রক্তদানের তারিখ:</small>
                        <div class="fw-bold text-dark fs-6">
                            <?php
                                if (!empty($user['last_donation_date'])) {
                                    echo FormatHelper::formatDate($user['last_donation_date']);
                                    $months = (int)date_diff(date_create($user['last_donation_date']), date_create('now'))->format('%m');
                                    if ($months >= 3) {
                                        echo ' <span class="badge bg-success ms-1">রক্তদানে প্রস্তুত</span>';
                                    } else {
                                        echo ' <span class="badge bg-warning text-dark ms-1">অপেক্ষমাণ</span>';
                                    }
                                } else {
                                    echo '<span class="text-muted">তথ্য নেই</span>';
                                }
                            ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Profile Update & Password Change Forms -->
            <div class="col-md-8">
                <!-- Profile Edit Form -->
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header bg-white py-2">
                        <h5 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-user-edit me-2"></i>প্রোফাইল ও রক্তদান তথ্য আপডেট</h5>
                    </div>
                    <div class="card-body p-3">
                        <form action="profile.php" method="POST" enctype="multipart/form-data" id="profileForm">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            <input type="hidden" name="action_type" value="profile_update">

                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <label class="form-label fw-bold small mb-1">পুরো নাম <span class="text-danger">*</span></label>
                                    <input type="text" name="full_name" class="form-control form-control-sm" value="<?php echo Security::sanitize($user['full_name']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="form-label fw-bold small mb-1">মোবাইল নম্বর <span class="text-danger">*</span></label>
                                    <input type="text" name="mobile" class="form-control form-control-sm" value="<?php echo Security::sanitize($user['mobile']); ?>" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <label class="form-label fw-bold small mb-1">ইমেইল এড্রেস</label>
                                    <input type="email" name="email" class="form-control form-control-sm" value="<?php echo Security::sanitize($user['email']); ?>">
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="form-label fw-bold small mb-1">প্রোফাইল ছবি পছন্দ করুন <span class="text-danger">(Max 1MB / 1024KB)</span></label>
                                    <input type="file" name="profile_image" id="profileImageInput" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <label class="form-label fw-bold small mb-1 text-danger"><i class="fas fa-tint me-1"></i> রক্তের গ্রুপ (Blood Group)</label>
                                    <select name="blood_group" class="form-select form-select-sm">
                                        <option value="">-- রক্তের গ্রুপ সিলেক্ট করুন --</option>
                                        <?php
                                            $bGroups = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];
                                            foreach ($bGroups as $bg) {
                                                $selected = ($user['blood_group'] === $bg) ? 'selected' : '';
                                                echo "<option value=\"$bg\" $selected>$bg</option>";
                                            }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="form-label fw-bold small mb-1"><i class="fas fa-calendar-alt me-1"></i> সর্বশেষ রক্তদানের তারিখ</label>
                                    <input type="date" name="last_donation_date" class="form-control form-control-sm" value="<?php echo $user['last_donation_date']; ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small mb-1">জরুরি যোগাযোগ (Emergency Contact)</label>
                                <input type="text" name="emergency_contact" class="form-control form-control-sm" value="<?php echo Security::sanitize($user['emergency_contact'] ?? ''); ?>" placeholder="অভিভাবক/বন্ধুর নাম ও নম্বর">
                            </div>

                            <button type="submit" class="btn btn-primary btn-sm px-4"><i class="fas fa-save me-1"></i> প্রোফাইল সেভ করুন</button>
                        </form>
                    </div>
                </div>

                <!-- Password Change Form -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-2">
                        <h5 class="fw-bold mb-0 text-primary fs-6"><i class="fas fa-key me-2"></i>পাসওয়ার্ড সিকিউরিটি</h5>
                    </div>
                    <div class="card-body p-3">
                        <form action="profile.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            <input type="hidden" name="action_type" value="password_change">

                            <div class="mb-2">
                                <label class="form-label fw-bold small mb-1">বর্তমান পাসওয়ার্ড <span class="text-danger">*</span></label>
                                <input type="password" name="current_password" class="form-control form-control-sm" required placeholder="******">
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <label class="form-label fw-bold small mb-1">নতুন পাসওয়ার্ড <span class="text-danger">*</span></label>
                                    <input type="password" name="new_password" class="form-control form-control-sm" required placeholder="******">
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="form-label fw-bold small mb-1">নতুন পাসওয়ার্ড পুনরায় নিশ্চিত করুন <span class="text-danger">*</span></label>
                                    <input type="password" name="confirm_password" class="form-control form-control-sm" required placeholder="******">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-outline-primary btn-sm px-4"><i class="fas fa-shield-alt me-1"></i> পাসওয়ার্ড পরিবর্তন করুন</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('profileImageInput');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const fileSize = this.files[0].size; // In bytes
                const maxBytes = 1048576; // 1MB = 1024KB
                if (fileSize > maxBytes) {
                    Swal.fire({
                        icon: 'error',
                        title: 'ছবির সাইজ অনেক বড়!',
                        text: 'সর্বোচ্চ ১ মেগাবাইটের (1MB / 1024KB) কম সাইজের ছবি আপলোড করুন। আপনার নির্বাচিত ফাইলের সাইজ ' + (fileSize / (1024 * 1024)).toFixed(2) + ' MB।',
                        confirmButtonText: 'ঠিক আছে'
                    });
                    this.value = ''; // Reset input
                }
            }
        });
    }
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
