<?php
/**
 * OMU - AI Music Generator
 * ë©”ì¸ ?˜ì´ì§€
 */

// ?˜ê²½ë³€??ë¡œë“œ
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

$inviteRefCookieName = 'omu_invite_ref';
$incomingInviteRef = trim((string) ($_GET['ref'] ?? ''));
$sessionInviteRef = trim((string) ($_SESSION['pending_invite_ref'] ?? ''));
$cookieInviteRef = trim((string) ($_COOKIE[$inviteRefCookieName] ?? ''));
$inviteRefPattern = '/^[A-Za-z0-9]{1,24}$/';

if ($incomingInviteRef !== '' && preg_match($inviteRefPattern, $incomingInviteRef)) {
    $_SESSION['pending_invite_ref'] = $incomingInviteRef;
    $sessionInviteRef = $incomingInviteRef;
    setcookie($inviteRefCookieName, $incomingInviteRef, [
        'expires' => time() + (86400 * 30),
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
} elseif ($sessionInviteRef === '' && $cookieInviteRef !== '' && preg_match($inviteRefPattern, $cookieInviteRef)) {
    $_SESSION['pending_invite_ref'] = $cookieInviteRef;
    $sessionInviteRef = $cookieInviteRef;
}

if ($incomingInviteRef !== '' && preg_match($inviteRefPattern, $incomingInviteRef)) {
    $clickOnceSessionKey = 'invite_click_logged_' . strtolower($incomingInviteRef);
    if (empty($_SESSION[$clickOnceSessionKey])) {
        $dbPath = __DIR__ . '/../app/Core/Database.php';
        $inviteServicePath = __DIR__ . '/../app/Core/InviteService.php';
        if (file_exists($dbPath) && file_exists($inviteServicePath)) {
            require_once $dbPath;
            require_once $inviteServicePath;
            if (class_exists('Database') && class_exists('InviteService')) {
                try {
                    $db = Database::getInstance()->getConnection();
                    InviteService::recordClickByCode($db, $incomingInviteRef, [
                        'session_id' => session_id(),
                        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                        'meta_json' => [
                            'path' => $_SERVER['REQUEST_URI'] ?? '/',
                            'referer' => $_SERVER['HTTP_REFERER'] ?? ''
                        ]
                    ]);
                    $_SESSION[$clickOnceSessionKey] = 1;
                } catch (Throwable $e) {
                    // Keep landing page stable even if tracking fails.
                }
            }
        }
    }
}

require_once __DIR__ . '/../load_env.php';

// Optional homepage theme switch (admin-managed).
$mainThemeServicePath = __DIR__ . '/../app/Core/MainThemeService.php';
if (file_exists($mainThemeServicePath)) {
    require_once $mainThemeServicePath;
    if (class_exists('MainThemeService')) {
        $selectedHomeTheme = MainThemeService::getSelectedThemeSlug();
        if ($selectedHomeTheme === 'studio_direct') {
            header('Location: /studio/');
            exit;
        }
        $themeModuleFile = MainThemeService::resolveThemeFile($selectedHomeTheme);
        if (is_string($themeModuleFile) && $themeModuleFile !== '' && is_file($themeModuleFile)) {
            require $themeModuleFile;
            return;
        }
    }
}

// ?¤ë” ?¬í•¨
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section class="relative min-h-screen flex items-center justify-center pt-20 px-4 w-full overflow-hidden">
    <!-- 3D Robot - Rememberall Robot (follows cursor) -->
    <div class="robot-container">
        <script type="module" src="https://unpkg.com/@splinetool/viewer@1.9.48/build/spline-viewer.js"></script>
        <spline-viewer hint="false" loading-anim-type="spinner-small-dark"
            url="https://prod.spline.design/XDmRunfgWcBBVTQm/scene.splinecode"></spline-viewer>
    </div>

    <!-- Floating Icons (Left) -->
    <div class="absolute left-[15%] md:left-[22%] top-[18%] z-20 hidden md:block"
        style="animation: float-slow 6s ease-in-out infinite;">
        <div class="flex flex-col items-center group cursor-pointer"
            onmouseenter="createParticles(event, 'music'); playHeroIconSfx(event, 'music');">
            <div
                class="icon-glass w-24 h-24 rounded-3xl flex items-center justify-center text-purple-400 mb-3 group-hover:border-purple-400/50 transition duration-300">
                <svg class="w-12 h-12 drop-shadow-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3" />
                </svg>
            </div>
            <span
                class="text-sm font-bold text-white tracking-[0.2em] px-4 py-1.5 rounded-full border border-white/30 shadow-md group-hover:text-purple-300 transition duration-300">?Œì•…</span>
        </div>
    </div>
    <div class="absolute left-[18%] md:left-[25%] bottom-[22%] z-20 hidden md:block"
        style="animation: float-medium 8s ease-in-out infinite 1s;">
        <div class="flex flex-col items-center group cursor-pointer"
            onmouseenter="createParticles(event, 'love'); playHeroIconSfx(event, 'love');">
            <div
                class="icon-glass w-24 h-24 rounded-full flex items-center justify-center text-pink-400 mb-3 group-hover:border-pink-400/50 transition duration-300">
                <svg class="w-12 h-12 drop-shadow-lg" fill="currentColor" viewBox="0 0 24 24">
                    <path
                        d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
                </svg>
            </div>
            <span
                class="text-sm font-bold text-white tracking-[0.2em] px-4 py-1.5 rounded-full border border-white/30 shadow-md group-hover:text-pink-300 transition duration-300">?¬ë‘</span>
        </div>
    </div>

    <!-- Floating Icons (Right) -->
    <div class="absolute right-[15%] md:right-[22%] top-[23%] z-20 hidden md:block"
        style="animation: float-medium 7s ease-in-out infinite 0.5s;">
        <div class="flex flex-col items-center group cursor-pointer"
            onmouseenter="createParticles(event, 'memory'); playHeroIconSfx(event, 'memory');">
            <div
                class="icon-glass w-24 h-24 rounded-3xl flex items-center justify-center text-yellow-400 mb-3 group-hover:border-yellow-400/50 transition duration-300">
                <svg class="w-12 h-12 drop-shadow-lg" fill="currentColor" viewBox="0 0 24 24">
                    <path
                        d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                </svg>
            </div>
            <span
                class="text-sm font-bold text-white tracking-[0.2em] px-4 py-1.5 rounded-full border border-white/30 shadow-md group-hover:text-yellow-300 transition duration-300">ì¶”ì–µ</span>
        </div>
    </div>
    <div class="absolute right-[18%] md:right-[25%] bottom-[28%] z-20 hidden md:block"
        style="animation: float-fast 5s ease-in-out infinite 1.5s;">
        <div class="flex flex-col items-center group cursor-pointer"
            onmouseenter="createParticles(event, 'record'); playHeroIconSfx(event, 'record');">
            <div
                class="icon-glass w-24 h-24 rounded-full flex items-center justify-center text-cyan-400 mb-3 group-hover:border-cyan-400/50 transition duration-300">
                <svg class="w-12 h-12 drop-shadow-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <span
                class="text-sm font-bold text-white tracking-[0.2em] px-4 py-1.5 rounded-full border border-white/30 shadow-md group-hover:text-cyan-300 transition duration-300">ê¸°ë¡</span>
        </div>
    </div>
    <!-- Robot OMU Logo -->
    <div class="max-w-7xl w-full mx-auto text-center relative z-10 px-4">
        <!-- OMU Logo -->
        <div class="hero-logo">?’– ?¬ë‘?˜ëŠ” ?¬ëŒê³¼ì˜ ê¸°ì–µ???Œì•…?¼ë¡œ ë§Œë“œ??ê³? "?¤ë?"</div>

        <h1 class="text-3xl sm:text-4xl md:text-7xl font-extrabold mb-8 leading-tight text-white drop-shadow-xl">
            <span class="block md:whitespace-nowrap">
                <span
                    class="text-transparent bg-clip-text bg-gradient-to-r from-purple-300 via-pink-300 to-purple-500 drop-shadow-md filter animate-gradient-text">?´ë¦„ê³?ë§ˆìŒ??ë§Œë‚˜ë©?/span>
            </span>
            <span class="block md:whitespace-nowrap">
                <span
                    class="text-transparent bg-clip-text bg-gradient-to-r from-purple-400 via-pink-400 to-purple-600 drop-shadow-md filter animate-gradient-text">?¸ìƒ ?˜ë‚˜ë¿ì¸ ?Œì•…???©ë‹ˆ??/span>
            </span>
            <span
                class="text-transparent bg-clip-text bg-gradient-to-r from-purple-400 via-pink-400 to-purple-600 drop-shadow-md filter animate-gradient-text">ë¬´ë£Œë¡??œì‘??ë³´ì„¸??</span>
        </h1>
        <p class="text-lg md:text-xl text-gray-200 mb-4 max-w-2xl mx-auto font-bold tracking-wide">
            ?¹ì‹ ???´ì•¼ê¸°ê? ?¸ìƒ???˜ë‚˜ë¿ì¸ ?¸ë˜ê°€ ?©ë‹ˆ??        </p>
        <p class="text-base text-gray-300 mb-8 max-w-2xl mx-auto font-medium">
            ?¹ë³„???œê°„, ê¹Šì? ê°ì •, ?ì›??ì¶”ì–µ??OMUê°€ ?Œì•…?¼ë¡œ ê¸°ë¡?´ë“œë¦½ë‹ˆ??
        </p>

        <!-- CTA Button to scroll to Create Section -->
        <div class="flex flex-col items-center gap-4">
            <button onclick="scrollToCreate()"
                class="bg-gradient-to-r from-purple-600 to-pink-600 px-10 py-4 rounded-full font-bold text-lg hover:opacity-90 transition flex items-center gap-3 shadow-lg shadow-purple-500/30 animate-pulse-slow">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3" />
                </svg>
                ì§€ê¸??œì‘?˜ê¸°
            </button>
            <div class="flex items-center gap-2 text-gray-400 text-sm">
                <span class="w-5 h-5 bg-green-500 rounded-full animate-pulse"></span>
                ë¬´ë£Œ ?œì‘ ê°€??(2ê³?
            </div>
        </div>
    </div>
</section>

<!-- Natural Language Search -->
<section id="createSection" class="relative -mt-6 pb-20 px-4">
    <div class="max-w-5xl mx-auto">
        <div class="relative overflow-hidden rounded-3xl border border-white/10 bg-white/5">
            <div
                class="absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,rgba(139,92,246,0.25),transparent_50%),radial-gradient(circle_at_80%_30%,rgba(236,72,153,0.22),transparent_55%),radial-gradient(circle_at_50%_80%,rgba(34,211,238,0.2),transparent_60%)] opacity-80">
            </div>
            <div class="relative p-6 md:p-10">
                <div class="flex flex-col lg:flex-row lg:items-center gap-6">
                    <div class="flex-1">
                        <span
                            class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-purple-200 text-xs font-semibold mb-4 border border-white/10">?ì—°??                            ê²€??/span>
                        <h2 class="text-3xl md:text-4xl font-bold mb-3">??ë¬¸ì¥?¼ë¡œ ?Œë§ˆë¥?ì°¾ì•„, ?ˆê²© ?ˆê²Œ ë°”ë¡œ ?œì‘?˜ì„¸??/h2>
                        <p class="text-gray-300 text-sm md:text-base">?í™©Â·ê°ì •Â·ëª©ì Â·ê¸°ë…?¼ì„ ë¬¸ì¥?¼ë¡œ ?…ë ¥?˜ë©´ ?ìœ„/?˜ìœ„ ì¹´í…Œê³ ë¦¬ë¥??µí•© ê²€?‰í•´
                            ê°€???´ìš¸ë¦¬ëŠ” ?Œë§ˆë¡??•êµ?˜ê²Œ ?°ê²°?©ë‹ˆ??</p>
                    </div>
                    <div
                        class="hidden lg:flex items-center justify-center w-28 h-28 rounded-3xl bg-white/5 border border-white/10 text-4xl text-white shadow-[0_0_30px_rgba(139,92,246,0.2)]">
                        ??/div>
                </div>

                <div class="mt-8">
                    <label for="nlSearchInput" class="sr-only">?ì—°??ê²€??/label>
                    <div class="relative">
                        <div
                            class="absolute inset-0 rounded-2xl bg-gradient-to-r from-purple-500/30 via-pink-500/20 to-cyan-500/30 blur-xl opacity-70">
                        </div>
                        <div
                            class="relative flex flex-col md:flex-row gap-3 rounded-2xl border border-white/10 bg-black/40 p-3">
                            <div class="flex-1 flex items-center gap-3 px-3 py-2">
                                <svg class="w-5 h-5 text-purple-200" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                <input id="nlSearchInput" type="text" autocomplete="off"
                                    class="w-full bg-transparent text-base md:text-lg text-white placeholder-zinc-400 focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed"
                                    placeholder="?? ì¡¸ì—…???‘ì›?˜ëŠ” ?¬ë§ì°??¸ë˜">
                            </div>
                            <button id="nlSearchButton" type="button"
                                class="px-6 py-3 rounded-xl bg-gradient-to-r from-purple-600 to-pink-600 text-white font-semibold text-sm md:text-base hover:opacity-90 transition disabled:opacity-40 disabled:cursor-not-allowed">
                                ê²€??                            </button>
                        </div>
                    </div>
                    <div id="nlSearchStatus" class="mt-3 text-sm text-zinc-400 font-medium">ì¹´í…Œê³ ë¦¬ë¥?ë¶ˆëŸ¬?¤ëŠ” ì¤?..</div>
                    <div id="nlSearchResults"
                        class="mt-4 hidden rounded-2xl border border-white/10 bg-black/40 p-3"></div>
                </div>

                <div class="mt-8 grid md:grid-cols-2 gap-4">
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <h3 class="text-sm font-semibold text-white mb-3">ê²€??ë°©ë²•</h3>
                        <ul class="text-sm text-zinc-300 space-y-2">
                            <li>?í™©, ê°ì •, ëª©ì ????ë¬¸ì¥?¼ë¡œ ?ì–´ì£¼ì„¸?? ?? "?„ë¹  ?´ê·¼ê¸??„ë¡œ".</li>
                            <li>?´ë¦„, ê´€ê³? ë¶„ìœ„ê¸°ë? ?¨ê»˜ ?°ë©´ ???•í™•?´ì§‘?ˆë‹¤.</li>
                            <li>ê²°ê³¼ë¥??´ë¦­?˜ë©´ ?´ë‹¹ ?œì‘ ë©”ë‰´ë¡??´ë™?©ë‹ˆ??</li>
                        </ul>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <h3 class="text-sm font-semibold text-white mb-3">ì¶”ì²œ ê²€?‰ì–´</h3>
                        <div class="flex flex-wrap gap-2">
                            <button type="button"
                                class="nl-example inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-gradient-to-r from-white/10 via-white/5 to-white/10 border border-white/20 text-xs text-zinc-100 shadow-[0_8px_20px_rgba(0,0,0,0.25)] hover:border-purple-300/60 hover:text-white hover:-translate-y-0.5 transition"
                                data-query="ì¡¸ì—…???‘ì›?˜ëŠ” ?¬ë§ì°??¸ë˜">ì¡¸ì—…???‘ì›?˜ëŠ” ?¬ë§ì°??¸ë˜</button>
                            <button type="button"
                                class="nl-example inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-gradient-to-r from-white/10 via-white/5 to-white/10 border border-white/20 text-xs text-zinc-100 shadow-[0_8px_20px_rgba(0,0,0,0.25)] hover:border-purple-300/60 hover:text-white hover:-translate-y-0.5 transition"
                                data-query="?„ê¸° ì²«ëŒ ê°ë™ ì¶•í•˜??>?„ê¸° ì²«ëŒ ê°ë™ ì¶•í•˜??/button>
                            <button type="button"
                                class="nl-example inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-gradient-to-r from-white/10 via-white/5 to-white/10 border border-white/20 text-xs text-zinc-100 shadow-[0_8px_20px_rgba(0,0,0,0.25)] hover:border-purple-300/60 hover:text-white hover:-translate-y-0.5 transition"
                                data-query="?¬ë¦„ ?¬í–‰ ë¸Œì´ë¡œê·¸ ë°ì? BGM">?¬ë¦„ ?¬í–‰ ë¸Œì´ë¡œê·¸ ë°ì? BGM</button>
                            <button type="button"
                                class="nl-example inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-gradient-to-r from-white/10 via-white/5 to-white/10 border border-white/20 text-xs text-zinc-100 shadow-[0_8px_20px_rgba(0,0,0,0.25)] hover:border-purple-300/60 hover:text-white hover:-translate-y-0.5 transition"
                                data-query="ë¸Œëœ????…”ë¦??„ë¡œëª¨ì…˜ ?Œì•…">ë¸Œëœ????…”ë¦??„ë¡œëª¨ì…˜ ?Œì•…</button>
                            <button type="button"
                                class="nl-example inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-gradient-to-r from-white/10 via-white/5 to-white/10 border border-white/20 text-xs text-zinc-100 shadow-[0_8px_20px_rgba(0,0,0,0.25)] hover:border-purple-300/60 hover:text-white hover:-translate-y-0.5 transition"
                                data-query="?ë§ ëª…ìƒ ?”ì”???Œì•…">?ë§ ëª…ìƒ ?”ì”???Œì•…</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- Community Songs Section -->
<section class="py-16 px-4 relative bg-gradient-to-b from-transparent via-purple-900/5 to-transparent">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-8">
            <div>
                <span
                    class="inline-block px-3 py-1 rounded-full bg-purple-500/20 text-purple-300 text-xs font-medium mb-3">?¤ì‹œê°?                    ì»¤ë??ˆí‹°</span>
                <h2 class="text-2xl md:text-3xl font-bold mb-2">?„ì²´ ?¬ìš©?ë“¤???¸ë˜</h2>
                <p class="text-gray-400 text-sm">OMU ?¬ìš©?ë“¤??ë§Œë“  ê³µê°œ???¸ë˜ë¥?ê°ìƒ?´ë³´?¸ìš”</p>
            </div>
            <a href="/studio/explore.php"
                class="text-purple-400 hover:text-purple-300 text-sm font-medium inline-flex items-center gap-2 transition">
                ??ë§ì? ?¸ë˜ ë³´ê¸°
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>

        <!-- Songs Grid -->
        <div id="communitySongs" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
            <!-- Loading state -->
            <div class="col-span-full text-center py-10 text-zinc-500">
                <div
                    class="w-8 h-8 border-2 border-purple-500 border-t-transparent rounded-full animate-spin mx-auto mb-3">
                </div>
                ?¸ë˜ ë¶ˆëŸ¬?¤ëŠ” ì¤?..
            </div>
        </div>
    </div>
</section>

<!-- Community Notice & Contact -->
<section class="py-14 px-4">
    <div class="max-w-6xl mx-auto grid md:grid-cols-2 gap-6">
        <div class="relative overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-white/10 via-white/5 to-transparent p-6">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_15%,rgba(139,92,246,0.25),transparent_55%)]"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-semibold tracking-[0.2em] text-purple-200">COMMUNITY</span>
                    <span class="text-[11px] text-zinc-400">ê³µì??¬í•­</span>
                </div>
                <h3 class="text-xl font-bold text-white mb-3">ì»¤ë??ˆí‹° ê³µì??¬í•­</h3>
                <ul class="space-y-2 text-sm text-zinc-300">
                    <li class="flex items-center gap-2">
                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-purple-300"></span>
                        ?ì—°??ê²€???±ëŠ¥ ê°œì„  ?…ë°?´íŠ¸ ?„ë£Œ
                    </li>
                    <li class="flex items-center gap-2">
                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-purple-300"></span>
                        ì»¤ë??ˆí‹° ê³µê°œê³?ê¸°ì? ë°?ì¶”ì²œ ë¡œì§ ?ˆë‚´
                    </li>
                    <li class="flex items-center gap-2">
                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-purple-300"></span>
                        ë³´ì»¬ ? íƒ ê°€?´ë“œ?€ ?œì‘ ??ê³µê°œ
                    </li>
                </ul>
                <a href="/studio/explore.php" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-purple-300 hover:text-purple-200 transition">
                    ê³µì? ?”ë³´ê¸?                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>
        </div>

        <div class="relative overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-white/10 via-white/5 to-transparent p-6">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_80%_20%,rgba(236,72,153,0.2),transparent_55%)]"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-semibold tracking-[0.2em] text-pink-200">SUPPORT</span>
                    <span class="text-[11px] text-zinc-400">ë¬¸ì˜?˜ê¸°</span>
                </div>
                <h3 class="text-xl font-bold text-white mb-3">ë¬¸ì˜?˜ê¸°</h3>
                <p class="text-sm text-zinc-300 leading-relaxed">
                    ?œë¹„???´ìš©, ?¤ë¥˜ ? ê³ , ?œíœ´ ë¬¸ì˜ê¹Œì? ??ë²ˆì— ë°›ì•„?œë¦½?ˆë‹¤. ë¹ ë¥´ê³??•ì¤‘?˜ê²Œ ?µë??œë¦´ê²Œìš”.
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="mailto:contact@omu.co.kr"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 border border-white/20 text-sm font-semibold text-white hover:border-pink-300/60 hover:text-pink-200 transition">
                        ?´ë©”??ë¬¸ì˜
                    </a>
                    <a href="/studio/explore.php"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/5 border border-white/10 text-sm font-semibold text-zinc-200 hover:border-white/30 hover:text-white transition">
                        ì»¤ë??ˆí‹° ì§ˆë¬¸
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features -->
<section id="features" class="py-24 px-4">
    <div class="max-w-6xl mx-auto">
        <h2 class="text-4xl font-bold text-center mb-4"><span class="gradient-text">??OMU?¼ê¹Œ??</span></h2>
        <p class="text-gray-400 text-center mb-16 max-w-3xl mx-auto">
            OMU??ìµœì‹  ?ì„±??AI?€ ?Œì•… ?„ë¡œ?•ì…˜ ?Œí¬?Œë¡œ?°ë? ê²°í•©?? ?„ì´?”ì–´ë¥??„ì„±???’ì? ?¬ìš´?œë¡œ ë¹ ë¥´ê²?êµ¬í˜„?©ë‹ˆ??
            ê°œì¸ ì¶”ì–µ??BGMë¶€??ë¸Œëœ??ìº í˜???Œì•…ê¹Œì?, ëª©ì ??ë§ëŠ” ê²°ê³¼ë¥??ˆì •?ìœ¼ë¡??œê³µ?©ë‹ˆ??
        </p>
        <div class="grid md:grid-cols-3 gap-6">
            <div class="card-glass rounded-2xl p-8 hover:border-purple-500/50 transition">
                <div class="w-14 h-14 rounded-xl bg-purple-600/20 flex items-center justify-center mb-6">
                    <svg class="w-7 h-7 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold mb-3">30ì´?ë§Œì— ?ì„±</h3>
                <p class="text-gray-400">
                    ?ìŠ¤???„ë¡¬?„íŠ¸ë§??…ë ¥?˜ë©´ 30ì´??´ì™¸ë¡??œì•ˆ ?¸ë™???ì„±?©ë‹ˆ??
                    ?‘ê³¡ ê²½í—˜???†ì–´???¥ë¥´, ë¬´ë“œ, ê¸¸ì´, ë¶„ìœ„ê¸°ë? ì§ê??ìœ¼ë¡?ì»¨íŠ¸ë¡¤í•  ???ˆìŠµ?ˆë‹¤.
                </p>
            </div>
            <div class="card-glass rounded-2xl p-8 hover:border-pink-500/50 transition">
                <div class="w-14 h-14 rounded-xl bg-pink-600/20 flex items-center justify-center mb-6">
                    <svg class="w-7 h-7 text-pink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold mb-3">ê°ì„± ë§ì¶¤ ?œì‘</h3>
                <p class="text-gray-400">
                    ê°€ì¡±ì˜ ì¶”ì–µ, ê¸°ë…?? ì½˜í…ì¸??Œë§ˆ??ë§ì¶˜ ?¬ì„¸??ê°ì •? ìœ¼ë¡??Œì•…???¤ê³„?©ë‹ˆ??
                    ?°ëœ»?? ?…ì¥?? ?¤ë ˜ ê°™ì? ë¶„ìœ„ê¸°ë? ?¥ë©´??ë§ê²Œ ?•êµ?˜ê²Œ ?´ì•„?…ë‹ˆ??
                </p>
            </div>
            <div class="card-glass rounded-2xl p-8 hover:border-cyan-500/50 transition">
                <div class="w-14 h-14 rounded-xl bg-cyan-600/20 flex items-center justify-center mb-6">
                    <svg class="w-7 h-7 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold mb-3">ë¡œì—´???„ë¦¬</h3>
                <p class="text-gray-400">
                    ?ì„±???Œì•…?€ ?€?‘ê¶Œ ë¦¬ìŠ¤?¬ë? ì¤„ì´ê³??ì—… ëª©ì ê¹Œì? ??„“ê²??œìš©?????ˆìŠµ?ˆë‹¤.
                    ?ìƒ, ê´‘ê³ , ë¸Œëœ??ì½˜í…ì¸? SNS ìº í˜?????¤ì–‘??ì±„ë„??ë°”ë¡œ ?ìš© ê°€?¥í•©?ˆë‹¤.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Community Songs Script -->
