<?php
/**
 * OMU - User Dashboard (Mureka Style)
 * AI 음악 생성 스튜디오
 */
// 세션 설정 (쿠키 경로를 /로 고정)
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}
require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../public/includes/seo_meta.php';

// 로그인 체크 - 관리자 또는 일반 사용자 허용
$isLoggedIn = isset($_SESSION['user_id']) || isset($_SESSION['admin_logged_in']);

// 비로그인 시 메인 페이지로 리다이렉트
if (!$isLoggedIn) {
    header('Location: /');
    exit;
}

$userName = $_SESSION['user_email'] ?? $_SESSION['admin_email'] ?? '사용자';
$isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/includes/studio_layout.php';

// Get user info (including profile image)
$user = [];
$userCredits = 0;
$sidebarSongs = [];
if (isset($_SESSION['user_id'])) {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            $userName = $user['name'] ?? $userName;
            $userCredits = (int) ($user['credits'] ?? 0);
        }
    } catch (Exception $e) {
        // Ignore
    }
}

try {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->query("
        SELECT s.*, u.name AS user_name
        FROM user_songs s
        LEFT JOIN users u ON s.user_id = u.id
        WHERE s.is_public = 1
        ORDER BY s.created_at DESC
        LIMIT 8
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
    <?php echo omu_render_seo_meta(['title' => 'BGM&컨텐츠 음악 제작 - OMU Studio']); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="icon" type="image/png" href="/images/omu-logo.png">
    <link rel="apple-touch-icon" href="/images/omu-logo.png">
    <style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #09090b;
            color: #fafafa;
        }

        /* Scrollbar Styling */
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

        ::-webkit-scrollbar-thumb:hover {
            background: #3f3f46;
        }

        /* Glass Effect */
        .glass {
            background: rgba(24, 24, 27, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(63, 63, 70, 0.5);
        }

        /* Glow Effects */
        .glow-purple {
            box-shadow: 0 0 20px rgba(168, 85, 247, 0.15);
        }

        .glow-text {
            text-shadow: 0 0 20px rgba(168, 85, 247, 0.5);
        }

        /* Tab Styles */
        .tab-btn {
            position: relative;
            transition: all 0.2s;
        }

        .tab-btn.active {
            color: #a855f7;
        }

        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, #a855f7, #ec4899);
            border-radius: 2px;
        }

        /* Category Pill */
        .cat-pill {
            transition: all 0.15s;
        }

        .cat-pill:hover {
            background: rgba(168, 85, 247, 0.15);
            border-color: rgba(168, 85, 247, 0.5);
        }

        .cat-pill.active {
            background: linear-gradient(135deg, rgba(168, 85, 247, 0.2), rgba(236, 72, 153, 0.15));
            border-color: #a855f7;
            color: #e9d5ff;
        }

        /* Option Card */
        .opt-card {
            transition: all 0.15s;
            cursor: pointer;
        }

        .opt-card:hover {
            border-color: rgba(168, 85, 247, 0.4);
            transform: translateY(-1px);
        }

        .opt-card.active {
            border-color: #a855f7;
            background: rgba(168, 85, 247, 0.1);
        }

        .opt-card.active .opt-check {
            opacity: 1;
        }

        .opt-check {
            opacity: 0;
            transition: opacity 0.15s;
        }

        /* Textarea */
        .prompt-input {
            background: transparent;
            resize: none;
        }

        .prompt-input::placeholder {
            color: #52525b;
        }

        .prompt-input:focus {
            outline: none;
        }

        /* Generate Button Animation */
        @keyframes pulse-glow {

            0%,
            100% {
                box-shadow: 0 0 20px rgba(168, 85, 247, 0.3);
            }

            50% {
                box-shadow: 0 0 40px rgba(168, 85, 247, 0.5);
            }
        }

        .btn-generate:hover {
            animation: pulse-glow 2s infinite;
        }

        /* Result Card Animation */
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-slide-up {
            animation: slideUp 0.3s ease-out;
        }

        /* Audio Player Styling */
        audio::-webkit-media-controls-panel {
            background: #18181b;
        }

        /* Select Option Color Fix */
        select option {
            background: #18181b;
            color: #fafafa;
        }

        #mainContent {
            min-width: 0;
        }
    </style>
</head>

