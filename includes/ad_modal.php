<?php
/**
 * Global Timed Ad Modal Component (Default: Every 2 Hours for 30 Seconds)
 * Supports Adsterra, Monetag, AdSense, Custom HTML/JS, Image Banner, Video, and Android WebView AdMob Bridge.
 * Smart House & Mess Management System
 */

use App\Helpers\AdHelper;
use App\Helpers\AuthHelper;
use App\Helpers\Security;

if (!AuthHelper::isLoggedIn()) {
    return;
}

$__adRoleId = (int)(AuthHelper::getUserRole() ?? 0);
$__adUserId = (int)(AuthHelper::getUserId() ?? 0);
$__adSettings = AdHelper::getSettings();
$__adIsImpersonating = !empty($_SESSION['super_admin_impersonator']);
$__adShouldAutoShow = !$__adIsImpersonating && AdHelper::shouldShowForRole($__adRoleId, $__adSettings);
$__adIsSuperAdmin = ($__adRoleId === ROLE_SUPER_ADMIN);
$__adCanPreview = $__adIsSuperAdmin && (basename($_SERVER['SCRIPT_NAME']) === 'ad_settings.php' || isset($_GET['preview_ad']));

if (!$__adShouldAutoShow && !$__adCanPreview) {
    return;
}

$__adIntervalMinutes = max(1, (int)($__adSettings['ad_interval_minutes'] ?? 120));
$__adDurationSeconds = max(5, (int)($__adSettings['ad_duration_seconds'] ?? 30));
$__adTitle = trim((string)($__adSettings['ad_title'] ?? 'স্পনসরড বিজ্ঞাপন (Sponsored Ad)'));
$__adMode = (string)($__adSettings['ad_mode'] ?? 'custom_html');
$__adCode = (string)($__adSettings['ad_code'] ?? '');
$__adImageUrl = (string)($__adSettings['ad_image_url'] ?? '');
$__adVideoUrl = (string)($__adSettings['ad_video_url'] ?? '');
$__adClickUrl = (string)($__adSettings['ad_click_url'] ?? '');
$__adBridgeFn = (string)($__adSettings['ad_webview_bridge_fn'] ?? 'showRewardedAd');
$__adForcePreview = ($__adIsSuperAdmin && isset($_GET['preview_ad']));

if ($__adMode === 'custom_html' && trim($__adCode) === '') {
    $__adCode = AdHelper::getDefaultDemoAdHtml();
}
?>
<style>
#smartMessAdOverlay {
    position: fixed;
    inset: 0;
    z-index: 99999;
    background: rgba(15, 23, 42, 0.82);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
}
#smartMessAdOverlay.active {
    display: flex;
    animation: smAdFadeIn 0.25s ease-out;
}
@keyframes smAdFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
.sm-ad-dialog {
    width: 100%;
    max-width: 620px;
    background: #ffffff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.45);
    border: 1px solid rgba(255, 255, 255, 0.2);
}
body.dark-mode .sm-ad-dialog {
    background: #1e293b;
    color: #f1f5f9;
    border-color: rgba(255, 255, 255, 0.1);
}
.sm-ad-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 20px;
    background: #0f172a;
    color: #ffffff;
}
.sm-ad-badge {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    background: #f59e0b;
    color: #0f172a;
    padding: 3px 8px;
    border-radius: 6px;
}
.sm-ad-timer-pill {
    font-size: 13px;
    font-weight: 700;
    padding: 5px 12px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.14);
    color: #fde68a;
    white-space: nowrap;
}
.sm-ad-timer-pill.done {
    background: #16a34a;
    color: #ffffff;
}
.sm-ad-progress-track {
    height: 4px;
    background: rgba(15, 23, 42, 0.12);
    width: 100%;
    overflow: hidden;
}
.sm-ad-progress-bar {
    height: 100%;
    width: 0%;
    background: linear-gradient(90deg, #f59e0b, #2563eb);
    transition: width 1s linear;
}
.sm-ad-body {
    padding: 20px;
    min-height: 220px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}
.sm-ad-content-slot {
    width: 100%;
    text-align: center;
    overflow: hidden;
}
.sm-ad-content-slot img,
.sm-ad-content-slot video {
    max-width: 100%;
    max-height: 360px;
    border-radius: 12px;
}
.sm-ad-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 20px;
    border-top: 1px solid rgba(15, 23, 42, 0.08);
    background: #f8fafc;
}
body.dark-mode .sm-ad-footer {
    background: #0f172a;
    border-top-color: rgba(255, 255, 255, 0.08);
}
#smAdCloseBtn:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}
</style>