<script>
    let communitySongsCache = [];

    function normalizeCommunitySong(song) {
        if (!song || !song.audio_url) return null;
        return {
            id: song.id || null,
            title: song.title || 'Untitled',
            artist: song.user_name || 'OMU User',
            style: song.style || 'Pop',
            lyrics: song.lyrics || '',
            audio_url: song.audio_url,
            image_url: song.image_url || '',
            download_url: song.id
                ? `/api/songs.php?action=download&id=${encodeURIComponent(song.id)}`
                : song.audio_url
        };
    }

    function getGlobalPlayer() {
        return typeof globalPlayer !== 'undefined' ? globalPlayer : null;
    }

    function showCommunityToast(message) {
        const toast = document.createElement('div');
        toast.className = 'fixed bottom-24 left-1/2 -translate-x-1/2 z-[120] px-4 py-2 rounded-full bg-zinc-900/95 border border-zinc-700 text-sm text-white shadow-xl';
        toast.textContent = message;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 1800);
    }

    function playCommunitySong(index) {
        const player = getGlobalPlayer();
        const song = communitySongsCache[index];
        if (!song || !player) return;

        if (typeof player.setPlaylist === 'function' && communitySongsCache.length > 0) {
            player.setPlaylist(communitySongsCache, index);
            return;
        }
        player.play(song);
    }

    function addCommunitySongToPlaylist(index) {
        const player = getGlobalPlayer();
        const song = communitySongsCache[index];
        if (!song || !player || typeof player.addToPlaylist !== 'function') return;
        player.addToPlaylist(song, { notify: false });
        showCommunityToast('?Œë ˆ?´ë¦¬?¤íŠ¸???´ì•˜?µë‹ˆ??);
    }

    function handleCommunityCardClick(index) {
        playCommunitySong(index);
    }

    async function safeFetchJson(url) {
        const res = await fetch(url, { cache: 'no-store' });
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }
        const text = await res.text();
        const sanitized = text.replace(/^\uFEFF+/, '');
        try {
            return JSON.parse(sanitized);
        } catch (err) {
            throw new Error('Invalid JSON');
        }
    }

    // Load Community Songs
    document.addEventListener('DOMContentLoaded', async () => {
        try {
            const isMobile = window.matchMedia('(max-width: 639px)').matches;
            const limit = isMobile ? 10 : 20;
            const data = await safeFetchJson('/api/songs.php?action=public_list&limit=' + limit);
            const container = document.getElementById('communitySongs');
            if (!container) return;

            if (data.success && Array.isArray(data.songs) && data.songs.length > 0) {
                communitySongsCache = data.songs
                    .map(normalizeCommunitySong)
                    .filter(Boolean);

                if (!communitySongsCache.length) {
                    container.innerHTML = `
                        <div class="col-span-full py-10 text-center">
                            <p class="text-zinc-500">?„ì§ ?¬ìƒ ê°€?¥í•œ ê³µê°œ ?¸ë˜ê°€ ?†ìŠµ?ˆë‹¤.</p>
                        </div>
                    `;
                    return;
                }

                container.innerHTML = communitySongsCache.map((song, index) => `
                    <article class="group relative aspect-square rounded-2xl overflow-hidden cursor-pointer"
                        onclick="handleCommunityCardClick(${index})">
                        ${song.image_url
                        ? `<img src="${song.image_url}" alt="${escapeHtml(song.title)}" class="w-full h-full object-cover transition duration-300 group-hover:scale-110">`
                        : `<div class="w-full h-full bg-gradient-to-br from-purple-900 to-zinc-900 flex items-center justify-center">
                                <svg class="w-12 h-12 text-white/20" fill="currentColor" viewBox="0 0 24 24"><path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z"/></svg>
                              </div>`
                    }
                        <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent"></div>

                        <div class="absolute bottom-0 left-0 right-0 p-4">
                            <h3 class="font-bold text-white truncate mb-1 text-shadow">${escapeHtml(song.title)}</h3>
                            <p class="text-xs text-zinc-300 truncate flex items-center gap-1">
                                <span>${escapeHtml(song.artist)}</span>
                                <span class="w-1 h-1 rounded-full bg-zinc-500"></span>
                                <span>${escapeHtml(song.style)}</span>
                            </p>
                        </div>

                    </article>
                `).join('');
            } else {
                container.innerHTML = `
                    <div class="col-span-full py-10 text-center">
                        <p class="text-zinc-500">?„ì§ ê³µê°œ???¸ë˜ê°€ ?†ìŠµ?ˆë‹¤.</p>
                        <a href="#createSection" class="text-purple-400 hover:text-purple-300 text-sm mt-2 inline-block">ì²?ë²ˆì§¸ ?Œë§ˆë¥?ì°¾ì•„ë³´ì„¸??</a>
                    </div>
                `;
            }
        } catch (err) {
            console.error('Failed to load community songs:', err);
            const container = document.getElementById('communitySongs');
            if (container) {
                container.innerHTML = `
                    <div class="col-span-full py-10 text-center text-zinc-500">
                        ?¸ë˜ë¥?ë¶ˆëŸ¬?¤ëŠ” ì¤??¤ë¥˜ê°€ ë°œìƒ?ˆìŠµ?ˆë‹¤. ? ì‹œ ???¤ì‹œ ?œë„?´ì£¼?¸ìš”.
                    </div>
                `;
            }
        }
    });

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
</script>

