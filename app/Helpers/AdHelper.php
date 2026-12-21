<?php
/**
 * Global Advertisement Settings & Role Targeting Helper
 * Supports Adsterra, Monetag, AdSense, Custom HTML/JS, Image Banner, Video, and Android WebView AdMob Bridge.
 * Smart House & Mess Management System
 */

namespace App\Helpers;

use PDO;

class AdHelper {

    public const SETTING_KEYS = [
        'ad_enabled',
        'ad_title',
        'ad_mode',
        'ad_code',
        'ad_image_url',
        'ad_video_url',
        'ad_click_url',
        'ad_interval_minutes',
        'ad_duration_seconds',
        'ad_target_roles',
        'ad_webview_bridge_fn',
        'ad_fallback_enabled',
        'ad_fallback_image_url',
        'ad_fallback_click_url',
        'ad_fallback_html',
    ];

    /**
     * Self-hosted fallback banner HTML (never blocked by AdGuard DNS / AdBlockers).
     * Shown automatically only if the third-party ad network script fails to load or is blocked.
     */
    public static function getDefaultFallbackAdHtml(): string {
        return <<<'HTML'
<div style="background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 60%, #0ea5e9 100%); color: #fff; border-radius: 16px; padding: 28px 22px; text-align: center; font-family: 'Segoe UI', system-ui, sans-serif; box-shadow: 0 12px 30px rgba(15,23,42,0.22);">
    <div style="display:inline-block; background:rgba(255,255,255,0.18); color:#fde68a; font-size:11px; font-weight:700; letter-spacing:0.6px; padding:4px 12px; border-radius:999px; margin-bottom:14px;">
        SMART MESS PRO
    </div>
    <h3 style="margin:0 0 10px; font-size:21px; font-weight:800; line-height:1.35;">
        বিজ্ঞাপন ছাড়াই মেস পরিচালনা করতে চান?
    </h3>
    <p style="margin:0 auto 18px; max-width:390px; font-size:14px; color:rgba(255,255,255,0.9); line-height:1.6;">
        সকল মেম্বার, মিল, বাজার খরচ ও মাসিক হিসাব ঝামেলামুক্ত ও <strong>১০০% অ্যাড-ফ্রি</strong> ব্যবহার করতে আপনার হাউসের মাসিক সাবস্ক্রিপশন চালু করুন।
    </p>
    <div style="display:flex; gap:8px; flex-wrap:wrap; justify-content:center; font-size:12px;">
        <span style="background:rgba(255,255,255,0.16); padding:6px 12px; border-radius:999px;">&#10003; অটো মিল রেট হিসাব</span>
        <span style="background:rgba(255,255,255,0.16); padding:6px 12px; border-radius:999px;">&#10003; লাইভ রিপোর্ট & PDF</span>
        <span style="background:rgba(255,255,255,0.16); padding:6px 12px; border-radius:999px;">&#10003; ১০০% অ্যাড-ফ্রি প্যানেল</span>
    </div>
</div>
HTML;
    }

