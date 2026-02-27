<?php
/**
 * OMU - Header Component
 * 공통 헤더 (네비게이션 바)
 */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// 관리자 로그인 시 일반 사용자 권한도 부여
$isUserLoggedIn = isset($_SESSION['user_id']) || isset($_SESSION['admin_logged_in']);
$isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$pendingInviteRef = trim((string) ($_SESSION['pending_invite_ref'] ?? ($_COOKIE['omu_invite_ref'] ?? '')));
$inviteRefQuery = '';
if ($pendingInviteRef !== '' && preg_match('/^[A-Za-z0-9]{1,24}$/', $pendingInviteRef)) {
    $inviteRefQuery = '&ref=' . rawurlencode($pendingInviteRef);
}
$googleLoginUrl = '/api/auth/login.php?provider=google' . $inviteRefQuery;
$kakaoLoginUrl = '/api/auth/login.php?provider=kakao' . $inviteRefQuery;
$naverLoginUrl = '/api/auth/login.php?provider=naver' . $inviteRefQuery;

$seoSiteName = 'OMU';
$seoSiteUrl = '';
$seoDefaultTitle = 'OMU - 소중한 순간을 음악으로 | 가족, 친구, 연인의 시간을 노래로';
$seoTitleSuffix = 'OMU';
$seoDefaultDescription = 'OMU로 나만의 음악을 만들어보세요. 가족의 소중한 순간을 세상에 하나뿐인 노래로 기록합니다.';
$seoDefaultKeywords = '';
$seoDefaultImage = '/images/omu-logo.png';
$seoRobots = 'index,follow';
$seoTwitterCard = 'summary_large_image';
$seoGoogleVerification = '';
$seoNaverVerification = '';
$seoBingVerification = '';
$seoExtraHead = '';

$settingsPath = __DIR__ . '/../../app/Core/Settings.php';
if (file_exists($settingsPath)) {
    require_once $settingsPath;
    if (class_exists('Settings')) {
        $seoSiteUrl = (string) Settings::get('SEO_SITE_URL', $seoSiteUrl);
        $seoSiteName = (string) Settings::get('SEO_SITE_NAME', $seoSiteName);
        $seoDefaultTitle = (string) Settings::get('SEO_DEFAULT_TITLE', $seoDefaultTitle);
        $seoTitleSuffix = (string) Settings::get('SEO_TITLE_SUFFIX', $seoTitleSuffix);
        $seoDefaultDescription = (string) Settings::get('SEO_DEFAULT_DESCRIPTION', $seoDefaultDescription);
        $seoDefaultKeywords = (string) Settings::get('SEO_DEFAULT_KEYWORDS', $seoDefaultKeywords);
        $seoDefaultImage = (string) Settings::get('SEO_DEFAULT_IMAGE', $seoDefaultImage);
        $seoRobots = (string) Settings::get('SEO_ROBOTS', $seoRobots);
        $seoTwitterCard = (string) Settings::get('SEO_TWITTER_CARD', $seoTwitterCard);
        $seoGoogleVerification = (string) Settings::get('SEO_GOOGLE_VERIFICATION', '');
        $seoNaverVerification = (string) Settings::get('SEO_NAVER_VERIFICATION', '');
        $seoBingVerification = (string) Settings::get('SEO_BING_VERIFICATION', '');
        $seoExtraHead = (string) Settings::get('SEO_EXTRA_HEAD', '');
    }
}

$pageTitleOverride = trim((string) ($pageTitle ?? ''));
$pageDescriptionOverride = trim((string) ($pageDescription ?? ''));
$pageKeywordsOverride = trim((string) ($pageKeywords ?? ''));
$pageRobotsOverride = trim((string) ($pageRobots ?? ''));
$pageImageOverride = trim((string) ($pageImage ?? ''));

$baseTitle = $pageTitleOverride !== '' ? $pageTitleOverride : $seoDefaultTitle;
if ($baseTitle === '') {
    $baseTitle = $seoSiteName;
}
$seoFinalTitle = $baseTitle;
if ($seoTitleSuffix !== '' && stripos($baseTitle, $seoTitleSuffix) === false) {
    $seoFinalTitle = $baseTitle . ' | ' . $seoTitleSuffix;
}

