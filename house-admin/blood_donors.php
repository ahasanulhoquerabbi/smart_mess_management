<?php
/**
 * House Admin - House Blood Donor Directory & Emergency Tracker
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;

AuthHelper::requireRole(ROLE_HOUSE_ADMIN);

$pageTitle = "মেসের ব্লাড ডোনার ডিরেক্টরি";
$db = Database::getInstance();
$houseId = AuthHelper::getHouseId();

// Filters
$bgFilter = trim($_GET['blood_group'] ?? '');
$statusFilter = trim($_GET['status_filter'] ?? '');
$search = trim($_GET['search'] ?? '');

// Fetch House Details
$stmtHouse = $db->prepare("SELECT * FROM houses WHERE id = :hid");
$stmtHouse->execute([':hid' => $houseId]);
$house = $stmtHouse->fetch();

$query = "SELECT u.*, r.display_name as role_display
          FROM users u
          LEFT JOIN roles r ON u.role_id = r.id
          WHERE u.house_id = :hid AND u.status = 'active'";

$params = [':hid' => $houseId];

if (!empty($bgFilter)) {
    $query .= " AND u.blood_group = :bg";
    $params[':bg'] = $bgFilter;
}

if (!empty($search)) {
    $query .= " AND (u.full_name LIKE :s OR u.mobile LIKE :s OR u.email LIKE :s OR u.username LIKE :s)";
    $params[':s'] = "%$search%";
}

$query .= " ORDER BY u.blood_group ASC, u.last_donation_date ASC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$allUsers = $stmt->fetchAll();

// Role Name Bengali Mapper
function getRoleNameBnHouse(int $roleId, ?string $roleDisplay): string {
    if ($roleId === ROLE_HOUSE_ADMIN) return 'হাউস এডমিন';
    if ($roleId === ROLE_MANAGER) return 'মেস ম্যানেজার';
    if ($roleId === ROLE_MEMBER) return 'মেম্বার';
    return $roleDisplay ?: 'মেম্বার';
}

// Calculate Donors Eligibility
$donors = [];
$totalRegisteredDonors = 0;
$readyDonorsCount = 0;
$waitingDonorsCount = 0;

$bgCounts = [
    'A+' => 0, 'A-' => 0, 'B+' => 0, 'B-' => 0,
    'O+' => 0, 'O-' => 0, 'AB+' => 0, 'AB-' => 0
];

foreach ($allUsers as $u) {
    if (!empty($u['blood_group'])) {
        $totalRegisteredDonors++;
        if (isset($bgCounts[$u['blood_group']])) {
            $bgCounts[$u['blood_group']]++;
        }

        // Check readiness (Eligible if >= 90 days or no donation date)
        $isReady = true;
        $daysDiff = 999;
        if (!empty($u['last_donation_date'])) {
            $lastDate = new DateTime($u['last_donation_date']);
            $today = new DateTime('now');
            $diff = $today->diff($lastDate);
            $daysDiff = $diff->days;
            if ($daysDiff < 90) {
                $isReady = false;
            }
        }

        if ($isReady) {
            $readyDonorsCount++;
        } else {
            $waitingDonorsCount++;
        }

        $u['is_ready'] = $isReady;
        $u['days_diff'] = $daysDiff;

        if ($statusFilter === 'ready' && !$isReady) continue;
        if ($statusFilter === 'waiting' && $isReady) continue;

        $donors[] = $u;
    }
}

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <!-- Header Banner -->
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-hand-holding-medical text-danger me-2"></i>ব্লাড ডোনার ডিরেক্টরি - <?php echo Security::sanitize($house['name'] ?? 'মেস'); ?></h3>
                <p class="text-muted small mb-0">আপনার মেসের সকল সদস্য ও ম্যানেজারের রক্তের গ্রুপ, রক্তদানের ইতিহাস এবং জরুরি ট্র্যাকিং</p>
            </div>
            <button onclick="window.print();" class="btn btn-outline-secondary btn-sm"><i class="fas fa-print me-1"></i> প্রিন্ট করুন</button>
        </div>

        <!-- 3 Stat Cards for Donors -->
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-danger-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">মেসে মোট নিবন্ধিত ডোনার</small>
                            <h3 class="fw-bold mb-0 text-danger"><?php echo FormatHelper::bnNum($totalRegisteredDonors); ?> জন</h3>
                            <small class="text-muted">রক্তের গ্রুপ সেট করা মেম্বার</small>
                        </div>
                        <div class="stat-icon bg-danger text-white rounded-circle p-2">
                            <i class="fas fa-tint fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-success-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">রক্তদানে প্রস্তুত (Ready Donors)</small>
                            <h3 class="fw-bold mb-0 text-success"><?php echo FormatHelper::bnNum($readyDonorsCount); ?> জন</h3>
                            <small class="text-success"><i class="fas fa-check-circle"></i> ৩ মাসের বেশি বা নতুন</small>
                        </div>
                        <div class="stat-icon bg-success text-white rounded-circle p-2">
                            <i class="fas fa-heartbeat fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card p-3 rounded-3 shadow-sm bg-warning-soft">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1">অপেক্ষমাণ ডোনার (Waiting)</small>
                            <h3 class="fw-bold mb-0 text-warning"><?php echo FormatHelper::bnNum($waitingDonorsCount); ?> জন</h3>
                            <small class="text-warning"><i class="fas fa-hourglass-half"></i> সম্প্রতি রক্ত দিয়েছেন</small>
                        </div>
                        <div class="stat-icon bg-warning text-white rounded-circle p-2">
                            <i class="fas fa-clock fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-3">
                <form action="blood_donors.php" method="GET" class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small mb-1 text-danger"><i class="fas fa-tint me-1"></i> রক্তের গ্রুপ</label>
                        <select name="blood_group" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- সকল রক্তের গ্রুপ --</option>
                            <?php foreach (['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $bg): ?>
                                <option value="<?php echo $bg; ?>" <?php echo $bgFilter === $bg ? 'selected' : ''; ?>>
                                    <?php echo $bg; ?> (<?php echo FormatHelper::bnNum($bgCounts[$bg]); ?> জন)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold small mb-1"><i class="fas fa-user-check me-1"></i> ডোনারের অবস্থা</label>
                        <select name="status_filter" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- সকল ডোনার --</option>
                            <option value="ready" <?php echo $statusFilter === 'ready' ? 'selected' : ''; ?>>রক্তদানে প্রস্তুত (Ready)</option>
                            <option value="waiting" <?php echo $statusFilter === 'waiting' ? 'selected' : ''; ?>>অপেক্ষমাণ (Waiting)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold small mb-1">মেম্বার নাম/ফোন দিয়ে খুঁজুন</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="search" class="form-control" value="<?php echo Security::sanitize($search); ?>" placeholder="Search name or mobile...">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Donors List Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-2">
                <h5 class="fw-bold mb-0 text-danger fs-6"><i class="fas fa-tint me-1"></i>মেসের ব্লাড ডোনার তালিকা (<?php echo FormatHelper::bnNum(count($donors)); ?> জন)</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>ডোনারের নাম & ভূমিকা</th>
                            <th class="text-center">রক্তের গ্রুপ</th>
                            <th>মোবাইল নম্বর</th>
                            <th>জরুরি যোগাযোগ</th>
                            <th>সর্বশেষ রক্তদান</th>
                            <th class="text-center">রক্তদানের অবস্থা</th>
                            <th class="text-center">যোগাযোগ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($donors)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">কোনো ব্লাড ডোনার পাওয়া যায়নি। ফিল্টার পরিবর্তন করে চেষ্টা করুন।</td></tr>
                        <?php else: ?>
                            <?php foreach ($donors as $idx => $d): ?>
                                <tr>
                                    <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                    <td>
                                        <div class="fw-bold"><?php echo Security::sanitize($d['full_name']); ?></div>
                                        <small class="badge bg-light text-dark border"><?php echo getRoleNameBnHouse((int)$d['role_id'], $d['role_display'] ?? null); ?></small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-danger fs-6 px-3 py-1 shadow-sm"><i class="fas fa-tint me-1"></i> <?php echo Security::sanitize($d['blood_group']); ?></span>
                                    </td>
                                    <td>
                                        <a href="tel:<?php echo htmlspecialchars($d['mobile']); ?>" class="text-decoration-none fw-bold text-dark">
                                            <i class="fas fa-phone-alt me-1 text-primary"></i> <?php echo FormatHelper::bnNum($d['mobile']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php if (!empty($d['emergency_contact'])): ?>
                                            <small class="text-dark fw-bold"><?php echo Security::sanitize($d['emergency_contact']); ?></small>
                                        <?php else: ?>
                                            <small class="text-muted">দেওয়া নেই</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($d['last_donation_date'])): ?>
                                            <div><?php echo FormatHelper::formatDate($d['last_donation_date']); ?></div>
                                            <small class="text-muted">(<?php echo FormatHelper::bnNum($d['days_diff']); ?> দিন আগে)</small>
                                        <?php else: ?>
                                            <span class="text-muted small">কখনো রক্ত দেননি / তথ্য নেই</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($d['is_ready']): ?>
                                            <span class="badge bg-success py-2 px-3"><i class="fas fa-check-circle me-1"></i> রক্তদানে প্রস্তুত</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark py-2 px-2"><i class="fas fa-hourglass-half me-1"></i> অপেক্ষমাণ (<?php echo FormatHelper::bnNum(90 - $d['days_diff']); ?> দিন বাকি)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            <a href="tel:<?php echo htmlspecialchars($d['mobile']); ?>" class="btn btn-sm btn-success" title="কল দিন">
                                                <i class="fas fa-phone"></i>
                                            </a>
                                            <a href="https://wa.me/88<?php echo preg_replace('/[^0-9]/', '', $d['mobile']); ?>" target="_blank" class="btn btn-sm btn-outline-success" title="হোয়াটসঅ্যাপে মেসেজ দিন">
                                                <i class="fab fa-whatsapp"></i>
                                            </a>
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

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