<div id="smartMessAdOverlay" role="dialog" aria-modal="true" aria-labelledby="smAdTitleText">
    <div class="sm-ad-dialog">
        <div class="sm-ad-header">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <span class="sm-ad-badge">AD</span>
                <span id="smAdTitleText" class="fw-semibold text-truncate" style="font-size:14px;">
                    <?php echo Security::sanitize($__adTitle); ?>
                </span>
            </div>
            <div id="smAdTimerPill" class="sm-ad-timer-pill">
                <i class="fas fa-hourglass-half me-1"></i>
                <span id="smAdCountdown"><?php echo $__adDurationSeconds; ?></span> সেকেন্ড
            </div>
        </div>
        <div class="sm-ad-progress-track">
            <div id="smAdProgressBar" class="sm-ad-progress-bar"></div>
        </div>
        <div class="sm-ad-body">
            <div id="smAdContentSlot" class="sm-ad-content-slot"></div>
        </div>
        <div class="sm-ad-footer">
            <small class="text-muted" id="smAdFooterHint">
                <i class="fas fa-info-circle me-1"></i>
                প্রতি <?php echo $__adIntervalMinutes >= 60 ? round($__adIntervalMinutes / 60, 1) . ' ঘণ্টা' : $__adIntervalMinutes . ' মিনিট'; ?> পর পর বিজ্ঞাপন প্রদর্শিত হয়
            </small>
            <button type="button" id="smAdCloseBtn" class="btn btn-sm btn-primary fw-semibold px-3" disabled>
                বন্ধ করুন (<span id="smAdBtnSec"><?php echo $__adDurationSeconds; ?></span>s)
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    const adConfig = <?php echo json_encode([
        'enabled'         => $__adShouldAutoShow,
        'forcePreview'    => $__adForcePreview,
        'storageKey'      => 'smart_mess_last_ad_ts_' . $__adUserId . '_' . $__adRoleId,
        'intervalMs'      => $__adIntervalMinutes * 60 * 1000,
        'durationSeconds' => $__adDurationSeconds,
        'mode'            => $__adMode,
        'code'            => $__adCode,
        'imageUrl'        => $__adImageUrl,
        'videoUrl'        => $__adVideoUrl,
        'clickUrl'        => $__adClickUrl,
        'bridgeFn'        => $__adBridgeFn,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?>;

    const overlay = document.getElementById('smartMessAdOverlay');
    const contentSlot = document.getElementById('smAdContentSlot');
    const timerPill = document.getElementById('smAdTimerPill');
    const countdownEl = document.getElementById('smAdCountdown');
    const btnSecEl = document.getElementById('smAdBtnSec');
    const closeBtn = document.getElementById('smAdCloseBtn');
    const progressBar = document.getElementById('smAdProgressBar');
    const footerHint = document.getElementById('smAdFooterHint');

    if (!overlay || !contentSlot || !closeBtn) return;

    let timerHandle = null;
    let remaining = adConfig.durationSeconds;
    let isOpen = false;
    let isPreviewRun = false;

    function injectHtmlWithScripts(container, html) {
        container.innerHTML = '';

        // Run third-party ad network <script> tags (e.g., Adsterra atOptions/invoke.js, Monetag)
        // inside an isolated srcdoc iframe so document.write() works without wiping the dashboard.
        if (/<script[\s>]/i.test(html)) {
            const iframe = document.createElement('iframe');
            iframe.style.width = '100%';
            iframe.style.minHeight = '270px';
            iframe.style.height = '290px';
            iframe.style.maxHeight = '420px';
            iframe.style.border = '0';
            iframe.style.borderRadius = '12px';
            iframe.style.background = 'transparent';
            iframe.setAttribute('scrolling', 'auto');
            iframe.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-forms');

            iframe.srcdoc = '<!DOCTYPE html><html><head><meta charset="UTF-8">'
                + '<meta name="viewport" content="width=device-width,initial-scale=1">'
                + '<base target="_blank">'
                + '<style>html,body{margin:0;padding:0;width:100%;min-height:250px;display:flex;align-items:center;justify-content:center;background:transparent;overflow-x:hidden;font-family:sans-serif;}iframe,img{max-width:100%;}</style>'
                + '</head><body>' + html + '</body></html>';

            iframe.addEventListener('load', function () {
                try {
                    const doc = iframe.contentDocument || iframe.contentWindow.document;
                    if (doc && doc.body) {
                        const h = Math.max(270, Math.min(420, doc.body.scrollHeight + 16));
                        iframe.style.height = h + 'px';
                    }
                } catch (e) {}
            });

            container.appendChild(iframe);
            return;
        }

        const tpl = document.createElement('template');
        tpl.innerHTML = html;
        container.appendChild(tpl.content.cloneNode(true));
    }

    function escapeUrl(url) {
        if (!url) return '';
        try {
            const u = new URL(url, window.location.origin);
            return (u.protocol === 'http:' || u.protocol === 'https:') ? u.href : '';
        } catch (e) {
            return '';
        }
    }

    function renderAdContent() {
        contentSlot.innerHTML = '';
        const safeClick = escapeUrl(adConfig.clickUrl);

        if (adConfig.mode === 'image_banner' && escapeUrl(adConfig.imageUrl)) {
            const img = document.createElement('img');
            img.src = escapeUrl(adConfig.imageUrl);
            img.alt = 'Sponsored Advertisement';
            img.className = 'img-fluid shadow-sm';

            if (safeClick) {
                const a = document.createElement('a');
                a.href = safeClick;
                a.target = '_blank';
                a.rel = 'noopener noreferrer sponsored';
                a.appendChild(img);
                contentSlot.appendChild(a);
            } else {
                contentSlot.appendChild(img);
            }
            return;
        }

        if (adConfig.mode === 'video' && escapeUrl(adConfig.videoUrl)) {
            const video = document.createElement('video');
            video.src = escapeUrl(adConfig.videoUrl);
            video.autoplay = true;
            video.muted = true;
            video.playsInline = true;
            video.controls = true;
            video.className = 'w-100 shadow-sm';
            contentSlot.appendChild(video);

            if (safeClick) {
                const btn = document.createElement('a');
                btn.href = safeClick;
                btn.target = '_blank';
                btn.rel = 'noopener noreferrer sponsored';
                btn.className = 'btn btn-outline-primary btn-sm mt-3';
                btn.innerHTML = '<i class="fas fa-external-link-alt me-1"></i> বিস্তারিত দেখুন';
                contentSlot.appendChild(btn);
            }
            return;
        }

        // Default: custom_html or fallback for webview_admob inside regular browser
        if (adConfig.code && adConfig.code.trim() !== '') {
            injectHtmlWithScripts(contentSlot, adConfig.code);
        } else {
            contentSlot.innerHTML = '<div class="p-4 text-muted"><i class="fas fa-ad fa-2x mb-2 d-block"></i>কোনো অ্যাড কোড সেট করা হয়নি।</div>';
        }
    }

    function markShown() {
        try {
            localStorage.setItem(adConfig.storageKey, String(Date.now()));
        } catch (e) {}
    }

    function showAdModal(previewOnly) {
        if (isOpen) return;

        // Avoid double-showing web popup when inside Android app wrapper using native AndroidAdBridge AdMob
        if (!previewOnly && window.AndroidAdBridge && typeof window.AndroidAdBridge.setUserContext === 'function') {
            return;
        }

        // Android WebView AdMob Bridge (if configured & running inside Android app wrapper)
        if (!previewOnly && adConfig.mode === 'webview_admob' && window.Android && typeof window.Android[adConfig.bridgeFn] === 'function') {
            try {
                window.Android[adConfig.bridgeFn]();
                markShown();
                return;
            } catch (e) {
                // Fall back to web modal below
            }
        }

        isOpen = true;
        isPreviewRun = !!previewOnly;
        remaining = adConfig.durationSeconds;

        renderAdContent();

        countdownEl.textContent = String(remaining);
        btnSecEl.textContent = String(remaining);
        closeBtn.disabled = true;
        closeBtn.innerHTML = 'বন্ধ করুন (<span id="smAdBtnSec">' + remaining + '</span>s)';
        timerPill.classList.remove('done');
        timerPill.innerHTML = '<i class="fas fa-hourglass-half me-1"></i> <span id="smAdCountdown">' + remaining + '</span> সেকেন্ড';
        progressBar.style.width = '0%';

        if (isPreviewRun && footerHint) {
            footerHint.innerHTML = '<i class="fas fa-eye text-warning me-1"></i> <strong>প্রিভিউ মোড</strong> — লাইভ ইউজারদের এভাবেই দেখাবে';
        }

        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';

        // Animate progress bar smoothly
        requestAnimationFrame(function () {
            const elapsedPct = ((adConfig.durationSeconds - remaining + 1) / adConfig.durationSeconds) * 100;
            progressBar.style.width = Math.min(100, elapsedPct) + '%';
        });

        clearInterval(timerHandle);
        timerHandle = setInterval(function () {
            remaining -= 1;
            const cEl = document.getElementById('smAdCountdown');
            const bEl = document.getElementById('smAdBtnSec');

            const pct = ((adConfig.durationSeconds - Math.max(0, remaining)) / adConfig.durationSeconds) * 100;
            progressBar.style.width = Math.min(100, pct) + '%';

            if (remaining <= 0) {
                clearInterval(timerHandle);
                timerHandle = null;
                closeBtn.disabled = false;
                closeBtn.innerHTML = '<i class="fas fa-times me-1"></i> বন্ধ করুন';
                timerPill.classList.add('done');
                timerPill.innerHTML = '<i class="fas fa-check-circle me-1"></i> সম্পন্ন';
                if (!isPreviewRun) {
                    markShown();
                }
            } else {
                if (cEl) cEl.textContent = String(remaining);
                if (bEl) bEl.textContent = String(remaining);
            }
        }, 1000);
    }

    function closeAdModal() {
        if (remaining > 0) return;
        overlay.classList.remove('active');
        document.body.style.overflow = '';
        contentSlot.innerHTML = '';
        isOpen = false;
        if (timerHandle) {
            clearInterval(timerHandle);
            timerHandle = null;
        }
    }

    closeBtn.addEventListener('click', closeAdModal);

    // Block ESC key until countdown completes
    document.addEventListener('keydown', function (e) {
        if (isOpen && e.key === 'Escape' && remaining > 0) {
            e.preventDefault();
        }
    });

    // Expose manual trigger for Super Admin preview button
    window.smartMessShowAdModal = function (previewOnly) {
        showAdModal(previewOnly !== false);
    };

    // Trigger automatically after interval for targeted roles
    if (adConfig.forcePreview) {
        setTimeout(function () { showAdModal(true); }, 600);
    } else if (adConfig.enabled) {
        let lastShown = 0;
        try {
            lastShown = parseInt(localStorage.getItem(adConfig.storageKey) || '0', 10) || 0;
        } catch (e) {}

        const now = Date.now();
        if (lastShown === 0 || (now - lastShown) >= adConfig.intervalMs) {
            setTimeout(function () { showAdModal(false); }, 1200);
        } else {
            // Schedule inside the same open tab if the user stays logged in past the 2-hour mark
            const waitMs = adConfig.intervalMs - (now - lastShown);
            if (waitMs > 0 && waitMs < 24 * 60 * 60 * 1000) {
                setTimeout(function () { showAdModal(false); }, waitMs);
            }
        }
    }
})();
</script>
