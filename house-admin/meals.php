<?php
/**
 * House Admin & Manager - Meal Management
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\AuthHelper;
use App\Helpers\Database;
use App\Helpers\FormatHelper;
use App\Helpers\Security;
use App\Helpers\ActivityLogger;
use App\Helpers\AccountingHelper;

AuthHelper::requireLogin();
$userRole = AuthHelper::getUserRole();

if ($userRole === ROLE_MANAGER) {
    AuthHelper::requirePermission('meal_view');
} elseif ($userRole !== ROLE_HOUSE_ADMIN && $userRole !== ROLE_SUPER_ADMIN) {
    die("Permission Denied.");
}

$pageTitle = "মিল পরিচালনা";
$db = Database::getInstance();
$houseId = AuthHelper::getHouseId();

$selectedDate = $_GET['date'] ?? date('Y-m-d');
$monthStr = date('Y-m', strtotime($selectedDate));

$message = '';
$error = '';

// Check if Month is Locked
$isLocked = AccountingHelper::isMonthLocked($houseId, $monthStr);

// Handle Batch Meal Entry / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isLocked) {
        $error = 'এই মাসটির হিসাব লক করা হয়েছে। নতুন মিল এন্ট্রি বা এডিট করা সম্ভব নয়।';
    } else {
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!Security::verifyCsrfToken($csrfToken)) {
            $error = 'নিরাপত্তা টোকেন অকার্যকর।';
        } else {
            $mealDate = $_POST['meal_date'] ?? date('Y-m-d');
            $mealsData = $_POST['meals'] ?? [];

            foreach ($mealsData as $userId => $mInfo) {
                $bf = (float)($mInfo['breakfast'] ?? 0);
                $ln = (float)($mInfo['lunch'] ?? 0);
                $dn = (float)($mInfo['dinner'] ?? 0);
                $isVacation = isset($mInfo['is_vacation']) ? 1 : 0;
                $note = trim($mInfo['note'] ?? '');

                $total = $bf + $ln + $dn;

                $upsert = $db->prepare("INSERT INTO meal_entries (house_id, user_id, meal_date, breakfast, lunch, dinner, total_meal, is_vacation, note, created_by, created_at)
                    VALUES (:hid, :uid, :mdate, :bf, :ln, :dn, :tot, :vac, :note, :cb, NOW())
                    ON DUPLICATE KEY UPDATE
                    breakfast = VALUES(breakfast),
                    lunch = VALUES(lunch),
                    dinner = VALUES(dinner),
                    total_meal = VALUES(total_meal),
                    is_vacation = VALUES(is_vacation),
                    note = VALUES(note),
                    updated_at = NOW()");

                $upsert->execute([
                    ':hid' => $houseId,
                    ':uid' => $userId,
                    ':mdate' => $mealDate,
                    ':bf' => $bf,
                    ':ln' => $ln,
                    ':dn' => $dn,
                    ':tot' => $total,
                    ':vac' => $isVacation,
                    ':note' => $note,
                    ':cb' => AuthHelper::getUserId()
                ]);
            }

            // Sync Monthly Cycle & Balances
            AccountingHelper::calculateAndSyncMonthlyCycle($houseId, date('Y-m', strtotime($mealDate)));

            ActivityLogger::log('meal_batch_save', 'meals', null, ['date' => $mealDate], $houseId);
            $message = FormatHelper::formatDate($mealDate) . ' তারিখের মিল হিসাব সফলভাবে সেভ করা হয়েছে।';
        }
    }
}

// Fetch Active Members of House
$stmtMem = $db->prepare("SELECT id, full_name, mobile FROM users WHERE house_id = :hid AND role_id = " . ROLE_MEMBER . " AND status = 'active' ORDER BY full_name ASC");
$stmtMem->execute([':hid' => $houseId]);
$members = $stmtMem->fetchAll();

// Fetch Existing Meal Entries for Selected Date
$stmtMeals = $db->prepare("SELECT * FROM meal_entries WHERE house_id = :hid AND meal_date = :mdate");
$stmtMeals->execute([':hid' => $houseId, ':mdate' => $selectedDate]);
$existingMealsRaw = $stmtMeals->fetchAll();

$existingMeals = [];
foreach ($existingMealsRaw as $em) {
    $existingMeals[$em['user_id']] = $em;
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
                <h3 class="fw-bold mb-1"><i class="fas fa-utensils text-primary me-2"></i>দৈনিক মিল এন্ট্রি ও এডিট</h3>
                <p class="text-muted small mb-0">একক বা ব্যাচ আকারে মেম্বারদের সকাল, দুপুর ও রাতের মিল এন্ট্রি দিন</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-times-circle me-1"></i> <?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <?php if ($isLocked): ?>
            <div class="alert alert-warning py-3"><i class="fas fa-lock me-2"></i> <?php echo FormatHelper::getBnMonth(date('m', strtotime($selectedDate))); ?> মাসটি লক করা রয়েছে। মিল পরিবর্তন করা যাবে না।</div>
        <?php endif; ?>

        <!-- Date Selector Form -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body">
                <form action="meals.php" method="GET" class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">তারিখ নির্বাচন করুন</label>
                        <input type="date" name="date" class="form-control form-control-lg" value="<?php echo $selectedDate; ?>" onchange="this.form.submit()">
                    </div>
                    <div class="col-md-6 text-end">
                        <span class="badge bg-primary fs-6 p-2"><i class="fas fa-calendar-day me-1"></i> <?php echo FormatHelper::formatDate($selectedDate); ?></span>
                    </div>
                </form>
            </div>
        </div>

        <!-- Meal Entry Form -->
        <form action="meals.php?date=<?php echo $selectedDate; ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="meal_date" value="<?php echo $selectedDate; ?>">

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-list me-1"></i>সকল মেম্বারের মিল ছক</h5>
                    <?php if (!$isLocked): ?>
                        <button type="submit" class="btn btn-success"><i class="fas fa-save me-1"></i> সব মিল সেভ করুন</button>
                    <?php endif; ?>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>সদস্যের নাম</th>
                                <th class="text-center">নাস্তা (Breakfast)</th>
                                <th class="text-center">দুপুর (Lunch)</th>
                                <th class="text-center">রাত (Dinner)</th>
                                <th class="text-center">ভ্যাকেশন (Vacation)</th>
                                <th>নোট</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($members)): ?>
                                <tr><td colspan="7" class="text-center py-4 text-muted">মেসে কোনো সক্রিয় মেম্বার পাওয়া যায়নি।</td></tr>
                            <?php else: ?>
                                <?php foreach ($members as $idx => $m): ?>
                                    <?php
                                        $mId = $m['id'];
                                        $existing = $existingMeals[$mId] ?? null;
                                        $bf = $existing ? $existing['breakfast'] : '1.00';
                                        $ln = $existing ? $existing['lunch'] : '1.00';
                                        $dn = $existing ? $existing['dinner'] : '1.00';
                                        $vac = $existing ? (bool)$existing['is_vacation'] : false;
                                        $note = $existing ? $existing['note'] : '';
                                    ?>
                                    <tr>
                                        <td><?php echo FormatHelper::bnNum($idx + 1); ?></td>
                                        <td class="fw-bold"><?php echo Security::sanitize($m['full_name']); ?></td>
                                        <td style="max-width: 140px;">
                                            <input type="number" step="0.5" min="0" max="10" name="meals[<?php echo $mId; ?>][breakfast]" class="form-control text-center" value="<?php echo $bf; ?>" <?php echo $isLocked ? 'disabled' : ''; ?>>
                                        </td>
                                        <td style="max-width: 140px;">
                                            <input type="number" step="0.5" min="0" max="10" name="meals[<?php echo $mId; ?>][lunch]" class="form-control text-center" value="<?php echo $ln; ?>" <?php echo $isLocked ? 'disabled' : ''; ?>>
                                        </td>
                                        <td style="max-width: 140px;">
                                            <input type="number" step="0.5" min="0" max="10" name="meals[<?php echo $mId; ?>][dinner]" class="form-control text-center" value="<?php echo $dn; ?>" <?php echo $isLocked ? 'disabled' : ''; ?>>
                                        </td>
                                        <td class="text-center">
                                            <input class="form-check-input" type="checkbox" name="meals[<?php echo $mId; ?>][is_vacation]" value="1" <?php echo $vac ? 'checked' : ''; ?> <?php echo $isLocked ? 'disabled' : ''; ?>>
                                        </td>
                                        <td>
                                            <input type="text" name="meals[<?php echo $mId; ?>][note]" class="form-control form-control-sm" value="<?php echo Security::sanitize($note); ?>" placeholder="Note" <?php echo $isLocked ? 'disabled' : ''; ?>>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (!$isLocked && !empty($members)): ?>
                    <div class="card-footer bg-white text-end py-3">
                        <button type="submit" class="btn btn-success px-5"><i class="fas fa-save me-1"></i> সেভ করুন</button>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
