<?php
/**
 * Auth & RBAC Helper with House Admin & Manager Granular Permissions
 * Smart House & Mess Management System
 */

namespace App\Helpers;

use PDO;

class AuthHelper {

    // Ensure session is active & check timeout
    public static function initSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
            self::logout();
            header("Location: " . BASE_URL . "/login.php?timeout=1");
            exit;
        }
        $_SESSION['last_activity'] = time();
    }

    // Check if user is logged in
    public static function isLoggedIn(): bool {
        self::initSession();
        return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
    }

    // Require Login Middleware
    public static function requireLogin(): void {
        if (!self::isLoggedIn()) {
            header("Location: " . BASE_URL . "/login.php");
            exit;
        }

        $userRole = self::getUserRole();
        $houseId = self::getHouseId();

        // Check House Subscription Status (Super Admin, Support Admin & Impersonator bypassed)
        if ($userRole !== ROLE_SUPER_ADMIN && $userRole !== ROLE_SUPPORT_ADMIN && empty($_SESSION['super_admin_impersonator']) && $houseId > 0) {
            if (self::isHouseSubscriptionExpired($houseId)) {
                die("<div style='padding:50px; text-align:center; font-family:sans-serif; max-width:600px; margin:50px auto; background:#fff; border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,0.1); border-top:5px solid #dc3545;'>
                    <h2 style='color:#dc3545; margin-bottom:15px;'><i class='fas fa-exclamation-triangle'></i> সার্ভিস সাময়িকভাবে স্থগিত!</h2>
                    <p style='font-size:16px; color:#4b5563; line-height:1.6;'>আপনার হাউসের/মেসের মাসিক সাবস্ক্রিপশন ফি বিল মেয়াদ শেষ হয়ে গেছে। মেসের সার্ভিস সক্রিয় করতে সুপার এডমিনের সাথে যোগাযোগ করুন।</p>
                    <a href='" . BASE_URL . "/logout.php' style='display:inline-block; margin-top:20px; padding:10px 25px; background:#0d6efd; color:#fff; text-decoration:none; border-radius:6px; font-weight:bold;'>লগআউট করুন</a>
                </div>");
            }
        }

        // Check if Manager account is expired
        if ($userRole === ROLE_MANAGER) {
            $userId = $_SESSION['user_id'];

            if (self::isManagerExpired($userId, $houseId)) {
                if (!AccountingHelper::hasUnsettledBalances($houseId)) {
                    $db = Database::getInstance();
                    $demote = $db->prepare("UPDATE users SET role_id = :rid WHERE id = :uid");
                    $demote->execute([':rid' => ROLE_MEMBER, ':uid' => $userId]);

                    $_SESSION['user_role'] = ROLE_MEMBER;
                    $_SESSION['is_settlement_mode'] = false;
                    header("Location: " . BASE_URL . "/member/dashboard.php?demoted=1");
                    exit;
                } else {
                    $_SESSION['is_settlement_mode'] = true;
                }
            } else {
                $_SESSION['is_settlement_mode'] = false;
            }
        }
    }

    // Check if House Subscription is Expired or Suspended
    public static function isHouseSubscriptionExpired(int $houseId): bool {
        if ($houseId <= 0) return false;
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT subscription_status, subscription_expiry FROM houses WHERE id = :hid");
        $stmt->execute([':hid' => $houseId]);
        $house = $stmt->fetch();
        if (!$house) return false;

        if ($house['subscription_status'] === 'suspended') return true;
        if (!empty($house['subscription_expiry']) && $house['subscription_expiry'] < date('Y-m-d')) return true;

        return false;
    }

    // Check Support Admin Permission
    public static function hasSupportPermission(int $userId, string $permissionKey): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT is_granted FROM support_admin_permissions WHERE user_id = :uid AND permission_key = :pkey");
        $stmt->execute([':uid' => $userId, ':pkey' => $permissionKey]);
        $row = $stmt->fetch();
        return $row ? (bool)$row['is_granted'] : false;
    }

    // Check House Admin Granular Permission
    public static function hasHouseAdminPermission(int $userId, int $houseId, string $permissionKey): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT is_granted FROM house_admin_permissions WHERE user_id = :uid AND house_id = :hid AND permission_key = :pkey");
        $stmt->execute([
            ':uid' => $userId,
            ':hid' => $houseId,
            ':pkey' => $permissionKey
        ]);
        $row = $stmt->fetch();
        // If not explicitly set in table, default is granted (true)
        return $row ? (bool)$row['is_granted'] : true;
    }

    // Require House Admin Permission Middleware
    public static function requireHouseAdminPermission(string $permissionKey): void {
        self::requireLogin();
        $userRole = self::getUserRole();

        if ($userRole === ROLE_SUPER_ADMIN || $userRole === ROLE_SUPPORT_ADMIN || !empty($_SESSION['super_admin_impersonator'])) {
            return;
        }

        if ($userRole === ROLE_HOUSE_ADMIN) {
            $userId = self::getUserId();
            $houseId = self::getHouseId();

            if (!self::hasHouseAdminPermission($userId, $houseId, $permissionKey)) {
                die("<div style='padding:50px; text-align:center; font-family:sans-serif; max-width:600px; margin:50px auto; background:#fff; border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,0.1); border-top:5px solid #dc3545;'>
                    <h2 style='color:#dc3545; margin-bottom:15px;'><i class='fas fa-lock'></i> পারমিশন প্রয়োজন! (Permission Denied)</h2>
                    <p style='font-size:16px; color:#4b5563;'>হাউস এডমিন হিসেবে আপনার এই ফিচারটি ব্যবহারের অনুমতি সুপার এডমিন থেকে দেওয়া হয়নি।</p>
                    <a href='" . BASE_URL . "/house-admin/dashboard.php' style='display:inline-block; margin-top:20px; padding:10px 25px; background:#0d6efd; color:#fff; text-decoration:none; border-radius:6px; font-weight:bold;'>ড্যাশবোর্ডে ফিরে যান</a>
                </div>");
            }
        }
    }

    // Require Specific Role (Super Admin Impersonator Aware)
    public static function requireRole(int ...$allowedRoles): void {
        self::requireLogin();
        $userRole = self::getUserRole();

        $isSuperAdminImpersonator = (!empty($_SESSION['super_admin_impersonator']) && $_SESSION['super_admin_impersonator']['role'] === ROLE_SUPER_ADMIN);

        if (!in_array($userRole, $allowedRoles) && !($isSuperAdminImpersonator && in_array(ROLE_SUPER_ADMIN, $allowedRoles))) {
            die("<div style='padding:50px; text-align:center; font-family:sans-serif; max-width:600px; margin:50px auto; background:#fff; border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,0.1); border-top:5px solid #dc3545;'>
                <h2 style='color:#dc3545; margin-bottom:15px;'><i class='fas fa-lock'></i> এক্সেস নিষিদ্ধ! (Access Denied)</h2>
                <p style='font-size:16px; color:#4b5563;'>আপনার এই পেজটি ব্যবহারের অনুমতি নেই।</p>
                " . (!empty($_SESSION['super_admin_impersonator']) ? "<a href='" . BASE_URL . "/admin/impersonate.php?action=stop' style='display:inline-block; margin-top:15px; padding:12px 25px; background:#f59e0b; color:#000; font-weight:bold; text-decoration:none; border-radius:6px;'>সুপার এডমিন প্যানেলে ফিরে যান</a>" : "<a href='" . BASE_URL . "' style='display:inline-block; margin-top:15px; padding:12px 25px; background:#0d6efd; color:#fff; text-decoration:none; border-radius:6px;'>হোমপেজে ফিরে যান</a>") . "
            </div>");
        }
    }

    // Require Specific Manager Permission (Checks DB directly!)
    public static function requirePermission(string $permissionKey): void {
        self::requireLogin();

        $role = self::getUserRole();
        if ($role === ROLE_SUPER_ADMIN || $role === ROLE_HOUSE_ADMIN) {
            return;
        }

        if ($role === ROLE_MANAGER) {
            $userId = $_SESSION['user_id'];
            $houseId = $_SESSION['house_id'] ?? 0;

            if (!empty($_SESSION['is_settlement_mode'])) {
                if ($permissionKey !== 'deposit_view' && $permissionKey !== 'deposit_add') {
                    die("<div style='padding:30px; text-align:center; font-family:sans-serif;'>
                        <h2 style='color:#f59e0b;'>মেয়াদ সমাপ্ত - বকেয়া সেটেলমেন্ট মোড!</h2>
                        <p>আপনার ম্যানেজারের মেয়াদ শেষ হয়েছে। শুধুমাত্র বকেয়া টাকা আদায় বা পাওনা পরিশোধের সুযোগ সক্রিয় আছে।</p>
                        <a href='" . BASE_URL . "/house-admin/deposits.php' style='display:inline-block; padding:10px 20px; background:#0d6efd; color:#fff; text-decoration:none; border-radius:5px;'>বকেয়া পরিশোধ পেজে যান</a>
                    </div>");
                }
                return;
            }

            if (!self::hasPermission($userId, $houseId, $permissionKey)) {
                if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'আপনার এই কাজটি করার অনুমতি নেই।']);
                    exit;
                }
                die("<div style='padding:30px; text-align:center; font-family:sans-serif;'>
                    <h2 style='color:#dc3545;'>এক্সেস নিষিদ্ধ! (Access Denied)</h2>
                    <p>ম্যানেজার হিসেবে আপনার এই ফিচারটি ব্যবহারের অনুমতি দেওয়া হয়নি।</p>
                    <a href='" . BASE_URL . "/manager/dashboard.php' style='display:inline-block; padding:10px 20px; background:#0d6efd; color:#fff; text-decoration:none; border-radius:5px;'>ড্যাশবোর্ডে ফিরে যান</a>
                </div>");
            }
        } else {
            die("<div style='padding:20px; color:red;'>এক্সেস নিষিদ্ধ!</div>");
        }
    }

    // Check if Manager has specific permission
    public static function hasPermission(int $userId, int $houseId, string $permissionKey): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT is_granted FROM manager_permissions WHERE user_id = :uid AND house_id = :hid AND permission_key = :pkey");
        $stmt->execute([
            ':uid' => $userId,
            ':hid' => $houseId,
            ':pkey' => $permissionKey
        ]);
        $row = $stmt->fetch();
        return $row ? (bool)$row['is_granted'] : false;
    }

    // Check if Manager account is expired
    public static function isManagerExpired(int $userId, int $houseId): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT expiry_date, duration_type, status FROM manager_validities WHERE user_id = :uid AND house_id = :hid ORDER BY id DESC LIMIT 1");
        $stmt->execute([':uid' => $userId, ':hid' => $houseId]);
        $validity = $stmt->fetch();

        if (!$validity) {
            return false;
        }

        if ($validity['status'] === 'suspended' || $validity['status'] === 'expired') {
            return true;
        }

        if ($validity['duration_type'] === 'permanent' || empty($validity['expiry_date'])) {
            return false;
        }

        $today = date('Y-m-d');
        if ($validity['expiry_date'] < $today) {
            $update = $db->prepare("UPDATE manager_validities SET status = 'expired' WHERE user_id = :uid AND house_id = :hid");
            $update->execute([':uid' => $userId, ':hid' => $houseId]);
            return true;
        }

        return false;
    }

    // Get Logged In User Info
    public static function getUserId(): int {
        return $_SESSION['user_id'] ?? 0;
    }

    public static function getUserRole(): int {
        return $_SESSION['user_role'] ?? 0;
    }

    public static function getHouseId(): int {
        return $_SESSION['house_id'] ?? 0;
    }

    public static function getUserFullName(): string {
        return $_SESSION['full_name'] ?? 'ব্যবহারকারী';
    }

    // Logout Helper
    public static function logout(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }
}