<body class="min-h-screen overflow-x-hidden">

    <?php
    studio_render_desktop_sidebar([
        'active' => 'bgm',
        'userName' => $userName,
        'profileImage' => $user['profile_image'] ?? '',
        'userCredits' => $userCredits,
        'isAdmin' => $isAdmin,
        'showUser' => true,
        'logoutUrl' => '/api/auth/logout.php?redirect=/'
    ]);
    ?>

    <!-- Category Sidebar (Mobile Drawer & Desktop Second Sidebar) -->
    <!-- On desktop: fixed next to left sidebar. On mobile: full overlay drawer -->
    <aside id="categorySidebar"
        class="fixed top-0 left-0 bottom-0 w-72 bg-zinc-900 border-r border-zinc-800/50 z-[60] lg:z-40 flex flex-col transition-all duration-300 translate-x-[-100%] lg:translate-x-0 lg:left-64">
        <!-- Sidebar dim background (Mobile only) -->
        <div id="categoryOverlay" onclick="toggleCategorySidebar()"
            class="lg:hidden fixed inset-0 bg-black/60 backdrop-blur-sm -z-10 opacity-0 pointer-events-none transition-opacity duration-300">
        </div>

        <div class="h-16 flex items-center justify-between px-6 border-b border-zinc-800/50">
            <h2 class="font-bold text-zinc-200">테마 정하기</h2>
            <div class="flex items-center gap-2">
                <!-- Desktop collapse button -->
                <button onclick="toggleCategorySidebar()"
                    class="hidden lg:block p-1.5 rounded-lg hover:bg-zinc-800 text-zinc-500 hover:text-white transition"
                    title="사이드바 접기/열기">
                    <svg id="collapseIcon" class="w-5 h-5 transition-transform duration-300" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                    </svg>
                </button>
                <!-- Mobile close button -->
                <button onclick="toggleCategorySidebar()"
                    class="lg:hidden p-1.5 rounded-lg hover:bg-zinc-800 text-zinc-500 hover:text-white transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
        <div id="categoryListContainer" class="flex-1 overflow-y-auto px-4 pb-4 pt-0 space-y-4">
            <!-- Categories will be loaded here -->
            <div class="animate-pulse space-y-4">
                <div class="h-8 bg-zinc-800 rounded w-3/4"></div>
                <div class="h-20 bg-zinc-800 rounded"></div>
                <div class="h-20 bg-zinc-800 rounded"></div>
            </div>
        </div>
    </aside>

    <?php
    studio_render_mobile_shell([
        'active' => 'bgm',
        'userName' => $userName,
        'profileImage' => $user['profile_image'] ?? '',
        'userCredits' => $userCredits,
        'isAdmin' => $isAdmin,
        'showUser' => true,
        'logoutUrl' => '/api/auth/logout.php?redirect=/'
    ]);
    ?>

    <!-- Main Content -->
    <main id="mainContent" class="lg:ml-[544px] min-h-screen pt-14 lg:pt-0 transition-all duration-300 relative overflow-x-hidden">
        <!-- Sidebar Toggle Floating Button (Visible when collapsed) -->
        <button id="sidebarExpandBtn" onclick="toggleCategorySidebar()"
            class="hidden lg:flex fixed left-64 top-1/2 -translate-y-1/2 w-6 h-12 bg-zinc-900 border-y border-r border-zinc-800 rounded-r-xl items-center justify-center text-zinc-500 hover:text-white hover:bg-zinc-800 transition-all z-30 opacity-0 pointer-events-none">
            <svg class="w-4 h-4 rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
            </svg>
        </button>

        <!-- Layout Body -->
        <div class="flex flex-col xl:flex-row min-h-screen">
            <div class="flex-1 min-w-0 p-4 lg:p-8 overflow-y-auto">

            <!-- Hero Header -->
            <div
                class="relative mb-8 overflow-hidden rounded-3xl border border-zinc-700/50 bg-[linear-gradient(120deg,rgba(34,211,238,0.16),rgba(17,24,39,0.86),rgba(99,102,241,0.18))]">
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_18%_18%,rgba(56,189,248,0.16),transparent_48%),radial-gradient(circle_at_80%_24%,rgba(129,140,248,0.16),transparent_52%)]"></div>
                <div
                    class="relative px-6 lg:px-10 py-8 lg:py-12 flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-12 h-12 rounded-2xl bg-gradient-to-br from-cyan-400 to-indigo-500 flex items-center justify-center shadow-lg shadow-cyan-500/30 ring-1 ring-white/20">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3" />
                            </svg>
                        </div>
                        <div>
                            <h1 class="text-2xl lg:text-3xl font-bold tracking-tight">BGM&컨텐츠 음악 제작</h1>
                            <p class="text-sm text-zinc-200/90">영상, 쇼츠, 방송, 전시 등 컨텐츠 환경에 맞는 배경음악을 정밀하게 제작합니다.</p>
                            <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                                <span class="px-2.5 py-1 rounded-full bg-cyan-400/20 text-cyan-100 border border-cyan-300/35">무드별 인스트루멘털</span>
                                <span class="px-2.5 py-1 rounded-full bg-indigo-400/20 text-indigo-100 border border-indigo-300/35">컷 편집 친화</span>
                                <span class="px-2.5 py-1 rounded-full bg-white/10 text-zinc-100 border border-white/20">루프/길이 최적화</span>
                            </div>
                        </div>
                    </div>

                    <!-- Desktop Header Actions -->
                        <div class="hidden lg:flex items-center gap-4">
                            <button onclick="toggleNotificationBox()"
                                class="notif-trigger group relative flex items-center gap-3 px-4 py-2.5 rounded-2xl bg-zinc-900/70 border border-zinc-700/60 hover:bg-zinc-800/70 transition shadow-[0_8px_20px_rgba(0,0,0,0.35)]">
                                <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-white/5 border border-white/10">
                                    <svg class="w-5 h-5 text-zinc-300 group-hover:text-white transition" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                    </svg>
                                </span>
                                <div class="flex flex-col leading-tight">
                                    <span class="text-[10px] uppercase tracking-[0.2em] text-zinc-500">Inbox</span>
                                    <span class="text-sm font-semibold text-zinc-100 group-hover:text-white transition">메세지함</span>
                                </div>
                                <span id="notifBadgeDesktop"
                                    class="ml-auto text-[11px] font-semibold px-2.5 py-1 rounded-full bg-rose-500/20 text-rose-100 border border-rose-300/40 hidden">0</span>
                            </button>
                        </div>
                </div>
            </div>

            <form id="generateForm" class="max-w-4xl">

                        <!-- Step 1: Category & Name -->
                        <div class="mb-10">
                            <div class="flex items-center gap-3 mb-5">
                                <span
                                    class="flex items-center justify-center w-8 h-8 rounded-xl bg-gradient-to-br from-purple-600 to-pink-600 text-sm font-bold shadow-lg shadow-purple-500/20">1</span>
                                <h3 class="text-lg font-semibold">테마와 주인공</h3>
                            </div>

                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                                <!-- Category display -->
                                <div id="selectedCategoryDisplay"
                                    class="bg-zinc-800/30 rounded-2xl border border-zinc-700/30 p-6 flex flex-col sm:flex-row items-start sm:items-center sm:justify-between gap-3 group cursor-pointer hover:bg-zinc-800/50 transition"
                                    onclick="toggleCategorySidebar()">
                                    <div class="flex items-center gap-4 w-full min-w-0">
                                        <div id="selectedCategoryIcon"
                                            class="w-14 h-14 rounded-2xl bg-zinc-900 flex items-center justify-center text-3xl">
                                            ??</div>
                                        <div class="min-w-0">
                                            <h4 id="selectedCategoryName" class="text-xl font-bold text-white truncate">
                                                카테고리를 선택해주세요</h4>
                                            <p id="selectedCategoryDesc" class="text-sm text-zinc-400 mt-1 truncate">왼쪽
                                                메뉴에서 노래의 테마를 골라보세요. 카드를 눌러 변경할 수 있어요.</p>
                                        </div>
                                    </div>
                                    <div
                                        class="self-start sm:self-auto flex-shrink-0 px-3 py-1.5 rounded-xl border border-zinc-700 text-zinc-400 text-xs group-hover:text-cyan-300 group-hover:border-cyan-400/50 transition">
                                        카테고리 변경
                                    </div>
                                </div>

                                <!-- Name input -->
                                <div class="group">
                                    <div
                                        class="h-full px-7 py-6 rounded-2xl bg-zinc-800/40 border-2 border-zinc-700/50 focus-within:border-purple-500 focus-within:bg-zinc-800 transition-all duration-200 flex flex-col justify-center">
                                        <div class="flex flex-col gap-1">
                                            <div class="flex flex-col sm:flex-row sm:items-center items-start gap-2">
                                                <label class="text-sm font-bold text-zinc-300 sm:whitespace-nowrap">
                                                    사용 목적 <span class="text-purple-400">*</span>
                                                </label>
                                                <input type="text" id="nameInput" required
                                                    class="w-full sm:flex-1 bg-transparent text-white placeholder-zinc-600 focus:outline-none text-2xl font-bold"
                                                    placeholder="예: 유튜브 브이로그">
                                            </div>
                                            <p class="text-xs text-purple-400/80 font-medium mb-3">어디에 사용할 음악인지 입력해주세요.
                                            </p>

                                            <div class="border-t border-zinc-700/50 pt-3 mt-1">
                                                <div class="flex items-center justify-between gap-2 mb-2 flex-wrap">
                                                    <label class="text-sm font-bold text-zinc-300">
                                                        BGM 디테일 요청
                                                    </label>
                                                    <div class="flex items-center gap-2">
                                                        <button type="button" id="bgmPromptRandomBtn"
                                                            class="px-2.5 py-1 rounded-lg text-xs font-semibold text-cyan-200 bg-cyan-500/20 border border-cyan-400/30 hover:bg-cyan-500/30 transition">
                                                            랜덤
                                                        </button>
                                                        <button type="button" id="bgmPromptClearBtn"
                                                            class="px-2.5 py-1 rounded-lg text-xs font-semibold text-zinc-300 bg-zinc-800/70 border border-zinc-700/70 hover:bg-zinc-700/70 transition">
                                                            초기화
                                                        </button>
                                                    </div>
                                                </div>
                                                <textarea id="additionalPromptInput" rows="2"
                                                    class="w-full bg-zinc-900/40 rounded-xl border border-zinc-700/60 p-3 text-sm text-white placeholder-zinc-500 focus:outline-none focus:border-cyan-400 transition resize-none"
                                                    placeholder="예: 따뜻한 피아노, 92 BPM, 잔잔한 로파이, 8마디마다 부드러운 전환"></textarea>
                                                <div class="mt-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                                    <div class="flex flex-wrap gap-1.5" id="bgmPromptQuickChips">
                                                        <button type="button" data-template="따뜻한 피아노 중심, 85-95 BPM, 잔잔한 로파이 무드"
                                                            class="bgm-prompt-chip px-2 py-1 rounded-lg text-[11px] font-medium text-zinc-200 bg-zinc-800/70 border border-zinc-700/70 hover:border-cyan-400/40 hover:text-white transition">
                                                            로파이 피아노
                                                        </button>
                                                        <button type="button" data-template="시네마틱 스트링과 패드, 점진적 빌드업, 감정선 강조"
                                                            class="bgm-prompt-chip px-2 py-1 rounded-lg text-[11px] font-medium text-zinc-200 bg-zinc-800/70 border border-zinc-700/70 hover:border-cyan-400/40 hover:text-white transition">
                                                            시네마틱
                                                        </button>
                                                        <button type="button" data-template="브이로그 오프닝용 밝은 기타와 퍼커션, 경쾌하고 깔끔하게"
                                                            class="bgm-prompt-chip px-2 py-1 rounded-lg text-[11px] font-medium text-zinc-200 bg-zinc-800/70 border border-zinc-700/70 hover:border-cyan-400/40 hover:text-white transition">
                                                            브이로그
                                                        </button>
                                                        <button type="button" data-template="루프 친화적인 미니멀 비트, 과하지 않게 배경에 잘 깔리도록"
                                                            class="bgm-prompt-chip px-2 py-1 rounded-lg text-[11px] font-medium text-zinc-200 bg-zinc-800/70 border border-zinc-700/70 hover:border-cyan-400/40 hover:text-white transition">
                                                            루프 최적화
                                                        </button>
                                                    </div>
                                                    <span id="bgmPromptCount" class="text-[11px] text-zinc-500 whitespace-nowrap">0자</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Hidden fields -->
                            <input type="hidden" id="selectedCategoryId" name="category_id" required>
                            <input type="hidden" id="selectedPromptTemplate" name="prompt_template">
                        </div>

                        <!-- BGM Mode Notice -->
                        <div class="mb-8 rounded-3xl border border-cyan-400/30 bg-gradient-to-r from-cyan-500/10 via-sky-500/10 to-indigo-500/10 p-6">
                            <div class="flex items-start gap-3">
                                <div class="mt-0.5 w-9 h-9 rounded-xl bg-cyan-400/20 border border-cyan-300/30 flex items-center justify-center text-cyan-200">??</div>
                                <div>
                                    <h3 class="text-base font-bold text-cyan-100 mb-1">BGM 전용 제작 모드</h3>
                                    <p class="text-sm text-zinc-200/90 leading-relaxed">
                                        BGM&컨텐츠 음악 제작은 자동으로 <span class="font-semibold text-white">기악곡(Instrumental)</span>으로 생성됩니다.
                                        보컬과 언어 선택 없이 분위기/템포/악기 중심으로 결과를 최적화합니다.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Generate Button Area -->
                        <div class="flex flex-col items-center gap-4 mb-10">
                            <button type="submit" id="generateBtn"
                                class="group relative w-full lg:w-80 h-16 rounded-2xl bg-gradient-to-r from-purple-600 to-pink-600 text-white font-bold text-lg shadow-xl shadow-purple-500/20 hover:scale-[1.02] active:scale-[0.98] transition-all overflow-hidden">
                                <div
                                    class="absolute inset-0 bg-white/20 transform translate-y-full group-hover:translate-y-0 transition-transform duration-300">
                                </div>
                                <span class="relative flex items-center justify-center gap-2">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    노래 생성하기
                                </span>
                            </button>
                            <p class="text-xs text-zinc-500">생성 시 1크레딧이 차감됩니다. (약 1-2분 소요)</p>
                        </div>

                        <!-- Hidden elements for JS compatibility -->
                        <div class="hidden">
                            <textarea id="promptInput"></textarea>
                            <div id="moodButtons">
                                <button class="mood-btn active" data-mood="warm"></button>
                            </div>
                        </div>
                    </form>
                </div>

                <?php
                studio_render_right_panel([
                    'songs' => $sidebarSongs,
                    'userCredits' => $userCredits,
                    'panelClass' => 'hidden xl:block w-80 flex-shrink-0 border-l border-zinc-800/50 bg-zinc-950/50',
                    'recentContainerId' => 'recentSongs'
                ]);
                ?>
        </div>
    </main>

    <!-- Loading Modal -->
    <div id="loadingModal" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/70 backdrop-blur-md"></div>
        <div class="relative flex items-center justify-center min-h-screen p-4">
            <div class="relative bg-zinc-900/95 border border-zinc-700/70 rounded-2xl p-5 max-w-sm w-full shadow-2xl overflow-hidden">
                <div class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-purple-400/80 to-transparent"></div>
                <button onclick="closeLoadingModal()"
                    class="absolute top-3 right-3 w-8 h-8 rounded-full bg-zinc-800/80 hover:bg-zinc-700 text-zinc-400 hover:text-white flex items-center justify-center transition"
                    title="창 닫기">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <div class="flex items-start gap-4 pr-8">
                    <div class="relative w-12 h-12 flex-shrink-0">
                        <div class="absolute inset-0 rounded-full border-2 border-purple-500/25"></div>
                        <div class="absolute inset-0 rounded-full border-2 border-transparent border-t-purple-400 animate-spin"></div>
                        <div class="absolute inset-2 rounded-full bg-gradient-to-br from-purple-500/30 to-pink-500/20 flex items-center justify-center text-lg">??</div>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-white leading-snug">OMU가 세상에 하나뿐인 노래를 만들고 있어요</h3>
                        <p class="text-xs text-zinc-400 mt-1.5 leading-relaxed">잠시만 기다려주세요. 창을 닫아도 백그라운드에서 생성이 계속됩니다.</p>
                    </div>
                </div>

                <div class="mt-4 flex items-center justify-between gap-3">
                    <div class="inline-flex items-center gap-1.5 text-xs text-purple-200 bg-purple-500/15 border border-purple-500/30 rounded-full px-2.5 py-1">
                        <span id="loadingCountdown" class="font-bold">3</span>초 후 자동 닫힘
                    </div>
                    <button onclick="closeLoadingModal()"
                        class="px-3 py-1.5 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-200 transition text-xs font-semibold">
                        백그라운드로 전환
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Result Modal -->
    <div id="resultModal" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" onclick="closeResultModal()"></div>
        <div class="relative flex items-center justify-center min-h-screen p-4">
            <div class="bg-zinc-900 border border-zinc-800 rounded-3xl p-8 max-w-lg w-full shadow-2xl relative">
                <button onclick="closeResultModal()"
                    class="absolute top-4 right-4 w-10 h-10 rounded-full bg-zinc-800 hover:bg-zinc-700 flex items-center justify-center transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <div class="text-center mb-6">
                    <div id="resultThumbnail"
                        class="w-32 h-32 rounded-2xl bg-gradient-to-br from-purple-600 to-pink-600 flex items-center justify-center mx-auto mb-4 shadow-2xl shadow-purple-500/30 overflow-hidden">
                        <svg id="resultPlaceholder" class="w-12 h-12 text-white" fill="currentColor"
                            viewBox="0 0 24 24">
                            <path
                                d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z" />
                        </svg>
                        <img id="resultImage" src="" alt="" class="hidden w-full h-full object-cover">
                    </div>
                    <h3 id="resultTitle" class="text-2xl font-bold mb-1">노래 생성 완료!</h3>
                    <p id="resultCategory" class="text-sm text-zinc-400"></p>
                </div>

                <!-- Lyrics Section -->
                <div id="lyricsContainer" class="hidden mb-6">
                    <h4 class="text-sm font-bold text-zinc-400 mb-2 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        노래 가사
                    </h4>
                    <div id="resultLyrics"
                        class="bg-zinc-800/30 rounded-2xl p-5 text-sm text-zinc-300 leading-relaxed max-h-48 overflow-y-auto whitespace-pre-wrap scrollbar-thin scrollbar-thumb-zinc-700">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <a id="resultDownload" href="#" download
                        class="flex items-center justify-center gap-2 py-3.5 rounded-xl bg-gradient-to-r from-purple-600 to-pink-600 font-medium hover:opacity-90 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        다운로드
                    </a>
                    <button onclick="closeResultModal(); resetForm();"
                        class="flex items-center justify-center gap-2 py-3.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 transition font-medium">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        새로 만들기
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Lyrics Info Modal (New) -->
    <div id="lyricsInfoModal" class="fixed inset-0 z-[80] hidden">
        <div class="absolute inset-0 bg-black/90 backdrop-blur-md" onclick="closeLyricsInfoModal()"></div>
        <div class="relative flex items-center justify-center min-h-screen p-3 sm:p-4">
            <div
                class="bg-zinc-900 border border-zinc-800 rounded-2xl sm:rounded-3xl w-full max-w-2xl max-h-[92vh] sm:max-h-[85vh] flex flex-col shadow-2xl relative overflow-hidden">
                <!-- Header -->
                <div
                    class="sticky top-0 z-20 flex items-center justify-between pl-4 pr-16 sm:px-6 py-4 sm:py-6 border-b border-zinc-800/50 bg-zinc-900/95 backdrop-blur">
                    <h3 class="text-base sm:text-lg font-bold text-white flex items-center gap-2">
                        <span class="text-purple-400">&#127925;</span> 노래 정보 & 가사
                    </h3>
                    <button onclick="closeLyricsInfoModal()" aria-label="닫기"
                        class="absolute right-3 top-1/2 -translate-y-1/2 w-11 h-11 sm:w-9 sm:h-9 rounded-full bg-zinc-800/95 hover:bg-zinc-700 text-zinc-300 hover:text-white flex items-center justify-center transition z-30 touch-manipulation">
                        <svg class="w-5 h-5 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Scrollable Content -->
                <div class="flex-1 overflow-y-auto p-4 sm:p-6 scrollbar-thin scrollbar-thumb-zinc-700">
                    <div class="flex flex-col md:flex-row gap-5 sm:gap-6 mb-8">
                        <!-- Album Art -->
                        <div id="lyricsInfoImageContainer"
                            class="w-36 h-36 sm:w-40 sm:h-40 md:w-48 md:h-48 rounded-2xl bg-zinc-800 flex-shrink-0 overflow-hidden shadow-lg mx-auto md:mx-0">
                            <img id="lyricsInfoImage" src="" alt="" class="w-full h-full object-cover hidden">
                            <div id="lyricsInfoPlaceholder"
                                class="w-full h-full flex items-center justify-center text-purple-500/30">
                                <svg class="w-16 h-16" fill="currentColor" viewBox="0 0 24 24">
                                    <path
                                        d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z" />
                                </svg>
                            </div>
                        </div>

                        <!-- Meta Info -->
                        <div class="flex-1 text-center md:text-left">
                            <h2 id="lyricsInfoTitle"
                                class="text-2xl md:text-3xl font-bold text-white mb-2 leading-tight"></h2>

                            <div class="space-y-2 text-sm text-zinc-400 mb-4">
                                <p class="flex items-center justify-center md:justify-start gap-2">
                                    <span class="w-20 text-zinc-500">스타일</span>
                                    <span id="lyricsInfoStyle" class="text-zinc-300"></span>
                                </p>
                                <p class="flex items-center justify-center md:justify-start gap-2">
                                    <span class="w-20 text-zinc-500">생성일</span>
                                    <span id="lyricsInfoDate" class="text-zinc-300"></span>
                                </p>
                            </div>

                            <div class="flex flex-wrap justify-center md:justify-start gap-3">
                                <button id="lyricsInfoPlayBtn"
                                    class="min-h-[44px] px-6 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-medium transition flex items-center gap-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    재생하기
                                </button>
                                <a id="lyricsInfoDownloadBtn" href="#" download
                                    class="min-h-[44px] px-4 py-2.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 transition flex items-center gap-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-zinc-800/50 pt-6">
                        <h4 class="text-sm font-bold text-zinc-400 mb-4 flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            가사
                        </h4>
                        <div id="lyricsInfoText"
                            class="text-base md:text-lg text-zinc-300 leading-relaxed whitespace-pre-wrap font-medium">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Error Modal -->
    <div id="errorModal" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" onclick="closeErrorModal()"></div>
        <div class="relative flex items-center justify-center min-h-screen p-4">
            <div class="bg-zinc-900 border border-red-500/30 rounded-3xl p-8 max-w-md w-full shadow-2xl text-center">
                <div class="w-16 h-16 rounded-full bg-red-500/20 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h3 class="text-xl font-bold mb-2 text-red-400">오류 발생</h3>
                <p id="errorMessage" class="text-zinc-400 text-sm mb-6"></p>
                <button onclick="closeErrorModal()"
                    class="px-6 py-3 rounded-xl bg-zinc-800 hover:bg-zinc-700 transition font-medium">
                    확인
                </button>
            </div>
        </div>
    </div>

    <script>
        // Category data
        let categoryData = [];
        let selectedCategoryItem = null; // Store the selected item object
        const FIXED_TOP_CATEGORY_MAP = {
            kid: 1,
            love: 2,
            family: 3,
            friend: 4,
            healing: 5
        };
        const FIXED_TOP_CATEGORY_ORDER = ['kid', 'love', 'family', 'friend', 'healing'];
        const QUICK_CATEGORY_IDS = [1, 2, 3, 4, 5];
        let activeTopCategoryId = FIXED_TOP_CATEGORY_MAP.kid;

        function isBgmTopCategory(top) {
            const topSlug = String(top?.slug || '').toLowerCase();
            const topName = String(top?.name || '').toLowerCase();
            return (
                topSlug.includes('bgm') ||
                topSlug.includes('background') ||
                topName.includes('bgm') ||
                topName.includes('배경') ||
                topName.includes('instrumental')
            );
        }

        function getDisplayTopCategories() {
            const orderedTopCategories = getOrderedTopCategories();
            return orderedTopCategories.filter(top => !QUICK_CATEGORY_IDS.includes(Number(top.id)));
        }

        function getPreferredTopCategory(displayCategories) {
            return displayCategories.find(isBgmTopCategory) || displayCategories[0] || null;
        }

        // Load categories from API
        async function loadCategories() {
            try {
                const response = await fetch('/api/categories.php?action=for-frontend');
                const result = await response.json();
                if (result.success && result.data.length > 0) {
                    // Load all categories
                    categoryData = result.data;
                    if (categoryData.length === 0) {
                        categoryData = result.data;
                    }

                    const displayCategories = getDisplayTopCategories();
                    const preferredTop = getPreferredTopCategory(displayCategories);
                    activeTopCategoryId = Number(preferredTop?.id || activeTopCategoryId);
                    renderCategorySidebar();

                    // Select first item in active top category by default
                    const defaultTop = displayCategories.find(top => Number(top.id) === Number(activeTopCategoryId)) || preferredTop;
                    if (defaultTop?.subcategories?.[0]?.items?.[0]) {
                        selectCategory(defaultTop.subcategories[0].items[0]);
                    }
                }
            } catch (error) {
                console.error('Failed to load categories:', error);
            }
        }

        function getOrderedTopCategories() {
            const topMap = new Map(categoryData.map(top => [Number(top.id), top]));
            const ordered = FIXED_TOP_CATEGORY_ORDER
                .map(group => topMap.get(FIXED_TOP_CATEGORY_MAP[group]))
                .filter(Boolean);

            // Add any other categories that are not in the fixed order
            const fixedIds = Object.values(FIXED_TOP_CATEGORY_MAP);
            const others = categoryData.filter(c => !fixedIds.includes(Number(c.id)));

            const allOrdered = [...ordered, ...others];
            if (allOrdered.length > 0) return allOrdered;
            return categoryData;
        }

        function getActiveTopCategory() {
            const ordered = getOrderedTopCategories();
            return ordered.find(top => Number(top.id) === Number(activeTopCategoryId)) || ordered[0] || null;
        }

        function setActiveTopCategory(topId, autoSelect = true) {
            activeTopCategoryId = Number(topId);
            renderCategorySidebar();
            if (!autoSelect) return;
            const top = getActiveTopCategory();
            const firstItem = top?.subcategories?.[0]?.items?.[0] || null;
            if (firstItem) {
                selectCategory(firstItem);
            }
        }

        function renderCategorySidebar() {
            const container = document.getElementById('categoryListContainer');
            const displayCategories = getDisplayTopCategories();

            if (displayCategories.length === 0) {
                container.innerHTML = '<div class="text-zinc-500 text-base">선택 가능한 추가 테마가 없습니다.</div>';
                return;
            }

            const preferredTop = getPreferredTopCategory(displayCategories);
            const activeTop = preferredTop || displayCategories.find(top => Number(top.id) === Number(activeTopCategoryId)) || displayCategories[0];
            if (activeTop && Number(activeTopCategoryId) !== Number(activeTop.id)) {
                activeTopCategoryId = Number(activeTop.id);
            }

            const sections = (activeTop.subcategories || []).map(sub => `
        <div class="group">
            <div class="flex items-center gap-2 px-3 py-2.5 text-lg text-zinc-100 font-bold">
                <span class="opacity-70 text-xl">${sub.icon || '??'}</span> ${sub.name}
            </div>
            <div class="ml-4 space-y-1 border-l-2 border-zinc-800 pl-3 mt-1 mb-4">
                ${(sub.items || []).map(item => `
                    <button type="button"
                        data-item-id="${item.id}"
                        class="item-btn w-full text-left px-3 py-3 rounded-xl text-base text-zinc-200 hover:text-white hover:bg-white/5 transition flex items-center gap-2"
                        id="cat-item-${item.id}">
                        <span class="text-lg grayscale-[0.2] group-hover:grayscale-0">${item.icon || '??'}</span> 
                        <span class="truncate font-semibold">${item.name}</span>
                    </button>
                `).join('')}
            </div>
        </div>
    `).join('');

            container.innerHTML = `
        <div class="space-y-4">
            <div class="space-y-2">
                ${sections}
            </div>
        </div>
    `;

            container.querySelectorAll('.item-btn[data-item-id]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const itemId = Number(btn.dataset.itemId || 0);
                    const item = findCategoryItemById(itemId);
                    if (item) {
                        selectCategory(item);
                    }
                });
            });
        }

        function escapeHtmlAttribute(str) {
            return str.replace(/"/g, '&quot;');
        }

        function findCategoryItemById(itemId) {
            if (!itemId || !Array.isArray(categoryData)) return null;
            for (const top of categoryData) {
                for (const sub of (top.subcategories || [])) {
                    const found = (sub.items || []).find(item => Number(item.id) === Number(itemId));
                    if (found) return found;
                }
            }
            return null;
        }

        function selectCategory(item) {
            selectedCategoryItem = item; // Store the full item object

            // UI Update for selected category display
            document.getElementById('selectedCategoryName').textContent = item.name;
            document.getElementById('selectedCategoryIcon').textContent = item.icon || '??';
            document.getElementById('selectedCategoryDesc').textContent = item.description || '선택하신 테마로 노래를 구성합니다.';
            document.getElementById('selectedPromptTemplate').value = item.prompt_template || '';
            document.getElementById('selectedCategoryId').value = item.id;

            // Highlight Active button in sidebar
            document.querySelectorAll('.item-btn').forEach(btn => {
                btn.classList.remove('text-purple-400', 'bg-purple-500/10', 'border', 'border-purple-500/20');
                btn.classList.add('text-zinc-300');
            });
            const activeBtn = document.getElementById(`cat-item-${item.id}`);
            if (activeBtn) {
                activeBtn.classList.add('text-purple-400', 'bg-purple-500/10', 'border', 'border-purple-500/20');
                activeBtn.classList.remove('text-zinc-300');
            }
        }

        function quickSelectCategory(group) {
            if (!Array.isArray(categoryData) || categoryData.length === 0) return;
            const topId = FIXED_TOP_CATEGORY_MAP[group];
            if (!topId) return;

            setActiveTopCategory(topId, false);
            const activeTop = getActiveTopCategory();
            const selected = activeTop?.subcategories?.[0]?.items?.[0] || null;
            if (!selected) return;

            selectCategory(selected);
            const activeBtn = document.getElementById(`cat-item-${selected.id}`);
            if (activeBtn) {
                activeBtn.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            // ensureCategorySidebarVisible();
        }

        function quickSelectAndShowTheme(group) {
            quickSelectCategory(group);
            toggleMobileMenu();
            // ensureCategorySidebarVisible();
        }

        function ensureCategorySidebarVisible() {
            const sidebar = document.getElementById('categorySidebar');
            if (!sidebar) return;

            const isMobile = window.innerWidth < 1024;
            if (isMobile) {
                if (!sidebar.classList.contains('translate-x-0')) {
                    toggleCategorySidebar();
                }
                return;
            }

            if (isSidebarCollapsed) {
                toggleCategorySidebar();
            }
        }

        let isSidebarCollapsed = false;
        function toggleCategorySidebar() {
            const sidebar = document.getElementById('categorySidebar');
            const main = document.getElementById('mainContent');
            const icon = document.getElementById('collapseIcon');
            const expandBtn = document.getElementById('sidebarExpandBtn');
            const overlay = document.getElementById('categoryOverlay');

            // Check if we are on mobile
            const isMobile = window.innerWidth < 1024;

            if (isMobile) {
                // Mobile behavior: Toggle slide-in drawer
                const isOpen = sidebar.classList.contains('translate-x-0');
                if (isOpen) {
                    sidebar.classList.remove('translate-x-0');
                    sidebar.classList.add('translate-x-[-100%]');
                    overlay.classList.add('opacity-0', 'pointer-events-none');
                } else {
                    sidebar.classList.add('translate-x-0');
                    sidebar.classList.remove('translate-x-[-100%]');
                    overlay.classList.remove('opacity-0', 'pointer-events-none');
                }
            } else {
                // Desktop behavior: Collapse/Expand side by side
                isSidebarCollapsed = !isSidebarCollapsed;
                if (isSidebarCollapsed) {
                    sidebar.classList.add('translate-x-full'); // Hide by moving right (or left-64 to left-[-288]) 
                    // Correct desktop collapse logic for fixed left-64:
                    sidebar.style.transform = 'translateX(-288px)';
                    main.classList.remove('lg:ml-[544px]');
                    main.classList.add('lg:ml-64');
                    if (icon) icon.classList.add('rotate-180');

                    // Show expand button
                    expandBtn.classList.remove('opacity-0', 'pointer-events-none');
                    expandBtn.classList.add('opacity-100');
                } else {
                    sidebar.style.transform = 'translateX(0)';
                    main.classList.add('lg:ml-[544px]');
                    main.classList.remove('lg:ml-64');
                    if (icon) icon.classList.remove('rotate-180');

                    // Hide expand button
                    expandBtn.classList.add('opacity-0', 'pointer-events-none');
                    expandBtn.classList.remove('opacity-100');
                }
            }
        }

        function toggleCustomPrompt() {
            const section = document.getElementById('customPromptSection');
            const icon = document.getElementById('promptToggleIcon');
            section.classList.toggle('hidden');
            icon.classList.toggle('rotate-180');
        }

        const BGM_PROMPT_RANDOM_POOL = [
            '따뜻한 피아노와 소프트 드럼, 90 BPM, 잔잔한 로파이 감성',
            '몽환적인 신스 패드와 여운 있는 리버브, 느린 템포',
            '브이로그용 산뜻한 기타 리프, 밝고 경쾌한 분위기',
            '시네마틱 스트링 중심, 점진적인 빌드업과 감정선 강조',
            '카페 배경용 미니멀 재즈 피아노, 방해되지 않는 믹스',
            '게임/액션 장면용 리듬감 있는 퍼커션, 에너지 있게 전개'
        ];

        function updateBgmPromptCounter() {
            const input = document.getElementById('additionalPromptInput');
            const counter = document.getElementById('bgmPromptCount');
            if (!input || !counter) return;
            counter.textContent = `${(input.value || '').trim().length}자`;
        }

        function applyBgmPromptPreset(text, replace = false) {
            const input = document.getElementById('additionalPromptInput');
            if (!input || !text) return;
            const trimmed = input.value.trim();
            input.value = (replace || !trimmed) ? text : `${trimmed}, ${text}`;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.focus();
        }

        function initBgmPromptAssistant() {
            const input = document.getElementById('additionalPromptInput');
            const randomBtn = document.getElementById('bgmPromptRandomBtn');
            const clearBtn = document.getElementById('bgmPromptClearBtn');
            const chips = document.querySelectorAll('#bgmPromptQuickChips .bgm-prompt-chip');

            if (!input) return;

            input.addEventListener('input', updateBgmPromptCounter);
            updateBgmPromptCounter();

            if (randomBtn) {
                randomBtn.addEventListener('click', () => {
                    const randomText = BGM_PROMPT_RANDOM_POOL[Math.floor(Math.random() * BGM_PROMPT_RANDOM_POOL.length)];
                    applyBgmPromptPreset(randomText, true);
                });
            }

            if (clearBtn) {
                clearBtn.addEventListener('click', () => {
                    input.value = '';
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.focus();
                });
            }

            chips.forEach(chip => {
                chip.addEventListener('click', () => {
                    const template = chip.getAttribute('data-template') || '';
                    applyBgmPromptPreset(template, false);
                });
            });
        }

        // Init
        document.addEventListener('DOMContentLoaded', () => {
            loadCategories();
            loadRecentSongs();
            initNamePlaceholderTyping();
            initBgmPromptAssistant();
        });

        // Typing effect for name input placeholder
        function initNamePlaceholderTyping() {
            const input = document.getElementById('nameInput');
            if (!input) return;

            const examples = ["예: 카페 브이로그 오프닝", "예: 인터뷰 배경 음악", "예: 제품 소개 영상 BGM"];
            let exampleIndex = 0;
            let charIndex = 0;
            let isDeleting = false;
            let typeSpeed = 200;

            function type() {
                const currentExample = examples[exampleIndex];

                if (isDeleting) {
                    input.placeholder = currentExample.substring(0, charIndex - 1);
                    charIndex--;
                    typeSpeed = 100;
                } else {
                    input.placeholder = currentExample.substring(0, charIndex + 1);
                    charIndex++;
                    typeSpeed = 200;
                }

                if (!isDeleting && charIndex === currentExample.length) {
                    isDeleting = true;
                    typeSpeed = 2000; // Pause at end
                } else if (isDeleting && charIndex === 0) {
                    isDeleting = false;
                    exampleIndex = (exampleIndex + 1) % examples.length;
                    typeSpeed = 500;
                }

                setTimeout(type, typeSpeed);
            }

            type();
        }

        // Load recent songs for right panel
        async function loadRecentSongs() {
            try {
                const res = await fetch('/api/songs.php?action=list');
                const data = await res.json();

                if (data.success) {
                    // Update credits
                    const rightPanelCredits = document.getElementById('rightPanelCredits');
                    const sidebarCredits = document.getElementById('sidebarCredits');
                    if (rightPanelCredits) rightPanelCredits.textContent = data.credits || 0;
                    if (sidebarCredits) sidebarCredits.textContent = data.credits || 0;

                    // Update recent songs
                    const container = document.getElementById('recentSongs');
                    if (container && data.songs && data.songs.length > 0) {
                        const recentThree = data.songs.slice(0, 3);
                        container.innerHTML = recentThree.map(song => {
                            // Clean up song object for safe embedding in JSON
                            const safeSong = {
                                title: song.title,
                                style: song.style || 'Korean Ballad',
                                created_at: song.created_at,
                                lyrics: song.lyrics,
                                image_url: song.image_url,
                                audio_url: song.audio_url || song.stream_url
                            };
                            return `
                    <div class="flex items-center gap-3 p-2 rounded-lg hover:bg-zinc-700/30 transition cursor-pointer" onclick='studioPlayPanelSong(${JSON.stringify(safeSong).replace(/'/g, "&#39;")})'>
                        <div class="w-10 h-10 rounded-lg bg-zinc-800 flex-shrink-0 flex items-center justify-center overflow-hidden">
                            ${song.image_url
                                    ? `<img src="${song.image_url}" alt="" class="w-full h-full object-cover">`
                                    : `<span class="text-sm">??</span>`
                                }
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium truncate">${escapeHtml(song.title)}</p>
                            <p class="text-xs text-zinc-500">${formatTimeAgo(song.created_at)}</p>
                        </div>
                    </div>
                `}).join('');
                    }
                }
            } catch (err) {
                console.error('Failed to load recent songs:', err);
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text || '';
            return div.innerHTML;
        }

        function formatTimeAgo(dateStr) {
            const date = new Date(dateStr);
            const now = new Date();
            const diff = Math.floor((now - date) / 1000);

            if (diff < 60) return '방금 전';
            if (diff < 3600) return `${Math.floor(diff / 60)}분 전`;
            if (diff < 86400) return `${Math.floor(diff / 3600)}시간 전`;
            if (diff < 604800) return `${Math.floor(diff / 86400)}일 전`;
            return date.toLocaleDateString('ko-KR');
        }

        function buildDownloadFilename(song) {
            const baseTitle = String(song?.title || 'omu-song')
                .replace(/[\\/:*?"<>|]+/g, ' ')
                .trim();
            return `${baseTitle || 'omu-song'}.mp3`;
        }

        function resolveDownloadUrlForModal(song) {
            if (typeof globalPlayer !== 'undefined' && typeof globalPlayer.resolveDownloadUrl === 'function') {
                const resolvedByPlayer = globalPlayer.resolveDownloadUrl(song);
                if (resolvedByPlayer && String(resolvedByPlayer).trim() !== '') {
                    return resolvedByPlayer;
                }
            }
            const id = song?.id ?? song?.song_id ?? null;
            if (id !== null && id !== undefined && String(id).trim() !== '') {
                return `/api/songs.php?action=download&id=${encodeURIComponent(String(id))}`;
            }
            return song?.download_url || song?.audio_url || song?.stream_url || '#';
        }

        // Generate button click - sends raw inputs to backend (customMode:true)
        document.getElementById('generateForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const name = document.getElementById('nameInput').value.trim();
            const categoryId = document.getElementById('selectedCategoryId').value;
            const additionalPrompt = document.getElementById('additionalPromptInput').value.trim();

            if (!name) { alert('사용 목적을 입력해주세요.'); return; }
            if (!categoryId) { alert('왼쪽 메뉴에서 BGM 무드를 선택해주세요.'); return; }

            // BGM page always generates instrumental tracks without vocal/language UI.
            const isInstrumental = true;
            const voice = 'female'; // backend compatibility fallback (instrumental=true takes precedence)
            const lang = 'ko';

            showLoadingModal();
            document.getElementById('generateBtn').disabled = true;

            try {
                const response = await fetch('/api/generate.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        name,
                        category_id: parseInt(categoryId),
                        voice,
                        lang,
                        additional_prompt: additionalPrompt,
                        instrumental: isInstrumental
                    })
                });
                const data = await response.json();
                if (!data.success) throw new Error(data.error || '생성 요청에 실패했습니다.');

                if (typeof MusicTaskManager !== 'undefined') {
                    MusicTaskManager.register(data.taskId, data.title);
                } else {
                    pollTaskStatus(data.taskId, data.title);
                }
            } catch (err) {
                closeLoadingModal();
                document.getElementById('errorMessage').textContent = err.message;
                document.getElementById('errorModal').classList.remove('hidden');
                document.getElementById('generateBtn').disabled = false;
            }
        });

        async function pollTaskStatus(taskId, title) {
            for (let i = 0; i < 360; i++) {
                await new Promise(r => setTimeout(r, 5000));
                try {
                    const res = await fetch('/api/check_status.php?taskId=' + taskId);
                    const sd = await res.json();
                    if (sd.status === 'complete' && sd.success) { showResult(sd); return; }
                    if (sd.status === 'failed') throw new Error(sd.error || '생성 실패');
                } catch (err) {
                    console.error('Polling error:', err);
                    // Only stop if it's a confirmed failure from the API
                    if (err.message.includes('실패') || err.message.includes('failed')) {
                        closeLoadingModal();
                        document.getElementById('errorMessage').textContent = err.message;
                        document.getElementById('errorModal').classList.remove('hidden');
                        document.getElementById('generateBtn').disabled = false;
                        return;
                    }
                }
            }
            closeLoadingModal();
            alert('생성 시간이 길어지고 있습니다. 라이브러리에서 잠시 후 확인해주세요.');
            document.getElementById('generateBtn').disabled = false;
        }

        function showResult(statusData) {
            closeLoadingModal();
            document.getElementById('generateBtn').disabled = false;

            if (statusData.status === 'failed') {
                document.getElementById('errorMessage').textContent = statusData.error || '생성에 실패했습니다.';
                document.getElementById('errorModal').classList.remove('hidden');
                return;
            }

            const rm = document.getElementById('resultModal');
            if (rm) {
                document.getElementById('resultTitle').textContent = statusData.title || '노래 생성 완료';
                document.getElementById('resultCategory').textContent = document.getElementById('selectedCategoryName')?.textContent || '';
                const resultDownload = document.getElementById('resultDownload');
                if (resultDownload) {
                    resultDownload.href = resolveDownloadUrlForModal(statusData);
                    resultDownload.setAttribute('download', buildDownloadFilename(statusData));
                }

                // Lyrics handling
                const lyContainer = document.getElementById('lyricsContainer');
                const lyText = document.getElementById('resultLyrics');
                if (statusData.lyrics && statusData.lyrics.trim()) {
                    lyText.textContent = statusData.lyrics;
                    lyContainer.classList.remove('hidden');
                } else {
                    lyContainer.classList.add('hidden');
                }

                const ri = document.getElementById('resultImage');
                const rp = document.getElementById('resultPlaceholder');
                if (statusData.image_url) {
                    ri.src = statusData.image_url;
                    ri.classList.remove('hidden');
                    rp.classList.add('hidden');
                } else {
                    ri.classList.add('hidden');
                    rp.classList.remove('hidden');
                }
                rm.classList.remove('hidden');
            }
            showToast('음악 생성 완료!', (statusData.title || '노래') + '가 완성되었습니다.');
            if (typeof globalPlayer !== 'undefined') {
                globalPlayer.play({
                    title: statusData.title,
                    audio_url: statusData.audio_url || statusData.stream_url,
                    id: statusData.id ?? statusData.song_id ?? null,
                    song_id: statusData.song_id ?? statusData.id ?? null,
                    download_url: statusData.download_url || '',
                    artist: 'OMU Studio'
                });
            }
            if (typeof loadRecentSongs === 'function') loadRecentSongs();
        }

        function showToast(title, message) {
            const t = document.createElement('div');
            t.className = 'fixed top-4 right-4 z-[200] bg-zinc-900 border border-purple-500/50 rounded-2xl p-4 shadow-2xl shadow-purple-500/20 animate-slide-up max-w-sm';
            t.innerHTML = '<div class="flex items-start gap-3"><div class="w-10 h-10 rounded-xl bg-gradient-to-br from-purple-500 to-pink-500 flex items-center justify-center flex-shrink-0"><svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg></div><div class="flex-1 min-w-0"><p class="font-bold text-sm">' + title + '</p><p class="text-xs text-zinc-400 mt-1">' + message + '</p></div><button onclick="this.closest(\'div.fixed\').remove()" class="text-zinc-500 hover:text-white"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button></div>';
            document.body.appendChild(t);
            setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity 0.5s'; setTimeout(() => t.remove(), 500); }, 8000);
        }

        // Listen for MusicTaskManager completion
        if (typeof MusicTaskManager !== 'undefined') {
            MusicTaskManager.onComplete((statusData) => { showResult(statusData); });
        }
        let loadingAutoCloseTimer = null;
        let loadingCountdownTimer = null;

        function showLoadingModal() {
            const modal = document.getElementById('loadingModal');
            const countdownEl = document.getElementById('loadingCountdown');
            if (!modal) return;

            modal.classList.remove('hidden');

            if (loadingAutoCloseTimer) clearTimeout(loadingAutoCloseTimer);
            if (loadingCountdownTimer) clearInterval(loadingCountdownTimer);

            let remaining = 3;
            if (countdownEl) countdownEl.textContent = String(remaining);

            loadingCountdownTimer = setInterval(() => {
                remaining -= 1;
                if (countdownEl) countdownEl.textContent = String(Math.max(remaining, 0));
                if (remaining <= 0 && loadingCountdownTimer) {
                    clearInterval(loadingCountdownTimer);
                    loadingCountdownTimer = null;
                }
            }, 1000);

            loadingAutoCloseTimer = setTimeout(() => {
                closeLoadingModal();
            }, 3000);
        }

        function closeLoadingModal() {
            const modal = document.getElementById('loadingModal');
            if (modal) modal.classList.add('hidden');
            if (loadingAutoCloseTimer) {
                clearTimeout(loadingAutoCloseTimer);
                loadingAutoCloseTimer = null;
            }
            if (loadingCountdownTimer) {
                clearInterval(loadingCountdownTimer);
                loadingCountdownTimer = null;
            }
        }

        function closeResultModal() {
            document.getElementById('resultModal').classList.add('hidden');
        }

        function closeErrorModal() {
            document.getElementById('errorModal').classList.add('hidden');
        }

        function resetForm() {
            document.getElementById('nameInput').value = '';
            document.getElementById('promptInput').value = '';
            document.getElementById('nameInput').focus();
        }

        // Lyrics Info Modal Logic
        function openLyricsInfoModal(song) {
            if (!song) return;

            document.getElementById('lyricsInfoModal').classList.remove('hidden');

            // Populate Data
            document.getElementById('lyricsInfoTitle').textContent = song.title || '제목 없음';
            document.getElementById('lyricsInfoStyle').textContent = song.style || 'Korean Ballad';
            document.getElementById('lyricsInfoDate').textContent = formatTimeAgo(song.created_at);
            document.getElementById('lyricsInfoText').textContent = song.lyrics || '가사가 없습니다.';

            // Image
            const imgEl = document.getElementById('lyricsInfoImage');
            const phEl = document.getElementById('lyricsInfoPlaceholder');
            if (song.image_url) {
                imgEl.src = song.image_url;
                imgEl.classList.remove('hidden');
                phEl.classList.add('hidden');
            } else {
                imgEl.classList.add('hidden');
                phEl.classList.remove('hidden');
            }

            // Buttons
            const downloadBtn = document.getElementById('lyricsInfoDownloadBtn');
            if (downloadBtn) {
                downloadBtn.href = resolveDownloadUrlForModal(song);
                downloadBtn.setAttribute('download', buildDownloadFilename(song));
            }

            const pBtn = document.getElementById('lyricsInfoPlayBtn');
            // Remove old listeners to avoid stacking
            const newBtn = pBtn.cloneNode(true);
            pBtn.parentNode.replaceChild(newBtn, pBtn);

            newBtn.onclick = () => {
                closeLyricsInfoModal();
                if (typeof studioPlayPanelSong === 'function') {
                    studioPlayPanelSong({
                        ...song,
                        download_url: resolveDownloadUrlForModal(song)
                    });
                } else if (typeof globalPlayer !== 'undefined' && globalPlayer && typeof globalPlayer.play === 'function') {
                    globalPlayer.play({
                        ...song,
                        audio_url: song.audio_url || song.stream_url || '',
                        download_url: resolveDownloadUrlForModal(song),
                        artist: song.artist || 'OMU Studio'
                    });
                }
            };
        }

        function closeLyricsInfoModal() {
            document.getElementById('lyricsInfoModal').classList.add('hidden');
        }
    </script>

    <?php include_once __DIR__ . '/../public/includes/site_footer.php'; ?>

<?php include_once __DIR__ . '/../public/includes/player.php'; ?>

    <?php include_once __DIR__ . '/includes/notification_ui.php'; ?>
</body>

</html>
