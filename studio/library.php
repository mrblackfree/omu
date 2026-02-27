<?php
/**
 * OMU - User Library (My Songs)
 * 사용자 음악함 - 생성된 노래 목록
 */
session_start();
require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../public/includes/seo_meta.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Settings.php';
require_once __DIR__ . '/../app/Core/SongRetentionService.php';
require_once __DIR__ . '/includes/studio_layout.php';
require_once __DIR__ . '/includes/library_modals.php';

// 로그인 체크
$isLoggedIn = isset($_SESSION['user_id']) || isset($_SESSION['admin_logged_in']);
$sharedSongId = max(0, intval($_GET['songId'] ?? $_GET['song'] ?? 0));

if (!$isLoggedIn) {
    if ($sharedSongId > 0) {
        header('Location: /studio/explore.php?song=' . rawurlencode((string) $sharedSongId) . '&autoplay=1&source=library_share');
        exit;
    }
    header('Location: /');
    exit;
}

$userName = $_SESSION['user_email'] ?? $_SESSION['admin_email'] ?? '사용자';
$isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$userId = intval($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
$user = [];
$userCredits = 0;
$kakaoJsKey = '';

try {
    $kakaoJsKey = (string) Settings::get('KAKAO_JAVASCRIPT_KEY', '');
    if ($kakaoJsKey === '') {
        $kakaoJsKey = (string) Settings::get('KAKAO_JS_KEY', '');
    }
} catch (Throwable $e) {
    $kakaoJsKey = '';
}

if ($kakaoJsKey === '') {
    $kakaoJsKey = (string) (getenv('KAKAO_JAVASCRIPT_KEY') ?: getenv('KAKAO_JS_KEY') ?: '');
}

// 오른쪽 사이드바 데이터 가져오기
$sidebarSongs = [];
try {
    $db = Database::getInstance()->getConnection();
    SongRetentionService::purgeExpiredSongs($db);

    // Resolve admin session to local user row when id is missing.
    if ($userId <= 0 && $isAdmin && !empty($_SESSION['admin_email'])) {
        $adminLookup = $db->prepare("SELECT id, name, profile_image, credits FROM users WHERE email = ? LIMIT 1");
        $adminLookup->execute([$_SESSION['admin_email']]);
        $adminUser = $adminLookup->fetch(PDO::FETCH_ASSOC);
        if ($adminUser) {
            $userId = intval($adminUser['id'] ?? 0);
            $user = $adminUser;
            $userName = $adminUser['name'] ?? $userName;
            $userCredits = intval($adminUser['credits'] ?? 0);
        }
    }

    // Get user info for credits display if needed
    if ($userId > 0) {
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $foundUser = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($foundUser) {
            $user = $foundUser;
            $userCredits = intval($foundUser['credits'] ?? 0);
            $userName = $foundUser['name'] ?? $userName;
        }
    }

    // Get sidebar recommended songs
    $stmt = $db->query("
        SELECT s.*, u.name as user_name 
        FROM user_songs s 
        LEFT JOIN users u ON s.user_id = u.id 
        WHERE s.is_public = 1 
        ORDER BY RAND() 
        LIMIT 5
    ");
    $sidebarSongs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Ignore
}
?>
<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo omu_render_seo_meta(['title' => '내 음악함 - OMU Studio']); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://developers.kakao.com/sdk/js/kakao.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" href="/images/omu-logo.png">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #09090b;
            color: #fafafa;
        }

        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: #27272a;
            border-radius: 3px;
        }

        .glass {
            background: rgba(24, 24, 27, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(63, 63, 70, 0.5);
        }

        .glow-purple {
            box-shadow: 0 0 20px rgba(168, 85, 247, 0.15);
        }

        .song-card {
            transition: all 0.2s;
        }

        .song-card:hover {
            border-color: rgba(168, 85, 247, 0.5);
            transform: translateY(-2px);
        }

        audio::-webkit-media-controls-panel {
            background: #18181b;
        }

        .sidebar-link.active {
            background-color: rgba(168, 85, 247, 0.1);
            color: #fff;
            border: 1px solid rgba(168, 85, 247, 0.2);
        }

        #playerLyrics.player-lyrics-panel {
            background: linear-gradient(165deg, rgba(39, 39, 42, 0.78), rgba(24, 24, 27, 0.94));
            border: 1px solid rgba(82, 82, 91, 0.62);
        }

        .player-lyrics-stack {
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
        }

        .player-lyric-line {
            margin: 0;
            padding: 0.45rem 0.7rem;
            border-radius: 0.75rem;
            font-size: 1.08rem;
            line-height: 1.85;
            letter-spacing: 0.01em;
            color: rgba(228, 228, 231, 0.8);
            transition: background 0.22s ease, color 0.22s ease, transform 0.22s ease, box-shadow 0.22s ease;
        }

        .player-lyric-line.player-lyric-line-active {
            color: #fff7ed;
            background: linear-gradient(90deg, rgba(244, 63, 94, 0.26), rgba(251, 191, 36, 0.24), rgba(16, 185, 129, 0.2));
            border: 1px solid rgba(251, 191, 36, 0.5);
            box-shadow: 0 8px 24px rgba(251, 191, 36, 0.15);
            text-shadow: 0 1px 10px rgba(251, 191, 36, 0.3);
            font-weight: 700;
            transform: translateX(2px) scale(1.01);
        }

        .player-lyric-gap {
            height: 0.4rem;
        }

        .player-lyrics-empty {
            margin: 0;
            font-size: 1.05rem;
            line-height: 1.8;
            color: rgba(212, 212, 216, 0.9);
            text-align: center;
            padding: 1.2rem 0.7rem;
        }

        @media (min-width: 768px) {
            .player-lyric-line {
                font-size: 1.24rem;
                line-height: 1.95;
                padding: 0.55rem 0.8rem;
            }

            .player-lyrics-empty {
                font-size: 1.16rem;
            }
        }
    </style>
</head>

