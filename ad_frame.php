<?php
/**
 * Same-Origin Isolated Ad Frame
 * Renders third-party ad network scripts (Adsterra, Monetag, AdSense, etc.)
 * with the real site origin/URL so document.write() and domain checks work reliably.
 * Smart House & Mess Management System
 */

require_once __DIR__ . '/config/config.php';

use App\Helpers\AdHelper;
use App\Helpers\AuthHelper;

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
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base target="_blank">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            min-height: 260px;
            background: transparent;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
            position: relative;
        }
        .ad-loading-fallback {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #64748b;
            font-size: 13px;
            text-align: center;
            padding: 16px;
            z-index: 0;
        }
        .ad-live-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 250px;
            padding: 8px;
            box-sizing: border-box;
        }
        .ad-live-wrapper iframe,
        .ad-live-wrapper img {
            max-width: 100% !important;
        }
    </style>
</head>
<body>
    <div class="ad-loading-fallback" id="adFallbackMsg">
        <i class="fas fa-spinner fa-spin fa-lg" style="margin-bottom:8px; color:#2563eb;"></i>
        <div>বিজ্ঞাপন লোড হচ্ছে...</div>
    </div>
    <div class="ad-live-wrapper" id="adLiveWrapper">
        <?php echo $adCode; ?>
    </div>
    <script>
    (function () {
        const wrapper = document.getElementById('adLiveWrapper');
        const fallback = document.getElementById('adFallbackMsg');
        if (!wrapper || !fallback) return;

        function hasRenderedAd() {
            if (wrapper.querySelector('iframe, img, video, svg, canvas, object, embed')) return true;
            const clone = wrapper.cloneNode(true);
            clone.querySelectorAll('script, style').forEach(function (el) { el.remove(); });
            return clone.textContent.trim().length > 0;
        }

        function check() {
            if (hasRenderedAd()) {
                fallback.style.display = 'none';
                return true;
            }
            return false;
        }

        if (check()) return;

        const obs = new MutationObserver(function () {
            if (check()) obs.disconnect();
        });
        obs.observe(wrapper, { childList: true, subtree: true, characterData: true });

        setTimeout(function () {
            if (!check()) {
                fallback.innerHTML = '<i class="fas fa-exclamation-circle fa-2x" style="margin-bottom:10px; color:#f59e0b;"></i>'
                    + '<div style="font-weight:700; color:#1e293b; margin-bottom:4px;">বিজ্ঞাপন লোড হয়নি</div>'
                    + '<div style="max-width:340px; line-height:1.5;">Adsterra ইউনিটটি <strong>Active</strong> কিনা, ব্রাউজারে <strong>AdBlocker</strong> বন্ধ আছে কিনা, এবং সঠিক <strong>Banner / Native Banner</strong> কোড বসানো হয়েছে কিনা চেক করুন।</div>';
            }
        }, 4500);
    })();
    </script>
</body>
</html>