$seoFinalDescription = $pageDescriptionOverride !== '' ? $pageDescriptionOverride : $seoDefaultDescription;
$seoFinalKeywords = $pageKeywordsOverride !== '' ? $pageKeywordsOverride : $seoDefaultKeywords;
$seoFinalRobots = $pageRobotsOverride !== '' ? $pageRobotsOverride : $seoRobots;

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = (string) ($_SERVER['HTTP_HOST'] ?? '');
$requestPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if ($seoSiteUrl !== '') {
    $seoCanonicalUrl = rtrim($seoSiteUrl, '/') . $requestPath;
} else {
    $seoCanonicalUrl = $host !== '' ? ($scheme . '://' . $host . $requestPath) : $requestPath;
}

$seoRawImage = $pageImageOverride !== '' ? $pageImageOverride : $seoDefaultImage;
$seoFinalImageUrl = '';
if ($seoRawImage !== '') {
    if (preg_match('#^https?://#i', $seoRawImage)) {
        $seoFinalImageUrl = $seoRawImage;
    } else {
        $imagePath = substr($seoRawImage, 0, 1) === '/' ? $seoRawImage : ('/' . $seoRawImage);
        $seoFinalImageUrl = $host !== '' ? ($scheme . '://' . $host . $imagePath) : $imagePath;
    }
}
?>
<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($seoFinalTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($seoFinalDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($seoFinalKeywords !== ''): ?>
        <meta name="keywords" content="<?php echo htmlspecialchars($seoFinalKeywords, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <meta name="robots" content="<?php echo htmlspecialchars($seoFinalRobots, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="canonical" href="<?php echo htmlspecialchars($seoCanonicalUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?php echo htmlspecialchars($seoSiteName, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($seoFinalTitle, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($seoFinalDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($seoCanonicalUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($seoFinalImageUrl !== ''): ?>
        <meta property="og:image" content="<?php echo htmlspecialchars($seoFinalImageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <meta name="twitter:card" content="<?php echo htmlspecialchars($seoTwitterCard, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($seoFinalTitle, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($seoFinalDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($seoFinalImageUrl !== ''): ?>
        <meta name="twitter:image" content="<?php echo htmlspecialchars($seoFinalImageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <?php if ($seoGoogleVerification !== ''): ?>
        <meta name="google-site-verification" content="<?php echo htmlspecialchars($seoGoogleVerification, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <?php if ($seoNaverVerification !== ''): ?>
        <meta name="naver-site-verification" content="<?php echo htmlspecialchars($seoNaverVerification, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <?php if ($seoBingVerification !== ''): ?>
        <meta name="msvalidate.01" content="<?php echo htmlspecialchars($seoBingVerification, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <?php
    if ($seoExtraHead !== '') {
        echo $seoExtraHead . "\n";
    }
    ?>
    <link rel="icon" type="image/png" href="/images/omu-logo.png">
    <link rel="apple-touch-icon" href="/images/omu-logo.png">

    <!-- External Libs -->
    <script src="https://cdn.tailwindcss.com"></script>
    <?php
    $i18nClientPath = __DIR__ . '/../../js/i18n-client.js';
    if (is_file($i18nClientPath)) {
        echo "<script>\n" . file_get_contents($i18nClientPath) . "\n</script>\n";
    } else {
        echo '<script defer src="/js/i18n-client.js"></script>' . "\n";
    }
    ?>
    <script src="/api/text-repair-global.php"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        html {
            overflow-x: hidden;
            max-width: 100vw;
        }

        body {
            font-family: 'Pretendard', sans-serif;
            background-color: #000000;
            background: radial-gradient(circle at center, #1e1b4b 0%, #020617 60%, #000000 100%);
            color: #fff;
            overflow-x: hidden;
            min-height: 100vh;
        }

        .glow-border {
            box-shadow: 0 0 30px rgba(139, 92, 246, 0.3), inset 0 0 30px rgba(139, 92, 246, 0.1);
        }

        .card-glass {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0)
            }

            50% {
                transform: translateY(-10px)
            }
        }

        @keyframes pulse-glow {

            0%,
            100% {
                opacity: 0.5
            }

            50% {
                opacity: 1
            }
        }

        .animate-float {
            animation: float 4s ease-in-out infinite;
        }

        @keyframes float-slow {

            0%,
            100% {
                transform: translateY(0) rotate(0deg);
            }

            50% {
                transform: translateY(-20px) rotate(5deg);
            }
        }

        @keyframes float-medium {

            0%,
            100% {
                transform: translateY(0) rotate(0deg);
            }

            50% {
                transform: translateY(-15px) rotate(-5deg);
            }
        }

        @keyframes float-fast {

            0%,
            100% {
                transform: translateY(0) scale(1);
            }

            50% {
                transform: translateY(-10px) scale(1.05);
            }
        }

        .icon-glass {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(2px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
        }

        .icon-glass:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: scale(1.1) translateY(-5px);
            border-color: rgba(255, 255, 255, 0.8);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.2);
        }

        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(100px);
            pointer-events: none;
        }

        .robot-container {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            width: 80%;
            height: 100%;
            z-index: 5;
            pointer-events: auto;
            overflow: hidden;
        }

        .robot-container spline-viewer {
            width: 100%;
            height: calc(100% + 60px);
            pointer-events: auto;
        }

        @media (max-width: 1024px) {
            .robot-container {
                width: 100%;
                max-width: 100vw;
                height: 60vh;
            }
        }

        @media (max-width: 768px) {
            .robot-container {
                height: 50vh;
                width: 100%;
                top: 20%;
                transform: translate(-50%, -20%);
            }
        }

        .hero-logo {
            display: inline-block;
            font-size: 0.875rem;
            font-weight: 700;
            letter-spacing: 0.2em;
            padding: 0.5rem 1.25rem;
            margin-bottom: 2rem;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 9999px;
            color: #fff;
            position: relative;
            backdrop-filter: blur(10px);
            box-shadow: 0 0 20px rgba(139, 92, 246, 0.2), inset 0 0 20px rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
        }

        .hero-logo:hover {
            border-color: rgba(139, 92, 246, 0.5);
            box-shadow: 0 0 30px rgba(139, 92, 246, 0.4), inset 0 0 20px rgba(255, 255, 255, 0.1);
        }

        .hero-logo::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.1) 0%, rgba(236, 72, 153, 0.1) 100%);
            border-radius: 9999px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .hero-logo:hover::before {
            opacity: 1;
        }

        @media (max-width: 768px) {
            .hero-logo {
                font-size: 0.75rem;
                padding: 0.4rem 1rem;
            }
        }

        /* Animated Gradient Text */
        @keyframes gradient-animate {
            0% {
                background-position: 0% 50%;
            }

            50% {
                background-position: 100% 50%;
            }

            100% {
                background-position: 0% 50%;
            }
        }

        .animate-gradient-text {
            background-size: 200% auto;
            animation: gradient-animate 3s linear infinite;
        }

        /* Select dropdown options */
        select option {
            background-color: #1a1a2e;
            color: #ffffff;
        }

        section {
            overflow: hidden;
        }

        /* Progress bar animation */
        @keyframes progress {
            0% {
                width: 0%;
            }

            50% {
                width: 70%;
            }

            100% {
                width: 100%;
            }
        }

        .animate-progress {
            animation: progress 60s ease-out forwards;
        }

        /* Pulse slow animation */
        @keyframes pulse-slow {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.7;
            }
        }

        .animate-pulse-slow {
            animation: pulse-slow 2s ease-in-out infinite;
        }
    </style>

    <script>
        // User State (PHP Session Integration)
        const isLoggedIn = <?php echo $isUserLoggedIn ? 'true' : 'false'; ?>;
        const isAdmin = <?php echo $isAdmin ? 'true' : 'false'; ?>;
    </script>
