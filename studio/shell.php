<?php
session_start();
require_once __DIR__ . '/../public/includes/seo_meta.php';

$isStudioLoggedIn = (
    !empty($_SESSION['admin_logged_in']) ||
    intval($_SESSION['user_id'] ?? 0) > 0 ||
    intval($_SESSION['admin_user_id'] ?? 0) > 0 ||
    intval($_SESSION['admin_id'] ?? 0) > 0
);
$studioGuestFirstVisitKey = 'studio_guest_first_visit_done';

$rawPath = (string) ($_GET['path'] ?? '/studio/');
$rawPath = trim($rawPath);
if ($rawPath === '') {
    $rawPath = '/studio/';
}

if (preg_match('/^https?:\/\//i', $rawPath)) {
    $parsedAbsolute = parse_url($rawPath);
    $rawPath = (string) ($parsedAbsolute['path'] ?? '/studio/');
    if (!empty($parsedAbsolute['query'])) {
        $rawPath .= '?' . $parsedAbsolute['query'];
    }
    if (!empty($parsedAbsolute['fragment'])) {
        $rawPath .= '#' . $parsedAbsolute['fragment'];
    }
}

if ($rawPath[0] !== '/') {
    $rawPath = '/' . ltrim($rawPath, '/');
}

$parsed = parse_url($rawPath);
$path = (string) ($parsed['path'] ?? '/studio/');
if (!preg_match('#^/studio(?:/|$)#', $path) || $path === '/studio/shell.php') {
    $path = '/studio/';
}

$isStudioRootPath = ($path === '/studio/' || $path === '/studio');
if (!$isStudioLoggedIn && $isStudioRootPath && empty($_SESSION[$studioGuestFirstVisitKey])) {
    $_SESSION[$studioGuestFirstVisitKey] = 1;
    $path = '/studio/explore.php';
}

$query = [];
if (!empty($parsed['query'])) {
    parse_str((string) $parsed['query'], $query);
}
unset($query['embedded']);
$query['embedded'] = '1';

$embeddedSrc = $path;
$queryString = http_build_query($query);
if ($queryString !== '') {
    $embeddedSrc .= '?' . $queryString;
}
if (!empty($parsed['fragment'])) {
    $embeddedSrc .= '#' . $parsed['fragment'];
}
?>
<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo omu_render_seo_meta(['title' => 'OMU Studio']); ?>
    <link rel="stylesheet" href="/css/tailwind.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        html,
        body {
            margin: 0;
            width: 100%;
            height: 100%;
            background: #09090b;
            overflow: hidden;
            font-family: 'Inter', sans-serif;
        }

        #studioShellFrame {
            width: 100%;
            height: 100%;
            border: 0;
            background: #09090b;
        }

        #studioShellLoading {
            position: fixed;
            inset: 0;
            display: grid;
            place-items: center;
            background:
                radial-gradient(120% 80% at 50% 0%, rgba(138, 92, 246, 0.16) 0%, rgba(9, 9, 11, 0) 52%),
                radial-gradient(90% 65% at 90% 100%, rgba(99, 102, 241, 0.14) 0%, rgba(9, 9, 11, 0) 60%),
                #09090b;
            z-index: 40;
            transition: opacity 0.35s ease, visibility 0.35s ease;
        }

        .shell-loading-card {
            position: relative;
            width: min(92vw, 430px);
            padding: 30px 26px 24px;
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: linear-gradient(155deg, rgba(36, 37, 49, 0.9) 0%, rgba(18, 18, 24, 0.96) 100%);
            box-shadow: 0 24px 70px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(255, 255, 255, 0.06) inset;
            backdrop-filter: blur(12px);
            text-align: center;
            overflow: hidden;
            color: #f4f4f5;
        }

        .shell-loading-card::before {
            content: '';
            position: absolute;
            left: -40%;
            top: -55%;
            width: 180%;
            height: 70%;
            background: linear-gradient(90deg, rgba(255, 255, 255, 0) 0%, rgba(255, 255, 255, 0.16) 50%, rgba(255, 255, 255, 0) 100%);
            transform: rotate(-9deg);
            animation: shell-shimmer 2.6s ease-in-out infinite;
            pointer-events: none;
        }

        .shell-loading-logo-wrap {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }

        .shell-loading-logo {
            width: 52px;
            height: 52px;
            object-fit: contain;
            filter: drop-shadow(0 4px 14px rgba(138, 92, 246, 0.45));
        }

        .shell-loading-badge {
            display: inline-flex;
            align-items: center;
            padding: 7px 13px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.07);
            color: #e4e4e7;
            font-size: 11px;
            letter-spacing: 0.18em;
            font-weight: 700;
        }

        .shell-loading-title {
            margin: 0;
            font-size: 20px;
            line-height: 1.25;
            font-weight: 700;
            color: #fafafa;
        }

        .shell-loading-subtitle {
            margin-top: 8px;
            font-size: 13px;
            color: #d4d4d8;
            line-height: 1.55;
        }

        .shell-loading-progress {
            margin-top: 18px;
            width: 100%;
            height: 6px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.12);
            overflow: hidden;
        }

        .shell-loading-progress > span {
            display: block;
            width: 44%;
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, rgba(167, 139, 250, 0.2) 0%, rgba(167, 139, 250, 0.95) 45%, rgba(129, 140, 248, 1) 100%);
            animation: shell-progress 1.2s ease-in-out infinite;
        }

        #studioShellLoading.hidden {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }

        @keyframes shell-shimmer {
            0% {
                transform: translateX(-24%) rotate(-9deg);
            }

            100% {
                transform: translateX(24%) rotate(-9deg);
            }
        }

        @keyframes shell-progress {
            0% {
                transform: translateX(-120%);
            }

            100% {
                transform: translateX(250%);
            }
        }
    </style>