    /**
     * Default demo sponsored banner HTML so ads are immediately visible
     * until Super Admin pastes a live Adsterra / Monetag / Sponsor code.
     */
    public static function getDefaultDemoAdHtml(): string {
        return <<<'HTML'
<div style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 55%, #2563eb 100%); color: #fff; border-radius: 16px; padding: 32px 24px; text-align: center; box-shadow: inset 0 1px 0 rgba(255,255,255,0.18);">
    <div style="display:inline-flex; align-items:center; justify-content:center; width:64px; height:64px; border-radius:18px; background:rgba(255,255,255,0.15); margin-bottom:16px; font-size:28px;">
        <i class="fas fa-bullhorn text-warning"></i>
    </div>
    <h4 style="font-weight:800; margin-bottom:10px; letter-spacing:-0.2px;">আপনার বিজ্ঞাপন এখানে প্রদর্শিত হবে</h4>
    <p style="color:rgba(255,255,255,0.85); font-size:14px; max-width:420px; margin:0 auto 18px; line-height:1.6;">
        এটি একটি ডেমো স্পনসরড অ্যাড। <strong>Super Admin → অ্যাড সেটিংস</strong> থেকে আপনার <strong>Adsterra / Monetag / Custom HTML / Image / Video</strong> অ্যাড কোড বসালে এখানেই রিয়েল অ্যাড দেখাবে।
    </p>
    <div style="display:inline-flex; gap:8px; flex-wrap:wrap; justify-content:center; font-size:12px;">
        <span style="background:rgba(255,255,255,0.16); padding:5px 12px; border-radius:999px;"><i class="fas fa-clock me-1"></i> ২ ঘণ্টা পর পর</span>
        <span style="background:rgba(255,255,255,0.16); padding:5px 12px; border-radius:999px;"><i class="fas fa-hourglass-half me-1"></i> ৩০ সেকেন্ড কাউন্টডাউন</span>
        <span style="background:rgba(255,255,255,0.16); padding:5px 12px; border-radius:999px;"><i class="fas fa-users me-1"></i> House Admin / Manager / Member</span>
    </div>
</div>
HTML;
    }

    /**
     * Default settings array
     */
    public static function getDefaults(): array {
        return [
            'ad_enabled'           => '1',
            'ad_title'             => 'স্পনসরড বিজ্ঞাপন (Sponsored Ad)',
            'ad_mode'              => 'custom_html',
            'ad_code'              => self::getDefaultDemoAdHtml(),
            'ad_image_url'         => '',
            'ad_video_url'         => '',
            'ad_click_url'         => '',
            'ad_interval_minutes'  => '120', // 2 hours
            'ad_duration_seconds'  => '30',  // 30 seconds
            'ad_target_roles'      => ROLE_HOUSE_ADMIN . ',' . ROLE_MANAGER . ',' . ROLE_MEMBER,
            'ad_webview_bridge_fn' => 'showRewardedAd',
            'ad_fallback_enabled'  => '1',
            'ad_fallback_image_url'=> '',
            'ad_fallback_click_url'=> '',
            'ad_fallback_html'     => self::getDefaultFallbackAdHtml(),
        ];
    }

    /**
     * Load global ad settings from the `settings` table (`house_id IS NULL`)
     */
    public static function getSettings(): array {
        $defaults = self::getDefaults();
        try {
            $db = Database::getInstance();
            $placeholders = implode(',', array_fill(0, count(self::SETTING_KEYS), '?'));
            $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings WHERE house_id IS NULL AND setting_key IN ($placeholders)");
            $stmt->execute(self::SETTING_KEYS);
            $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

            foreach ($rows as $key => $val) {
                if (array_key_exists($key, $defaults)) {
                    $defaults[$key] = $val;
                }
            }
        } catch (\Throwable $e) {
            // Fall back safely to defaults
        }

        // Normalize numeric values
        $defaults['ad_interval_minutes'] = (string)max(1, (int)$defaults['ad_interval_minutes']);
        $defaults['ad_duration_seconds'] = (string)max(5, (int)$defaults['ad_duration_seconds']);

        return $defaults;
    }