<script>
    const nlSearchInput = document.getElementById('nlSearchInput');
    const nlSearchButton = document.getElementById('nlSearchButton');
    const nlSearchResults = document.getElementById('nlSearchResults');
    const nlSearchStatus = document.getElementById('nlSearchStatus');

    let nlSearchIndex = [];
    let nlSearchReady = false;

    const nlTypingExamples = [
        '?? ì¡¸ì—…???‘ì›?˜ëŠ” ?¬ë§ì°??¸ë˜',
        '?? ?„ê¸° ì²«ëŒ ê°ë™ ì¶•í•˜??,
        '?? ?¬ë¦„ ?¬í–‰ ë¸Œì´ë¡œê·¸ ë°ì? BGM',
        '?? ë¸Œëœ????…”ë¦??„ë¡œëª¨ì…˜ ?Œì•…',
        '?? ì¹œêµ¬?ê²Œ ?„í•˜???„ë¡œ???¸ë˜',
        '?? ë¶€ëª¨ë‹˜ ê¸°ë…??ê°ì‚¬ ?¸ë˜'
    ];

    function escapeHtmlText(text) {
        if (text === undefined || text === null) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function setNlStatus(message, highlight = false) {
        if (!nlSearchStatus) return;
        nlSearchStatus.textContent = message;
        nlSearchStatus.classList.toggle('text-zinc-400', !highlight);
        nlSearchStatus.classList.toggle('text-lime-300', highlight);
        nlSearchStatus.classList.toggle('drop-shadow-[0_0_12px_rgba(163,230,53,0.9)]', highlight);
    }

    function mapToItemNode(node) {
        return {
            id: Number(node?.id || 0),
            name: node?.name || 'ì¹´í…Œê³ ë¦¬',
            icon: node?.icon || '?µ',
            slug: node?.slug || '',
            description: node?.description || '',
            prompt_template: node?.prompt_template || '',
            category_mode: node?.category_mode || node?.mode || ''
        };
    }

    function normalizeCategoryTree(rawData) {
        const list = Array.isArray(rawData) ? rawData.filter(Boolean) : [];
        if (list.length === 0) return [];

        const looksLikeTree = list.some(node => Array.isArray(node?.subcategories));
        if (looksLikeTree) {
            return list.map(top => {
                const subs = Array.isArray(top?.subcategories) ? top.subcategories : [];
                const normalizedSubs = subs.map(sub => {
                    const itemsRaw = Array.isArray(sub?.items) ? sub.items : [];
                    let items = itemsRaw.map(mapToItemNode).filter(item => item.id > 0);
                    if (items.length === 0 && sub?.prompt_template) {
                        items = [mapToItemNode(sub)];
                    }
                    return {
                        id: Number(sub?.id || 0),
                        name: sub?.name || 'ë¶„ë¥˜',
                        icon: sub?.icon || '?“',
                        slug: sub?.slug || '',
                        parent_id: Number(sub?.parent_id || top?.id || 0),
                        items
                    };
                }).filter(sub => sub.items.length > 0);

                return {
                    id: Number(top?.id || 0),
                    name: top?.name || 'ì¹´í…Œê³ ë¦¬',
                    icon: top?.icon || '?µ',
                    slug: top?.slug || '',
                    subcategories: normalizedSubs
                };
            }).filter(top => top.id > 0 && top.subcategories.length > 0);
        }

        const byId = new Map();
        list.forEach(node => {
            const id = Number(node?.id || 0);
            if (id > 0) byId.set(id, node);
        });

        const getChildren = (parentId) => {
            const pid = Number(parentId || 0);
            return list.filter(node => Number(node?.parent_id || 0) === pid);
        };

        const topNodes = list.filter(node => {
            const id = Number(node?.id || 0);
            if (id <= 0) return false;
            const parentId = Number(node?.parent_id || 0);
            return !parentId || !byId.has(parentId);
        });

        return topNodes.map(top => {
            const children = getChildren(top.id);
            const subcategories = [];
            const directItems = [];

            children.forEach(child => {
                const grandChildren = getChildren(child.id);
                if (grandChildren.length > 0) {
                    const items = grandChildren.map(mapToItemNode).filter(item => item.id > 0);
                    if (items.length > 0) {
                        subcategories.push({
                            id: Number(child?.id || 0),
                            name: child?.name || 'ë¶„ë¥˜',
                            icon: child?.icon || '?“',
                            slug: child?.slug || '',
                            parent_id: Number(top?.id || 0),
                            items
                        });
                    }
                } else {
                    directItems.push(mapToItemNode(child));
                }
            });

            if (directItems.length > 0) {
                subcategories.push({
                    id: -Math.abs(Number(top?.id || 0) * 1000 + 1),
                    name: 'ê¸°í?',
                    icon: '??,
                    slug: 'misc',
                    parent_id: Number(top?.id || 0),
                    items: directItems
                });
            }

            if (subcategories.length === 0 && top?.prompt_template) {
                subcategories.push({
                    id: -Math.abs(Number(top?.id || 0) * 1000 + 2),
                    name: 'ê¸°ë³¸',
                    icon: '??,
                    slug: 'default',
                    parent_id: Number(top?.id || 0),
                    items: [mapToItemNode(top)]
                });
            }

            return {
                id: Number(top?.id || 0),
                name: top?.name || 'ì¹´í…Œê³ ë¦¬',
                icon: top?.icon || '?µ',
                slug: top?.slug || '',
                subcategories
            };
        }).filter(top => top.id > 0 && top.subcategories.length > 0);
    }

    function buildSearchIndex(categories) {
        const entries = [];
        categories.forEach(top => {
            const topName = top?.name || '';
            const topSlug = top?.slug || '';
            const topIcon = top?.icon || '?µ';
            const subcategories = Array.isArray(top?.subcategories) ? top.subcategories : [];
            subcategories.forEach(sub => {
                const subName = sub?.name || '';
                const subSlug = sub?.slug || '';
                const items = Array.isArray(sub?.items) ? sub.items : [];
                items.forEach(item => {
                    const entry = {
                        id: Number(item?.id || 0),
                        name: item?.name || '',
                        icon: item?.icon || topIcon,
                        description: item?.description || '',
                        topName,
                        topSlug,
                        subName,
                        subSlug,
                        categoryMode: item?.category_mode || item?.mode || ''
                    };
                    const searchText = [
                        entry.name,
                        entry.description,
                        entry.topName,
                        entry.subName,
                        entry.topSlug,
                        entry.subSlug
                    ].join(' ').toLowerCase();
                    entries.push({
                        ...entry,
                        searchText
                    });
                });
            });
        });
        return entries;
    }

    function resolvePage(entry) {
        const slug = String(entry?.topSlug || '').toLowerCase();
        if (slug.startsWith('situation-')) return { label: '?í™©ë³??œì‘', url: '/studio/situation_creation.php' };
        if (slug.startsWith('emotion-')) return { label: 'ê°ì •ë³??œì‘', url: '/studio/emotion_creation.php' };
        if (slug.startsWith('purpose-')) return { label: 'ëª©ì ë³??œì‘', url: '/studio/purpose_creation.php' };
        if (slug.startsWith('genre-') || slug.startsWith('music-')) return { label: '?¥ë¥´ë³??œì‘', url: '/studio/music_creation.php' };
        return { label: '?Œë§ˆë³??œì‘', url: '/studio/' };
    }

    function computeScore(entry, terms, query) {
        let score = 0;
        const name = entry.name.toLowerCase();
        const subName = entry.subName.toLowerCase();
        const topName = entry.topName.toLowerCase();

        if (name.includes(query)) score += 8;
        if (subName.includes(query)) score += 4;
        if (topName.includes(query)) score += 3;

        terms.forEach(term => {
            if (entry.searchText.includes(term)) score += 1;
        });

        return score;
    }

    function renderResults(results, query) {
        if (!nlSearchResults) return;
        if (results.length === 0) {
            nlSearchResults.innerHTML = '<div class="text-sm text-zinc-400 px-3 py-6 text-center">ê²€??ê²°ê³¼ê°€ ?†ìŠµ?ˆë‹¤. ?¤ë¥¸ ?¤ì›Œ?œë? ?œë„?´ë³´?¸ìš”.</div>';
            nlSearchResults.classList.remove('hidden');
            setNlStatus('ê²€??ê²°ê³¼ ?†ìŒ', false);
            return;
        }

        setNlStatus(`ê²€??ê²°ê³¼ ${results.length}ê°?Â· ?´ë¦­?˜ë©´ ?´ë‹¹ ?œì‘ ë©”ë‰´ë¡??´ë™?©ë‹ˆ??`, false);

        nlSearchResults.innerHTML = results.map(({ entry }) => {
            const page = resolvePage(entry);
            const seed = entry.name || query;
            const targetUrl = `${page.url}?q=${encodeURIComponent(seed)}`;
            const path = `${entry.topName} > ${entry.subName}`;
            return `
                <a href="${targetUrl}" class="group flex items-center gap-3 rounded-xl px-3 py-3 hover:bg-white/5 transition">
                    <span class="text-xl">${escapeHtmlText(entry.icon || '?µ')}</span>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-white truncate">${escapeHtmlText(entry.name)}</p>
                        <p class="text-xs text-zinc-400 truncate">${escapeHtmlText(path)}</p>
                    </div>
                    <span class="text-[10px] font-semibold px-2 py-1 rounded-full bg-purple-500/15 text-purple-200 border border-purple-500/30">${escapeHtmlText(page.label)}</span>
                </a>
            `;
        }).join('');

        nlSearchResults.classList.remove('hidden');
    }

    function runSearch(query) {
        if (!nlSearchResults || !nlSearchStatus) return;
        const trimmed = String(query || '').trim();

        if (!trimmed) {
            nlSearchResults.classList.add('hidden');
            nlSearchResults.innerHTML = '';
            if (nlSearchReady) {
                setNlStatus(`ì´?${nlSearchIndex.length}ê°??Œë§ˆê°€ ?°ê²°?˜ì—ˆ?µë‹ˆ?? ë¬¸ì¥?¼ë¡œ ê²€?‰í•´ë³´ì„¸??`, true);
            } else {
                setNlStatus('ì¹´í…Œê³ ë¦¬ë¥?ë¶ˆëŸ¬?¤ëŠ” ì¤?..', false);
            }
            return;
        }

        if (!nlSearchReady) {
            setNlStatus('ì¹´í…Œê³ ë¦¬ë¥?ë¶ˆëŸ¬?¤ëŠ” ì¤‘ì…?ˆë‹¤. ? ì‹œë§?ê¸°ë‹¤?¤ì£¼?¸ìš”.', false);
            return;
        }

        const queryLower = trimmed.toLowerCase();
        const terms = queryLower.split(/\s+/).filter(Boolean);

        const scored = nlSearchIndex.map(entry => {
            const score = computeScore(entry, terms, queryLower);
            return score > 0 ? { entry, score } : null;
        }).filter(Boolean);

        scored.sort((a, b) => b.score - a.score);
        renderResults(scored.slice(0, 10), trimmed);
    }

    function lockNlSearch() {
        if (!nlSearchInput) return;
        nlSearchInput.disabled = true;
        if (nlSearchButton) nlSearchButton.disabled = true;
        nlSearchInput.value = '';
        nlSearchInput.placeholder = 'ë¡œê·¸?????ì—°??ê²€?‰ì„ ?¬ìš©?????ˆì–´??;
        setNlStatus('ë¡œê·¸?????´ìš© ê°€?¥í•©?ˆë‹¤.', false);
        if (nlSearchResults) {
            nlSearchResults.classList.add('hidden');
            nlSearchResults.innerHTML = '';
        }

        const tryOpenLogin = () => {
            if (typeof openModal === 'function') {
                openModal('loginModal');
            }
        };

        nlSearchInput.addEventListener('focus', tryOpenLogin);
        if (nlSearchButton) nlSearchButton.addEventListener('click', tryOpenLogin);
        document.querySelectorAll('.nl-example').forEach(btn => {
            btn.addEventListener('click', tryOpenLogin);
        });
    }

    async function loadNlCategories() {
        setNlStatus('ì¹´í…Œê³ ë¦¬ë¥?ë¶ˆëŸ¬?¤ëŠ” ì¤?..', false);
        try {
            const result = await safeFetchJson('/api/categories.php?action=for-frontend');
            let normalizedTree = [];
            if (result?.success) {
                normalizedTree = normalizeCategoryTree(result.data);
            }

            if (normalizedTree.length === 0) {
                const backupJson = await safeFetchJson('/api/categories.php?action=list');
                if (backupJson?.success) {
                    normalizedTree = normalizeCategoryTree(backupJson.data);
                }
            }

            if (normalizedTree.length === 0) {
                try {
                    const staticJson = await safeFetchJson('/temp_categories_for_frontend.json');
                    const staticData = staticJson?.data || staticJson;
                    normalizedTree = normalizeCategoryTree(staticData);
                } catch (err) {
                    // ignore
                }
            }

            if (normalizedTree.length === 0) {
                try {
                    const staticList = await safeFetchJson('/temp_categories_list.json');
                    const staticData = staticList?.data || staticList;
                    normalizedTree = normalizeCategoryTree(staticData);
                } catch (err) {
                    // ignore
                }
            }

            if (normalizedTree.length === 0) {
                nlSearchReady = false;
                setNlStatus('ì¹´í…Œê³ ë¦¬ë¥?ë¶ˆëŸ¬?¤ì? ëª»í–ˆ?µë‹ˆ?? ? ì‹œ ???¤ì‹œ ?œë„?´ì£¼?¸ìš”.', false);
                return;
            }

            nlSearchIndex = buildSearchIndex(normalizedTree);
            nlSearchReady = true;
            setNlStatus(`ì´?${nlSearchIndex.length}ê°??Œë§ˆê°€ ?°ê²°?˜ì—ˆ?µë‹ˆ?? ë¬¸ì¥?¼ë¡œ ê²€?‰í•´ë³´ì„¸??`, true);
        } catch (error) {
            nlSearchReady = false;
            setNlStatus('ì¹´í…Œê³ ë¦¬ë¥?ë¶ˆëŸ¬?¤ì? ëª»í–ˆ?µë‹ˆ?? ? ì‹œ ???¤ì‹œ ?œë„?´ì£¼?¸ìš”.', false);
        }
    }

    function startNlPlaceholderTyping() {
        if (!nlSearchInput) return;
        let textIndex = 0;
        let charIndex = 0;
        let isDeleting = false;

        const tick = () => {
            if (!nlSearchInput || document.activeElement === nlSearchInput || nlSearchInput.value) {
                setTimeout(tick, 1200);
                return;
            }

            const currentText = nlTypingExamples[textIndex];
            const nextText = isDeleting
                ? currentText.substring(0, charIndex - 1)
                : currentText.substring(0, charIndex + 1);

            nlSearchInput.placeholder = nextText;
            charIndex = isDeleting ? charIndex - 1 : charIndex + 1;

            if (!isDeleting && charIndex === currentText.length) {
                isDeleting = true;
                setTimeout(tick, 1600);
                return;
            }

            if (isDeleting && charIndex === 0) {
                isDeleting = false;
                textIndex = (textIndex + 1) % nlTypingExamples.length;
            }

            setTimeout(tick, isDeleting ? 40 : 85);
        };

        tick();
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!nlSearchInput) return;

        if (typeof isLoggedIn !== 'undefined' && !isLoggedIn) {
            lockNlSearch();
            return;
        }

        nlSearchInput.addEventListener('input', (event) => {
            runSearch(event.target.value);
        });

        nlSearchInput.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                runSearch(nlSearchInput.value);
            }
        });

        if (nlSearchButton) {
            nlSearchButton.addEventListener('click', () => {
                runSearch(nlSearchInput.value);
            });
        }

        document.querySelectorAll('.nl-example').forEach(btn => {
            btn.addEventListener('click', () => {
                const query = btn.dataset.query || '';
                nlSearchInput.value = query;
                runSearch(query);
                nlSearchInput.focus();
            });
        });

        loadNlCategories();
        startNlPlaceholderTyping();
    });
</script>
<?php
// ?¸í„° ?¬í•¨
require_once __DIR__ . '/includes/footer.php';
?>