</head>

<body>
    <div id="studioShellLoading" role="status" aria-live="polite">
        <div class="shell-loading-card">
            <div class="shell-loading-logo-wrap">
                <img class="shell-loading-logo" src="/images/omu-logo.png" alt="QMU Logo">
                <span class="shell-loading-badge">QMU STUDIO</span>
            </div>
            <p class="shell-loading-title">페이지를 불러오는 중</p>
            <p class="shell-loading-subtitle">잠시만 기다려 주세요. 고급 스튜디오 환경을 준비하고 있습니다.</p>
            <div class="shell-loading-progress" aria-hidden="true"><span></span></div>
        </div>
    </div>
    <iframe
        id="studioShellFrame"
        src="<?php echo htmlspecialchars($embeddedSrc, ENT_QUOTES, 'UTF-8'); ?>"
        allow="autoplay; clipboard-write"
        referrerpolicy="same-origin"></iframe>

    <?php include_once __DIR__ . '/../public/includes/player.php'; ?>

    <script>
        (function () {
            const frame = document.getElementById('studioShellFrame');
            const loading = document.getElementById('studioShellLoading');
            if (!frame) return;

            let hasBootstrapped = false;
            let latestDisplayUrl = '';
            let frameObserver = null;

            const withEmbedded = (rawUrl, baseHref = window.location.origin) => {
                const next = new URL(rawUrl, baseHref);
                if (next.origin !== window.location.origin) {
                    return '';
                }
                const isStudioPath = /^\/studio(\/|$)/.test(next.pathname) && next.pathname !== '/studio/shell.php';
                if (!isStudioPath) {
                    return '';
                }
                next.searchParams.set('embedded', '1');
                return next.pathname + next.search + next.hash;
            };

            const withoutEmbedded = (rawUrl) => {
                const next = new URL(rawUrl, window.location.origin);
                next.searchParams.delete('embedded');
                return next.pathname + next.search + next.hash;
            };

            const pushHistoryFromFrame = () => {
                let frameHref = '';
                try {
                    frameHref = frame.contentWindow.location.href;
                } catch (err) {
                    return;
                }
                if (!frameHref) return;

                const displayUrl = withoutEmbedded(frameHref);
                const frameUrl = withEmbedded(frameHref);

                if (!hasBootstrapped) {
                    hasBootstrapped = true;
                    latestDisplayUrl = displayUrl;
                    history.replaceState({ frameUrl, displayUrl }, '', displayUrl);
                } else if (latestDisplayUrl !== displayUrl) {
                    latestDisplayUrl = displayUrl;
                    history.pushState({ frameUrl, displayUrl }, '', displayUrl);
                } else {
                    history.replaceState({ frameUrl, displayUrl }, '', displayUrl);
                }

                try {
                    if (frame.contentDocument && frame.contentDocument.title) {
                        document.title = frame.contentDocument.title;
                    }
                } catch (err) {
                    // ignore
                }
            };

            const normalizeFrameLinks = () => {
                let doc;
                try {
                    doc = frame.contentDocument;
                } catch (err) {
                    return;
                }
                if (!doc) return;

                doc.querySelectorAll('a[href]').forEach((anchor) => {
                    const href = anchor.getAttribute('href') || '';
                    if (!href || /^(javascript:|mailto:|tel:|#)/i.test(href)) return;
                    let absoluteUrl = null;
                    try {
                        absoluteUrl = new URL(href, frame.contentWindow.location.href);
                    } catch (err) {
                        return;
                    }

                    const isSameOrigin = absoluteUrl.origin === window.location.origin;
                    const isAuthLink = isSameOrigin && /^\/api\/auth\/(?:login|logout)\.php$/i.test(absoluteUrl.pathname);
                    const forceTopNavigation = anchor.hasAttribute('data-shell-top-nav') || isAuthLink;
                    if (forceTopNavigation) {
                        anchor.setAttribute('href', absoluteUrl.pathname + absoluteUrl.search + absoluteUrl.hash);
                        anchor.setAttribute('target', '_top');
                        return;
                    }

                    const next = withEmbedded(href, frame.contentWindow.location.href);
                    if (next) {
                        anchor.setAttribute('href', next);
                    }
                });
            };

            const bindFrameNavigationGuard = () => {
                let doc;
                try {
                    doc = frame.contentDocument;
                } catch (err) {
                    return;
                }
                if (!doc) return;

                if (frameObserver) {
                    frameObserver.disconnect();
                    frameObserver = null;
                }

                normalizeFrameLinks();
                frameObserver = new MutationObserver(() => normalizeFrameLinks());
                frameObserver.observe(doc.documentElement, { childList: true, subtree: true });

                doc.addEventListener('click', (event) => {
                    const target = event.target;
                    if (!(target instanceof Element)) return;
                    const anchor = target.closest('a[href]');
                    if (!anchor) return;
                    const href = anchor.getAttribute('href') || '';
                    if (!href || /^(javascript:|mailto:|tel:|#)/i.test(href)) return;
                    loading?.classList.remove('hidden');
                }, true);
            };

            frame.addEventListener('load', () => {
                loading?.classList.add('hidden');
                bindFrameNavigationGuard();
                pushHistoryFromFrame();
            });

            window.addEventListener('popstate', (event) => {
                const state = event.state || {};
                const target = typeof state.frameUrl === 'string' && state.frameUrl !== ''
                    ? state.frameUrl
                    : withEmbedded(window.location.pathname + window.location.search + window.location.hash);
                if (frame.getAttribute('src') !== target) {
                    loading?.classList.remove('hidden');
                    frame.setAttribute('src', target);
                }
            });
        })();
    </script>
</body>

</html>

