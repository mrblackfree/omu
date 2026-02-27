<?php

if (!function_exists('studio_layout_h')) {
    function studio_layout_h($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
}

if (!function_exists('studio_layout_initial')) {
    function studio_layout_initial(string $value, string $fallback = 'U'): string
    {
        $value = trim($value);
        if ($value === '') return $fallback;
        return function_exists('mb_substr') ? (string) mb_substr($value, 0, 1) : substr($value, 0, 1);
    }
}

if (!function_exists('studio_song_payload_attr')) {
    function studio_song_payload_attr(array $song): string
    {
        $payload = [
            'id' => $song['id'] ?? null,
            'title' => $song['title'] ?? '제목 없음',
            'audio_url' => $song['audio_url'] ?? '',
            'artist' => $song['user_name'] ?? $song['artist'] ?? 'OMU User',
            'lyrics' => $song['lyrics'] ?? '',
            'image_url' => $song['image_url'] ?? '',
            'is_public' => isset($song['is_public']) ? (int) $song['is_public'] : 1,
        ];
        return studio_layout_h(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}

if (!function_exists('studio_menu_active')) {
    function studio_menu_active(string $active, string $key): bool { return $active === $key; }
}

if (!function_exists('studio_layout_time_ago')) {
    function studio_layout_time_ago($dateValue): string
    {
        if (empty($dateValue)) return '방금 전';
        $timestamp = strtotime((string) $dateValue);
        if (!$timestamp) return '방금 전';
        $diff = time() - $timestamp;
        if ($diff < 60) return '방금 전';
        if ($diff < 3600) return floor($diff / 60) . '분 전';
        if ($diff < 86400) return floor($diff / 3600) . '시간 전';
        if ($diff < 604800) return floor($diff / 86400) . '일 전';
        return date('Y.m.d', $timestamp);
    }
}

if (!function_exists('studio_layout_resolve_user_profile')) {
    function studio_layout_resolve_user_profile(): array
    {
        static $cached = null;
        if ($cached !== null) return $cached;
        $cached = ['id'=>0,'name'=>'','email'=>'','profile_image'=>'','credits'=>0,'plan_name'=>'무료 플랜'];

        $sessionUserId = $_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? null;
        $sessionUserEmail = $_SESSION['user_email'] ?? $_SESSION['admin_user_email'] ?? $_SESSION['admin_email'] ?? '';

        $databasePath = __DIR__ . '/../../app/Core/Database.php';
        if (!file_exists($databasePath)) return $cached;
        require_once $databasePath;
        if (!class_exists('Database')) return $cached;

        $subscriptionPath = __DIR__ . '/../../app/Core/SubscriptionService.php';
        if (file_exists($subscriptionPath)) require_once $subscriptionPath;

        try {
            $db = Database::getInstance()->getConnection();
            $resolvedUserId = (int) ($sessionUserId ?? 0);
            if ($resolvedUserId <= 0 && $sessionUserEmail !== '') {
                $findStmt = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $findStmt->execute([(string) $sessionUserEmail]);
                $foundId = (int) $findStmt->fetchColumn();
                if ($foundId > 0) { $resolvedUserId = $foundId; $_SESSION['admin_user_id'] = $resolvedUserId; }
            }
            if ($resolvedUserId <= 0) return $cached;

            $userStmt = $db->prepare("SELECT id, name, email, profile_image, credits FROM users WHERE id = ? LIMIT 1");
            $userStmt->execute([$resolvedUserId]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            if (!empty($user)) {
                $cached['id'] = (int) ($user['id'] ?? 0);
                $cached['name'] = (string) ($user['name'] ?? '');
                $cached['email'] = (string) ($user['email'] ?? '');
                $cached['profile_image'] = (string) ($user['profile_image'] ?? '');
                $cached['credits'] = (int) ($user['credits'] ?? 0);
            }

            if (class_exists('SubscriptionService')) {
                $benefits = SubscriptionService::getUserBenefits($db, $resolvedUserId, false);
                if (!empty($benefits['is_subscription_active'])) {
                    $planName = trim((string) ($benefits['plan_name'] ?? ''));
                    if ($planName !== '') $cached['plan_name'] = $planName . ' 플랜';
                }
            }
        } catch (Throwable $e) {}
        return $cached;
    }
}

if (!function_exists('studio_layout_menu_items')) {
    function studio_layout_menu_items(): array
    {
        return [
            'create' => ['label' => '테마별 제작', 'href' => '/studio/', 'section' => 'create'],
            'music_creation' => ['label' => '장르별 제작', 'href' => '/studio/music_creation.php', 'section' => 'create'],
            'situation_creation' => ['label' => '상황별 제작', 'href' => '/studio/situation_creation.php', 'section' => 'create'],
            'emotion_creation' => ['label' => '감정별 제작', 'href' => '/studio/emotion_creation.php', 'section' => 'create'],
            'purpose_creation' => ['label' => '목적별 제작', 'href' => '/studio/purpose_creation.php', 'section' => 'create'],
            'library' => ['label' => '내 음악함', 'href' => '/studio/library.php', 'section' => 'account'],
            'explore' => ['label' => '둘러보기', 'href' => '/studio/explore.php', 'section' => 'account'],
            'profile' => ['label' => '프로필', 'href' => '/studio/profile.php', 'section' => 'account'],
            'settings' => ['label' => '설정', 'href' => '/studio/settings.php', 'section' => 'account'],
        ];
    }
}

if (!function_exists('studio_layout_build_absolute_base_url')) {
    function studio_layout_build_absolute_base_url(): string
    {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'omu.co.kr');
        if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443)) return 'https://' . $host;
        if (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false) return 'http://' . $host;
        return 'https://' . $host;
    }
}

if (!function_exists('studio_layout_resolve_invite_data')) {
    function studio_layout_resolve_invite_data(): array
    {
        static $cached = null;
        if ($cached !== null) return $cached;
        $cached = ['invite_code'=>'','invite_link'=>'','reward_credits'=>2];
        $profile = studio_layout_resolve_user_profile();
        $userId = (int) ($profile['id'] ?? 0);
        if ($userId <= 0) return $cached;

        $dbPath = __DIR__ . '/../../app/Core/Database.php';
        $invitePath = __DIR__ . '/../../app/Core/InviteService.php';
        $settingsPath = __DIR__ . '/../../app/Core/Settings.php';
        if (!file_exists($dbPath) || !file_exists($invitePath)) return $cached;
        require_once $dbPath;
        require_once $invitePath;
        if (file_exists($settingsPath)) require_once $settingsPath;
        if (!class_exists('Database') || !class_exists('InviteService')) return $cached;

        try {
            $db = Database::getInstance()->getConnection();
            $code = trim((string) InviteService::getOrCreateInviteCode($db, $userId));
            if ($code !== '') {
                $cached['invite_code'] = $code;
                $cached['invite_link'] = studio_layout_build_absolute_base_url() . '/?ref=' . rawurlencode($code);
            }
            if (class_exists('Settings')) {
                $reward = (int) Settings::get('INVITE_REWARD_CREDITS', 2);
                if ($reward >= 0) $cached['reward_credits'] = $reward;
            }
        } catch (Throwable $e) {}
        return $cached;
    }
}

if (!function_exists('studio_render_desktop_sidebar')) {
    function studio_render_desktop_sidebar(array $opts = []): void
    {
        $active = (string) ($opts['active'] ?? 'create');
        $userName = (string) ($opts['userName'] ?? '사용자');
        $userCredits = $opts['userCredits'] ?? '-';
        $profileImage = (string) ($opts['profileImage'] ?? '');
        $isAdmin = !empty($opts['isAdmin']);
        $showUser = array_key_exists('showUser', $opts) ? (bool) $opts['showUser'] : true;
        $logoutUrl = (string) ($opts['logoutUrl'] ?? '/api/auth/logout.php?redirect=/');

        $resolved = studio_layout_resolve_user_profile();
        if ($userName === '' || $userName === '사용자') $userName = (string) ($resolved['name'] ?? $userName);
        if ($profileImage === '') $profileImage = (string) ($resolved['profile_image'] ?? '');
        if ($userCredits === '-' || $userCredits === null) $userCredits = (int) ($resolved['credits'] ?? 0);
        $userPlanName = (string) ($opts['userPlanName'] ?? ($resolved['plan_name'] ?? '무료 플랜'));
        if ($userPlanName === '') $userPlanName = '무료 플랜';

        $menuItems = studio_layout_menu_items();
        $invite = studio_layout_resolve_invite_data();
        $inviteLink = (string) ($invite['invite_link'] ?? '');
        $inviteRewardCredits = (int) ($invite['reward_credits'] ?? 2);
        ?>
        <aside class="fixed top-0 left-0 bottom-0 w-64 bg-zinc-950 border-r border-zinc-800/50 z-50 hidden lg:flex flex-col">
            <div class="h-16 flex items-center px-5 border-b border-zinc-800/50">
                <a href="/" class="flex items-center gap-2"><img src="/images/omu-logo.png" alt="OMU" class="h-8"><span class="text-lg font-bold bg-gradient-to-r from-purple-400 to-pink-400 bg-clip-text text-transparent">Studio</span></a>
            </div>
            <nav class="flex-1 py-4 px-3 overflow-y-auto">
                <p class="text-xs text-zinc-500 uppercase tracking-wider px-3 mb-3">제작</p>
                <?php foreach ($menuItems as $key => $item): if ($item['section'] !== 'create') continue; $isItemActive = studio_menu_active($active, $key); ?>
                    <a href="<?php echo studio_layout_h($item['href']); ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg mb-1 <?php echo $isItemActive ? 'text-white bg-purple-600/20 border border-purple-500/30' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'; ?>"><?php echo studio_layout_h($item['label']); ?></a>
                <?php endforeach; ?>
                <div class="border-t border-zinc-800/50 my-4"></div>
                <p class="text-xs text-zinc-500 uppercase tracking-wider px-3 mb-3">계정</p>
                <?php foreach ($menuItems as $key => $item): if ($item['section'] !== 'account') continue; $isItemActive = studio_menu_active($active, $key); ?>
                    <a href="<?php echo studio_layout_h($item['href']); ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg mb-1 <?php echo $isItemActive ? 'text-white bg-purple-600/20 border border-purple-500/30' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'; ?>"><?php echo studio_layout_h($item['label']); ?></a>
                <?php endforeach; ?>
                <?php if ($isAdmin): ?><a href="/omu-admin/?page=dashboard" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg mb-1 text-purple-300 hover:text-purple-200 hover:bg-purple-500/10 border border-purple-500/20">관리자</a><?php endif; ?>
                <div class="mt-3 px-3">
                    <div class="rounded-xl border border-amber-400/30 bg-gradient-to-br from-amber-500/10 to-orange-500/10 p-3">
                        <p class="text-[11px] text-amber-200/90 font-semibold">친구 초대</p>
                        <p class="text-[11px] text-zinc-300 mt-1">친구 가입 시 +<?php echo studio_layout_h($inviteRewardCredits); ?> 크레딧</p>
                        <button type="button" class="mt-2 w-full text-xs font-semibold px-2.5 py-2 rounded-lg bg-amber-400/20 hover:bg-amber-400/30 border border-amber-300/30 text-amber-100 transition" onclick="studioCopyInviteLink('<?php echo studio_layout_h($inviteLink); ?>', this)">초대 링크 복사</button>
                    </div>
                </div>
            </nav>
            <?php if ($showUser): ?>
                <div class="p-4 border-t border-zinc-800/50">
                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl bg-zinc-900/70 border border-zinc-800/80 mb-3"><div class="flex-1"><p class="text-[11px] text-zinc-500">잔여 크레딧</p><p id="sidebarCredits" class="text-sm font-bold text-white"><?php echo studio_layout_h($userCredits); ?></p></div><a href="/studio/pricing.php" class="text-xs text-purple-300 hover:text-purple-200">충전</a></div>
                    <div class="flex items-center gap-3">
                        <a href="/studio/profile.php" class="w-10 h-10 rounded-full bg-gradient-to-br from-purple-500 to-pink-500 flex items-center justify-center text-sm font-bold overflow-hidden"><?php if ($profileImage !== ''): ?><img src="<?php echo studio_layout_h($profileImage); ?>" alt="" class="w-full h-full object-cover"><?php else: ?><?php echo studio_layout_h(studio_layout_initial($userName)); ?><?php endif; ?></a>
                        <div class="flex-1 min-w-0"><a href="/studio/profile.php" class="text-sm font-medium truncate hover:text-purple-400 transition block"><?php echo studio_layout_h($userName); ?></a><p class="text-xs text-zinc-500 truncate"><?php echo studio_layout_h($userPlanName); ?></p></div>
                        <a href="<?php echo studio_layout_h($logoutUrl); ?>" class="p-2 rounded-lg text-zinc-400 hover:text-red-400 hover:bg-zinc-800 transition">로그아웃</a>
                    </div>
                </div>
            <?php endif; ?>
        </aside>
        <?php
    }
}

if (!function_exists('studio_render_mobile_shell')) {
    function studio_render_mobile_shell(array $opts = []): void
    {
        $active = (string) ($opts['active'] ?? 'create');
        $isAdmin = !empty($opts['isAdmin']);
        $logoutUrl = (string) ($opts['logoutUrl'] ?? '/api/auth/logout.php?redirect=/');
        $menuItems = studio_layout_menu_items();
        ?>
        <header class="lg:hidden fixed top-0 left-0 right-0 h-14 border-b border-zinc-800 bg-zinc-950/95 backdrop-blur z-50 flex items-center justify-between px-4">
            <a href="/" class="flex items-center gap-2">
                <img src="/images/omu-logo.png" alt="OMU" class="h-7">
                <span class="text-sm font-semibold text-zinc-100">Studio</span>
            </a>
            <button type="button" onclick="toggleMobileMenu()" class="text-zinc-300 hover:text-white">메뉴</button>
        </header>

        <div id="mobileMenu" class="lg:hidden hidden fixed inset-0 z-[70]">
            <div class="absolute inset-0 bg-black/60" onclick="toggleMobileMenu()"></div>
            <nav class="absolute top-0 right-0 h-full w-72 bg-zinc-950 border-l border-zinc-800 p-4 overflow-y-auto">
                <div class="flex items-center justify-between mb-4">
                    <p class="text-sm font-semibold text-zinc-100">메뉴</p>
                    <button type="button" onclick="toggleMobileMenu()" class="text-zinc-400 hover:text-white">닫기</button>
                </div>

                <p class="text-xs text-zinc-500 uppercase tracking-wider px-2 mb-2">제작</p>
                <?php foreach ($menuItems as $key => $item): if ($item['section'] !== 'create') continue; ?>
                    <a href="<?php echo studio_layout_h($item['href']); ?>" class="block px-3 py-2 rounded-lg mb-1 <?php echo studio_menu_active($active, $key) ? 'bg-purple-600/20 text-white' : 'text-zinc-300 hover:bg-zinc-800'; ?>">
                        <?php echo studio_layout_h($item['label']); ?>
                    </a>
                <?php endforeach; ?>

                <div class="border-t border-zinc-800 my-4"></div>
                <p class="text-xs text-zinc-500 uppercase tracking-wider px-2 mb-2">계정</p>
                <?php foreach ($menuItems as $key => $item): if ($item['section'] !== 'account') continue; ?>
                    <a href="<?php echo studio_layout_h($item['href']); ?>" class="block px-3 py-2 rounded-lg mb-1 <?php echo studio_menu_active($active, $key) ? 'bg-purple-600/20 text-white' : 'text-zinc-300 hover:bg-zinc-800'; ?>">
                        <?php echo studio_layout_h($item['label']); ?>
                    </a>
                <?php endforeach; ?>

                <?php if ($isAdmin): ?>
                    <a href="/omu-admin/?page=dashboard" class="block px-3 py-2 rounded-lg mb-1 text-purple-300 hover:bg-zinc-800">관리자</a>
                <?php endif; ?>

                <div class="border-t border-zinc-800 my-4"></div>
                <a href="<?php echo studio_layout_h($logoutUrl); ?>" class="block px-3 py-2 rounded-lg text-red-400 hover:bg-zinc-800">로그아웃</a>
            </nav>
        </div>

        <script>
            if (typeof window.toggleMobileMenu !== 'function') {
                window.toggleMobileMenu = function toggleMobileMenu() {
                    const menu = document.getElementById('mobileMenu');
                    if (!menu) return;
                    menu.classList.toggle('hidden');
                };
            }
        </script>
        <?php
    }
}

if (!function_exists('studio_render_creation_shell_start')) {
    function studio_render_creation_shell_start(array $opts = []): void
    {
        $active = (string) ($opts['active'] ?? 'create');
        $userName = (string) ($opts['userName'] ?? '사용자');
        $profileImage = (string) ($opts['profileImage'] ?? '');
        $userCredits = $opts['userCredits'] ?? '-';
        $userPlanName = (string) ($opts['userPlanName'] ?? '');
        $isAdmin = (bool) ($opts['isAdmin'] ?? false);
        $showUser = array_key_exists('showUser', $opts) ? (bool) $opts['showUser'] : true;
        $logoutUrl = (string) ($opts['logoutUrl'] ?? '/api/auth/logout.php?redirect=/');
        $categoryTitle = (string) ($opts['categoryTitle'] ?? '테마 정하기');
        $bodyClass = (string) ($opts['bodyClass'] ?? 'min-h-screen overflow-x-hidden');
        ?>
        <body class="<?php echo studio_layout_h($bodyClass); ?>">
            <?php
            studio_render_desktop_sidebar([
                'active' => $active,
                'userName' => $userName,
                'profileImage' => $profileImage,
                'userCredits' => $userCredits,
                'userPlanName' => $userPlanName,
                'isAdmin' => $isAdmin,
                'showUser' => $showUser,
                'logoutUrl' => $logoutUrl,
            ]);
            studio_render_mobile_shell([
                'active' => $active,
                'isAdmin' => $isAdmin,
                'logoutUrl' => $logoutUrl,
            ]);
            ?>

            <aside id="categorySidebar" class="fixed top-0 left-0 bottom-0 w-72 bg-zinc-900 border-r border-zinc-800/50 z-[60] lg:z-40 flex flex-col transition-all duration-300 translate-x-[-100%] lg:translate-x-0 lg:left-64">
                <div id="categoryOverlay" onclick="toggleCategorySidebar()" class="lg:hidden fixed inset-0 bg-black/60 backdrop-blur-sm -z-10 opacity-0 pointer-events-none transition-opacity duration-300"></div>
                <div class="h-16 flex items-center justify-between px-6 border-b border-zinc-800/50">
                    <h2 class="font-bold text-zinc-200"><?php echo studio_layout_h($categoryTitle); ?></h2>
                    <button onclick="toggleCategorySidebar()" class="p-1.5 rounded-lg hover:bg-zinc-800 text-zinc-500 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div id="categoryListContainer" class="flex-1 overflow-y-auto px-4 pb-4 pt-0 space-y-4">
                    <div class="animate-pulse space-y-4">
                        <div class="h-8 bg-zinc-800 rounded w-3/4"></div>
                        <div class="h-20 bg-zinc-800 rounded"></div>
                        <div class="h-20 bg-zinc-800 rounded"></div>
                    </div>
                </div>
                <button id="sidebarExpandBtn" onclick="toggleCategorySidebar()" class="hidden lg:flex absolute -right-4 top-24 w-8 h-8 items-center justify-center rounded-full border border-zinc-700 bg-zinc-900 text-zinc-300 shadow-lg opacity-0 pointer-events-none transition">
                    <svg id="collapseIcon" class="w-4 h-4 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>
            </aside>

            <main id="mainContent" class="lg:ml-[544px] min-h-screen pt-14 lg:pt-0 transition-all duration-300 relative overflow-x-hidden">
                <div class="flex flex-col xl:flex-row min-h-screen">
                    <div class="flex-1 min-w-0 p-4 lg:p-8 overflow-y-auto">

            <script>
                if (typeof window.toggleCategorySidebar !== 'function') {
                    window.toggleCategorySidebar = function toggleCategorySidebar() {
                        const sidebar = document.getElementById('categorySidebar');
                        const overlay = document.getElementById('categoryOverlay');
                        const main = document.getElementById('mainContent');
                        if (!sidebar || !main) return;

                        const isDesktop = window.matchMedia('(min-width: 1024px)').matches;
                        if (isDesktop) {
                            const isCollapsed = sidebar.style.transform === 'translateX(-288px)';
                            if (isCollapsed) {
                                sidebar.style.transform = 'translateX(0)';
                                main.classList.add('lg:ml-[544px]');
                                main.classList.remove('lg:ml-64');
                            } else {
                                sidebar.style.transform = 'translateX(-288px)';
                                main.classList.remove('lg:ml-[544px]');
                                main.classList.add('lg:ml-64');
                            }
                            return;
                        }

                        const hidden = sidebar.classList.contains('translate-x-[-100%]');
                        if (hidden) {
                            sidebar.classList.remove('translate-x-[-100%]');
                            sidebar.classList.add('translate-x-0');
                            if (overlay) overlay.classList.remove('opacity-0', 'pointer-events-none');
                        } else {
                            sidebar.classList.remove('translate-x-0');
                            sidebar.classList.add('translate-x-[-100%]');
                            if (overlay) overlay.classList.add('opacity-0', 'pointer-events-none');
                        }
                    };
                }
            </script>
        <?php
    }
}

if (!function_exists('studio_render_creation_shell_end')) {
    function studio_render_creation_shell_end(array $opts = []): void
    {
        $songs = $opts['songs'] ?? [];
        if (!is_array($songs)) $songs = [];
        $userCredits = $opts['userCredits'] ?? '-';
        $panelClass = (string) ($opts['panelClass'] ?? 'hidden xl:block w-80 flex-shrink-0 border-l border-zinc-800/50 bg-zinc-950/50');
        $recentContainerId = (string) ($opts['recentContainerId'] ?? 'recentSongs');
        ?>
                    </div>
                    <?php
                    studio_render_right_panel([
                        'songs' => $songs,
                        'userCredits' => $userCredits,
                        'panelClass' => $panelClass,
                        'recentContainerId' => $recentContainerId,
                    ]);
                    ?>
                </div>
            </main>
        <?php
    }
}

if (!function_exists('studio_render_right_panel')) {
    function studio_render_right_panel(array $opts = []): void
    {
        $songs = $opts['songs'] ?? [];
        if (!is_array($songs)) $songs = [];
        $userCredits = $opts['userCredits'] ?? '-';
        $panelClass = (string) ($opts['panelClass'] ?? 'w-full lg:w-80 border-l border-zinc-800/50 bg-zinc-950/50 hidden xl:block');
        $recentContainerId = (string) ($opts['recentContainerId'] ?? 'recentSongs');
        $invite = studio_layout_resolve_invite_data();
        $inviteLink = (string) ($invite['invite_link'] ?? '');
        $inviteRewardCredits = (int) ($invite['reward_credits'] ?? 2);
        ?>
        <aside class="<?php echo studio_layout_h($panelClass); ?>">
            <div class="p-5 border-b border-zinc-800/50">
                <p class="text-xs text-zinc-500 uppercase tracking-wider">내 상태</p>
                <div class="mt-3 rounded-xl border border-zinc-800 bg-zinc-900/60 p-3">
                    <p class="text-xs text-zinc-500">잔여 크레딧</p>
                    <p id="rightPanelCredits" class="text-2xl font-bold text-purple-300 leading-none mt-1"><?php echo studio_layout_h($userCredits); ?></p>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <a href="/studio/library.php" class="text-xs text-center font-semibold px-2.5 py-2 rounded-lg border border-zinc-700 bg-zinc-900/70 text-zinc-200 hover:bg-zinc-800 transition">내 음악함</a>
                    <a href="/studio/pricing.php" class="text-xs text-center font-semibold px-2.5 py-2 rounded-lg border border-purple-500/30 bg-purple-500/10 text-purple-200 hover:bg-purple-500/20 transition">크레딧 충전</a>
                </div>
                <div class="mt-3 rounded-xl border border-amber-400/30 bg-gradient-to-br from-amber-500/10 to-orange-500/10 p-3">
                    <p class="text-xs font-semibold text-amber-100">친구 초대 보상</p>
                    <p class="text-[11px] text-zinc-300 mt-1">친구 가입 시 +<?php echo studio_layout_h($inviteRewardCredits); ?> 크레딧</p>
                    <button type="button" class="mt-2 w-full text-xs font-semibold px-2.5 py-2 rounded-lg bg-amber-400/20 hover:bg-amber-400/30 border border-amber-300/30 text-amber-100 transition" onclick="studioCopyInviteLink('<?php echo studio_layout_h($inviteLink); ?>', this)">내 초대 링크 복사</button>
                </div>
            </div>

            <div class="p-5">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-semibold text-zinc-200">최근 공개곡</h3>
                    <a href="/studio/explore.php" class="text-xs text-purple-300 hover:text-purple-200">더보기</a>
                </div>
                <div id="<?php echo studio_layout_h($recentContainerId); ?>" class="space-y-2.5">
                    <?php if (empty($songs)): ?>
                        <p class="text-xs text-zinc-500 text-center py-6 rounded-xl border border-dashed border-zinc-800">아직 생성된 공개곡이 없습니다.</p>
                    <?php else: ?>
                        <?php foreach ($songs as $song): ?>
                            <?php $payload = studio_song_payload_attr($song); ?>
                            <button type="button" onclick="studioPlayPanelSong(<?php echo $payload; ?>)" class="w-full text-left flex items-center gap-3 rounded-xl border border-zinc-800 bg-zinc-900/60 hover:bg-zinc-800/70 transition p-2.5">
                                <div class="w-10 h-10 rounded-lg overflow-hidden bg-zinc-800 flex-shrink-0">
                                    <?php if (!empty($song['image_url'])): ?>
                                        <img src="<?php echo studio_layout_h($song['image_url']); ?>" alt="" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <div class="w-full h-full flex items-center justify-center text-zinc-500 text-xs">🎵</div>
                                    <?php endif; ?>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-medium text-zinc-100 truncate"><?php echo studio_layout_h($song['title'] ?? '제목 없음'); ?></p>
                                    <p class="text-[11px] text-zinc-500 truncate"><?php echo studio_layout_h($song['user_name'] ?? 'OMU User'); ?></p>
                                </div>
                                <span class="text-[10px] text-zinc-500 flex-shrink-0"><?php echo studio_layout_h(studio_layout_time_ago($song['created_at'] ?? null)); ?></span>
                            </button>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </aside>

        <script>
            if (typeof window.studioCopyInviteLink !== 'function') {
                window.studioCopyInviteLink = async function studioCopyInviteLink(link, trigger) {
                    const value = String(link || '').trim();
                    if (!value) {
                        if (trigger && trigger.tagName === 'BUTTON') {
                            const prev = trigger.textContent;
                            trigger.textContent = '링크 준비중';
                            setTimeout(function () { trigger.textContent = prev; }, 1200);
                        }
                        return;
                    }
                    try {
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            await navigator.clipboard.writeText(value);
                        } else {
                            const ta = document.createElement('textarea');
                            ta.value = value;
                            ta.setAttribute('readonly', '');
                            ta.style.position = 'absolute';
                            ta.style.left = '-9999px';
                            document.body.appendChild(ta);
                            ta.select();
                            document.execCommand('copy');
                            document.body.removeChild(ta);
                        }
                        if (trigger && trigger.tagName === 'BUTTON') {
                            const prev = trigger.textContent;
                            trigger.textContent = '복사 완료';
                            setTimeout(function () { trigger.textContent = prev; }, 1200);
                        }
                    } catch (e) {
                        window.prompt('초대 링크를 복사하세요', value);
                    }
                };
            }

            if (typeof window.studioPlayPanelSong !== 'function') {
                window.studioPlayPanelSong = function studioPlayPanelSong(song) {
                    if (!song || typeof song !== 'object') return;
                    if (typeof globalPlayer !== 'undefined' && globalPlayer && typeof globalPlayer.play === 'function') {
                        globalPlayer.play(song);
                        return;
                    }
                    if (song.audio_url) window.open(song.audio_url, '_blank', 'noopener');
                };
            }
        </script>
        <?php
    }
}

if (!function_exists('studio_render_theme_notice_modal')) {
    function studio_render_theme_notice_modal(): void { /* no-op */ }
}
