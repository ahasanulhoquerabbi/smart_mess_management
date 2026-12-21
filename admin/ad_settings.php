<?php
/**
 * Super Admin - Advertisement & Monetization Settings
 * Controls 2-hour / 30-second countdown ads across House Admin, Manager, Member, and Admin roles.
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/../config/config.php';

use App\Helpers\ActivityLogger;
use App\Helpers\AdHelper;
use App\Helpers\AuthHelper;
use App\Helpers\Security;

AuthHelper::requireRole(ROLE_SUPER_ADMIN);

$pageTitle = "অ্যাড সেটিংস (Monetization & Ads)";
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCsrfToken($csrfToken)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর। অনুগ্রহ করে পেজটি রিলোড করে আবার চেষ্টা করুন।';
    } else {
        if ($_POST['action'] === 'save_ad_settings') {
            AdHelper::saveSettings([
                'ad_enabled'           => isset($_POST['ad_enabled']) ? 1 : 0,
                'ad_title'             => $_POST['ad_title'] ?? 'স্পনসরড বিজ্ঞাপন (Sponsored Ad)',
                'ad_mode'              => $_POST['ad_mode'] ?? 'custom_html',
                'ad_code'              => $_POST['ad_code'] ?? '',
                'ad_image_url'         => $_POST['ad_image_url'] ?? '',
                'ad_video_url'         => $_POST['ad_video_url'] ?? '',
                'ad_click_url'         => $_POST['ad_click_url'] ?? '',
                'ad_interval_minutes'  => $_POST['ad_interval_minutes'] ?? 120,
                'ad_duration_seconds'  => $_POST['ad_duration_seconds'] ?? 30,
                'ad_target_roles'       => $_POST['ad_target_roles'] ?? [],
                'ad_webview_bridge_fn'  => $_POST['ad_webview_bridge_fn'] ?? 'showRewardedAd',
                'ad_fallback_enabled'   => isset($_POST['ad_fallback_enabled']) ? 1 : 0,
                'ad_fallback_image_url' => $_POST['ad_fallback_image_url'] ?? '',
                'ad_fallback_click_url' => $_POST['ad_fallback_click_url'] ?? '',
                'ad_fallback_html'      => $_POST['ad_fallback_html'] ?? '',
            ]);

            ActivityLogger::log('update_ad_settings', 'settings', null, [
                'enabled'  => isset($_POST['ad_enabled']) ? 1 : 0,
                'mode'     => $_POST['ad_mode'] ?? 'custom_html',
                'interval' => (int)($_POST['ad_interval_minutes'] ?? 120),
                'duration' => (int)($_POST['ad_duration_seconds'] ?? 30),
                'roles'    => $_POST['ad_target_roles'] ?? [],
            ]);

            $message = 'অ্যাড সেটিংস সফলভাবে সংরক্ষণ করা হয়েছে! এখন নির্বাচিত রোলের ইউজারদের ড্যাশবোর্ডে এটি সক্রিয় থাকবে।';
        } elseif ($_POST['action'] === 'reset_demo_ad') {
            $current = AdHelper::getSettings();
            $current['ad_enabled'] = '1';
            $current['ad_mode'] = 'custom_html';
            $current['ad_code'] = AdHelper::getDefaultDemoAdHtml();
            $current['ad_interval_minutes'] = '120';
            $current['ad_duration_seconds'] = '30';
            $current['ad_target_roles'] = [ROLE_HOUSE_ADMIN, ROLE_MANAGER, ROLE_MEMBER];
            AdHelper::saveSettings($current);
            $message = 'ডিফল্ট ডেমো অ্যাড (২ ঘণ্টা পর পর, ৩০ সেকেন্ড) পুনরায় রিসেট করা হয়েছে।';
        }
    }
}

$settings = AdHelper::getSettings();
$targetRoleIds = AdHelper::getTargetRoleIds($settings);
$availableRoles = AdHelper::getAvailableRoles();
$csrfToken = Security::generateCsrfToken();

require_once ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/sidebar.php';
?>

<div id="content" class="flex-grow-1">
    <?php require_once ROOT_PATH . '/includes/navbar.php'; ?>

    <div class="container-fluid p-3">
        <!-- Header -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h3 class="fw-bold mb-1"><i class="fas fa-ad text-primary me-2"></i>অ্যাড সেটিংস (Monetization & Ads)</h3>
                <p class="text-muted small mb-0">নির্দিষ্ট সময় পর পর ৩০ সেকেন্ডের বিজ্ঞাপন পপআপ নিয়ন্ত্রণ করুন (Adsterra, Monetag, Custom HTML, Image, Video, অথবা Android WebView AdMob)</p>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-warning fw-semibold shadow-sm" onclick="if (window.smartMessShowAdModal) { window.smartMessShowAdModal(true); }">
                    <i class="fas fa-eye me-1"></i> এখনই লাইভ অ্যাড প্রিভিউ দেখুন
                </button>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show mb-3 py-2">
                <i class="fas fa-check-circle me-1"></i> <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-3 py-2">
                <i class="fas fa-times-circle me-1"></i> <?php echo Security::sanitize($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Quick Status Summary Cards -->
        <div class="row g-3 mb-3">
            <div class="col-md-3 col-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="text-muted small mb-1">স্ট্যাটাস</div>
                        <div class="fw-bold fs-5">
                            <?php if ($settings['ad_enabled'] === '1'): ?>
                                <span class="text-success"><i class="fas fa-check-circle me-1"></i> চালু (Active)</span>
                            <?php else: ?>
                                <span class="text-danger"><i class="fas fa-pause-circle me-1"></i> বন্ধ (Off)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="text-muted small mb-1">সময় বিরতি (Interval)</div>
                        <div class="fw-bold fs-5 text-primary">
                            <?php
                            $mins = (int)$settings['ad_interval_minutes'];
                            echo $mins >= 60 ? round($mins / 60, 1) . ' ঘণ্টা (' . $mins . ' মিনিট)' : $mins . ' মিনিট';
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="text-muted small mb-1">কাউন্টডাউন সময়</div>
                        <div class="fw-bold fs-5 text-warning">
                            <?php echo (int)$settings['ad_duration_seconds']; ?> সেকেন্ড
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="text-muted small mb-1">টার্গেট রোল</div>
                        <div class="fw-bold fs-5 text-info">
                            <?php echo count($targetRoleIds); ?> টি রোল
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <!-- Settings Form -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-sliders-h text-primary me-2"></i>অ্যাড কনফিগারেশন</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo Security::sanitize($csrfToken); ?>">
                            <input type="hidden" name="action" value="save_ad_settings">

                            <div class="form-check form-switch mb-3 p-3 bg-light rounded-3 border">
                                <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="adEnabledSwitch" name="ad_enabled" value="1" <?php echo $settings['ad_enabled'] === '1' ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-bold" for="adEnabledSwitch">
                                    ওয়েবসাইটে বিজ্ঞাপন পপআপ চালু রাখুন
                                </label>
                                <div class="small text-muted mt-1">এটি চালু থাকলে নির্বাচিত রোলের ড্যাশবোর্ডে নির্দিষ্ট সময় পর পর অ্যাড পপআপ আসবে।</div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">অ্যাড শিরোনাম (Title)</label>
                                    <input type="text" name="ad_title" class="form-control" value="<?php echo Security::sanitize($settings['ad_title']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">অ্যাডের ধরন (Ad Mode)</label>
                                    <select name="ad_mode" id="adModeSelect" class="form-select">
                                        <option value="custom_html" <?php echo $settings['ad_mode'] === 'custom_html' ? 'selected' : ''; ?>>Custom HTML / JS Code (Adsterra / Monetag / AdSense)</option>
                                        <option value="image_banner" <?php echo $settings['ad_mode'] === 'image_banner' ? 'selected' : ''; ?>>Image Banner + Click Link</option>
                                        <option value="video" <?php echo $settings['ad_mode'] === 'video' ? 'selected' : ''; ?>>MP4 Video Ad + Click Link</option>
                                        <option value="webview_admob" <?php echo $settings['ad_mode'] === 'webview_admob' ? 'selected' : ''; ?>>Android WebView AdMob Bridge (+ HTML Fallback)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">কত মিনিট পর পর দেখাবে? (120 = ২ ঘণ্টা)</label>
                                    <input type="number" name="ad_interval_minutes" class="form-control" min="1" max="1440" value="<?php echo (int)$settings['ad_interval_minutes']; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">কত সেকেন্ড ধরে অ্যাড চলবে? (Default: 30)</label>
                                    <input type="number" name="ad_duration_seconds" class="form-control" min="5" max="300" value="<?php echo (int)$settings['ad_duration_seconds']; ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small d-block">কোন কোন রোলের ইউজারদের অ্যাড দেখাবে?</label>
                                <div class="row g-2">
                                    <?php foreach ($availableRoles as $rId => $rLabel): ?>
                                        <div class="col-md-6">
                                            <label class="border rounded-2 p-2 d-flex align-items-center gap-2 w-100 bg-light" style="cursor:pointer;">
                                                <input type="checkbox" class="form-check-input m-0" name="ad_target_roles[]" value="<?php echo $rId; ?>" <?php echo in_array($rId, $targetRoleIds, true) ? 'checked' : ''; ?>>
                                                <span class="small fw-semibold"><?php echo Security::sanitize($rLabel); ?></span>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="mb-3" id="adCodeGroup">
                                <label class="form-label fw-semibold small">Custom HTML / Ad Network Script Code</label>
                                <textarea name="ad_code" class="form-control font-monospace" rows="7" placeholder="এখানে Adsterra / Monetag / AdSense / Custom HTML কোড পেস্ট করুন..."><?php echo htmlspecialchars($settings['ad_code'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                                <div class="form-text">Adsterra বা Monetag থেকে পাওয়া <code>&lt;script&gt;...&lt;/script&gt;</code> অথবা ব্যানার HTML এখানে পেস্ট করুন।</div>
                            </div>

                            <div class="mb-3" id="adImageGroup">
                                <label class="form-label fw-semibold small">Image Banner URL</label>
                                <input type="url" name="ad_image_url" class="form-control" placeholder="https://example.com/banner.jpg" value="<?php echo Security::sanitize($settings['ad_image_url']); ?>">
                            </div>

                            <div class="mb-3" id="adVideoGroup">
                                <label class="form-label fw-semibold small">MP4 Video URL</label>
                                <input type="url" name="ad_video_url" class="form-control" placeholder="https://example.com/ad-video.mp4" value="<?php echo Security::sanitize($settings['ad_video_url']); ?>">
                            </div>

                            <div class="mb-3" id="adClickGroup">
                                <label class="form-label fw-semibold small">Click / Target Link URL (ঐচ্ছিক)</label>
                                <input type="url" name="ad_click_url" class="form-control" placeholder="https://example.com/offer" value="<?php echo Security::sanitize($settings['ad_click_url']); ?>">
                            </div>

                            <div class="mb-3" id="adBridgeGroup">
                                <label class="form-label fw-semibold small">Android WebView Bridge Function Name</label>
                                <input type="text" name="ad_webview_bridge_fn" class="form-control" value="<?php echo Security::sanitize($settings['ad_webview_bridge_fn']); ?>">
                                <div class="form-text">Android অ্যাপে <code>window.Android.<?php echo Security::sanitize($settings['ad_webview_bridge_fn']); ?>()</code> কল করবে। সাধারণ ব্রাউজারে উপরের HTML কোড ফলব্যাক হিসেবে দেখাবে।</div>
                            </div>

                            <hr class="my-4">
                            <div class="p-3 bg-light rounded-3 border mb-3">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="adFallbackSwitch" name="ad_fallback_enabled" value="1" <?php echo ($settings['ad_fallback_enabled'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                    <label class="form-check-label fw-bold" for="adFallbackSwitch">
                                        ফলব্যাক ব্যানার চালু রাখুন (AdBlocker / AdGuard DNS ব্লক করলে)
                                    </label>
                                </div>
                                <p class="small text-muted mb-3">যদি কোনো ইউজারের Wi-Fi বা ব্রাউজার (যেমন AdGuard DNS / uBlock) Adsterra ডোমেইন ব্লক করে, তাহলে এরর না দেখিয়ে এই নিজস্ব ব্যানারটি <strong>যেকোনো জায়গা থেকে ১০০% সময়</strong> দেখাবে।</p>
                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">Fallback Image URL (ঐচ্ছিক)</label>
                                        <input type="url" name="ad_fallback_image_url" class="form-control form-control-sm" placeholder="https://example.com/my-sponsor.jpg" value="<?php echo Security::sanitize($settings['ad_fallback_image_url'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">Fallback Click Link URL (ঐচ্ছিক)</label>
                                        <input type="url" name="ad_fallback_click_url" class="form-control form-control-sm" placeholder="https://example.com/offer" value="<?php echo Security::sanitize($settings['ad_fallback_click_url'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label fw-semibold small">Fallback HTML (Image URL খালি থাকলে এটি দেখাবে)</label>
                                    <textarea name="ad_fallback_html" class="form-control form-control-sm font-monospace" rows="4"><?php echo htmlspecialchars($settings['ad_fallback_html'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 pt-2">
                                <button type="submit" class="btn btn-primary fw-semibold px-4">
                                    <i class="fas fa-save me-1"></i> সেটিংস সংরক্ষণ করুন
                                </button>
                                <button type="button" class="btn btn-outline-warning fw-semibold" onclick="if (window.smartMessShowAdModal) { window.smartMessShowAdModal(true); }">
                                    <i class="fas fa-play-circle me-1"></i> প্রিভিউ দেখুন
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Help & Network Guide -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-lightbulb text-warning me-2"></i>কীভাবে রিয়েল অ্যাড বসাবেন?</h6>
                    </div>
                    <div class="card-body small text-muted" style="line-height:1.7;">
                        <ol class="ps-3 mb-0">
                            <li class="mb-2"><strong>Adsterra</strong> বা <strong>Monetag</strong>-এ ফ্রি পাবলিশার অ্যাকাউন্ট খুলুন।</li>
                            <li class="mb-2">আপনার ডোমেইন <code>messtest.xo.je</code> যুক্ত করে একটি <strong>Native Banner / Display Banner</strong> অ্যাড ইউনিট তৈরি করুন।</li>
                            <li class="mb-2">ওখান থেকে পাওয়া <code>&lt;script&gt;</code> কোড কপি করে বাম পাশের <strong>Custom HTML / Ad Network Script Code</strong> বক্সে পেস্ট করুন।</li>
                            <li class="mb-0"><strong>সেটিংস সংরক্ষণ করুন</strong> বাটনে ক্লিক করে <strong>প্রিভিউ দেখুন</strong> দিয়ে যাচাই করুন।</li>
                        </ol>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-undo text-secondary me-2"></i>ডিফল্ট রিসেট</h6>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-3">ডিফল্ট ডেমো অ্যাড (২ ঘণ্টা পর পর, ৩০ সেকেন্ড, House Admin / Manager / Member) পুনরায় ফিরিয়ে আনতে নিচের বাটনে ক্লিক করুন।</p>
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo Security::sanitize($csrfToken); ?>">
                            <input type="hidden" name="action" value="reset_demo_ad">
                            <button type="submit" class="btn btn-outline-secondary btn-sm w-100">
                                <i class="fas fa-redo me-1"></i> ডিফল্ট ডেমো অ্যাড রিসেট করুন
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const modeSelect = document.getElementById('adModeSelect');
    const codeGroup = document.getElementById('adCodeGroup');
    const imageGroup = document.getElementById('adImageGroup');
    const videoGroup = document.getElementById('adVideoGroup');
    const clickGroup = document.getElementById('adClickGroup');
    const bridgeGroup = document.getElementById('adBridgeGroup');

    function syncFields() {
        const mode = modeSelect.value;
        codeGroup.style.display = (mode === 'custom_html' || mode === 'webview_admob') ? '' : 'none';
        imageGroup.style.display = (mode === 'image_banner') ? '' : 'none';
        videoGroup.style.display = (mode === 'video') ? '' : 'none';
        clickGroup.style.display = (mode === 'image_banner' || mode === 'video') ? '' : 'none';
        bridgeGroup.style.display = (mode === 'webview_admob') ? '' : 'none';
    }

    if (modeSelect) {
        modeSelect.addEventListener('change', syncFields);
        syncFields();
    }
})();
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