    /**
     * Save global ad settings safely without duplicate NULL-key rows
     */
    public static function saveSettings(array $data): void {
        $db = Database::getInstance();
        $allowedModes = ['custom_html', 'image_banner', 'video', 'webview_admob'];

        $targetRoles = $data['ad_target_roles'] ?? [];
        if (is_array($targetRoles)) {
            $cleanRoles = array_values(array_unique(array_filter(array_map('intval', $targetRoles), function ($r) {
                return in_array($r, [ROLE_SUPER_ADMIN, ROLE_HOUSE_ADMIN, ROLE_MANAGER, ROLE_MEMBER, ROLE_SUPPORT_ADMIN], true);
            })));
            $targetRolesStr = implode(',', $cleanRoles);
        } else {
            $targetRolesStr = trim((string)$targetRoles);
        }

        $mode = trim((string)($data['ad_mode'] ?? 'custom_html'));
        if (!in_array($mode, $allowedModes, true)) {
            $mode = 'custom_html';
        }

        $toSave = [
            'ad_enabled'           => !empty($data['ad_enabled']) ? '1' : '0',
            'ad_title'             => trim((string)($data['ad_title'] ?? 'স্পনসরড বিজ্ঞাপন (Sponsored Ad)')),
            'ad_mode'              => $mode,
            'ad_code'              => (string)($data['ad_code'] ?? ''),
            'ad_image_url'         => trim((string)($data['ad_image_url'] ?? '')),
            'ad_video_url'         => trim((string)($data['ad_video_url'] ?? '')),
            'ad_click_url'         => trim((string)($data['ad_click_url'] ?? '')),
            'ad_interval_minutes'  => (string)max(1, min(1440, (int)($data['ad_interval_minutes'] ?? 120))),
            'ad_duration_seconds'  => (string)max(5, min(300, (int)($data['ad_duration_seconds'] ?? 30))),
            'ad_target_roles'       => $targetRolesStr,
            'ad_webview_bridge_fn'  => preg_replace('/[^a-zA-Z0-9_]/', '', (string)($data['ad_webview_bridge_fn'] ?? 'showRewardedAd')) ?: 'showRewardedAd',
            'ad_fallback_enabled'   => !empty($data['ad_fallback_enabled']) ? '1' : '0',
            'ad_fallback_image_url' => trim((string)($data['ad_fallback_image_url'] ?? '')),
            'ad_fallback_click_url' => trim((string)($data['ad_fallback_click_url'] ?? '')),
            'ad_fallback_html'      => (string)($data['ad_fallback_html'] ?? ''),
        ];

        $selectStmt = $db->prepare("SELECT id FROM settings WHERE house_id IS NULL AND setting_key = :k ORDER BY id DESC LIMIT 1");
        $updateStmt = $db->prepare("UPDATE settings SET setting_value = :v, updated_at = NOW() WHERE id = :id");
        $insertStmt = $db->prepare("INSERT INTO settings (house_id, setting_key, setting_value, updated_at) VALUES (NULL, :k, :v, NOW())");

        foreach ($toSave as $key => $value) {
            $selectStmt->execute([':k' => $key]);
            $existingId = $selectStmt->fetchColumn();
            if ($existingId) {
                $updateStmt->execute([':v' => $value, ':id' => $existingId]);
            } else {
                $insertStmt->execute([':k' => $key, ':v' => $value]);
            }
        }
    }

    /**
     * Get configured target role IDs as int array
     */
    public static function getTargetRoleIds(?array $settings = null): array {
        $settings = $settings ?? self::getSettings();
        $raw = trim((string)($settings['ad_target_roles'] ?? ''));
        if ($raw === '') {
            return [];
        }
        return array_values(array_unique(array_filter(array_map('intval', explode(',', $raw)))));
    }

    /**
     * Check whether the ad modal should automatically show for the given role
     */
    public static function shouldShowForRole(?int $roleId, ?array $settings = null): bool {
        if (!$roleId) {
            return false;
        }
        $settings = $settings ?? self::getSettings();
        if (($settings['ad_enabled'] ?? '0') !== '1') {
            return false;
        }
        $targetRoles = self::getTargetRoleIds($settings);
        return in_array((int)$roleId, $targetRoles, true);
    }

    /**
     * Role labels for UI checkboxes
     */
    public static function getAvailableRoles(): array {
        return [
            ROLE_HOUSE_ADMIN   => 'হাউস এডমিন (House Admin)',
            ROLE_MANAGER       => 'ম্যানেজার (Manager)',
            ROLE_MEMBER        => 'মেম্বার (Member)',
            ROLE_SUPPORT_ADMIN => 'সাপোর্ট এডমিন (Support Admin)',
            ROLE_SUPER_ADMIN   => 'সুপার এডমিন (Super Admin)',
        ];
    }
}