</head>

<body class="min-h-screen overflow-x-hidden relative">
    <!-- Background Canvas -->
    <div id="bg-canvas" class="fixed top-0 left-0 w-full h-full -z-10 pointer-events-none"></div>
    <!-- Orbs -->
    <div class="orb w-96 h-96 bg-purple-900/10 top-0 left-1/4 animate-float"></div>
    <div class="orb w-80 h-80 bg-pink-900/10 bottom-1/4 right-0" style="animation:float 6s ease-in-out infinite"></div>

    <!-- Nav -->
    <nav class="fixed top-0 left-0 right-0 z-50 px-4 py-3 md:px-6 md:py-4 transition-all duration-300">
        <div class="max-w-7xl mx-auto flex justify-between items-center relative">
            <div class="flex items-center gap-2">
                <a href="#" class="flex items-center">
                    <img src="/images/omu-logo.png" alt="OMU" class="h-8 md:h-10 w-auto object-contain">
                </a>
            </div>
            <div class="flex items-center gap-2 md:gap-3">
                <div data-omu-lang-switcher class="flex-shrink-0" data-i18n-ignore="1">
                    <label class="inline-flex items-center">
                        <select data-omu-lang-select onchange="window.__omuHandleLanguageChange && window.__omuHandleLanguageChange(this.value)" class="h-9 rounded-full border border-white/25 bg-black/30 px-3 text-xs text-white backdrop-blur-sm focus:outline-none focus:ring-2 focus:ring-indigo-400" aria-label="Language">
                            <option value="ko">한국어</option>
                            <option value="en">English</option>
                        </select>
                    </label>
                </div>
                <?php if ($isUserLoggedIn): ?>
                    <div class="flex items-center gap-2">
                        <?php if ($isAdmin): ?>
                            <a href="/omu-admin/"
                                class="bg-gradient-to-r from-red-600 to-red-700 px-4 py-2 rounded-full text-xs md:text-sm font-medium hover:opacity-90 whitespace-nowrap shadow-lg shadow-red-500/20">관리자</a>
                        <?php endif; ?>
                        <a href="/studio/"
                            class="bg-gradient-to-r from-purple-600 to-pink-600 px-4 py-2 rounded-full text-xs md:text-sm font-medium hover:opacity-90 whitespace-nowrap shadow-lg shadow-purple-500/20">스튜디오</a>
                        <a href="/api/auth/logout.php?redirect=/"
                            class="bg-zinc-800 border border-zinc-700 px-4 py-2 rounded-full text-xs md:text-sm font-medium hover:bg-zinc-700 transition whitespace-nowrap">로그아웃</a>
                    </div>
                <?php else: ?>
                    <button onclick="openModal('loginModal')"
                        class="bg-gradient-to-r from-purple-600 to-pink-600 px-4 py-2 md:px-5 md:py-2 rounded-full text-xs md:text-sm font-medium hover:opacity-90 whitespace-nowrap shadow-lg shadow-purple-500/30">시작하기</button>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Login/Signup Modal -->
    <div id="loginModal" class="fixed inset-0 z-[100] hidden">
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/80 backdrop-blur-sm transition-opacity"
            onclick="closeModal('loginModal')"></div>
        <!-- Modal Content -->
        <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-full max-w-md p-6">
            <div class="card-glass rounded-3xl p-8 relative overflow-hidden border border-white/10 shadow-2xl">
                <!-- Close Button -->
                <button onclick="closeModal('loginModal')"
                    class="absolute top-4 right-4 text-gray-400 hover:text-white transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <h2 class="text-2xl font-bold text-center mb-2">로그인 / 회원가입</h2>
                <p class="text-center text-gray-400 mb-8 text-sm">3초만에 시작하고 나만의 음악을 만들어보세요</p>

                <div class="space-y-4">
                    <!-- Google Login -->
                    <button onclick="location.href='<?php echo htmlspecialchars($googleLoginUrl, ENT_QUOTES, 'UTF-8'); ?>'"
                        class="w-full flex items-center justify-center gap-3 bg-white text-gray-900 font-medium px-6 py-3.5 rounded-xl hover:bg-gray-100 transition relative group overflow-hidden">
                        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24">
                            <path
                                d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                                fill="#4285F4" />
                            <path
                                d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                                fill="#34A853" />
                            <path
                                d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
                                fill="#FBBC05" />
                            <path
                                d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                                fill="#EA4335" />
                        </svg>
                        <span>Google로 시작하기</span>
                    </button>

                    <!-- Kakao Login -->
                    <button onclick="location.href='<?php echo htmlspecialchars($kakaoLoginUrl, ENT_QUOTES, 'UTF-8'); ?>'"
                        class="w-full flex items-center justify-center gap-3 bg-[#FEE500] text-[#000000] font-medium px-6 py-3.5 rounded-xl hover:bg-[#FDD835] transition relative group overflow-hidden">
                        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor">
                            <path
                                d="M12 3c-4.97 0-9 3.185-9 7.115 0 2.557 1.706 4.8 4.267 6.059-1.28 4.697-.132 4.39 3.024 2.302.554.085 1.118.128 1.693.128 4.97 0 9-3.186 9-7.119C21 6.185 16.97 3 12 3" />
                        </svg>
                        <span>카카오로 시작하기</span>
                    </button>

                    <!-- Naver Login -->
                    <button onclick="location.href='<?php echo htmlspecialchars($naverLoginUrl, ENT_QUOTES, 'UTF-8'); ?>'"
                        class="w-full flex items-center justify-center gap-3 bg-[#03C75A] text-white font-medium px-6 py-3.5 rounded-xl hover:bg-[#02b350] transition relative group overflow-hidden">
                        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M16.273 12.845L7.376 0H0v24h7.727V11.155L16.624 24H24V0h-7.727v12.845z" />
                        </svg>
                        <span>네이버로 시작하기</span>
                    </button>
                </div>
                <!-- Signup options simplified into login -->
            </div>
        </div>
    </div>