<body class="min-h-screen">

    <?php
    studio_render_desktop_sidebar([
        'active' => 'library',
        'userName' => $userName,
        'profileImage' => $user['profile_image'] ?? '',
        'userCredits' => $userCredits,
        'isAdmin' => $isAdmin,
        'showUser' => $isLoggedIn,
        'logoutUrl' => '/api/auth/logout.php?redirect=/'
    ]);
    studio_render_mobile_shell([
        'active' => 'library',
        'userName' => $userName,
        'profileImage' => $user['profile_image'] ?? '',
        'userCredits' => $userCredits,
        'isAdmin' => $isAdmin,
        'showUser' => $isLoggedIn,
        'logoutUrl' => '/api/auth/logout.php?redirect=/'
    ]);
    ?>

    <!-- Main Content -->
    <main class="lg:ml-64 min-h-screen pt-14 lg:pt-0">
        <div class="flex flex-col lg:flex-row min-h-screen">
            <!-- Center Content: My Library -->
            <div class="flex-1 px-2 sm:px-3 lg:px-5 py-4 lg:py-6 overflow-y-auto">

                <!-- Header -->
                <div
                    class="relative mb-8 overflow-hidden rounded-3xl border border-zinc-700/50 bg-[linear-gradient(120deg,rgba(124,58,237,0.2),rgba(17,24,39,0.9),rgba(236,72,153,0.16))]">
                    <div
                        class="absolute inset-0 bg-[radial-gradient(circle_at_18%_20%,rgba(167,139,250,0.2),transparent_48%),radial-gradient(circle_at_82%_24%,rgba(244,114,182,0.15),transparent_52%)]">
                    </div>
                    <div
                        class="relative px-4 lg:px-5 py-6 lg:py-8 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                        <div class="flex items-start gap-4">
                            <div
                                class="w-12 h-12 rounded-2xl bg-gradient-to-br from-violet-400 to-pink-500 flex items-center justify-center shadow-lg shadow-violet-500/30 ring-1 ring-white/20 flex-shrink-0">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3" />
                                </svg>
                            </div>
                            <div>
                                <h1 class="text-2xl lg:text-3xl font-bold tracking-tight mb-1">내 음악함</h1>
                                <p class="text-sm text-zinc-200/90">생성한 모든 노래를 한곳에서 빠르게 정리하고 관리하세요.</p>
                                <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                                    <span
                                        class="px-2.5 py-1 rounded-full bg-violet-400/20 text-violet-100 border border-violet-300/35">라이브러리
                                        관리</span>
                                    <span
                                        class="px-2.5 py-1 rounded-full bg-pink-400/20 text-pink-100 border border-pink-300/35">공개/비공개
                                        설정</span>
                                    <span
                                        class="px-2.5 py-1 rounded-full bg-white/10 text-zinc-100 border border-white/20">다운로드
                                        기록</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="hidden lg:flex items-center gap-4 mr-2">
                                <button onclick="toggleNotificationBox()"
                                    class="notif-trigger group relative flex items-center gap-3 px-4 py-2.5 rounded-2xl bg-zinc-900/70 border border-zinc-700/60 hover:bg-zinc-800/70 transition shadow-[0_8px_20px_rgba(0,0,0,0.35)]">
                                    <span
                                        class="flex items-center justify-center w-9 h-9 rounded-xl bg-white/5 border border-white/10">
                                        <svg class="w-5 h-5 text-zinc-300 group-hover:text-white transition" fill="none"
                                            stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                        </svg>
                                    </span>
                                    <div class="flex flex-col leading-tight">
                                        <span class="text-[10px] uppercase tracking-[0.2em] text-zinc-500">메세지함</span>
                                        <span
                                            class="text-sm font-semibold text-zinc-100 group-hover:text-white transition">메시지함</span>
                                    </div>
                                    <span id="notifBadgeDesktop"
                                        class="ml-auto text-[11px] font-semibold px-2.5 py-1 rounded-full bg-rose-500/20 text-rose-100 border border-rose-300/40 hidden">0</span>
                                </button>
                            </div>
                            <a href="/studio/"
                                class="flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-500 font-medium transition shadow-lg shadow-purple-600/20">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v16m8-8H4" />
                                </svg>
                                <span>새 노래 만들기</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                    <div class="glass rounded-xl p-4">
                        <p class="text-xs text-zinc-500 mb-1">생성한 노래</p>
                        <p id="statTotalSongs" class="text-2xl font-bold text-purple-400">-</p>
                    </div>
                    <div class="glass rounded-xl p-4">
                        <p class="text-xs text-zinc-500 mb-1">남은 크레딧</p>
                        <p id="statCredits" class="text-2xl font-bold text-green-400"><?php echo $userCredits; ?></p>
                    </div>
                    <div class="glass rounded-xl p-4">
                        <p class="text-xs text-zinc-500 mb-1">이번 달 생성</p>
                        <p id="statThisMonth" class="text-2xl font-bold text-blue-400">0</p>
                    </div>
                    <div class="glass rounded-xl p-4">
                        <p class="text-xs text-zinc-500 mb-1">다운로드 수</p>
                        <p id="statDownloads" class="text-2xl font-bold text-pink-400">0</p>
                    </div>
                </div>

                <!-- Songs List -->
                <div class="rounded-2xl px-1 sm:px-2 lg:px-3 py-4">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-lg font-bold">최근 생성 목록</h2>
                    </div>

                    <div id="loadingState" class="text-center py-12">
                        <div
                            class="w-10 h-10 border-3 border-purple-600 border-t-transparent rounded-full animate-spin mx-auto mb-4">
                        </div>
                        <p class="text-zinc-500">노래 목록을 불러오는 중...</p>
                    </div>

                    <div id="emptyState" class="hidden text-center py-12">
                        <div class="w-16 h-16 rounded-full bg-zinc-800 flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-zinc-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium mb-2">아직 생성한 노래가 없습니다</h3>
                        <p class="text-zinc-500 mb-6">첫 번째 노래를 지금 바로 만들어보세요.</p>
                        <a href="/studio/"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-purple-600 text-white font-medium hover:bg-purple-700 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4v16m8-8H4" />
                            </svg>
                            노래 만들기
                        </a>
                    </div>

                    <div id="songsGrid" class="hidden grid grid-cols-2 lg:grid-cols-6 gap-2 sm:gap-3">
                        <!-- Songs will be rendered here by JavaScript -->
                    </div>
                </div>
            </div>

            <?php
            studio_render_right_panel([
                'songs' => $sidebarSongs,
                'userCredits' => $userCredits,
                'recentContainerId' => 'recentSongs'
            ]);
            ?>
        </div>
    </main>

    <?php studio_render_library_modals(); ?>
    <script>
        let songs = [];
        let currentSongId = null;
        let currentSong = null;
        let currentVideoTaskId = null;
        let videoPollingTimer = null;
        const VIDEO_POLL_INTERVAL = 5000;
        const DOWNLOAD_WINDOW_DAYS = 15;
        let videoPollingErrorCount = 0;
        const KAKAO_JS_KEY = <?= json_encode($kakaoJsKey, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        let kakaoShareReady = false;
        let playerLyricLineElements = [];
        let playerLyricTimeline = [];
        let playerLyricActiveIndex = -1;
        let playerLyricTimedMode = false;
        let playerLyricSyncBound = false;
        let playerLyricBindRetryTimer = null;
        const LYRIC_SYNC_PRE_ROLL = 0.08;
        let currentDownloadOptions = null;
        const PREMIUM_PAID_PLAN_KEYS = ['pro', 'studio', 'premium', 'paid', 'plus'];
        let currentPremiumBenefits = {
            plan_key: 'free',
            plan_name: 'Free',
            hq_download: false,
            stem_download: false,
            max_pending_tasks: 1
        };

        document.addEventListener('DOMContentLoaded', () => {
            initKakaoShare();
            updatePremiumPlanBadge();
            loadSongs();
            bindLibraryUiEvents();
            bindPlayerLyricSync();
        });

        function initKakaoShare() {
            if (kakaoShareReady && window.Kakao && window.Kakao.isInitialized()) {
                return true;
            }
            if (!window.Kakao || !KAKAO_JS_KEY) {
                kakaoShareReady = false;
                return false;
            }

            try {
                if (!window.Kakao.isInitialized()) {
                    window.Kakao.init(KAKAO_JS_KEY);
                }
                kakaoShareReady = window.Kakao.isInitialized();
                return kakaoShareReady;
            } catch (err) {
                console.error('Kakao SDK init failed:', err);
                kakaoShareReady = false;
                return false;
            }
        }

        function bindLibraryUiEvents() {
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeVideoCreateModal();
                    closeKakaoShareChoiceModal();
                }
            });
        }

        function bindPlayerLyricSync() {
            if (playerLyricSyncBound) return;
            const bindEvents = () => {
                const audioEl = window.globalPlayer?.audio || document.getElementById('globalAudio');
                if (!audioEl) return false;
                ['timeupdate', 'loadedmetadata', 'seeking', 'play', 'pause'].forEach((eventName) => {
                    audioEl.addEventListener(eventName, refreshPlayerLyricHighlight);
                });
                audioEl.addEventListener('ended', handlePlayerLyricEnded);
                playerLyricSyncBound = true;
                return true;
            };

            if (bindEvents()) return;

            let retries = 0;
            if (playerLyricBindRetryTimer) {
                clearInterval(playerLyricBindRetryTimer);
                playerLyricBindRetryTimer = null;
            }
            playerLyricBindRetryTimer = setInterval(() => {
                retries += 1;
                if (bindEvents() || retries >= 30) {
                    clearInterval(playerLyricBindRetryTimer);
                    playerLyricBindRetryTimer = null;
                }
            }, 250);
        }

        function handlePlayerLyricEnded() {
            if (!playerLyricTimedMode || !playerLyricLineElements.length) return;
            setActivePlayerLyricLine(playerLyricLineElements.length - 1, false);
        }

        function isCurrentSongMatchedInGlobalPlayer() {
            const gpSong = window.globalPlayer?.currentSong;
            if (!currentSong || !gpSong) return false;

            const currentSongIdValue = String(currentSong.id ?? '').trim();
            const gpSongIdValue = String(gpSong.id ?? '').trim();
            if (currentSongIdValue !== '' && gpSongIdValue !== '') {
                return currentSongIdValue === gpSongIdValue;
            }

            const currentAudio = String(currentSong.audio_url ?? '').trim();
            const gpAudio = String(gpSong.audio_url ?? '').trim();
            return currentAudio !== '' && currentAudio === gpAudio;
        }

        function parseLrcTimeTagToSeconds(tagText) {
            const normalized = String(tagText ?? '').trim();
            const match = normalized.match(/^(\d{1,2}:)?(\d{1,2}):(\d{1,2})(?:[.,](\d{1,3}))?$/);
            if (!match) return null;

            const hours = match[1] ? Number(match[1].slice(0, -1)) : 0;
            const minutes = Number(match[2]);
            const seconds = Number(match[3]);
            if (!Number.isFinite(hours) || !Number.isFinite(minutes) || !Number.isFinite(seconds)) {
                return null;
            }

            let fraction = 0;
            if (match[4]) {
                const fracRaw = match[4];
                const fracNumber = Number(fracRaw);
                if (Number.isFinite(fracNumber)) {
                    fraction = fracNumber / (10 ** fracRaw.length);
                }
            }

            return (hours * 3600) + (minutes * 60) + seconds + fraction;
        }

        function parseLrcLyrics(rawText) {
            const source = String(rawText ?? '').replace(/\r\n/g, '\n');
            const rows = source.split('\n');
            const tagRegex = /\[([^\]]+)\]/g;
            const entries = [];
            let offsetSeconds = 0;
            let hasTimeTag = false;

            rows.forEach((line, rowIndex) => {
                if (!line || line.indexOf('[') === -1 || line.indexOf(']') === -1) return;

                const tags = [];
                let match;
                while ((match = tagRegex.exec(line)) !== null) {
                    tags.push(String(match[1] ?? '').trim());
                }
                if (!tags.length) return;

                const lyricText = line.replace(tagRegex, '').trim();
                tags.forEach((tag) => {
                    const offsetMatch = tag.match(/^offset\s*:\s*([+-]?\d+)\s*$/i);
                    if (offsetMatch) {
                        const offsetMs = Number(offsetMatch[1]);
                        if (Number.isFinite(offsetMs)) {
                            offsetSeconds = offsetMs / 1000;
                        }
                        return;
                    }

                    if (/^(ti|ar|al|by|re|ve|length)\s*:/i.test(tag)) {
                        return;
                    }

                    const seconds = parseLrcTimeTagToSeconds(tag);
                    if (seconds === null) return;

                    hasTimeTag = true;
                    if (lyricText === '') return;
                    entries.push({
                        time: seconds,
                        text: lyricText,
                        order: rowIndex
                    });
                });
            });

            if (!hasTimeTag || !entries.length) {
                return { isLrc: false, lines: [] };
            }

            const lines = entries
                .map((entry) => ({
                    time: Math.max(0, entry.time + offsetSeconds),
                    text: entry.text,
                    order: entry.order
                }))
                .sort((a, b) => {
                    if (a.time === b.time) return a.order - b.order;
                    return a.time - b.time;
                });

            return { isLrc: true, lines };
        }

        function parseLooseTimestampLyrics(rawText) {
            const source = String(rawText ?? '').replace(/\r\n/g, '\n');
            const rows = source.split('\n');
            const entries = [];

            rows.forEach((line, rowIndex) => {
                const trimmed = String(line ?? '').trim();
                if (trimmed === '') return;

                const match = trimmed.match(/^\[?(\d{1,2}:\d{1,2}(?::\d{1,2})?(?:[.,]\d{1,3})?)\]?\s*(?:[-–—|]\s*)?(.*)$/);
                if (!match) return;

                const seconds = parseLrcTimeTagToSeconds(match[1]);
                const lyricText = String(match[2] ?? '').trim();
                if (!Number.isFinite(seconds) || lyricText === '') return;

                entries.push({
                    time: Math.max(0, Number(seconds)),
                    text: lyricText,
                    order: rowIndex
                });
            });

            if (!entries.length) {
                return { isTimed: false, lines: [] };
            }

            const lines = entries.sort((a, b) => {
                if (a.time === b.time) return a.order - b.order;
                return a.time - b.time;
            });
            return { isTimed: true, lines };
        }

        function getLyricIndexByTimeline(currentTime) {
            if (!playerLyricTimeline.length) return -1;
            const targetTime = Math.max(0, Number(currentTime) + LYRIC_SYNC_PRE_ROLL);
            if (!Number.isFinite(targetTime)) return -1;
            if (targetTime < playerLyricTimeline[0]) return -1;

            let left = 0;
            let right = playerLyricTimeline.length - 1;
            let answer = 0;
            while (left <= right) {
                const mid = (left + right) >> 1;
                if (playerLyricTimeline[mid] <= targetTime) {
                    answer = mid;
                    left = mid + 1;
                } else {
                    right = mid - 1;
                }
            }
            return answer;
        }

        function getLyricIndexFromPlayback() {
            if (!playerLyricLineElements.length) return -1;
            if (!playerLyricTimedMode) return -1;

            const audioEl = window.globalPlayer?.audio || document.getElementById('globalAudio');
            if (!audioEl) return 0;

            const currentTime = Number(audioEl.currentTime ?? 0);
            if (playerLyricTimeline.length === playerLyricLineElements.length && playerLyricTimeline.length > 0) {
                return getLyricIndexByTimeline(currentTime);
            }
            return -1;
        }

        function setActivePlayerLyricLine(nextIndex, autoScroll = true) {
            if (!playerLyricLineElements.length) return;

            if (!Number.isInteger(nextIndex) || nextIndex < 0) {
                if (playerLyricActiveIndex >= 0 && playerLyricLineElements[playerLyricActiveIndex]) {
                    playerLyricLineElements[playerLyricActiveIndex].classList.remove('player-lyric-line-active');
                }
                playerLyricActiveIndex = -1;
                return;
            }

            const boundedIndex = Math.max(0, Math.min(nextIndex, playerLyricLineElements.length - 1));
            if (playerLyricActiveIndex === boundedIndex) {
                return;
            }

            if (playerLyricActiveIndex >= 0 && playerLyricLineElements[playerLyricActiveIndex]) {
                playerLyricLineElements[playerLyricActiveIndex].classList.remove('player-lyric-line-active');
            }

            const nextLineEl = playerLyricLineElements[boundedIndex];
            if (nextLineEl) {
                nextLineEl.classList.add('player-lyric-line-active');
                if (autoScroll) {
                    const lyricsEl = document.getElementById('playerLyrics');
                    if (lyricsEl) {
                        const targetTop = Math.max(0, nextLineEl.offsetTop - (lyricsEl.clientHeight * 0.36));
                        lyricsEl.scrollTo({ top: targetTop, behavior: 'smooth' });
                    }
                }
            }

            playerLyricActiveIndex = boundedIndex;
        }

        function refreshPlayerLyricHighlight() {
            if (!playerLyricLineElements.length) return;
            if (!isCurrentSongMatchedInGlobalPlayer()) return;

            const lyricIndex = getLyricIndexFromPlayback();
            if (lyricIndex < 0) {
                setActivePlayerLyricLine(-1, false);
                return;
            }
            setActivePlayerLyricLine(lyricIndex, true);
        }

        function renderPlayerLyrics(rawLyrics) {
            const lyricsEl = document.getElementById('playerLyrics');
            if (!lyricsEl) return;

            const rawText = String(rawLyrics ?? '').replace(/\r\n/g, '\n');
            const parsedLrc = parseLrcLyrics(rawText);
            const parsedLoose = parsedLrc.isLrc ? { isTimed: false, lines: [] } : parseLooseTimestampLyrics(rawText);
            const sourceLines = rawText.split('\n');

            lyricsEl.innerHTML = '';
            playerLyricLineElements = [];
            playerLyricTimeline = [];
            playerLyricActiveIndex = -1;
            playerLyricTimedMode = false;

            if (parsedLrc.isLrc && parsedLrc.lines.length) {
                playerLyricTimedMode = true;
                const stackEl = document.createElement('div');
                stackEl.className = 'player-lyrics-stack';

                parsedLrc.lines.forEach((lineInfo) => {
                    const lineEl = document.createElement('p');
                    lineEl.className = 'player-lyric-line';
                    lineEl.textContent = String(lineInfo.text ?? '');
                    stackEl.appendChild(lineEl);
                    playerLyricLineElements.push(lineEl);
                    playerLyricTimeline.push(Number(lineInfo.time ?? 0));
                });

                lyricsEl.appendChild(stackEl);
                setActivePlayerLyricLine(-1, false);
                refreshPlayerLyricHighlight();
                return;
            }

            if (parsedLoose.isTimed && parsedLoose.lines.length) {
                playerLyricTimedMode = true;
                const stackEl = document.createElement('div');
                stackEl.className = 'player-lyrics-stack';

                parsedLoose.lines.forEach((lineInfo) => {
                    const lineEl = document.createElement('p');
                    lineEl.className = 'player-lyric-line';
                    lineEl.textContent = String(lineInfo.text ?? '');
                    stackEl.appendChild(lineEl);
                    playerLyricLineElements.push(lineEl);
                    playerLyricTimeline.push(Number(lineInfo.time ?? 0));
                });

                lyricsEl.appendChild(stackEl);
                setActivePlayerLyricLine(-1, false);
                refreshPlayerLyricHighlight();
                return;
            }

            const hasAnyLyric = sourceLines.some((line) => String(line).trim() !== '');
            if (!hasAnyLyric) {
                const emptyEl = document.createElement('p');
                emptyEl.className = 'player-lyrics-empty';
                emptyEl.textContent = '가사 정보가 없습니다.';
                lyricsEl.appendChild(emptyEl);
                return;
            }

            const stackEl = document.createElement('div');
            stackEl.className = 'player-lyrics-stack';

            sourceLines.forEach((line) => {
                const trimmed = String(line ?? '').trim();
                if (trimmed === '') {
                    const gapEl = document.createElement('div');
                    gapEl.className = 'player-lyric-gap';
                    stackEl.appendChild(gapEl);
                    return;
                }

                const lineEl = document.createElement('p');
                lineEl.className = 'player-lyric-line';
                lineEl.textContent = trimmed;
                stackEl.appendChild(lineEl);
                playerLyricLineElements.push(lineEl);
            });

            lyricsEl.appendChild(stackEl);

            if (playerLyricLineElements.length) {
                setActivePlayerLyricLine(-1, false);
            }
        }

        async function loadSongs() {
            try {
                const res = await fetch('/api/songs.php?action=list', { credentials: 'same-origin' });
                const data = await res.json();

                const loadingState = document.getElementById('loadingState');
                if (loadingState) loadingState.classList.add('hidden');

                if (!data.success) {
                    throw new Error(data.error || '목록을 불러오지 못했습니다.');
                }

                songs = Array.isArray(data.songs) ? data.songs : [];
                mergePremiumBenefits(data.premium || {});
                updatePremiumPlanBadge();

                const totalSongs = document.getElementById('statTotalSongs');
                const thisMonth = document.getElementById('statThisMonth');
                const downloads = document.getElementById('statDownloads');
                const sidebarCredits = document.getElementById('sidebarCredits');

                if (totalSongs) totalSongs.textContent = String(data.totalSongs ?? songs.length);
                if (thisMonth) thisMonth.textContent = String(data.thisMonthCount ?? 0);
                if (downloads) downloads.textContent = String(data.totalDownloads ?? 0);
                if (sidebarCredits) sidebarCredits.textContent = String(data.credits ?? 0);

                const emptyState = document.getElementById('emptyState');
                const songsGrid = document.getElementById('songsGrid');
                if (!songs.length) {
                    if (emptyState) emptyState.classList.remove('hidden');
                    if (songsGrid) songsGrid.classList.add('hidden');
                    stopVideoStatusPolling();
                    return;
                }

                if (emptyState) emptyState.classList.add('hidden');
                if (songsGrid) songsGrid.classList.remove('hidden');

                renderSongs();
                openSongFromQueryIfNeeded();
                startPendingVideoPolling();
            } catch (err) {
                const loadingState = document.getElementById('loadingState');
                if (loadingState) {
                    loadingState.innerHTML = `<p class="text-red-400">Error: ${escapeHtml(err.message || 'failed')}</p>`;
                    loadingState.classList.remove('hidden');
                }
            }
        }

        function renderSongs() {
            const grid = document.getElementById('songsGrid');
            if (!grid) return;

            grid.innerHTML = songs.map((song) => {
                const isPublic = Number(song.is_public) === 1;
                const hasVideo = !!(song.video_url && String(song.video_url).trim() !== '');
                const isVideoPending = String(song.video_status || '').toLowerCase() === 'pending' && !!song.video_task_id;

                return `
                    <div class="song-card glass rounded-2xl overflow-hidden cursor-pointer" onclick="openPlayer(${Number(song.id)})">
                        <div class="relative w-full aspect-square bg-gradient-to-br from-purple-600 to-pink-600 flex items-center justify-center overflow-hidden">
                            ${song.image_url
                        ? `<img src="${escapeHtml(song.image_url)}" alt="" class="w-full h-full object-cover">`
                        : '<svg class="w-10 h-10 text-white/80" fill="currentColor" viewBox="0 0 24 24"><path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z"/></svg>'
                    }
                            <div class="absolute top-2 left-2 flex flex-col gap-1">
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-black/55 text-zinc-100 font-semibold border border-white/15 backdrop-blur-sm">
                                    제작일 ${formatDate(song.created_at)}
                                </span>
                                ${isVideoPending ? '<span class="text-[10px] px-2 py-0.5 rounded-full bg-cyan-500/85 text-white font-semibold">생성중</span>' : ''}
                            </div>
                            ${hasVideo ? '<span class="absolute top-2 right-2 text-[10px] px-2 py-0.5 rounded-full bg-emerald-500/90 text-white font-semibold">VIDEO</span>' : ''}
                        </div>
                        <div class="p-3 sm:p-4">
                            <h3 class="font-semibold text-sm sm:text-base truncate mb-1">${escapeHtml(song.title || '제목 없음')}</h3>
                            <p class="text-[11px] sm:text-xs text-zinc-500 truncate">${escapeHtml(song.style || '')}</p>
                            <div class="mt-3 flex items-center justify-end gap-2">
                                <button onclick="event.stopPropagation(); toggleVisibility(${Number(song.id)}, ${isPublic ? 0 : 1})"
                                    class="inline-flex items-center gap-1.5 text-[11px] px-2.5 py-1 rounded-full border transition whitespace-nowrap ${isPublic ? 'bg-emerald-500/15 text-emerald-200 border-emerald-300/35 hover:bg-emerald-500/25' : 'bg-zinc-800/80 text-zinc-200 border-zinc-500/50 hover:bg-zinc-700/80'}">
                                    ${isPublic
                        ? '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12l5 5L20 7"/></svg><span>공개중</span><span class="text-[10px] opacity-80">비공개로</span>'
                        : '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2h-1V9a5 5 0 00-10 0v2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg><span>비공개중</span><span class="text-[10px] opacity-80">공개로</span>'
                    }
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function resolveSong(songId) {
            return songs.find((item) => String(item.id) === String(songId)) || null;
        }

        function buildPlayerPayload(song) {
            const downloadUrl = song.id
                ? `/api/songs.php?action=download&id=${encodeURIComponent(song.id)}`
                : (song.audio_url || '#');

            return {
                id: song.id,
                title: song.title,
                audio_url: song.audio_url,
                download_url: downloadUrl,
                artist: 'OMU Studio',
                image_url: song.image_url,
                lyrics: song.lyrics,
                video_url: song.video_url || '',
                video_image_url: song.video_image_url || song.image_url || ''
            };
        }

        function parseDateValue(dateValue) {
            if (!dateValue) return null;
            const normalized = String(dateValue).trim().replace(' ', 'T');
            const parsed = new Date(normalized);
            return Number.isNaN(parsed.getTime()) ? null : parsed;
        }

        function getRemainingDownloadDays(startAt) {
            const parsed = parseDateValue(startAt);
            if (!parsed) return null;

            const startDay = new Date(parsed.getFullYear(), parsed.getMonth(), parsed.getDate());
            const now = new Date();
            const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            const elapsed = Math.max(0, Math.floor((today.getTime() - startDay.getTime()) / 86400000));
            return DOWNLOAD_WINDOW_DAYS - elapsed;
        }

        function setDownloadButtonState(button, enabled, href) {
            if (!button) return;
            if (enabled) {
                button.href = href || '#';
                button.classList.remove('opacity-40', 'pointer-events-none', 'cursor-not-allowed');
                button.removeAttribute('aria-disabled');
                button.setAttribute('download', '');
                return;
            }

            button.href = '#';
            button.classList.add('opacity-40', 'pointer-events-none', 'cursor-not-allowed');
            button.setAttribute('aria-disabled', 'true');
            button.removeAttribute('download');
        }

        function normalizePlanKey(planKey) {
            return String(planKey || 'free').trim().toLowerCase();
        }

        function isPaidPlan(planKey) {
            return PREMIUM_PAID_PLAN_KEYS.includes(normalizePlanKey(planKey));
        }

        function mergePremiumBenefits(payload = {}) {
            const nextPlanKey = normalizePlanKey(payload.plan_key ?? currentPremiumBenefits.plan_key ?? 'free');
            currentPremiumBenefits = {
                ...currentPremiumBenefits,
                ...payload,
                plan_key: nextPlanKey,
                plan_name: String(payload.plan_name ?? currentPremiumBenefits.plan_name ?? '').trim() || 'Free',
                hq_download: !!(payload.hq_download ?? currentPremiumBenefits.hq_download),
                stem_download: !!(payload.stem_download ?? currentPremiumBenefits.stem_download),
                max_pending_tasks: Number(payload.max_pending_tasks ?? currentPremiumBenefits.max_pending_tasks ?? 1) || 1
            };
        }

        function getPlanBadgeLabel() {
            const planName = String(currentPremiumBenefits.plan_name || '').trim();
            if (planName !== '') {
                return planName.toUpperCase();
            }
            return normalizePlanKey(currentPremiumBenefits.plan_key).toUpperCase() || 'FREE';
        }

        function updatePremiumPlanBadge() {
            const badge = document.getElementById('playerPremiumPlanBadge');
            if (!badge) return;

            const paid = isPaidPlan(currentPremiumBenefits.plan_key);
            badge.textContent = getPlanBadgeLabel();
            badge.className = paid
                ? 'px-2 py-0.5 rounded-full border border-emerald-300/40 text-[10px] text-emerald-100 bg-emerald-500/10'
                : 'px-2 py-0.5 rounded-full border border-zinc-600 text-[10px] text-zinc-300';
        }

        function setPremiumDownloadStatus(message, tone = 'normal') {
            const statusEl = document.getElementById('playerPremiumDownloadStatus');
            if (!statusEl) return;

            statusEl.textContent = String(message || '');
            const toneClassMap = {
                normal: 'text-zinc-400',
                success: 'text-emerald-300',
                warn: 'text-amber-300',
                error: 'text-red-300'
            };
            statusEl.className = `text-[11px] ${toneClassMap[tone] || toneClassMap.normal}`;
        }

        function resetPremiumDownloadPanel(showLoading = true) {
            const qualityList = document.getElementById('playerPremiumQualityList');
            const stemSection = document.getElementById('playerStemSection');
            if (qualityList) qualityList.innerHTML = '';
            if (stemSection) stemSection.innerHTML = '';
            currentDownloadOptions = null;
            updatePremiumPlanBadge();
            setPremiumDownloadStatus(showLoading ? '다운로드 옵션을 불러오는 중...' : '다운로드 옵션이 준비되지 않았습니다.');
        }

        function renderPremiumQualityOptions(optionsData) {
            const qualityList = document.getElementById('playerPremiumQualityList');
            if (!qualityList) return;

            const qualities = Array.isArray(optionsData?.qualities) ? optionsData.qualities : [];
            const withinWindow = !!(optionsData?.download_window?.within_window ?? true);

            if (!qualities.length) {
                qualityList.innerHTML = '<p class="col-span-2 text-[11px] text-zinc-500">표시할 품질 옵션이 없습니다.</p>';
                return;
            }

            qualityList.innerHTML = qualities.map((item) => {
                const quality = String(item?.quality || '').toUpperCase() || 'UNKNOWN';
                const enabled = !!item?.enabled;
                const requiresPaid = !!item?.requires_paid;
                const url = String(item?.download_url || '#');
                const reason = String(item?.disabled_reason || '').trim() || (!withinWindow
                    ? '기간 만료'
                    : (requiresPaid ? 'Premium 필요' : '사용 불가'));

                if (enabled && url !== '#') {
                    return `
                        <a href="${escapeHtml(url)}"
                           class="flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-lg border border-emerald-300/35 bg-emerald-500/10 text-emerald-100 text-[11px] font-semibold hover:bg-emerald-500/20 transition">
                            ${escapeHtml(quality)}
                        </a>
                    `;
                }

                return `
                    <button type="button" disabled
                        class="flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-lg border border-zinc-700 bg-zinc-800/70 text-zinc-400 text-[11px] font-semibold cursor-not-allowed">
                        ${escapeHtml(quality)}
                        <span class="text-[10px] text-zinc-500">${escapeHtml(reason)}</span>
                    </button>
                `;
            }).join('');
        }

        function renderPremiumStemSection(songId, optionsData, stemData) {
            const stemSection = document.getElementById('playerStemSection');
            if (!stemSection) return;

            const stemsMeta = optionsData?.stems || {};
            const allowed = !!stemsMeta.allowed;
            const statusRaw = String(stemsMeta.status || stemData?.status || '').trim();
            const status = statusRaw.toLowerCase();

            if (!allowed) {
                stemSection.innerHTML = `
                    <div class="rounded-lg border border-amber-300/35 bg-amber-500/10 px-3 py-2">
                        <p class="text-[11px] text-amber-100 font-semibold">스템 다운로드는 Premium 전용입니다.</p>
                    </div>
                `;
                return;
            }

            const stems = Array.isArray(stemData?.stems) ? stemData.stems : [];
            if (stems.length > 0) {
                stemSection.innerHTML = `
                    <div class="space-y-2">
                        <p class="text-[11px] text-zinc-300 font-semibold">스템 파일 다운로드</p>
                        <div class="grid grid-cols-2 gap-2">
                            ${stems.map((stem) => {
                                const stemType = String(stem?.type || '').trim() || 'stem';
                                const stemUrl = String(stem?.download_url || '#');
                                return `
                                    <a href="${escapeHtml(stemUrl)}"
                                       class="flex items-center justify-center px-2.5 py-2 rounded-lg border border-sky-300/35 bg-sky-500/10 text-sky-100 text-[11px] font-semibold hover:bg-sky-500/20 transition">
                                        ${escapeHtml(stemType)}
                                    </a>
                                `;
                            }).join('')}
                        </div>
                    </div>
                `;
                return;
            }

            if (status === 'requested' || status === 'processing' || status === 'pending') {
                stemSection.innerHTML = `
                    <div class="rounded-lg border border-cyan-300/35 bg-cyan-500/10 px-3 py-2">
                        <p class="text-[11px] text-cyan-100 font-semibold">스템 분리 요청이 접수되었습니다.</p>
                        <p class="text-[10px] text-cyan-200/80 mt-1">준비 완료 후 여기서 다운로드할 수 있습니다.</p>
                    </div>
                `;
                return;
            }

            stemSection.innerHTML = `
                <div class="rounded-lg border border-zinc-700 bg-zinc-900/70 px-3 py-2 space-y-2">
                    <p class="text-[11px] text-zinc-300">스템 파일이 아직 없습니다.</p>
                    <button type="button" onclick="requestCurrentSongStems()"
                        class="w-full px-2.5 py-2 rounded-lg border border-fuchsia-300/35 bg-fuchsia-500/10 text-fuchsia-100 text-[11px] font-semibold hover:bg-fuchsia-500/20 transition">
                        스템 분리 요청
                    </button>
                </div>
            `;
        }

        async function fetchStemDetails(songId) {
            const res = await fetch(`/api/songs.php?action=stems&id=${encodeURIComponent(String(songId))}`, {
                credentials: 'same-origin'
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                return {
                    success: false,
                    status: '',
                    stems: [],
                    error: data.error || `HTTP ${res.status}`
                };
            }
            return data;
        }

        async function loadSongDownloadOptions(songId, options = {}) {
            const showLoading = options.showLoading !== false;
            const normalizedSongId = Number(songId);
            if (!Number.isFinite(normalizedSongId) || normalizedSongId <= 0) {
                resetPremiumDownloadPanel(false);
                return;
            }

            if (showLoading) {
                resetPremiumDownloadPanel(true);
            }

            try {
                const res = await fetch(`/api/songs.php?action=download_options&id=${encodeURIComponent(String(normalizedSongId))}`, {
                    credentials: 'same-origin'
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    throw new Error(data.error || `다운로드 옵션 조회 실패 (HTTP ${res.status})`);
                }

                currentDownloadOptions = data;
                mergePremiumBenefits(data.premium || {});
                updatePremiumPlanBadge();

                const remainingDaysRaw = data?.download_window?.remaining_days;
                const remainingDays = Number.isFinite(Number(remainingDaysRaw)) ? Number(remainingDaysRaw) : null;
                const withinWindow = !!(data?.download_window?.within_window ?? true);
                const planKey = String(data?.premium?.plan_key || 'free').toUpperCase();
                const needsUpgrade = !isPaidPlan(currentPremiumBenefits.plan_key)
                    && !currentPremiumBenefits.hq_download
                    && !currentPremiumBenefits.stem_download;
                const windowText = withinWindow
                    ? `다운로드 가능${remainingDays !== null ? ` (${remainingDays}일 남음)` : ''}`
                    : '다운로드 기간 만료';
                const upgradeText = needsUpgrade ? ' · HQ/스템은 업그레이드 후 사용 가능' : '';
                setPremiumDownloadStatus(`${windowText} · PLAN ${planKey}${upgradeText}`, withinWindow ? 'normal' : 'warn');

                renderPremiumQualityOptions(data);
                let stemData = { success: false, status: '', stems: [] };
                if (data?.stems?.allowed) {
                    stemData = await fetchStemDetails(normalizedSongId);
                }
                renderPremiumStemSection(normalizedSongId, data, stemData);
            } catch (err) {
                const qualityList = document.getElementById('playerPremiumQualityList');
                const stemSection = document.getElementById('playerStemSection');
                if (qualityList) qualityList.innerHTML = '';
                if (stemSection) stemSection.innerHTML = '';
                setPremiumDownloadStatus(err?.message || '다운로드 옵션 조회에 실패했습니다.', 'error');
            }
        }

        async function reloadCurrentSongDownloadOptions() {
            if (!currentSongId) return;
            await loadSongDownloadOptions(currentSongId, { showLoading: true });
        }

        async function requestCurrentSongStems() {
            if (!currentSongId) return;

            if (!currentDownloadOptions) {
                await loadSongDownloadOptions(currentSongId, { showLoading: true });
            }

            const stemAllowedByOptions = !!(currentDownloadOptions?.stems?.allowed);
            if (!stemAllowedByOptions) {
                const paid = isPaidPlan(currentPremiumBenefits.plan_key);
                if (!paid) {
                    setPremiumDownloadStatus('스템 다운로드는 Premium 플랜에서 사용할 수 있습니다.', 'warn');
                    return;
                }
                setPremiumDownloadStatus('스템 요청 권한이 없거나 곡 소유자만 요청할 수 있습니다.', 'warn');
                return;
            }

            try {
                setPremiumDownloadStatus('스템 분리 요청을 전송하는 중...', 'normal');
                const res = await fetch(`/api/songs.php?action=request_stems&id=${encodeURIComponent(String(currentSongId))}`, {
                    credentials: 'same-origin'
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    throw new Error(data.error || '스템 분리 요청에 실패했습니다.');
                }

                setPremiumDownloadStatus('스템 분리 요청이 접수되었습니다.', 'success');
                await loadSongDownloadOptions(currentSongId, { showLoading: false });
            } catch (err) {
                setPremiumDownloadStatus(err?.message || '스템 분리 요청에 실패했습니다.', 'error');
            }
        }

        function updateModalDownloadButtons(song) {
            const mp3Btn = document.getElementById('playerDownloadMp3Btn');
            const mp4Btn = document.getElementById('playerDownloadMp4Btn');
            const mp3Label = document.getElementById('playerDownloadMp3Label');
            const mp4Label = document.getElementById('playerDownloadMp4Label');
            if (!song) return;

            const mp3Url = song.id
                ? `/api/songs.php?action=download&id=${encodeURIComponent(song.id)}`
                : (song.audio_url || '#');
            const mp3RemainingDays = getRemainingDownloadDays(song.created_at);
            const isMp3Expired = mp3RemainingDays !== null && mp3RemainingDays <= 0;
            if (mp3Label) {
                mp3Label.textContent = isMp3Expired
                    ? 'MP3 기간 만료'
                    : `MP3 다운로드${mp3RemainingDays !== null ? ` (${mp3RemainingDays}일 남음)` : ''}`;
            }
            setDownloadButtonState(mp3Btn, !isMp3Expired, mp3Url);

            const videoUrl = getCurrentVideoUrl(song);
            const hasVideo = videoUrl !== '';
            const mp4Url = hasVideo && song.id
                ? `/api/music_video.php?action=download&song_id=${encodeURIComponent(song.id)}`
                : '#';
            const mp4StartAt = song.video_completed_at || song.video_updated_at || song.created_at || '';
            const mp4RemainingDays = getRemainingDownloadDays(mp4StartAt);
            const isMp4Expired = mp4RemainingDays !== null && mp4RemainingDays <= 0;
            const canDownloadMp4 = hasVideo && !isMp4Expired;

            if (mp4Label) {
                if (!hasVideo) {
                    mp4Label.textContent = 'MP4 다운로드';
                } else if (isMp4Expired) {
                    mp4Label.textContent = 'MP4 기간 만료';
                } else {
                    mp4Label.textContent = `MP4 다운로드${mp4RemainingDays !== null ? ` (${mp4RemainingDays}일 남음)` : ''}`;
                }
            }
            setDownloadButtonState(mp4Btn, canDownloadMp4, mp4Url);
        }

        function openPlayer(songId, options = {}) {
            const song = resolveSong(songId);
            if (!song) return;

            currentSongId = song.id;
            currentSong = song;

            const autoPlay = options.autoPlay !== false;
            const payload = buildPlayerPayload(song);

            const titleEl = document.getElementById('playerSongTitle');
            const styleEl = document.getElementById('playerSongStyle');
            const metaEl = document.getElementById('playerSongMeta');
            const lyricsEl = document.getElementById('playerLyrics');

            if (titleEl) titleEl.textContent = song.title || '제목 없음';
            if (styleEl) styleEl.textContent = song.style || '';
            if (metaEl) metaEl.textContent = `제작일 ${formatDate(song.created_at)}`;
            updateModalDownloadButtons(song);
            loadSongDownloadOptions(song.id, { showLoading: true });
            if (lyricsEl) {
                renderPlayerLyrics(song.lyrics);
            }

            const albumMedia = document.getElementById('playerAlbumMedia');
            if (albumMedia) {
                if (song.image_url) {
                    albumMedia.innerHTML = `<img src="${escapeHtml(song.image_url)}" alt="" class="w-full h-full object-cover rounded-2xl">`;
                } else {
                    albumMedia.innerHTML = `
                        <svg class="w-12 h-12 text-white/80" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z"/>
                        </svg>
                    `;
                }

                if (song.video_url) {
                    albumMedia.innerHTML += '<span class="absolute top-2 right-2 text-[10px] px-2 py-1 rounded bg-emerald-500/90 text-white font-semibold">VIDEO</span>';
                }
            }

            updateModalVisibilityButton(song);
            updateModalVideoVisibilityButton(song);
            setVideoStatusText(song);

            if (autoPlay && typeof globalPlayer !== 'undefined') {
                globalPlayer.play(payload);
            }

            const modal = document.getElementById('playerModal');
            if (modal) modal.classList.remove('hidden');

            if (song.video_status === 'pending' && song.video_task_id) {
                startVideoStatusPolling(String(song.video_task_id));
            }
        }

        function closePlayerModal() {
            const modal = document.getElementById('playerModal');
            if (modal) modal.classList.add('hidden');
            closeKakaoShareChoiceModal();
            resetPremiumDownloadPanel(false);
        }

        function openVideoCreateModal() {
            if (!currentSong) return;
            const modal = document.getElementById('videoCreateModal');
            const publicRadio = document.getElementById('videoVisibilityPublic');
            const privateRadio = document.getElementById('videoVisibilityPrivate');

            const defaultPublic = Number(currentSong.video_is_public ?? currentSong.is_public ?? 0) === 1;
            if (publicRadio) publicRadio.checked = defaultPublic;
            if (privateRadio) privateRadio.checked = !defaultPublic;

            if (modal) modal.classList.remove('hidden');
        }

        function closeVideoCreateModal() {
            const modal = document.getElementById('videoCreateModal');
            if (modal) modal.classList.add('hidden');
        }

        async function confirmCreateVideo() {
            if (!currentSong) return;
            const selected = document.querySelector('input[name="videoVisibility"]:checked');
            const videoPublic = selected ? Number(selected.value) : 0;
            await createVideoForCurrentSong(videoPublic);
        }

        async function createVideoForCurrentSong(videoPublic) {
            if (!currentSongId) return;

            const confirmBtn = document.getElementById('videoCreateConfirmBtn');
            const oldText = confirmBtn ? confirmBtn.textContent : '';
            if (confirmBtn) {
                confirmBtn.disabled = true;
                confirmBtn.textContent = '요청 중...';
            }

            try {
                const res = await fetch('/api/music_video.php?action=create', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        song_id: Number(currentSongId),
                        video_is_public: Number(videoPublic) === 1 ? 1 : 0
                    })
                });
                const data = await res.json();
                if (!data.success) {
                    throw new Error(data.error || '뮤직비디오 생성 요청에 실패했습니다.');
                }

                const song = resolveSong(currentSongId);
                if (song) {
                    song.video_task_id = data.taskId;
                    song.video_status = 'pending';
                    song.video_is_public = Number(data.video_is_public ?? videoPublic);
                    song.video_error = '';
                    song.video_completed_at = null;
                    currentSong = song;
                }

                closeVideoCreateModal();
                renderSongs();
                if (song) {
                    updateModalVideoVisibilityButton(song);
                    setVideoStatusText(song, '뮤직비디오 생성을 시작했습니다. 잠시만 기다려주세요.');
                }

                if (data.taskId) {
                    startVideoStatusPolling(String(data.taskId));
                }
            } catch (err) {
                alert(err.message || '뮤직비디오 생성 요청에 실패했습니다.');
            } finally {
                if (confirmBtn) {
                    confirmBtn.disabled = false;
                    confirmBtn.textContent = oldText || '생성 시작';
                }
            }
        }

        function startVideoStatusPolling(taskId) {
            if (!taskId) return;
            currentVideoTaskId = taskId;
            videoPollingErrorCount = 0;

            if (videoPollingTimer) {
                clearInterval(videoPollingTimer);
                videoPollingTimer = null;
            }

            checkVideoStatus(taskId);
            videoPollingTimer = setInterval(() => checkVideoStatus(taskId), VIDEO_POLL_INTERVAL);
        }

        function stopVideoStatusPolling() {
            if (videoPollingTimer) {
                clearInterval(videoPollingTimer);
                videoPollingTimer = null;
            }
            currentVideoTaskId = null;
        }

        function startPendingVideoPolling() {
            if (currentVideoTaskId) return;
            const pendingSong = songs.find((song) => String(song.video_status || '').toLowerCase() === 'pending' && !!song.video_task_id);
            if (pendingSong && pendingSong.video_task_id) {
                startVideoStatusPolling(String(pendingSong.video_task_id));
            }
        }

        async function checkVideoStatus(taskId) {
            if (!taskId) return;
            try {
                const res = await fetch(`/api/music_video.php?action=status&taskId=${encodeURIComponent(taskId)}`, {
                    credentials: 'same-origin'
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    const errorMsg = data.error || `뮤직비디오 상태 조회 실패 (HTTP ${res.status})`;
                    videoPollingErrorCount += 1;
                    if (videoPollingErrorCount >= 3 || /not found|permission|권한|찾을 수 없습니다/i.test(errorMsg)) {
                        stopVideoStatusPolling();
                        setVideoStatusText(currentSong, `상태 조회 중단: ${errorMsg}`);
                    }
                    return;
                }
                videoPollingErrorCount = 0;

                const song = songs.find((item) => String(item.video_task_id || '') === String(taskId));
                if (!song) {
                    if (data.status !== 'pending') stopVideoStatusPolling();
                    return;
                }

                song.video_status = data.status;
                song.video_is_public = Number(data.video_is_public ?? song.video_is_public ?? 0);
                if (data.video_completed_at) {
                    song.video_completed_at = data.video_completed_at;
                }

                if (data.status === 'complete') {
                    song.video_url = data.video_url || song.video_url || '';
                    song.video_image_url = data.video_image_url || song.video_image_url || '';
                    song.video_duration = data.video_duration ?? song.video_duration ?? null;
                    if (!song.video_completed_at) {
                        song.video_completed_at = new Date().toISOString().slice(0, 19).replace('T', ' ');
                    }
                    song.video_error = '';
                    stopVideoStatusPolling();
                } else if (data.status === 'failed') {
                    song.video_error = data.error || '뮤직비디오 생성 실패';
                    stopVideoStatusPolling();
                }

                renderSongs();

                if (currentSong && String(currentSong.id) === String(song.id)) {
                    currentSong = song;
                    updateModalVideoVisibilityButton(song);
                    updateModalDownloadButtons(song);
                    setVideoStatusText(song);
                }
            } catch (err) {
                videoPollingErrorCount += 1;
                if (videoPollingErrorCount >= 3) {
                    stopVideoStatusPolling();
                    setVideoStatusText(currentSong, '상태 조회에 반복 실패하여 중단했습니다. 새로고침 후 다시 시도해 주세요.');
                }
            }
        }

        function setVideoStatusText(song, message = '') {
            const statusEl = document.getElementById('playerVideoStatus');
            if (!statusEl) return;

            if (message) {
                statusEl.textContent = message;
                statusEl.className = 'text-xs text-cyan-300 text-center leading-relaxed min-h-[1.25rem]';
                return;
            }

            const status = String(song?.video_status || '').toLowerCase();
            if (status === 'pending') {
                statusEl.textContent = '뮤직비디오를 생성하고 있습니다...';
                statusEl.className = 'text-xs text-cyan-300 text-center leading-relaxed min-h-[1.25rem]';
                return;
            }
            if (status === 'complete' && song?.video_url) {
                statusEl.textContent = '뮤직비디오가 준비되었습니다.';
                statusEl.className = 'text-xs text-emerald-300 text-center leading-relaxed min-h-[1.25rem]';
                return;
            }
            if (status === 'failed') {
                statusEl.textContent = song?.video_error ? `생성 실패: ${song.video_error}` : '뮤직비디오 생성에 실패했습니다.';
                statusEl.className = 'text-xs text-red-300 text-center leading-relaxed min-h-[1.25rem]';
                return;
            }

            statusEl.textContent = '아래 버튼으로 뮤직비디오를 제작할 수 있습니다.';
            statusEl.className = 'text-xs text-zinc-400 text-center leading-relaxed min-h-[1.25rem]';
        }

        function getCurrentVideoUrl(song = currentSong) {
            return String(song?.video_url || '').trim();
        }

        function getCurrentVideoShareUrl(song = currentSong) {
            const videoUrl = getCurrentVideoUrl(song);
            if (videoUrl) return videoUrl;
            if (!song?.id) return '';
            return `${window.location.origin}/studio/library.php?songId=${encodeURIComponent(String(song.id))}`;
        }

        function getCurrentSongShareUrl(song = currentSong) {
            if (!song?.id) return '';
            const origin = window.location.origin;
            const songId = encodeURIComponent(song.id);
            return `${origin}/studio/explore.php?song=${songId}&autoplay=1&source=kakao`;
        }

        function closeKakaoShareChoiceModal() {
            const modal = document.getElementById('kakaoShareChoiceModal');
            if (modal) modal.classList.add('hidden');
        }

        function openKakaoShareChoiceModal() {
            const modal = document.getElementById('kakaoShareChoiceModal');
            const videoBtn = document.getElementById('kakaoShareVideoOptionBtn');
            const hasVideo = getCurrentVideoUrl(currentSong) !== '';
            if (videoBtn) videoBtn.classList.toggle('hidden', !hasVideo);
            if (modal) modal.classList.remove('hidden');
        }

        function buildAbsoluteImageUrl(rawUrl) {
            const fallback = `${window.location.origin}/images/omu-logo.png`;
            const candidate = String(rawUrl || '').trim();
            if (!candidate) return fallback;
            try {
                const normalized = new URL(candidate, window.location.origin).href;
                return /^https?:\/\//i.test(normalized) ? normalized : fallback;
            } catch (err) {
                return fallback;
            }
        }

        async function ensureSongPublicForExternalShare(song) {
            const normalizedId = Number(song?.id || 0);
            if (!Number.isFinite(normalizedId) || normalizedId <= 0) {
                throw new Error('공유할 곡 정보를 확인할 수 없습니다.');
            }

            if (Number(song?.is_public || 0) === 1) {
                return true;
            }

            const res = await fetch(`/api/songs.php?action=visibility&id=${encodeURIComponent(String(normalizedId))}&is_public=1`, {
                credentials: 'same-origin'
            });
            const data = await res.json();
            if (!data.success) {
                throw new Error(data.error || '공개 설정 변경에 실패했습니다.');
            }

            const linkedSong = resolveSong(normalizedId);
            if (linkedSong) {
                linkedSong.is_public = 1;
            }
            if (currentSong && Number(currentSong.id || 0) === normalizedId) {
                currentSong.is_public = 1;
                updateModalVisibilityButton(currentSong);
            }
            renderSongs();
            return true;
        }

        function buildKakaoSharePayload(kind, link) {
            const baseTitle = (currentSong?.title || 'OMU').trim();
            const isVideo = kind === 'video';
            const imageUrl = buildAbsoluteImageUrl(
                isVideo
                    ? (currentSong?.video_image_url || currentSong?.image_url || '')
                    : (currentSong?.image_url || currentSong?.video_image_url || '')
            );
            const description = isVideo
                ? `${baseTitle}\n뮤직비디오를 카카오톡으로 공유합니다.`
                : `${baseTitle}\nMP3(노래)를 카카오톡으로 공유합니다.`;

            const buttonTitle = isVideo ? '뮤직비디오 보기' : '노래 열기';
            if (kind === 'video') {
                return {
                    title: baseTitle,
                    description,
                    imageUrl,
                    buttonTitle,
                    link,
                };
            }
            return {
                title: baseTitle,
                description,
                imageUrl,
                buttonTitle,
                link,
            };
        }

        function sendKakaoSharePayload(payload) {
            if (!payload?.link) return false;
            if (!initKakaoShare() || !window.Kakao?.Share?.sendDefault) return false;
            try {
                window.Kakao.Share.sendDefault({
                    objectType: 'feed',
                    content: {
                        title: String(payload.title || 'OMU').trim() || 'OMU',
                        description: String(payload.description || '').trim(),
                        imageUrl: payload.imageUrl || `${window.location.origin}/images/omu-logo.png`,
                        link: {
                            mobileWebUrl: payload.link,
                            webUrl: payload.link
                        }
                    },
                    buttons: [{
                        title: payload.buttonTitle || '열기',
                        link: {
                            mobileWebUrl: payload.link,
                            webUrl: payload.link
                        }
                    }]
                });
                return true;
            } catch (err) {
                console.error('Kakao share failed:', err);
                return false;
            }
        }

        function openKakaoShareScheme(payload) {
            if (!payload?.link) return false;
            try {
                const shareText = [String(payload.description || payload.title || '').trim(), String(payload.link || '').trim()]
                    .filter(Boolean)
                    .join('\n');
                const kakaoSchemeUrl = 'kakaotalk://share?text=' + encodeURIComponent(shareText);
                return !!window.open(kakaoSchemeUrl, '_blank');
            } catch (err) {
                return false;
            }
        }

        async function shareCurrentVideoToKakao() {
            const videoLink = getCurrentVideoShareUrl(currentSong);
            if (!videoLink) {
                alert('공유할 뮤직비디오 링크가 없습니다.');
                return;
            }

            const payload = buildKakaoSharePayload('video', videoLink);
            if (sendKakaoSharePayload(payload)) {
                return;
            }

            if (openKakaoShareScheme(payload)) {
                alert('카카오톡 앱으로 공유를 시도했습니다. 전송할 채팅방을 선택해 주세요.');
                return;
            }

            alert('카카오톡 공유를 열지 못했습니다. 잠시 후 다시 시도해 주세요.');
        }

        async function shareCurrentSongToKakao() {
            if (!currentSong) return;
            try {
                await ensureSongPublicForExternalShare(currentSong);
            } catch (err) {
                alert(err.message || '공개 설정 변경에 실패했습니다.');
                return;
            }
            const songLink = getCurrentSongShareUrl(currentSong);
            if (!songLink) {
                alert('공유할 노래 링크가 없습니다.');
                return;
            }

            const payload = buildKakaoSharePayload('song', songLink);
            if (sendKakaoSharePayload(payload)) {
                return;
            }

            if (openKakaoShareScheme(payload)) {
                alert('카카오톡 앱으로 공유를 시도했습니다. 전송할 채팅방을 선택해 주세요.');
                return;
            }

            alert('카카오톡 공유를 열지 못했습니다. 잠시 후 다시 시도해 주세요.');
        }

        async function handlePlayerKakaoShare() {
            if (!currentSong) return;
            const hasVideo = getCurrentVideoUrl(currentSong) !== '';
            if (hasVideo) {
                openKakaoShareChoiceModal();
                return;
            }
            await shareCurrentSongToKakao();
        }

        async function shareCurrentSongToKakaoFromChoice() {
            closeKakaoShareChoiceModal();
            await shareCurrentSongToKakao();
        }

        async function shareCurrentVideoToKakaoFromChoice() {
            closeKakaoShareChoiceModal();
            await shareCurrentVideoToKakao();
        }

        async function shareVideoToKakaoThree() {
            await handlePlayerKakaoShare();
        }

        function openSongFromQueryIfNeeded() {
            const params = new URLSearchParams(window.location.search);
            const songId = params.get('songId');
            if (!songId) return;

            const song = resolveSong(songId);
            if (!song) return;
            openPlayer(song.id);
        }

        function updateModalVisibilityButton(song) {
            const btn = document.getElementById('playerVisibilityBtn');
            if (!btn || !song) return;
            const isPublic = Number(song.is_public) === 1;
            btn.className = `group w-full px-3 py-2.5 rounded-xl text-left transition border ${isPublic
                ? 'border-emerald-300/35 bg-emerald-500/12 hover:bg-emerald-500/20'
                : 'border-zinc-600/60 bg-zinc-800/80 hover:bg-zinc-700/80'}`;
            btn.innerHTML = `
                <span class="flex items-center justify-between gap-2">
                    <span class="text-[11px] uppercase tracking-[0.18em] ${isPublic ? 'text-emerald-200/80' : 'text-zinc-400'}">음원 공개 설정</span>
                    <span class="text-[11px] ${isPublic ? 'text-emerald-100/80' : 'text-zinc-500'}">클릭해 전환</span>
                </span>
                <span class="mt-0.5 block text-sm font-semibold ${isPublic ? 'text-emerald-100' : 'text-zinc-100'}">
                    ${isPublic ? '현재: 공개 · 비공개로 변경' : '현재: 비공개 · 공개로 변경'}
                </span>
            `;
        }

        function updateModalVideoVisibilityButton(song) {
            const btn = document.getElementById('playerVideoVisibilityBtn');
            const kakaoBtn = document.getElementById('playerVideoKakaoBtn');
            if (!btn || !song) return;

            const hasVideo = getCurrentVideoUrl(song) !== '';
            const isPending = String(song.video_status || '').toLowerCase() === 'pending' && !!song.video_task_id;
            const isVideoPublic = Number(song.video_is_public) === 1;
            const isFailed = String(song.video_status || '').toLowerCase() === 'failed';

            if (isPending) {
                btn.disabled = true;
                btn.className = 'group w-full px-3 py-2.5 rounded-xl text-left transition border border-cyan-300/35 bg-cyan-500/14 text-cyan-100 disabled:opacity-40 disabled:cursor-not-allowed';
                btn.innerHTML = `
                    <span class="flex items-center justify-between gap-2">
                        <span class="text-[11px] uppercase tracking-[0.18em] text-cyan-200/90">뮤직비디오 설정</span>
                        <span class="text-[11px] text-cyan-100/90">잠시 대기</span>
                    </span>
                    <span class="mt-0.5 block text-sm font-semibold text-cyan-100">현재: 제작 중...</span>
                `;
            } else if (hasVideo) {
                btn.disabled = false;
                btn.className = `group w-full px-3 py-2.5 rounded-xl text-left transition border ${isVideoPublic
                    ? 'border-emerald-300/35 bg-emerald-500/12 hover:bg-emerald-500/20'
                    : 'border-zinc-600/60 bg-zinc-800/80 hover:bg-zinc-700/80'}`;
                btn.innerHTML = `
                    <span class="flex items-center justify-between gap-2">
                        <span class="text-[11px] uppercase tracking-[0.18em] ${isVideoPublic ? 'text-emerald-200/80' : 'text-zinc-400'}">뮤직비디오 설정</span>
                        <span class="text-[11px] ${isVideoPublic ? 'text-emerald-100/80' : 'text-zinc-500'}">클릭해 전환</span>
                    </span>
                    <span class="mt-0.5 block text-sm font-semibold ${isVideoPublic ? 'text-emerald-100' : 'text-zinc-100'}">
                        ${isVideoPublic ? '현재: 공개 · 비공개로 변경' : '현재: 비공개 · 공개로 변경'}
                    </span>
                `;
            } else {
                btn.disabled = false;
                btn.className = `group w-full px-3 py-2.5 rounded-xl text-left transition border ${isFailed
                    ? 'border-amber-300/35 bg-amber-500/14 hover:bg-amber-500/22'
                    : 'border-violet-300/35 bg-violet-500/18 hover:bg-violet-500/28'}`;
                btn.innerHTML = `
                    <span class="flex items-center justify-between gap-2">
                        <span class="text-[11px] uppercase tracking-[0.18em] ${isFailed ? 'text-amber-200/90' : 'text-violet-200/90'}">뮤직비디오 생성</span>
                        <span class="text-[11px] ${isFailed ? 'text-amber-100/90' : 'text-violet-100/90'}">${isFailed ? '다시 시도' : '지금 시작'}</span>
                    </span>
                    <span class="mt-0.5 block text-sm font-semibold ${isFailed ? 'text-amber-100' : 'text-violet-100'}">
                        ${isFailed ? '생성 실패 · 다시 제작하기' : '아직 없음 · 제작 시작하기'}
                    </span>
                `;
            }

            if (kakaoBtn) kakaoBtn.disabled = !song?.id;
        }

        function handleVideoPrimaryAction() {
            if (!currentSongId) return;
            const song = resolveSong(currentSongId);
            if (!song) return;

            const hasVideo = getCurrentVideoUrl(song) !== '';
            const isPending = String(song.video_status || '').toLowerCase() === 'pending' && !!song.video_task_id;
            if (isPending) return;
            if (hasVideo) {
                toggleCurrentVideoVisibility();
                return;
            }
            openVideoCreateModal();
        }

        async function toggleCurrentSongVisibility() {
            if (!currentSongId) return;
            const song = resolveSong(currentSongId);
            if (!song) return;
            await toggleVisibility(song.id, Number(song.is_public) === 1 ? 0 : 1, { silent: true });
            updateModalVisibilityButton(song);
        }

        async function toggleCurrentVideoVisibility() {
            if (!currentSongId) return;
            const song = resolveSong(currentSongId);
            if (!song) return;
            if (!song.video_task_id && !song.video_url) {
                alert('먼저 뮤직비디오를 생성해 주세요.');
                return;
            }

            const nextPublic = Number(song.video_is_public) === 1 ? 0 : 1;
            try {
                const res = await fetch('/api/music_video.php?action=set_visibility', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        song_id: Number(song.id),
                        video_is_public: nextPublic
                    })
                });
                const data = await res.json();
                if (!data.success) throw new Error(data.error || '비디오 공개 설정 변경 실패');

                song.video_is_public = Number(data.video_is_public ?? nextPublic);
                currentSong = song;
                updateModalVideoVisibilityButton(song);
            } catch (err) {
                alert(err.message || '비디오 공개 설정 변경에 실패했습니다.');
            }
        }

        async function deleteSong() {
            if (!currentSongId) return;
            if (!confirm('정말로 이 노래를 삭제하시겠습니까?')) return;

            try {
                const res = await fetch(`/api/songs.php?action=delete&id=${encodeURIComponent(currentSongId)}`, {
                    credentials: 'same-origin'
                });
                const data = await res.json();

                if (!data.success) {
                    throw new Error(data.error || '삭제에 실패했습니다.');
                }

                closePlayerModal();
                await loadSongs();
            } catch (err) {
                alert('삭제 실패: ' + (err.message || 'unknown error'));
            }
        }

        function formatDate(dateStr) {
            if (!dateStr) return '-';
            const date = new Date(dateStr);
            if (Number.isNaN(date.getTime())) return '-';
            return date.toLocaleDateString('ko-KR', { year: 'numeric', month: 'short', day: 'numeric' });
        }

        function escapeHtml(input) {
            const div = document.createElement('div');
            div.textContent = String(input ?? '');
            return div.innerHTML;
        }

        async function toggleVisibility(songId, isPublic, options = {}) {
            try {
                const res = await fetch(`/api/songs.php?action=visibility&id=${encodeURIComponent(songId)}&is_public=${encodeURIComponent(isPublic)}`, {
                    credentials: 'same-origin'
                });
                const data = await res.json();

                if (!data.success) {
                    throw new Error(data.error || '공개 설정 변경에 실패했습니다.');
                }

                const song = resolveSong(songId);
                if (song) {
                    song.is_public = Number(isPublic);
                    if (currentSongId == songId) {
                        currentSong = song;
                        updateModalVisibilityButton(song);
                    }
                }
                renderSongs();
            } catch (err) {
                if (!options.silent) {
                    alert(err.message || '오류가 발생했습니다.');
                }
            }
        }

        function playSidebarSong(song) {
            if (typeof globalPlayer !== 'undefined') {
                globalPlayer.play(song);
            }
        }
    </script>

    <?php include_once __DIR__ . '/../public/includes/site_footer.php'; ?>

    <?php include_once __DIR__ . '/../public/includes/player.php'; ?>

    <?php include_once __DIR__ . '/includes/notification_ui.php'; ?>
</body>

</html>
