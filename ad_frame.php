<?php
/**
 * Same-Origin Isolated Ad Frame
 * - Loads third-party ad network scripts (Adsterra Native Banner, Banner 300x250, Monetag, etc.)
 *   with the real site origin/URL so domain checks and document.write() work natively.
 * - Uses normal block layout (width:100%) + ResizeObserver postMessage so async Native Banners
 *   never collapse to 0px or get clipped.
 * - Falls back automatically to a 100% self-hosted House/Sponsor banner if a visitor's
 *   AdBlocker or AdGuard DNS blocks the external ad network domain.
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/config/config.php';

use App\Helpers\AdHelper;
use App\Helpers\AuthHelper;
use App\Helpers\Security;

if (!AuthHelper::isLoggedIn()) {
    http_response_code(403);
    exit;
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header('Content-Type: text/html; charset=UTF-8');

$adSettings = AdHelper::getSettings();
$adCode = (string)($adSettings['ad_code'] ?? '');
if (trim($adCode) === '') {
    $adCode = AdHelper::getDefaultDemoAdHtml();
}

$isSuperAdminPreview = (AuthHelper::getUserRole() === ROLE_SUPER_ADMIN) && isset($_GET['preview']);
$fallbackEnabled = (($adSettings['ad_fallback_enabled'] ?? '1') === '1');
$fallbackImageUrl = trim((string)($adSettings['ad_fallback_image_url'] ?? ''));
$fallbackClickUrl = trim((string)($adSettings['ad_fallback_click_url'] ?? ''));
$fallbackHtml = (string)($adSettings['ad_fallback_html'] ?? '');
if (trim($fallbackHtml) === '') {
    $fallbackHtml = AdHelper::getDefaultFallbackAdHtml();
}

// Build safe self-hosted fallback markup
if ($fallbackImageUrl !== '' && preg_match('#^https?://#i', $fallbackImageUrl)) {
    $imgTag = '<img src="' . Security::sanitize($fallbackImageUrl) . '" alt="Sponsored Ad" style="max-width:100%;max-height:360px;border-radius:12px;display:block;margin:0 auto;">';
    if ($fallbackClickUrl !== '' && preg_match('#^https?://#i', $fallbackClickUrl)) {
        $fallbackRender = '<a href="' . Security::sanitize($fallbackClickUrl) . '" target="_blank" rel="noopener noreferrer sponsored" style="display:block;">' . $imgTag . '</a>';
    } else {
        $fallbackRender = $imgTag;
    }
} else {
    $fallbackRender = $fallbackHtml;
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base target="_blank">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            min-height: 250px;
            background: transparent;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
            overflow-y: auto;
        }
        .ad-frame-root {
            position: relative;
            width: 100%;
            min-height: 250px;
            padding: 6px;
        }
        .ad-loading-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 238px;
            color: #64748b;
            font-size: 13px;
            text-align: center;
            padding: 16px;
        }
        /* Block layout prevents Adsterra Native Banner containers from collapsing to 0px width */
        .ad-live-wrapper {
            display: block;
            width: 100%;
            text-align: center;
            margin: 0 auto;
        }
        .ad-live-wrapper > div,
        .ad-live-wrapper > ins {
            width: 100%;
            max-width: 100%;
            margin-left: auto;
            margin-right: auto;
        }
        .ad-live-wrapper iframe,
        .ad-live-wrapper img {
            max-width: 100% !important;
            margin-left: auto;
            margin-right: auto;
        }
        .ad-fallback-wrapper {
            display: none;
            width: 100%;
        }
        .ad-preview-note {
            margin-top: 10px;
            padding: 8px 12px;
            border-radius: 10px;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
            font-size: 12px;
            line-height: 1.5;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="ad-frame-root" id="adFrameRoot">
        <div class="ad-loading-state" id="adLoadingState">
            <i class="fas fa-spinner fa-spin fa-lg" style="margin-bottom:8px; color:#2563eb;"></i>
            <div>বিজ্ঞাপন লোড হচ্ছে...</div>
        </div>

        <div class="ad-live-wrapper" id="adLiveWrapper">
            <?php echo $adCode; ?>
        </div>

        <div class="ad-fallback-wrapper" id="adFallbackWrapper">
            <?php if ($fallbackEnabled): ?>
                <?php echo $fallbackRender; ?>
            <?php else: ?>
                <div class="ad-loading-state">
                    <i class="fas fa-info-circle fa-lg" style="margin-bottom:8px; color:#64748b;"></i>
                    <div>এই নেটওয়ার্কে বাহ্যিক বিজ্ঞাপন ব্লক করা আছে।</div>
                </div>
            <?php endif; ?>

            <?php if ($isSuperAdminPreview): ?>
                <div class="ad-preview-note">
                    <strong>প্রিভিউ নোট (শুধু Super Admin দেখবে):</strong> এই ডিভাইস/Wi-Fi-এর <strong>AdBlocker বা AdGuard DNS</strong> মূল অ্যাড নেটওয়ার্ক স্ক্রিপ্ট ব্লক করেছে, তাই স্বয়ংক্রিয়ভাবে <strong>ফলব্যাক ব্যানার</strong> দেখানো হচ্ছে। সাধারণ ইউজারদের (যাদের AdBlocker নেই) আসল Adsterra অ্যাডই দেখাবে।
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    (function () {
        const root = document.getElementById('adFrameRoot');
        const loading = document.getElementById('adLoadingState');
        const live = document.getElementById('adLiveWrapper');
        const fallback = document.getElementById('adFallbackWrapper');
        let resolved = false;
        let scriptFailed = false;

        // Track external ad script load failure (AdBlocker / AdGuard DNS)
        if (live) {
            live.querySelectorAll('script[src]').forEach(function (s) {
                s.addEventListener('error', function () {
                    scriptFailed = true;
                    setTimeout(showFallbackIfEmpty, 300);
                });
            });
        }

        function notifyParentHeight() {
            if (!root || !window.parent || window.parent === window) return;
            const h = Math.max(260, Math.min(520, Math.ceil(root.scrollHeight + 8)));
            try {
                window.parent.postMessage({ type: 'smartMessAdHeight', height: h }, window.location.origin);
            } catch (e) {}
        }

        function hasRealAdContent() {
            if (!live) return false;

            const media = live.querySelectorAll('iframe, img, video, canvas, svg, object, embed');
            for (let i = 0; i < media.length; i++) {
                const el = media[i];
                const tag = el.tagName.toLowerCase();
                if (tag === 'img' && el.complete && el.naturalWidth >= 40 && el.naturalHeight >= 30) {
                    return true;
                }
                const rect = el.getBoundingClientRect();
                if (rect.width >= 40 && rect.height >= 30) {
                    return true;
                }
            }

            const clone = live.cloneNode(true);
            clone.querySelectorAll('script, style').forEach(function (el) { el.remove(); });
            if (clone.textContent.trim().length > 12) {
                const rect = live.getBoundingClientRect();
                if (rect.height >= 30) return true;
            }
            return false;
        }

        function showLive() {
            if (resolved) return;
            resolved = true;
            if (loading) loading.style.display = 'none';
            if (fallback) fallback.style.display = 'none';
            if (live) live.style.display = 'block';
            notifyParentHeight();
        }

        function showFallbackIfEmpty() {
            if (resolved) return;
            if (hasRealAdContent()) {
                showLive();
                return;
            }
            resolved = true;
            if (loading) loading.style.display = 'none';
            if (live) live.style.display = 'none';
            if (fallback) fallback.style.display = 'block';
            notifyParentHeight();
        }

        // Immediate check (e.g., plain HTML demo banner)
        if (hasRealAdContent()) {
            showLive();
        } else {
            const obs = new MutationObserver(function () {
                if (hasRealAdContent()) {
                    showLive();
                    obs.disconnect();
                }
                notifyParentHeight();
            });
            if (live) {
                obs.observe(live, { childList: true, subtree: true, attributes: true, characterData: true });
            }

            // Poll briefly while async native banner populates
            const poll = setInterval(function () {
                if (resolved) {
                    clearInterval(poll);
                    return;
                }
                if (hasRealAdContent()) {
                    showLive();
                    clearInterval(poll);
                }
            }, 350);

            // After 4.5s (or earlier if script error fired), switch cleanly to self-hosted fallback
            setTimeout(function () {
                clearInterval(poll);
                obs.disconnect();
                showFallbackIfEmpty();
            }, scriptFailed ? 500 : 4500);
        }

        // Keep modal height synced for dynamically loaded banners
        if (typeof ResizeObserver !== 'undefined' && root) {
            const ro = new ResizeObserver(notifyParentHeight);
            ro.observe(root);
        }
        window.addEventListener('load', notifyParentHeight);
    })();
    </script>
</body>
</html>
