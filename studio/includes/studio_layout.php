<?php

if (!function_exists('studio_layout_h')) {
    function studio_layout_h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('studio_normalize_external_url')) {
    function studio_normalize_external_url(string $raw): string
    {
        $url = trim($raw);
        if ($url === '') {
            return '';
        }

        if (preg_match('#^//#', $url) || preg_match('#^[a-z][a-z0-9+.-]*:#i', $url)) {
            return $url;
        }

        return 'https://' . ltrim($url, '/');
    }
}

if (!function_exists('studio_song_payload_attr')) {
    function studio_song_payload_attr(array $song): string
    {
        $payload = [
            'id' => $song['id'] ?? null,
            'song_id' => $song['song_id'] ?? $song['id'] ?? null,
            'title' => $song['title'] ?? '제목 없음',
            'audio_url' => $song['audio_url'] ?? '',
            'stream_url' => $song['stream_url'] ?? ($song['audio_url'] ?? ''),
            'artist' => $song['user_name'] ?? $song['artist'] ?? 'OMU User',
            'user_name' => $song['user_name'] ?? $song['artist'] ?? 'OMU User',
            'lyrics' => $song['lyrics'] ?? '',
            'image_url' => $song['image_url'] ?? '',
            'style' => $song['style'] ?? '',
            'created_at' => $song['created_at'] ?? '',
            'is_public' => isset($song['is_public']) ? (int) $song['is_public'] : 1
        ];

        return studio_layout_h(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}

if (!function_exists('studio_menu_active')) {
    function studio_menu_active(string $active, string $key): bool
    {
        return $active === $key;
    }
}

if (!function_exists('studio_sidebar_active_map')) {
    function studio_sidebar_active_map(string $active): array
    {
        $keys = [
            'create',
            'music_creation',
            'situation_creation',
            'emotion_creation',
            'purpose_creation',
            'library',
            'playlists',
            'premium_tools',
            'explore',
            'profile',
        ];

        $map = [];
        foreach ($keys as $key) {
            $map[$key] = studio_menu_active($active, $key);
        }

        return $map;
    }
}

if (!function_exists('studio_get_sidebar_settings')) {
    function studio_get_sidebar_settings(): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $settings = [
            'invite_reward_credits' => 2,
            'credit_cost_per_song' => 1,
            'kakao_js_key' => '',
            'studio_openchat_url' => '',
        ];

        $settingsPath = __DIR__ . '/../../app/Core/Settings.php';
        if (file_exists($settingsPath)) {
            require_once $settingsPath;
            if (class_exists('Settings')) {
                $settings['invite_reward_credits'] = max(
                    0,
                    (int) Settings::get('INVITE_REWARD_CREDITS', $settings['invite_reward_credits'])
                );
                $settings['credit_cost_per_song'] = max(
                    0,
                    (int) Settings::get('CREDIT_COST_PER_SONG', $settings['credit_cost_per_song'])
                );
                $settings['kakao_js_key'] = (string) Settings::get('KAKAO_JAVASCRIPT_KEY', '');
                if ($settings['kakao_js_key'] === '') {
                    $settings['kakao_js_key'] = (string) Settings::get('KAKAO_JS_KEY', '');
                }
                $settings['studio_openchat_url'] = trim((string) Settings::get('STUDIO_OPENCHAT_URL', ''));
            }
        }

        if ($settings['kakao_js_key'] === '') {
            $settings['kakao_js_key'] = (string) (getenv('KAKAO_JAVASCRIPT_KEY') ?: getenv('KAKAO_JS_KEY') ?: '');
        }

        $cached = $settings;
        return $cached;
    }
}

if (!function_exists('studio_sidebar_main_menu_items')) {
    function studio_sidebar_main_menu_items(bool $isAdmin = false): array
    {
        return [
            [
                'key' => 'create',
                'href' => '/studio/',
                'label' => '테마별 제작',
                'icon_wrapper_class' => 'flex items-center justify-center w-9 h-9 rounded-xl bg-gradient-to-br from-rose-400 to-amber-300 text-white shadow-lg shadow-rose-500/20 ring-1 ring-white/20',
                'icon_path' => 'M12 4v16m8-8H4',
            ],
            [
                'key' => 'music_creation',
                'href' => '/studio/music_creation.php',
                'label' => '장르별 제작',
                'icon_wrapper_class' => 'flex items-center justify-center w-9 h-9 rounded-xl bg-gradient-to-br from-sky-400 to-blue-400 text-white shadow-lg shadow-sky-500/20 ring-1 ring-white/20',
                'icon_path' => 'M9 19V6l12-3v13M9 10l12-3',
            ],
            [
                'key' => 'situation_creation',
                'href' => '/studio/situation_creation.php',
                'label' => '상황별 제작',
                'icon_wrapper_class' => 'flex items-center justify-center w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-400 to-teal-400 text-white shadow-lg shadow-emerald-500/20 ring-1 ring-white/20',
                'icon_path' => 'M9 20l-5.447-2.724A2 2 0 012 15.382V6.618a2 2 0 011.553-1.894L9 3m0 17l6-3m-6 3V3m6 14l5.447-2.724A2 2 0 0022 12.382V5.618a2 2 0 00-1.553-1.894L15 3m0 14V3',
            ],
            [
                'key' => 'emotion_creation',
                'href' => '/studio/emotion_creation.php',
                'label' => '감정별 제작',
                'icon_wrapper_class' => 'flex items-center justify-center w-9 h-9 rounded-xl bg-gradient-to-br from-fuchsia-400 to-purple-400 text-white shadow-lg shadow-fuchsia-500/20 ring-1 ring-white/20',
                'icon_path' => 'M4.318 6.318a4.5 4.5 0 016.364 0L12 7.636l1.318-1.318a4.5 4.5 0 116.364 6.364L12 20.364 4.318 12.682a4.5 4.5 0 010-6.364z',
            ],
            [
                'key' => 'purpose_creation',
                'href' => '/studio/purpose_creation.php',
                'label' => '목적별 제작',
                'icon_wrapper_class' => 'flex items-center justify-center w-9 h-9 rounded-xl bg-gradient-to-br from-amber-400 to-orange-400 text-white shadow-lg shadow-amber-500/20 ring-1 ring-white/20',
                'icon_path' => 'M9 20l-5.447-2.724A2 2 0 012 15.382V6.618a2 2 0 011.553-1.894L9 3m6 0l5.447 2.724A2 2 0 0122 7.618v7.764a2 2 0 01-1.553 1.894L15 20m-6-17l6 3m0 14V6m-6 14V3',
            ],
            [
                'key' => 'library',
                'href' => '/studio/library.php',
                'requires_auth' => true,
                'label' => '내 음악함',
                'icon_wrapper_class' => 'flex items-center justify-center w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-400 to-purple-400 text-white shadow-lg shadow-purple-500/20 ring-1 ring-white/20',
                'icon_path' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
                'badge_label' => 'MY',
                'badge_class' => 'ml-auto text-[10px] font-semibold px-2 py-1 rounded-full bg-purple-500/20 text-purple-100 border border-purple-300/40',
            ],
            [
                'key' => 'playlists',
                'href' => '/studio/playlists.php',
                'requires_auth' => true,
                'label' => '플레이리스트',
                'icon_wrapper_class' => 'flex items-center justify-center w-9 h-9 rounded-xl bg-gradient-to-br from-cyan-400 to-sky-500 text-white shadow-lg shadow-cyan-500/20 ring-1 ring-white/20',
                'icon_path' => 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01',
            ],
            [
                'key' => 'premium_tools',
                'href' => $isAdmin ? '/studio/premium_tools.php' : '#',
                'label' => '프리미엄툴',
                'mobile_label' => '프리미엄툴',
                'icon_wrapper_class' => 'flex items-center justify-center w-9 h-9 rounded-xl bg-gradient-to-br from-amber-300 to-orange-500 text-white shadow-lg shadow-amber-500/20 ring-1 ring-white/20',
                'icon_path' => 'M13 10V3L4 14h7v7l9-11h-7z',
                'disabled' => !$isAdmin,
                'title' => $isAdmin ? '' : '공개 예정',
                'badge_label' => $isAdmin ? 'ADMIN' : '공개 예정',
                'badge_class' => 'ml-auto text-[10px] font-semibold px-1.5 py-0.5 rounded-full border border-zinc-600/70 text-zinc-300',
            ],
        ];
    }
}

if (!function_exists('studio_sidebar_account_menu_items')) {
    function studio_sidebar_account_menu_items(): array
    {
        return [
            [
                'key' => 'explore',
                'href' => '/studio/explore.php',
                'label' => '공개 음원 듣기',
                'icon_path' => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z',
                'active_class' => 'group flex items-center gap-3 px-3 {padding} rounded-xl mb-1 border border-amber-200/30 bg-amber-200/10 text-amber-100',
                'inactive_class' => 'group flex items-center gap-3 px-3 {padding} rounded-xl mb-1 border border-white/10 bg-white/5 text-zinc-200 hover:bg-white/10 hover:border-white/20 transition',
            ],
            [
                'key' => 'profile',
                'href' => '/studio/profile.php',
                'requires_auth' => true,
                'label' => '프로필',
                'icon_path' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
                'active_class' => 'group flex items-center gap-3 px-3 {padding} rounded-xl mb-1 border border-white/25 bg-white/10 text-white',
                'inactive_class' => 'group flex items-center gap-3 px-3 {padding} rounded-xl mb-1 border border-white/10 bg-white/5 text-zinc-200 hover:bg-white/10 hover:border-white/20 transition',
            ],
        ];
    }
}

if (!function_exists('studio_render_sidebar_main_menu')) {
    function studio_render_sidebar_main_menu(array $activeMap, bool $isMobile = false, bool $isAdmin = false): void
    {
        $paddingClass = $isMobile ? 'py-3' : 'py-2.5';
        $isLoggedIn = !empty($_SESSION['user_id']) || !empty($_SESSION['admin_logged_in']);
        foreach (studio_sidebar_main_menu_items($isAdmin) as $item) {
            $key = (string) ($item['key'] ?? '');
            $label = (string) (($isMobile && isset($item['mobile_label'])) ? $item['mobile_label'] : ($item['label'] ?? ''));
            $href = (string) ($item['href'] ?? '#');
            $isFeatureDisabled = !empty($item['disabled']);
            $requiresAuth = !empty($item['requires_auth']);
            $isAuthRestricted = $requiresAuth && !$isLoggedIn;
            $isDisabled = $isFeatureDisabled || $isAuthRestricted;
            $isActive = !empty($activeMap[$key]);
            $badgeLabel = (string) ($item['badge_label'] ?? '');
            $badgeClass = (string) ($item['badge_class'] ?? '');
            $onClickAttr = '';
            $titleAttr = (string) ($item['title'] ?? '');
            if ($isFeatureDisabled) {
                $onClickAttr = 'return false;';
            } elseif ($isAuthRestricted) {
                $onClickAttr = "if (typeof openStudioAuthModal === 'function') { openStudioAuthModal('로그인 후 이용할 수 있습니다.'); } return false;";
                $titleAttr = '로그인 후 이용할 수 있습니다.';
            }
            ?>
            <a href="<?php echo $isDisabled ? '#' : studio_layout_h($href); ?>" <?php if ($isDisabled): ?>onclick="<?php echo studio_layout_h($onClickAttr); ?>"
                    aria-disabled="true" title="<?php echo studio_layout_h($titleAttr); ?>" <?php endif; ?> class="<?php
                             if ($isFeatureDisabled) {
                                 echo 'group flex items-center gap-3 px-3 ' . $paddingClass . ' rounded-lg mb-1 text-zinc-500 opacity-80 cursor-not-allowed';
                             } elseif ($isActive) {
                                 echo 'group flex items-center gap-3 px-3 ' . $paddingClass . ' rounded-lg mb-1 text-white font-semibold';
                             } else {
                                 echo 'group flex items-center gap-3 px-3 ' . $paddingClass . ' rounded-lg mb-1 text-zinc-400 hover:text-white transition';
                             }
                             ?>">
                <span class="<?php echo studio_layout_h((string) ($item['icon_wrapper_class'] ?? '')); ?>">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="<?php echo studio_layout_h((string) ($item['icon_path'] ?? '')); ?>" />
                    </svg>
                </span>
                <span class="<?php echo $isActive && !$isDisabled ? 'font-semibold' : 'font-medium'; ?>">
                    <?php echo studio_layout_h($label); ?>
                </span>
                <?php if ($badgeLabel !== ''): ?>
                    <span class="<?php echo studio_layout_h($badgeClass); ?>"><?php echo studio_layout_h($badgeLabel); ?></span>
                <?php endif; ?>
            </a>
            <?php
        }
    }
}

if (!function_exists('studio_render_sidebar_account_menu')) {
    function studio_render_sidebar_account_menu(array $activeMap, bool $isMobile = false): void
    {
        $paddingClass = $isMobile ? 'py-3' : 'py-2.5';
        $isLoggedIn = !empty($_SESSION['user_id']) || !empty($_SESSION['admin_logged_in']);
        foreach (studio_sidebar_account_menu_items() as $item) {
            $key = (string) ($item['key'] ?? '');
            $href = (string) ($item['href'] ?? '#');
            $requiresAuth = !empty($item['requires_auth']);
            $isAuthRestricted = $requiresAuth && !$isLoggedIn;
            $isActive = !empty($activeMap[$key]);
            $activeClass = str_replace('{padding}', $paddingClass, (string) ($item['active_class'] ?? ''));
            $inactiveClass = str_replace('{padding}', $paddingClass, (string) ($item['inactive_class'] ?? ''));
            $onClickAttr = '';
            $titleAttr = '';
            if ($isAuthRestricted) {
                $onClickAttr = "if (typeof openStudioAuthModal === 'function') { openStudioAuthModal('로그인 후 이용할 수 있습니다.'); } return false;";
                $titleAttr = '로그인 후 이용할 수 있습니다.';
            }
            $finalClass = $isActive
                ? ($activeClass !== '' ? $activeClass : 'group flex items-center gap-3 px-3 ' . $paddingClass . ' rounded-xl mb-1 border border-amber-200/30 bg-amber-200/10 text-amber-100')
                : ($inactiveClass !== '' ? $inactiveClass : 'group flex items-center gap-3 px-3 ' . $paddingClass . ' rounded-xl mb-1 border border-white/10 bg-white/5 text-zinc-200 hover:bg-white/10 hover:border-white/20 transition');
            ?>
            <a href="<?php echo studio_layout_h($isAuthRestricted ? '#' : $href); ?>" <?php if ($isAuthRestricted): ?>onclick="<?php echo studio_layout_h($onClickAttr); ?>"
                    aria-disabled="true" title="<?php echo studio_layout_h($titleAttr); ?>" <?php endif; ?>
                class="<?php echo studio_layout_h($finalClass); ?>">
                <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-white/5 text-amber-200 ring-1 ring-white/10">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="<?php echo studio_layout_h((string) ($item['icon_path'] ?? '')); ?>" />
                    </svg>
                </span>
                <span class="<?php echo $isActive ? 'font-semibold' : 'font-medium'; ?>">
                    <?php echo studio_layout_h((string) ($item['label'] ?? '')); ?>
                </span>
            </a>
            <?php
        }
    }
}

if (!function_exists('studio_render_sidebar_community_button')) {
    function studio_render_sidebar_community_button(bool $isMobile = false): void
    {
        $paddingClass = $isMobile ? 'py-3' : 'py-2.5';
        $onClick = $isMobile ? 'openCommunityModal(); toggleMobileMenu();' : 'openCommunityModal()';
        ?>
        <button type="button" onclick="<?php echo studio_layout_h($onClick); ?>"
            class="w-full group flex items-center gap-3 px-3 <?php echo $paddingClass; ?> rounded-xl mb-1 border border-white/10 bg-white/5 text-zinc-200 hover:bg-white/10 hover:border-white/20 transition">
            <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-white/5 text-amber-200 ring-1 ring-white/10">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-1l-3 3v-3H9a2 2 0 01-2-2v-1M13 6H7a2 2 0 00-2 2v6a2 2 0 002 2h1l3 3v-3h2a2 2 0 002-2V8a2 2 0 00-2-2z" />
                </svg>
            </span>
            <span class="font-medium">커뮤니티</span>
            <span
                class="ml-auto text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-100 border border-amber-300/30">NEW</span>
        </button>
        <?php
    }
}

if (!function_exists('studio_render_sidebar_admin_link')) {
    function studio_render_sidebar_admin_link(bool $isMobile = false): void
    {
        $paddingClass = $isMobile ? 'py-3' : 'py-2.5';
        ?>
        <a href="/omu-admin/?page=dashboard"
            class="sidebar-link flex items-center gap-3 px-3 <?php echo $paddingClass; ?> rounded-lg mb-1 text-purple-400 hover:text-purple-300 hover:bg-purple-500/10 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
            </svg>
            <span>관리자</span>
        </a>
        <?php
    }
}

if (!function_exists('studio_render_sidebar_invite_reward_button')) {
    function studio_render_sidebar_invite_reward_button(int $inviteRewardCredits): void
    {
        ?>
        <button type="button" onclick="openInviteRewardModal()" class="group relative w-full mb-3 text-left">
            <div
                class="absolute inset-0 rounded-2xl bg-gradient-to-r from-rose-300/25 via-amber-200/10 to-sky-300/25 blur-lg opacity-70 group-hover:opacity-100 transition">
            </div>
            <div
                class="relative flex items-center gap-3 px-3 py-3 rounded-2xl border border-white/10 bg-white/5 hover:bg-white/10 transition">
                <div
                    class="w-11 h-11 rounded-xl bg-gradient-to-br from-rose-200/80 to-amber-100/70 text-rose-700 flex items-center justify-center shadow-lg shadow-amber-200/20 ring-1 ring-white/40">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7a4 4 0 108 0 4 4 0 00-8 0zM2 21a8 8 0 0116 0H2z" />
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-white">초대 리워드</p>
                    <p class="text-xs text-zinc-400">신규 가입 1명당 +<?php echo studio_layout_h($inviteRewardCredits); ?> 크레딧</p>
                </div>
                <span
                    class="text-[10px] font-semibold px-2 py-1 rounded-full bg-white/10 text-amber-100 border border-white/10">+<?php echo studio_layout_h($inviteRewardCredits); ?></span>
            </div>
        </button>
        <?php
    }
}

if (!function_exists('studio_render_sidebar_user_card')) {
    function studio_render_sidebar_user_card(array $opts = []): void
    {
        $userName = (string) ($opts['userName'] ?? '사용자');
        $userCredits = $opts['userCredits'] ?? '-';
        $profileImage = (string) ($opts['profileImage'] ?? '');
        $logoutUrl = (string) ($opts['logoutUrl'] ?? '/api/auth/logout.php?redirect=/');
        $creditElementId = (string) ($opts['creditElementId'] ?? '');
        ?>
        <div class="flex items-center gap-2 px-3 py-2 rounded-lg bg-zinc-800/50 mb-3">
            <svg class="w-5 h-5 text-purple-400" fill="currentColor" viewBox="0 0 24 24">
                <path
                    d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm.31-8.86c-1.77-.45-2.34-.94-2.34-1.67 0-.84.79-1.43 2.1-1.43 1.38 0 1.9.66 1.94 1.64h1.71c-.05-1.34-.87-2.57-2.49-2.97V5H10.9v1.69c-1.51.32-2.72 1.3-2.72 2.81 0 1.79 1.49 2.69 3.66 3.21 1.95.46 2.34 1.15 2.34 1.87 0 .53-.39 1.39-2.1 1.39-1.6 0-2.23-.72-2.32-1.64H8.04c.1 1.7 1.36 2.66 2.86 2.97V19h2.34v-1.67c1.52-.29 2.72-1.16 2.73-2.77-.01-2.2-1.9-2.96-3.66-3.42z" />
            </svg>
            <div class="flex-1">
                <p class="text-xs text-zinc-500">잔여 크레딧</p>
                <p <?php if ($creditElementId !== ''): ?>id="<?php echo studio_layout_h($creditElementId); ?>" <?php endif; ?>class="text-sm font-bold text-white"><?php echo studio_layout_h($userCredits); ?></p>
            </div>
            <a href="/studio/pricing.php" class="text-xs text-purple-400 hover:text-purple-300">충전</a>
        </div>

        <div class="flex items-center gap-3">
            <a href="/studio/profile.php"
                class="w-10 h-10 rounded-full bg-gradient-to-br from-purple-500 to-pink-500 flex items-center justify-center text-sm font-bold hover:opacity-80 transition flex-shrink-0 overflow-hidden">
                <?php if ($profileImage !== ''): ?>
                    <img src="<?php echo studio_layout_h($profileImage); ?>" alt="" class="w-full h-full object-cover">
                <?php else: ?>
                    <?php echo studio_layout_h(mb_substr($userName, 0, 1)); ?>
                <?php endif; ?>
            </a>
            <div class="flex-1 min-w-0">
                <a href="/studio/profile.php"
                    class="text-sm font-medium truncate hover:text-purple-400 transition block"><?php echo studio_layout_h($userName); ?></a>
                <p class="text-xs text-zinc-500">무료 플랜</p>
            </div>
            <a href="/studio/settings.php" class="p-2 rounded-lg text-zinc-400 hover:text-white hover:bg-zinc-800 transition"
                title="설정">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </a>
            <a href="<?php echo studio_layout_h($logoutUrl); ?>"
                class="p-2 rounded-lg text-zinc-400 hover:text-red-400 hover:bg-zinc-800 transition" title="로그아웃">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
            </a>
        </div>
        <?php
    }
}

if (!function_exists('studio_layout_time_ago')) {
    function studio_layout_time_ago($dateValue): string
    {
        if (empty($dateValue)) {
            return '방금 전';
        }

        $timestamp = strtotime((string) $dateValue);
        if (!$timestamp) {
            return '방금 전';
        }

        $diff = time() - $timestamp;
        if ($diff < 60)
            return '방금 전';
        if ($diff < 3600)
            return floor($diff / 60) . '분 전';
        if ($diff < 86400)
            return floor($diff / 3600) . '시간 전';
        if ($diff < 604800)
            return floor($diff / 86400) . '일 전';
        return date('Y.m.d', $timestamp);
    }
}

if (!function_exists('studio_render_desktop_sidebar')) {
    function studio_render_desktop_sidebar(array $opts = []): void
    {
        $active = (string) ($opts['active'] ?? 'create');
        $userName = (string) ($opts['userName'] ?? '사용자');
        $userCredits = $opts['userCredits'] ?? '-';
        $profileImage = (string) ($opts['profileImage'] ?? '');
        $isLoggedIn = !empty($_SESSION['user_id']) || !empty($_SESSION['admin_logged_in']);
        $isAdmin = !empty($opts['isAdmin']);
        $showUser = array_key_exists('showUser', $opts) ? (bool) $opts['showUser'] : true;
        if (!$isLoggedIn) {
            $showUser = false;
        }
        $logoutUrl = (string) ($opts['logoutUrl'] ?? '/api/auth/logout.php?redirect=/');

        $activeMap = studio_sidebar_active_map($active);
        $sidebarSettings = studio_get_sidebar_settings();
        $inviteRewardCredits = (int) ($sidebarSettings['invite_reward_credits'] ?? 2);
        $creditCostPerSong = (int) ($sidebarSettings['credit_cost_per_song'] ?? 1);
        $kakaoJsKey = (string) ($sidebarSettings['kakao_js_key'] ?? '');

        $inviteCode = '';
        $inviteOwnerId = 0;
        if (!empty($_SESSION['user_id'])) {
            $inviteOwnerId = (int) $_SESSION['user_id'];
        } elseif (!empty($_SESSION['admin_id'])) {
            $inviteOwnerId = (int) $_SESSION['admin_id'];
        }

        if ($inviteOwnerId > 0) {
            $databasePath = __DIR__ . '/../../app/Core/Database.php';
            $inviteServicePath = __DIR__ . '/../../app/Core/InviteService.php';
            if (file_exists($databasePath) && file_exists($inviteServicePath)) {
                require_once $databasePath;
                require_once $inviteServicePath;
                if (class_exists('Database') && class_exists('InviteService')) {
                    try {
                        $inviteDb = Database::getInstance()->getConnection();
                        $inviteCode = InviteService::getOrCreateInviteCode($inviteDb, $inviteOwnerId);
                    } catch (Throwable $e) {
                        $inviteCode = '';
                    }
                }
            }
            if ($inviteCode === '') {
                $inviteCode = (string) $inviteOwnerId;
            }
        }

        $invitePath = $inviteCode !== '' ? '/i/' . rawurlencode($inviteCode) : '/';
        if (!empty($_SERVER['HTTP_HOST'])) {
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
            $inviteLink = $protocol . $_SERVER['HTTP_HOST'] . $invitePath;
        } else {
            $inviteLink = $invitePath;
        }

        $pendingInviteRef = trim((string) ($_SESSION['pending_invite_ref'] ?? ($_COOKIE['omu_invite_ref'] ?? '')));
        $inviteRefQuery = '';
        if ($pendingInviteRef !== '' && preg_match('/^[A-Za-z0-9]{1,24}$/', $pendingInviteRef)) {
            $inviteRefQuery = '&ref=' . rawurlencode($pendingInviteRef);
        }
        $googleLoginUrl = '/api/auth/login.php?provider=google' . $inviteRefQuery;
        $kakaoLoginUrl = '/api/auth/login.php?provider=kakao' . $inviteRefQuery;
        $naverLoginUrl = '/api/auth/login.php?provider=naver' . $inviteRefQuery;

        if (!defined('OMU_I18N_SCRIPT_PRINTED')) {
            define('OMU_I18N_SCRIPT_PRINTED', true);
            $i18nClientPath = __DIR__ . '/../../js/i18n-client.js';
            if (is_file($i18nClientPath)) {
                echo "<script>\n" . file_get_contents($i18nClientPath) . "\n</script>\n";
            } else {
                echo '<script defer src="/js/i18n-client.js"></script>';
            }
        }
        ?>
        <aside
            class="fixed top-0 left-0 bottom-0 w-64 bg-zinc-950 border-r border-zinc-800/50 z-50 flex flex-col hidden lg:flex">
            <div class="h-16 flex items-center justify-between px-5 border-b border-zinc-800/50">
                <a href="/" class="flex items-center gap-2">
                    <img src="/images/omu-logo.png" alt="OMU" class="h-8">
                    <span
                        class="text-lg font-bold bg-gradient-to-r from-purple-400 to-pink-400 bg-clip-text text-transparent">Studio</span>
                </a>
                <div data-omu-lang-switcher data-i18n-ignore="1">
                    <label class="inline-flex items-center">
                        <select data-omu-lang-select onchange="window.__omuHandleLanguageChange && window.__omuHandleLanguageChange(this.value)" class="h-9 rounded-full border border-white/25 bg-black/30 px-3 text-xs text-white backdrop-blur-sm focus:outline-none focus:ring-2 focus:ring-indigo-400" aria-label="Language">
                            <option value="ko">한국어</option>
                            <option value="en">English</option>
                        </select>
                    </label>
                </div>
            </div>

            <nav class="flex-1 py-4 px-3 overflow-y-auto">
                <p class="text-xs text-zinc-500 uppercase tracking-wider px-3 mb-3">메뉴</p>
                <?php studio_render_sidebar_main_menu($activeMap, false, $isAdmin); ?>

                <div class="border-t border-zinc-800/50 my-4"></div>

                <p class="text-xs text-zinc-500 uppercase tracking-wider px-3 mb-3">계정</p>
                <?php studio_render_sidebar_account_menu($activeMap, false); ?>
                <?php studio_render_sidebar_community_button(false); ?>

                <?php if ($isAdmin): ?>
                    <?php studio_render_sidebar_admin_link(false); ?>
                <?php endif; ?>
            </nav>

            <?php if ($showUser): ?>
                <div class="p-4 border-t border-zinc-800/50">
                    <?php studio_render_sidebar_invite_reward_button($inviteRewardCredits); ?>
                    <?php
                    studio_render_sidebar_user_card([
                        'userName' => $userName,
                        'userCredits' => $userCredits,
                        'profileImage' => $profileImage,
                        'logoutUrl' => $logoutUrl,
                        'creditElementId' => 'sidebarCredits',
                    ]);
                    ?>
                </div>
            <?php else: ?>
                <div class="p-4 border-t border-zinc-800/50 space-y-2">
                    <button type="button" onclick="openStudioAuthModal('로그인 후 스튜디오 기능을 이용할 수 있습니다.')"
                        class="w-full px-4 py-2.5 rounded-xl bg-gradient-to-r from-fuchsia-500 via-purple-500 to-indigo-500 text-white text-sm font-semibold shadow-[0_10px_28px_rgba(168,85,247,0.38)] hover:opacity-95 hover:shadow-[0_14px_34px_rgba(168,85,247,0.46)] transition">
                        시작하기
                    </button>
                </div>
            <?php endif; ?>
        </aside>

        <div id="inviteRewardModal" class="fixed inset-0 z-[120] hidden">
            <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="closeInviteRewardModal()"></div>
            <div class="relative flex items-center justify-center min-h-screen p-4">
                <div
                    class="relative w-full max-w-lg overflow-hidden rounded-3xl border border-white/10 bg-zinc-950/90 shadow-2xl">
                    <div class="absolute inset-0 bg-gradient-to-br from-rose-200/10 via-transparent to-sky-200/10"></div>
                    <div class="relative p-6 space-y-5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-xs uppercase tracking-[0.3em] text-rose-200/70 mb-2">Invite Rewards</p>
                                <h3 class="text-xl font-semibold text-white">초대 보상 프로그램</h3>
                                <p class="text-sm text-zinc-400 mt-1">고급스러운 초대 경험으로 크레딧을 적립하세요.</p>
                            </div>
                            <button type="button" onclick="closeInviteRewardModal()"
                                class="w-9 h-9 rounded-full bg-white/5 hover:bg-white/10 flex items-center justify-center text-zinc-300 hover:text-white transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <div class="rounded-2xl border border-white/10 bg-white/5 p-4 space-y-2">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-semibold text-white">보상 기준</p>
                                <span
                                    class="text-sm font-semibold text-amber-100"><?php echo studio_layout_h($inviteRewardCredits); ?>
                                    크레딧</span>
                            </div>
                            <p class="text-xs text-zinc-400">초대 링크로 가입한 신규 회원이 첫 곡 생성 완료 시 자동 지급됩니다.</p>
                            <p class="text-[11px] text-zinc-500">곡 생성 1회당 <?php echo studio_layout_h($creditCostPerSong); ?>
                                크레딧이 사용됩니다. 운영 정책에 따라 기준은 변경될 수 있습니다.</p>
                        </div>

                        <div class="grid grid-cols-1 gap-3">
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-4 flex items-center gap-3">
                                <div
                                    class="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-200/80 to-amber-100/60 flex items-center justify-center text-rose-700">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M17 8h2a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V10a2 2 0 012-2h2" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 12V3m0 0l3 3m-3-3L9 6" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-white">초대 링크 공유</p>
                                    <p class="text-xs text-zinc-400">나만의 링크를 복사해서 친구에게 보내세요.</p>
                                </div>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-4 flex items-center gap-3">
                                <div
                                    class="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-200/80 to-indigo-100/60 flex items-center justify-center text-sky-700">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12l2 2 4-4m5 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-white">가입 + 첫 곡 생성</p>
                                    <p class="text-xs text-zinc-400">초대받은 친구가 첫 곡을 만들면 보상이 확정됩니다.</p>
                                </div>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-4 flex items-center gap-3">
                                <div
                                    class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-200/80 to-teal-100/60 flex items-center justify-center text-emerald-700">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 14l2 2 4-4M12 6v6" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 6a6 6 0 016 6c0 4-6 8-6 8s-6-4-6-8a6 6 0 016-6z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-white">보상 자동 적립</p>
                                    <p class="text-xs text-zinc-400">기준 충족 시 크레딧이 바로 반영됩니다.</p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-white/10 bg-white/5 p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-semibold text-white">내 초대 링크</p>
                                <span class="text-xs text-zinc-400">공유 가능</span>
                            </div>
                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                                <input id="inviteLinkInput" type="text" readonly
                                    value="<?php echo studio_layout_h($inviteLink); ?>"
                                    class="w-full min-w-0 sm:flex-1 px-3 py-2 rounded-xl bg-zinc-900 border border-zinc-700 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-rose-300/40">
                                <button type="button" onclick="shareInviteToKakao()"
                                    class="w-full sm:w-auto px-4 py-2 rounded-xl bg-[#FEE500] text-[#181600] text-sm font-semibold hover:bg-[#FADA0A] transition">
                                    카카오톡
                                </button>
                                <button type="button" onclick="shareInviteLink()"
                                    class="w-full sm:w-auto px-4 py-2 rounded-xl bg-gradient-to-r from-rose-300/70 to-amber-200/70 text-rose-900 text-sm font-semibold hover:opacity-90 transition">
                                    공유하기
                                </button>
                            </div>
                            <p id="inviteCopyStatus" class="text-xs text-zinc-400">카카오톡 전송 또는 공유하기로 친구에게 전달해 보세요.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="studioAuthModal" class="fixed inset-0 z-[125] hidden">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_top,rgba(244,114,182,0.22),rgba(9,9,11,0.92)_45%,rgba(2,6,23,0.97)_100%)] backdrop-blur-md transition-opacity"
                onclick="closeStudioAuthModal()"></div>
            <div class="relative flex min-h-screen items-center justify-center p-4 sm:p-6">
                <div class="relative w-full max-w-md overflow-hidden rounded-3xl border border-white/15 bg-zinc-950/90 shadow-[0_30px_80px_rgba(2,6,23,0.78)]">
                    <div class="pointer-events-none absolute -top-24 left-1/2 h-56 w-56 -translate-x-1/2 rounded-full bg-fuchsia-300/20 blur-3xl"></div>
                    <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-fuchsia-300/90 to-transparent"></div>
                    <button type="button" onclick="closeStudioAuthModal()"
                        class="absolute top-4 right-4 z-10 w-9 h-9 rounded-full bg-white/5 hover:bg-white/10 flex items-center justify-center text-zinc-300 hover:text-white transition"
                        aria-label="닫기">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>

                    <div class="relative p-6 sm:p-7">
                        <p class="inline-flex items-center rounded-full border border-fuchsia-200/35 bg-fuchsia-300/10 px-3 py-1 text-[11px] font-semibold tracking-[0.22em] text-fuchsia-100">
                            START
                        </p>
                        <h3 class="mt-4 text-2xl font-bold tracking-tight text-white">로그인 / 회원가입</h3>
                        <p id="studioAuthModalMessage" class="mt-2 text-sm leading-relaxed text-zinc-300">노래 생성과 문의하기는 회원 전용 기능입니다.</p>

                        <div class="mt-6 space-y-3">
                            <a href="<?php echo studio_layout_h($googleLoginUrl); ?>" target="_top" data-shell-top-nav="1"
                                class="group w-full inline-flex items-center justify-center gap-2 rounded-xl border border-white/20 bg-white text-zinc-900 py-3 px-4 text-sm font-semibold hover:bg-zinc-100 transition shadow-sm">
                                <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" aria-hidden="true">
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
                            </a>
                            <a href="<?php echo studio_layout_h($kakaoLoginUrl); ?>" target="_top" data-shell-top-nav="1"
                                class="group w-full inline-flex items-center justify-center gap-2 rounded-xl border border-[#ddcb00] bg-[#FEE500] text-[#181600] py-3 px-4 text-sm font-semibold hover:bg-[#f8dd00] transition shadow-sm">
                                <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path
                                        d="M12 3c-4.97 0-9 3.185-9 7.115 0 2.557 1.706 4.8 4.267 6.059-1.28 4.697-.132 4.39 3.024 2.302.554.085 1.118.128 1.693.128 4.97 0 9-3.186 9-7.119C21 6.185 16.97 3 12 3" />
                                </svg>
                                <span>카카오로 시작하기</span>
                            </a>
                            <a href="<?php echo studio_layout_h($naverLoginUrl); ?>" target="_top" data-shell-top-nav="1"
                                class="group w-full inline-flex items-center justify-center gap-2 rounded-xl border border-[#03a44c] bg-[#03C75A] text-white py-3 px-4 text-sm font-semibold hover:bg-[#02b350] transition shadow-sm">
                                <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M16.273 12.845L7.376 0H0v24h7.727V11.155L16.624 24H24V0h-7.727v12.845z" />
                                </svg>
                                <span>네이버로 시작하기</span>
                            </a>
                        </div>

                        <p class="mt-4 text-xs text-zinc-400">3초 만에 시작하고, 원하는 스타일의 노래를 바로 만들 수 있어요.</p>
                    </div>
                </div>
            </div>
        </div>

        <script>
            const INVITE_KAKAO_JS_KEY = <?= json_encode($kakaoJsKey, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
            window.__STUDIO_IS_LOGGED_IN = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;
            let inviteKakaoReady = false;
            let inviteKakaoSdkLoadingPromise = null;
            const STUDIO_AUTH_DEFAULT_MESSAGE = '노래 생성과 문의하기는 회원 전용 기능입니다.';
            const TRACKED_MODAL_IDS = ['inviteRewardModal', 'studioAuthModal', 'communityModal', 'studioThemeNoticeModal'];

            function getInviteLinkValue() {
                const input = document.getElementById('inviteLinkInput');
                if (!input) return '';
                return String(input.value || '').trim();
            }

            function normalizeShareUrl(rawUrl) {
                try {
                    const parsed = new URL(String(rawUrl || '').trim(), window.location.origin);
                    const host = (parsed.hostname || '').toLowerCase();
                    const isLocalHost = host === 'localhost' || host === '127.0.0.1' || host === '::1' || host.endsWith('.local');
                    if (parsed.protocol === 'http:' && !isLocalHost) {
                        parsed.protocol = 'https:';
                    }
                    return parsed.toString();
                } catch (err) {
                    return '';
                }
            }

            function setInviteShareStatus(message) {
                const status = document.getElementById('inviteCopyStatus');
                if (status) status.textContent = message;
            }

            function restoreBodyOverflowIfNoModalOpen() {
                const hasVisibleModal = TRACKED_MODAL_IDS.some((id) => {
                    const node = document.getElementById(id);
                    return !!node && !node.classList.contains('hidden');
                });
                if (hasVisibleModal) {
                    return;
                }
                if (Object.prototype.hasOwnProperty.call(document.body.dataset, 'modalPrevOverflow')) {
                    document.body.style.overflow = document.body.dataset.modalPrevOverflow;
                    delete document.body.dataset.modalPrevOverflow;
                    return;
                }
                document.body.style.overflow = '';
            }

            function loadInviteKakaoSdk() {
                if (window.Kakao) {
                    return Promise.resolve(true);
                }
                if (inviteKakaoSdkLoadingPromise) {
                    return inviteKakaoSdkLoadingPromise;
                }
                inviteKakaoSdkLoadingPromise = new Promise((resolve, reject) => {
                    const existing = document.getElementById('inviteKakaoSdk');
                    if (existing) {
                        existing.addEventListener('load', () => resolve(true), { once: true });
                        existing.addEventListener('error', () => reject(new Error('Kakao SDK load failed')), { once: true });
                        return;
                    }

                    const script = document.createElement('script');
                    script.id = 'inviteKakaoSdk';
                    script.src = 'https://developers.kakao.com/sdk/js/kakao.min.js';
                    script.onload = () => resolve(true);
                    script.onerror = () => reject(new Error('Kakao SDK load failed'));
                    document.head.appendChild(script);
                });
                return inviteKakaoSdkLoadingPromise;
            }

            async function initInviteKakaoShare() {
                if (inviteKakaoReady && window.Kakao && window.Kakao.isInitialized()) {
                    return true;
                }
                if (!INVITE_KAKAO_JS_KEY) {
                    return false;
                }
                try {
                    await loadInviteKakaoSdk();
                    if (!window.Kakao) {
                        return false;
                    }
                    if (!window.Kakao.isInitialized()) {
                        window.Kakao.init(INVITE_KAKAO_JS_KEY);
                    }
                    inviteKakaoReady = window.Kakao.isInitialized();
                    return inviteKakaoReady;
                } catch (err) {
                    console.error('Invite Kakao SDK init failed:', err);
                    return false;
                }
            }

            if (typeof window.openModal !== 'function') {
                window.openModal = function openModal(modalId) {
                    const modal = document.getElementById(modalId);
                    if (!modal) return;
                    if (!Object.prototype.hasOwnProperty.call(document.body.dataset, 'modalPrevOverflow')) {
                        document.body.dataset.modalPrevOverflow = document.body.style.overflow || '';
                    }
                    modal.classList.remove('hidden');
                    document.body.style.overflow = 'hidden';
                };
            }
            if (typeof window.closeModal !== 'function') {
                window.closeModal = function closeModal(modalId) {
                    const modal = document.getElementById(modalId);
                    if (modal) modal.classList.add('hidden');
                    restoreBodyOverflowIfNoModalOpen();
                };
            }
            if (typeof window.openInviteRewardModal !== 'function') {
                window.openInviteRewardModal = function openInviteRewardModal() {
                    if (typeof window.openModal === 'function') {
                        window.openModal('inviteRewardModal');
                    } else {
                        const modal = document.getElementById('inviteRewardModal');
                        if (modal) modal.classList.remove('hidden');
                    }
                    const input = document.getElementById('inviteLinkInput');
                    if (input) {
                        const normalized = normalizeShareUrl(input.value);
                        if (normalized !== '') {
                            input.value = normalized;
                        }
                    }
                };
            }
            if (typeof window.closeInviteRewardModal !== 'function') {
                window.closeInviteRewardModal = function closeInviteRewardModal() {
                    if (typeof window.closeModal === 'function') {
                        window.closeModal('inviteRewardModal');
                    } else {
                        const modal = document.getElementById('inviteRewardModal');
                        if (modal) modal.classList.add('hidden');
                    }
                };
            }
            if (typeof window.openStudioAuthModal !== 'function') {
                window.openStudioAuthModal = function openStudioAuthModal(message) {
                    const messageNode = document.getElementById('studioAuthModalMessage');
                    if (messageNode) {
                        const finalMessage = (typeof message === 'string' && message.trim() !== '')
                            ? message.trim()
                            : STUDIO_AUTH_DEFAULT_MESSAGE;
                        messageNode.textContent = finalMessage;
                    }
                    if (typeof window.openModal === 'function') {
                        window.openModal('studioAuthModal');
                    } else {
                        const modal = document.getElementById('studioAuthModal');
                        if (modal) modal.classList.remove('hidden');
                    }
                };
            }
            if (typeof window.closeStudioAuthModal !== 'function') {
                window.closeStudioAuthModal = function closeStudioAuthModal() {
                    if (typeof window.closeModal === 'function') {
                        window.closeModal('studioAuthModal');
                    } else {
                        const modal = document.getElementById('studioAuthModal');
                        if (modal) modal.classList.add('hidden');
                    }
                };
            }
            if (typeof window.shareInviteLink !== 'function') {
                window.shareInviteLink = async function shareInviteLink() {
                    const inviteLink = normalizeShareUrl(getInviteLinkValue());
                    const input = document.getElementById('inviteLinkInput');
                    if (!input || inviteLink === '') return;

                    if (navigator.share) {
                        try {
                            await navigator.share({
                                title: 'OMU에서 당신의 음악이 시작됩니다',
                                text: '영감이 떠오르는 순간, 바로 음악으로 완성하세요. OMU는 당신의 상상을 사운드로 바꾸는 공간입니다. 지금 초대 링크를 통해 창작의 여정을 시작해 보세요',
                                url: inviteLink
                            });
                            setInviteShareStatus('공유 화면을 열었습니다.');
                            return;
                        } catch (err) {
                            if (err && err.name === 'AbortError') {
                                return;
                            }
                        }
                    }

                    input.select();
                    input.setSelectionRange(0, inviteLink.length);
                    try {
                        await navigator.clipboard.writeText(inviteLink);
                        setInviteShareStatus('공유 기능을 사용할 수 없어 링크를 복사했습니다.');
                    } catch (err) {
                        document.execCommand('copy');
                        setInviteShareStatus('공유 기능을 사용할 수 없어 링크를 복사했습니다.');
                    }
                };
            }
            if (typeof window.copyInviteLink !== 'function') {
                window.copyInviteLink = window.shareInviteLink;
            }
            if (typeof window.shareInviteToKakao !== 'function') {
                window.shareInviteToKakao = async function shareInviteToKakao() {
                    const inviteLink = normalizeShareUrl(getInviteLinkValue());
                    if (inviteLink === '') return;

                    const canUseKakao = await initInviteKakaoShare();
                    if (canUseKakao && window.Kakao && window.Kakao.Share && typeof window.Kakao.Share.sendDefault === 'function') {
                        try {
                            window.Kakao.Share.sendDefault({
                                objectType: 'feed',
                                content: {
                                    title: 'OMU 당신의 음악이 시작됩니다.',
                                    description: '영감이 떠오르는 순간, 바로 음악으로 완성하세요. 감정,추억,이름 등',
                                    imageUrl: 'https://omu.co.kr/omu-iv.jpg',
                                    link: {
                                        mobileWebUrl: inviteLink,
                                        webUrl: inviteLink
                                    }
                                },
                                buttons: [
                                    {
                                        title: 'OMU 입장하기',
                                        link: {
                                            mobileWebUrl: inviteLink,
                                            webUrl: inviteLink
                                        }
                                    }
                                ]
                            });
                            setInviteShareStatus('카카오톡 전송 창을 열었습니다. 채팅방이나 친구를 선택해 전송하세요.');
                            return;
                        } catch (err) {
                            console.error('Invite Kakao share failed:', err);
                            setInviteShareStatus('카카오 공유 요청이 거부되었습니다. 도메인/앱키 설정을 확인 후 다시 시도해 주세요.');
                        }
                    }

                    const shareText = `OMU 초대 링크\n${inviteLink}`;
                    const kakaoSchemeUrl = 'kakaotalk://share?text=' + encodeURIComponent(shareText);
                    const opened = window.open(kakaoSchemeUrl, '_blank');
                    if (!opened) {
                        setInviteShareStatus('카카오톡 공유를 열지 못해 일반 공유로 전환했습니다.');
                        await window.shareInviteLink();
                        return;
                    }
                    setInviteShareStatus('카카오톡 앱을 열었습니다. 채팅방이나 친구를 선택해 전송하세요.');
                };
            }
            document.addEventListener('DOMContentLoaded', function () {
                if (window.__STUDIO_IS_LOGGED_IN) {
                    return;
                }
                const form = document.getElementById('generateForm');
                if (!form) {
                    return;
                }
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    if (typeof event.stopImmediatePropagation === 'function') {
                        event.stopImmediatePropagation();
                    }
                    openStudioAuthModal('노래 생성은 로그인 후 이용할 수 있습니다.');
                }, true);
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeInviteRewardModal();
                    if (typeof closeStudioAuthModal === 'function') closeStudioAuthModal();
                    if (typeof closeCommunityModal === 'function') closeCommunityModal();
                }
            });
        </script>

        <!-- Community Modal -->
        <div id="communityModal" class="fixed inset-0 z-[130] hidden">
            <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="closeCommunityModal()"></div>
            <div class="relative flex items-center justify-center min-h-screen p-4">
                <div
                    class="relative w-full max-w-2xl max-h-[85vh] overflow-hidden rounded-3xl border border-white/10 bg-zinc-950/95 shadow-2xl flex flex-col">
                    <!-- Gradient top line -->
                    <div class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-cyan-400/80 to-transparent">
                    </div>

                    <!-- Header -->
                    <div class="relative px-6 pt-6 pb-4 border-b border-zinc-800/60">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-400 to-blue-500 flex items-center justify-center text-white shadow-lg shadow-cyan-500/20">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-1l-3 3v-3H9a2 2 0 01-2-2v-1M13 6H7a2 2 0 00-2 2v6a2 2 0 002 2h1l3 3v-3h2a2 2 0 002-2V8a2 2 0 00-2-2z" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-lg font-bold text-white">커뮤니티</h3>
                                    <p class="text-xs text-zinc-400">공지사항과 문의를 확인하세요</p>
                                </div>
                            </div>
                            <button type="button" onclick="closeCommunityModal()"
                                class="w-9 h-9 rounded-full bg-white/5 hover:bg-white/10 flex items-center justify-center text-zinc-300 hover:text-white transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <!-- Tabs -->
                        <div class="flex gap-1 mt-4">
                            <button type="button" onclick="switchCommunityTab('announcements')" id="communityTabAnnouncements"
                                class="community-tab active flex-1 px-4 py-2.5 rounded-xl text-sm font-semibold transition">
                                <span class="flex items-center justify-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                                    </svg>
                                    공지사항
                                </span>
                            </button>
                            <button type="button" onclick="switchCommunityTab('inquiries')" id="communityTabInquiries"
                                class="community-tab flex-1 px-4 py-2.5 rounded-xl text-sm font-semibold transition">
                                <span class="flex items-center justify-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                    </svg>
                                    문의하기
                                    <?php if (!$isLoggedIn): ?>
                                        <span class="text-[10px] px-1.5 py-0.5 rounded-full border border-zinc-600 text-zinc-400">회원전용</span>
                                    <?php endif; ?>
                                </span>
                            </button>
                            <?php if ($isAdmin): ?>
                                <button type="button" onclick="switchCommunityTab('admin')" id="communityTabAdmin"
                                    class="community-tab flex-1 px-4 py-2.5 rounded-xl text-sm font-semibold transition">
                                    <span class="flex items-center justify-center gap-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                        관리
                                    </span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Content Area -->
                    <div class="flex-1 overflow-y-auto p-6">
                        <!-- Announcements Tab -->
                        <div id="communityPanelAnnouncements" class="community-panel">
                            <div id="announcementsList" class="space-y-3">
                                <div class="flex items-center justify-center py-8">
                                    <div
                                        class="animate-spin w-6 h-6 border-2 border-cyan-400 border-t-transparent rounded-full">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Inquiries Tab -->
                        <div id="communityPanelInquiries" class="community-panel hidden">
                            <!-- New Inquiry Form -->
                            <div class="mb-6 rounded-2xl border border-zinc-700/40 bg-zinc-900/60 p-5">
                                <h4 class="text-sm font-bold text-white mb-3 flex items-center gap-2">
                                    <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 4v16m8-8H4" />
                                    </svg>
                                    새 문의 작성
                                </h4>
                                <div class="space-y-3">
                                    <select id="inquiryCategoryInput"
                                        class="w-full px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-sm text-white focus:outline-none focus:ring-2 focus:ring-cyan-400/40">
                                        <option value="general">일반 문의</option>
                                        <option value="bug">버그 신고</option>
                                        <option value="feature">기능 요청</option>
                                        <option value="payment">결제 문의</option>
                                        <option value="account">계정 문의</option>
                                        <option value="other">기타</option>
                                    </select>
                                    <input type="text" id="inquiryTitleInput" placeholder="제목을 입력하세요"
                                        class="w-full px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-sm text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-cyan-400/40">
                                    <textarea id="inquiryContentInput" rows="4" placeholder="문의 내용을 자세히 적어주세요"
                                        class="w-full px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-sm text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-cyan-400/40 resize-none"></textarea>
                                    <button type="button" onclick="submitInquiry()" id="submitInquiryBtn"
                                        class="w-full py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-500 text-white text-sm font-semibold hover:opacity-90 transition shadow-lg shadow-cyan-500/20">
                                        문의 접수하기
                                    </button>
                                </div>
                            </div>

                            <!-- My Inquiries List -->
                            <h4 class="text-sm font-bold text-zinc-300 mb-3">내 문의 내역</h4>
                            <div id="inquiriesList" class="space-y-3">
                                <div class="flex items-center justify-center py-8">
                                    <div
                                        class="animate-spin w-6 h-6 border-2 border-cyan-400 border-t-transparent rounded-full">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($isAdmin): ?>
                            <!-- Admin Tab -->
                            <div id="communityPanelAdmin" class="community-panel hidden">
                                <!-- Admin Sub-tabs -->
                                <div class="flex gap-2 mb-4">
                                    <button type="button" onclick="switchAdminSubTab('manage-announcements')"
                                        id="adminSubTabAnnouncements"
                                        class="admin-sub-tab active px-3 py-1.5 rounded-lg text-xs font-semibold border border-white/10 bg-white/5 text-zinc-200 hover:bg-white/10 transition">공지
                                        관리</button>
                                    <button type="button" onclick="switchAdminSubTab('manage-inquiries')" id="adminSubTabInquiries"
                                        class="admin-sub-tab px-3 py-1.5 rounded-lg text-xs font-semibold border border-white/10 bg-white/5 text-zinc-200 hover:bg-white/10 transition">문의
                                        관리</button>
                                </div>

                                <!-- Admin: Manage Announcements -->
                                <div id="adminPanelAnnouncements" class="admin-sub-panel">
                                    <div class="mb-4 rounded-2xl border border-zinc-700/40 bg-zinc-900/60 p-5">
                                        <h4 class="text-sm font-bold text-white mb-3">새 공지 작성</h4>
                                        <div class="space-y-3">
                                            <input type="text" id="adminAnnouncementTitle" placeholder="공지 제목"
                                                class="w-full px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-sm text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-cyan-400/40">
                                            <textarea id="adminAnnouncementContent" rows="4" placeholder="공지 내용"
                                                class="w-full px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-sm text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-cyan-400/40 resize-none"></textarea>
                                            <div class="flex items-center gap-3">
                                                <label class="flex items-center gap-2 text-xs text-zinc-300 cursor-pointer">
                                                    <input type="checkbox" id="adminAnnouncementPinned"
                                                        class="rounded border-zinc-600">
                                                    상단 고정
                                                </label>
                                                <button type="button" onclick="adminCreateAnnouncement()"
                                                    class="ml-auto px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-500 text-white text-xs font-semibold hover:opacity-90 transition">공지
                                                    등록</button>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="adminAnnouncementsList" class="space-y-3">
                                        <p class="text-xs text-zinc-500 text-center py-4">로딩 중...</p>
                                    </div>
                                </div>

                                <!-- Admin: Manage Inquiries -->
                                <div id="adminPanelInquiries" class="admin-sub-panel hidden">
                                    <div class="flex items-center gap-2 mb-4">
                                        <select id="adminInquiryFilter" onchange="loadAdminInquiries()"
                                            class="px-3 py-1.5 rounded-lg bg-zinc-800 border border-zinc-700 text-xs text-white focus:outline-none">
                                            <option value="">전체</option>
                                            <option value="pending">대기중</option>
                                            <option value="in_progress">처리중</option>
                                            <option value="resolved">해결됨</option>
                                            <option value="closed">종료</option>
                                        </select>
                                    </div>
                                    <div id="adminInquiriesList" class="space-y-3">
                                        <p class="text-xs text-zinc-500 text-center py-4">로딩 중...</p>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <style>
            .community-tab {
                background: rgba(255, 255, 255, 0.03);
                color: #a1a1aa;
                border: 1px solid rgba(255, 255, 255, 0.06);
            }

            .community-tab:hover {
                background: rgba(255, 255, 255, 0.07);
                color: #e4e4e7;
            }

            .community-tab.active {
                background: linear-gradient(135deg, rgba(34, 211, 238, 0.15), rgba(59, 130, 246, 0.15));
                color: #fff;
                border-color: rgba(34, 211, 238, 0.4);
                box-shadow: 0 4px 16px rgba(34, 211, 238, 0.1);
            }

            .admin-sub-tab.active {
                background: rgba(34, 211, 238, 0.15);
                color: #fff;
                border-color: rgba(34, 211, 238, 0.4);
            }

            .community-announcement-card {
                border-radius: 1rem;
                border: 1px solid rgba(63, 63, 70, 0.4);
                background: rgba(24, 24, 27, 0.5);
                padding: 1rem 1.25rem;
                transition: all 0.15s;
            }

            .community-announcement-card:hover {
                border-color: rgba(34, 211, 238, 0.3);
                background: rgba(24, 24, 27, 0.8);
            }

            .community-announcement-card.pinned {
                border-color: rgba(251, 191, 36, 0.3);
                background: linear-gradient(135deg, rgba(251, 191, 36, 0.05), rgba(24, 24, 27, 0.5));
            }

            .inquiry-status {
                display: inline-flex;
                align-items: center;
                padding: 0.15rem 0.5rem;
                border-radius: 9999px;
                font-size: 0.65rem;
                font-weight: 600;
                letter-spacing: 0.02em;
            }

            .inquiry-status.pending {
                background: rgba(251, 191, 36, 0.15);
                color: #fde68a;
                border: 1px solid rgba(251, 191, 36, 0.3);
            }

            .inquiry-status.in_progress {
                background: rgba(59, 130, 246, 0.15);
                color: #93c5fd;
                border: 1px solid rgba(59, 130, 246, 0.3);
            }

            .inquiry-status.resolved {
                background: rgba(34, 197, 94, 0.15);
                color: #86efac;
                border: 1px solid rgba(34, 197, 94, 0.3);
            }

            .inquiry-status.closed {
                background: rgba(113, 113, 122, 0.15);
                color: #a1a1aa;
                border: 1px solid rgba(113, 113, 122, 0.3);
            }
        </style>

        <script>
            (function () {
                const IS_ADMIN = <?php echo $isAdmin ? 'true' : 'false'; ?>;
                const IS_LOGGED_IN = window.__STUDIO_IS_LOGGED_IN === true;
                const STATUS_LABELS = { pending: '대기중', in_progress: '처리중', resolved: '해결됨', closed: '종료' };
                const CATEGORY_LABELS = { general: '일반 문의', bug: '버그 신고', feature: '기능 요청', payment: '결제 문의', account: '계정 문의', other: '기타' };

                function h(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
                function timeAgo(dateStr) {
                    if (!dateStr) return '방금 전';
                    const diff = (Date.now() - new Date(dateStr).getTime()) / 1000;
                    if (diff < 60) return '방금 전';
                    if (diff < 3600) return Math.floor(diff / 60) + '분 전';
                    if (diff < 86400) return Math.floor(diff / 3600) + '시간 전';
                    if (diff < 604800) return Math.floor(diff / 86400) + '일 전';
                    return dateStr.split(' ')[0];
                }
                function openAuthRequiredModal(message) {
                    if (typeof window.openStudioAuthModal === 'function') {
                        window.openStudioAuthModal(message || '로그인 후 이용할 수 있습니다.');
                        return;
                    }
                    alert(message || '로그인 후 이용할 수 있습니다.');
                }

                const COMMUNITY_API_PATH_FALLBACKS = {
                    '/api/community_announcements.php': '/api/community/announcements.php',
                    '/api/community_inquiries.php': '/api/community/inquiries.php',
                    '/api/community/announcements.php': '/api/community_announcements.php',
                    '/api/community/inquiries.php': '/api/community_inquiries.php'
                };

                function resolveCommunityFallbackUrl(url) {
                    try {
                        const parsed = new URL(url, window.location.origin);
                        const fallbackPath = COMMUNITY_API_PATH_FALLBACKS[parsed.pathname];
                        if (!fallbackPath) return '';
                        return fallbackPath + (parsed.search || '');
                    } catch (error) {
                        return '';
                    }
                }

                async function communityFetchRaw(url, requestOptions) {
                    let response = await fetch(url, requestOptions);
                    if (response.status !== 404) {
                        return response;
                    }

                    const fallbackUrl = resolveCommunityFallbackUrl(url);
                    if (!fallbackUrl || fallbackUrl === url) {
                        return response;
                    }

                    return fetch(fallbackUrl, requestOptions);
                }

                async function communityFetchJson(url, options = {}) {
                    const reqHeaders = Object.assign({ Accept: 'application/json' }, options.headers || {});
                    const requestOptions = {
                        credentials: 'same-origin',
                        ...options,
                        headers: reqHeaders
                    };
                    const res = await communityFetchRaw(url, requestOptions);

                    const raw = await res.text();
                    const trimmed = raw ? raw.trim() : '';
                    let data = null;

                    if (trimmed !== '') {
                        try {
                            data = JSON.parse(trimmed);
                        } catch (e) {
                            const firstBrace = trimmed.indexOf('{');
                            const lastBrace = trimmed.lastIndexOf('}');
                            if (firstBrace !== -1 && lastBrace > firstBrace) {
                                const candidate = trimmed.slice(firstBrace, lastBrace + 1);
                                try {
                                    data = JSON.parse(candidate);
                                } catch (_) {
                                    data = null;
                                }
                            }

                            if (!data) {
                                const preview = trimmed.replace(/\s+/g, ' ').slice(0, 180);
                                throw new Error(`JSON 파싱 실패 (HTTP ${res.status}) - ${preview || 'empty response'}`);
                            }
                        }
                    }

                    if (!data || typeof data !== 'object') {
                        data = { success: false, error: '서버 응답이 비어있습니다.' };
                    }

                    if (!res.ok && data.success !== false) {
                        data.success = false;
                        data.error = data.error || `HTTP ${res.status}`;
                    }

                    return data;
                }

                window.openCommunityModal = function () {
                    if (typeof window.openModal === 'function') {
                        window.openModal('communityModal');
                    } else {
                        const modal = document.getElementById('communityModal');
                        if (modal) modal.classList.remove('hidden');
                    }
                    loadAnnouncements();
                };
                window.closeCommunityModal = function () {
                    if (typeof window.closeModal === 'function') {
                        window.closeModal('communityModal');
                    } else {
                        const modal = document.getElementById('communityModal');
                        if (modal) modal.classList.add('hidden');
                    }
                };

                window.switchCommunityTab = function (tab) {
                    if (tab === 'inquiries' && !IS_LOGGED_IN) {
                        openAuthRequiredModal('문의하기는 회원 전용 기능입니다. 로그인 후 이용해 주세요.');
                        tab = 'announcements';
                    }
                    document.querySelectorAll('.community-tab').forEach(t => t.classList.remove('active'));
                    document.querySelectorAll('.community-panel').forEach(p => p.classList.add('hidden'));
                    const tabBtn = document.getElementById('communityTab' + tab.charAt(0).toUpperCase() + tab.slice(1));
                    const panel = document.getElementById('communityPanel' + tab.charAt(0).toUpperCase() + tab.slice(1));
                    if (tabBtn) tabBtn.classList.add('active');
                    if (panel) panel.classList.remove('hidden');
                    if (tab === 'announcements') loadAnnouncements();
                    if (tab === 'inquiries') loadInquiries();
                    if (tab === 'admin') { loadAdminAnnouncements(); loadAdminInquiries(); }
                };

                window.switchAdminSubTab = function (sub) {
                    document.querySelectorAll('.admin-sub-tab').forEach(t => t.classList.remove('active'));
                    document.querySelectorAll('.admin-sub-panel').forEach(p => p.classList.add('hidden'));
                    if (sub === 'manage-announcements') {
                        document.getElementById('adminSubTabAnnouncements')?.classList.add('active');
                        document.getElementById('adminPanelAnnouncements')?.classList.remove('hidden');
                        loadAdminAnnouncements();
                    } else {
                        document.getElementById('adminSubTabInquiries')?.classList.add('active');
                        document.getElementById('adminPanelInquiries')?.classList.remove('hidden');
                        loadAdminInquiries();
                    }
                };

                // ── Announcements ──
                async function loadAnnouncements() {
                    const container = document.getElementById('announcementsList');
                    if (!container) return;
                    try {
                        const data = await communityFetchJson('/api/community_announcements.php?limit=30');
                        if (!data.success) {
                            container.innerHTML = `<p class="text-sm text-red-400 text-center py-4">${h(data.error || '공지 불러오기 실패')}</p>`;
                            return;
                        }
                        if (!(data.announcements || []).length) {
                            container.innerHTML = '<p class="text-sm text-zinc-500 text-center py-8">등록된 공지사항이 없습니다.</p>';
                            return;
                        }
                        container.innerHTML = data.announcements.map(a => `
                        <div class="community-announcement-card ${a.is_pinned == 1 ? 'pinned' : ''}" onclick="this.querySelector('.ann-body')?.classList.toggle('hidden')" style="cursor:pointer">
                            <div class="flex items-start gap-3">
                                ${a.is_pinned == 1 ? '<span class="text-amber-400 text-[11px] mt-0.5 font-semibold">고정</span>' : '<span class="text-cyan-400 text-[11px] mt-0.5 font-semibold">공지</span>'}
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <p class="text-sm font-semibold text-white truncate">${h(a.title)}</p>
                                        ${a.is_pinned == 1 ? '<span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full bg-amber-500/15 text-amber-200 border border-amber-400/30">고정</span>' : ''}
                                    </div>
                                    <p class="text-[11px] text-zinc-500 mt-0.5">${timeAgo(a.created_at)}</p>
                                    <div class="ann-body hidden mt-3 text-sm text-zinc-300 leading-relaxed whitespace-pre-wrap border-t border-zinc-800/50 pt-3">${h(a.content)}</div>
                                </div>
                            </div>
                        </div>
                    `).join('');
                    } catch (e) {
                        container.innerHTML = `<p class="text-sm text-red-400 text-center py-4">${h(e.message || '불러오기 실패')}</p>`;
                    }
                }

                // ── Inquiries ──
                async function loadInquiries() {
                    const container = document.getElementById('inquiriesList');
                    if (!container) return;
                    if (!IS_LOGGED_IN) {
                        container.innerHTML = '<p class="text-sm text-zinc-400 text-center py-8">문의 내역은 로그인 후 확인할 수 있습니다.</p>';
                        return;
                    }
                    try {
                        const data = await communityFetchJson('/api/community_inquiries.php?limit=30');
                        if (!data.success) {
                            container.innerHTML = `<p class="text-sm text-red-400 text-center py-4">${h(data.error || '문의 불러오기 실패')}</p>`;
                            return;
                        }
                        if (!(data.inquiries || []).length) {
                            container.innerHTML = '<p class="text-sm text-zinc-500 text-center py-8">접수된 문의가 없습니다.</p>';
                            return;
                        }
                        container.innerHTML = data.inquiries.map(q => `
                        <div class="community-announcement-card" onclick="this.querySelector('.inq-body')?.classList.toggle('hidden')" style="cursor:pointer">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="inquiry-status ${q.status}">${STATUS_LABELS[q.status] || q.status}</span>
                                <span class="text-[10px] text-zinc-500">${CATEGORY_LABELS[q.category] || q.category}</span>
                                <span class="text-[10px] text-zinc-600 ml-auto">${timeAgo(q.created_at)}</span>
                            </div>
                            <p class="text-sm font-semibold text-white truncate">${h(q.title)}</p>
                            <div class="inq-body hidden mt-3 border-t border-zinc-800/50 pt-3 space-y-3">
                                <div class="text-sm text-zinc-300 whitespace-pre-wrap">${h(q.content)}</div>
                                ${q.admin_reply ? `
                                    <div class="rounded-xl bg-cyan-500/10 border border-cyan-500/20 p-3">
                                        <p class="text-[10px] text-cyan-300 font-semibold mb-1">관리자 답변 · ${timeAgo(q.admin_replied_at)}</p>
                                        <p class="text-sm text-zinc-200 whitespace-pre-wrap">${h(q.admin_reply)}</p>
                                    </div>
                                ` : '<p class="text-xs text-zinc-500">아직 답변이 없습니다.</p>'}
                            </div>
                        </div>
                    `).join('');
                    } catch (e) {
                        container.innerHTML = `<p class="text-sm text-red-400 text-center py-4">${h(e.message || '불러오기 실패')}</p>`;
                    }
                }

                window.submitInquiry = async function () {
                    if (!IS_LOGGED_IN) {
                        openAuthRequiredModal('문의 접수는 로그인 후 이용할 수 있습니다.');
                        return;
                    }
                    const btn = document.getElementById('submitInquiryBtn');
                    const category = document.getElementById('inquiryCategoryInput')?.value || 'general';
                    const title = document.getElementById('inquiryTitleInput')?.value.trim();
                    const content = document.getElementById('inquiryContentInput')?.value.trim();
                    if (!title || !content) { alert('제목과 내용을 입력해주세요.'); return; }
                    btn.disabled = true; btn.textContent = '접수 중...';
                    try {
                        const data = await communityFetchJson('/api/community_inquiries.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ category, title, content })
                        });
                        if (data.success) {
                            document.getElementById('inquiryTitleInput').value = '';
                            document.getElementById('inquiryContentInput').value = '';
                            loadInquiries();
                            alert('문의가 접수되었습니다.');
                        } else {
                            alert(data.error || '문의 접수 실패');
                        }
                    } catch (e) {
                        alert('문의 접수 중 오류가 발생했습니다.');
                    }
                    btn.disabled = false; btn.textContent = '문의 접수하기';
                };

                // ── Admin functions ──
                window.adminCreateAnnouncement = async function () {
                    const title = document.getElementById('adminAnnouncementTitle')?.value.trim();
                    const content = document.getElementById('adminAnnouncementContent')?.value.trim();
                    const isPinned = document.getElementById('adminAnnouncementPinned')?.checked || false;
                    if (!title || !content) { alert('제목과 내용을 입력해주세요.'); return; }
                    try {
                        const data = await communityFetchJson('/api/community_announcements.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ title, content, is_pinned: isPinned })
                        });
                        if (data.success) {
                            document.getElementById('adminAnnouncementTitle').value = '';
                            document.getElementById('adminAnnouncementContent').value = '';
                            document.getElementById('adminAnnouncementPinned').checked = false;
                            loadAdminAnnouncements();
                            alert('공지가 등록되었습니다.');
                        } else {
                            alert(data.error || '등록 실패');
                        }
                    } catch (e) {
                        alert('공지 등록 중 오류가 발생했습니다.');
                    }
                };

                async function loadAdminAnnouncements() {
                    const container = document.getElementById('adminAnnouncementsList');
                    if (!container) return;
                    try {
                        const data = await communityFetchJson('/api/community_announcements.php?limit=50');
                        if (!data.success) {
                            container.innerHTML = `<p class="text-xs text-red-400 text-center py-4">${h(data.error || '불러오기 실패')}</p>`;
                            return;
                        }
                        if (!(data.announcements || []).length) {
                            container.innerHTML = '<p class="text-xs text-zinc-500 text-center py-4">등록된 공지가 없습니다.</p>';
                            return;
                        }
                        container.innerHTML = data.announcements.map(a => `
                        <div class="community-announcement-card ${a.is_pinned == 1 ? 'pinned' : ''}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-white truncate">${a.is_pinned == 1 ? '[고정] ' : ''}${h(a.title)}</p>
                                    <p class="text-[11px] text-zinc-500">${timeAgo(a.created_at)}</p>
                                </div>
                                <button type="button" onclick="adminDeleteAnnouncement(${a.id})" class="p-1.5 rounded-lg hover:bg-red-500/20 text-zinc-500 hover:text-red-400 transition" title="삭제">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    `).join('');
                    } catch (e) {
                        container.innerHTML = `<p class="text-xs text-red-400 text-center py-4">${h(e.message || '불러오기 실패')}</p>`;
                    }
                }

                window.adminDeleteAnnouncement = async function (id) {
                    if (!confirm('이 공지를 삭제하시겠습니까?')) return;
                    try {
                        const data = await communityFetchJson('/api/community_announcements.php', {
                            method: 'DELETE',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id })
                        });
                        if (!data.success) {
                            alert(data.error || '삭제 실패');
                            return;
                        }
                        loadAdminAnnouncements();
                    } catch (e) { alert('삭제 실패'); }
                };

                window.loadAdminInquiries = async function () {
                    const container = document.getElementById('adminInquiriesList');
                    if (!container) return;
                    const status = document.getElementById('adminInquiryFilter')?.value || '';
                    try {
                        const data = await communityFetchJson('/api/community_inquiries.php?limit=50&status=' + encodeURIComponent(status));
                        if (!data.success) {
                            container.innerHTML = `<p class="text-xs text-red-400 text-center py-4">${h(data.error || '불러오기 실패')}</p>`;
                            return;
                        }
                        if (!(data.inquiries || []).length) {
                            container.innerHTML = '<p class="text-xs text-zinc-500 text-center py-4">문의가 없습니다.</p>';
                            return;
                        }
                        container.innerHTML = data.inquiries.map(q => `
                        <div class="community-announcement-card">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="inquiry-status ${q.status}">${STATUS_LABELS[q.status] || q.status}</span>
                                <span class="text-[10px] text-zinc-500">${CATEGORY_LABELS[q.category] || q.category}</span>
                                <span class="text-[10px] text-zinc-400">${h(q.user_name || '')} (${h(q.user_email || '')})</span>
                                <span class="text-[10px] text-zinc-600 ml-auto">${timeAgo(q.created_at)}</span>
                            </div>
                            <p class="text-sm font-semibold text-white mb-1">${h(q.title)}</p>
                            <p class="text-xs text-zinc-400 mb-2 whitespace-pre-wrap line-clamp-3">${h(q.content)}</p>
                            <div class="flex items-center gap-2 mt-2">
                                <select onchange="adminUpdateInquiryStatus(${q.id}, this.value)" class="px-2 py-1 rounded-lg bg-zinc-800 border border-zinc-700 text-[11px] text-white focus:outline-none">
                                    <option value="pending" ${q.status === 'pending' ? 'selected' : ''}>대기중</option>
                                    <option value="in_progress" ${q.status === 'in_progress' ? 'selected' : ''}>처리중</option>
                                    <option value="resolved" ${q.status === 'resolved' ? 'selected' : ''}>해결됨</option>
                                    <option value="closed" ${q.status === 'closed' ? 'selected' : ''}>종료</option>
                                </select>
                                <button type="button" onclick="adminReplyInquiry(${q.id})" class="px-3 py-1 rounded-lg bg-cyan-500/20 border border-cyan-500/30 text-[11px] text-cyan-200 font-semibold hover:bg-cyan-500/30 transition">답변</button>
                                <button type="button" onclick="adminDeleteInquiry(${q.id})" class="ml-auto p-1 rounded-lg hover:bg-red-500/20 text-zinc-500 hover:text-red-400 transition" title="삭제">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                            ${q.admin_reply ? `<div class="mt-2 rounded-lg bg-cyan-500/10 border border-cyan-500/20 p-2"><p class="text-[10px] text-cyan-300 font-semibold">답변:</p><p class="text-xs text-zinc-200 whitespace-pre-wrap">${h(q.admin_reply)}</p></div>` : ''}
                        </div>
                    `).join('');
                    } catch (e) {
                        container.innerHTML = `<p class="text-xs text-red-400 text-center py-4">${h(e.message || '불러오기 실패')}</p>`;
                    }
                };

                window.adminUpdateInquiryStatus = async function (id, status) {
                    try {
                        const data = await communityFetchJson('/api/community_inquiries.php', {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id, status })
                        });
                        if (!data.success) {
                            alert(data.error || '상태 변경 실패');
                            return;
                        }
                    } catch (e) { alert('상태 변경 실패'); }
                };

                window.adminReplyInquiry = async function (id) {
                    const reply = prompt('답변 내용을 입력하세요:');
                    if (!reply || !reply.trim()) return;
                    try {
                        const data = await communityFetchJson('/api/community_inquiries.php', {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id, admin_reply: reply.trim(), status: 'resolved' })
                        });
                        if (!data.success) {
                            alert(data.error || '답변 등록 실패');
                            return;
                        }
                        loadAdminInquiries();
                    } catch (e) { alert('답변 등록 실패'); }
                };

                window.adminDeleteInquiry = async function (id) {
                    if (!confirm('이 문의를 삭제하시겠습니까?')) return;
                    try {
                        const data = await communityFetchJson('/api/community_inquiries.php', {
                            method: 'DELETE',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id })
                        });
                        if (!data.success) {
                            alert(data.error || '삭제 실패');
                            return;
                        }
                        loadAdminInquiries();
                    } catch (e) { alert('삭제 실패'); }
                };
            })();
        </script>
        <?php
    }
}

if (!function_exists('studio_render_mobile_shell')) {
    function studio_render_mobile_shell(array $opts = []): void
    {
        $active = (string) ($opts['active'] ?? 'create');
        $userName = (string) ($opts['userName'] ?? ($_SESSION['user_name'] ?? $_SESSION['user_email'] ?? $_SESSION['admin_user_name'] ?? $_SESSION['admin_email'] ?? '사용자'));
        $userCredits = $opts['userCredits'] ?? ($_SESSION['user_credits'] ?? '-');
        $profileImage = (string) ($opts['profileImage'] ?? '');
        $isAdmin = (bool) ($opts['isAdmin'] ?? false);
        $showUser = array_key_exists('showUser', $opts) ? (bool) $opts['showUser'] : true;
        $logoutUrl = (string) ($opts['logoutUrl'] ?? '/api/auth/logout.php?redirect=/');
        $activeMap = studio_sidebar_active_map($active);
        $sidebarSettings = studio_get_sidebar_settings();
        $inviteRewardCredits = (int) ($sidebarSettings['invite_reward_credits'] ?? 2);
        $openChatUrl = studio_normalize_external_url((string) ($sidebarSettings['studio_openchat_url'] ?? ''));
        ?>
        <div
            class="lg:hidden fixed top-0 left-0 right-0 h-16 bg-zinc-900 border-b border-zinc-800 z-50 flex items-center justify-between px-4">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleMobileMenu()" class="text-zinc-400 hover:text-white p-1">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <a href="/" class="flex items-center gap-2">
                    <img src="/images/omu-logo.png" alt="OMU" class="h-7">
                    <span
                        class="text-lg font-bold bg-gradient-to-r from-purple-400 to-pink-400 bg-clip-text text-transparent">Studio</span>
                </a>
                <div data-omu-lang-switcher data-i18n-ignore="1" class="flex-shrink-0">
                    <label class="inline-flex items-center">
                        <select data-omu-lang-select onchange="window.__omuHandleLanguageChange && window.__omuHandleLanguageChange(this.value)" class="h-9 rounded-full border border-white/25 bg-black/30 px-3 text-xs text-white backdrop-blur-sm focus:outline-none focus:ring-2 focus:ring-indigo-400" aria-label="Language">
                            <option value="ko">한국어</option>
                            <option value="en">English</option>
                        </select>
                    </label>
                </div>
            </div>
            <div class="flex items-center gap-1.5 flex-shrink-0">
                <?php if ($openChatUrl !== ''): ?>
                    <a href="<?php echo studio_layout_h($openChatUrl); ?>" target="_blank" rel="noopener noreferrer"
                        class="inline-flex shrink-0 relative z-10 items-center justify-center w-10 h-10 rounded-xl overflow-hidden shadow-[0_8px_20px_rgba(0,0,0,0.3)] ring-1 ring-black/20 hover:scale-[1.04] active:scale-[0.98] transition"
                        title="Kakao Open Chat" aria-label="Kakao Open Chat">
                        <img src="/images/kakao-talk-invite.svg" alt="" class="w-full h-full object-cover" loading="lazy" />
                    </a>
                <?php else: ?>
                    <button type="button" disabled
                        class="inline-flex shrink-0 relative z-10 items-center justify-center w-10 h-10 rounded-xl overflow-hidden ring-1 ring-zinc-700 cursor-not-allowed opacity-60"
                        title="Open chat URL is not set" aria-label="Open chat URL not set">
                        <img src="/images/kakao-talk-invite.svg" alt="" class="w-full h-full object-cover grayscale" loading="lazy" />
                    </button>
                <?php endif; ?>
                <div id="mobileHeaderNotificationSlot" class="flex items-center"></div>
            </div>
        </div>

        <div id="mobileMenu" class="hidden fixed inset-0 z-[60]">
            <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="toggleMobileMenu()"></div>
            <div
                class="absolute top-0 left-0 bottom-0 w-72 bg-zinc-900 border-r border-zinc-800 p-4 transform transition-transform duration-300 overflow-y-auto">
                <div class="flex items-center justify-between mb-6">
                    <span
                        class="text-lg font-bold bg-gradient-to-r from-purple-400 to-pink-400 bg-clip-text text-transparent">OMU
                        Studio</span>
                    <button onclick="toggleMobileMenu()" class="text-zinc-400 hover:text-white p-1">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <nav class="space-y-1">
                    <p class="text-xs text-zinc-500 uppercase tracking-wider px-3 mb-3">메뉴</p>
                    <?php studio_render_sidebar_main_menu($activeMap, true, $isAdmin); ?>
                    <div class="border-t border-zinc-800 my-4"></div>

                    <p class="text-xs text-zinc-500 uppercase tracking-wider px-3 mb-3">계정</p>
                    <?php studio_render_sidebar_account_menu($activeMap, true); ?>
                    <?php studio_render_sidebar_community_button(true); ?>
                    <?php studio_render_sidebar_invite_reward_button($inviteRewardCredits); ?>

                    <?php if ($isAdmin): ?>
                        <?php studio_render_sidebar_admin_link(true); ?>
                    <?php endif; ?>

                    <div class="border-t border-zinc-800 my-4"></div>

                    <?php if ($showUser): ?>
                        <?php
                        studio_render_sidebar_user_card([
                            'userName' => $userName,
                            'userCredits' => $userCredits,
                            'profileImage' => $profileImage,
                            'logoutUrl' => $logoutUrl,
                        ]);
                        ?>
                    <?php else: ?>
                        <div class="space-y-2">
                            <button type="button"
                                onclick="openStudioAuthModal('로그인 후 스튜디오 기능을 이용할 수 있습니다.')"
                                class="w-full px-4 py-2.5 rounded-xl bg-gradient-to-r from-fuchsia-500 via-purple-500 to-indigo-500 text-white text-sm font-semibold shadow-[0_10px_28px_rgba(168,85,247,0.38)] hover:opacity-95 hover:shadow-[0_14px_34px_rgba(168,85,247,0.46)] transition">
                                시작하기
                            </button>
                        </div>
                    <?php endif; ?>
                </nav>
            </div>
        </div>

        <script>
            if (typeof window.toggleMobileMenu !== 'function') {
                window.toggleMobileMenu = function toggleMobileMenu() {
                    const menu = document.getElementById('mobileMenu');
                    if (menu) menu.classList.toggle('hidden');
                };
            }

            if (typeof window.studioPlayPanelSong !== 'function') {
                window.studioPlayPanelSong = function studioPlayPanelSong(song) {
                    const source = (song && typeof song === 'object') ? song : {};
                    const audioUrl = String(
                        source.audio_url ||
                        source.stream_url ||
                        source.stream_audio_url ||
                        source.source_audio_url ||
                        ''
                    ).trim();

                    if (!audioUrl) {
                        console.warn('studioPlayPanelSong: audio_url is missing.', source);
                        return;
                    }

                    const normalizedSong = {
                        ...source,
                        audio_url: audioUrl,
                        title: source.title || '제목 없음',
                        artist: source.artist || source.user_name || 'OMU Studio',
                        image_url: source.image_url || '/images/omu-logo.png',
                        lyrics: source.lyrics || ''
                    };

                    if (window.globalPlayer && typeof window.globalPlayer.play === 'function') {
                        window.globalPlayer.play(normalizedSong);
                        return;
                    }

                    console.warn('studioPlayPanelSong: globalPlayer is not ready.', normalizedSong);
                };
            }
        </script>
        <?php studio_render_theme_notice_modal(); ?>
    <?php
    }
}

if (!function_exists('studio_render_theme_notice_modal')) {
    function studio_render_theme_notice_modal(): void
    {
        $settingsPath = __DIR__ . '/../../app/Core/Settings.php';
        if (file_exists($settingsPath)) {
            require_once $settingsPath;
        }

        if (!class_exists('Settings')) {
            return;
        }

        $enabled = (string) Settings::get('STUDIO_MODAL_NOTICE_ENABLED', '0');
        if ($enabled !== '1') {
            return;
        }

        $startAt = trim((string) Settings::get('STUDIO_MODAL_NOTICE_START_AT', ''));
        $endAt = trim((string) Settings::get('STUDIO_MODAL_NOTICE_END_AT', ''));
        $now = time();
        if ($startAt !== '') {
            $startTs = strtotime($startAt);
            if ($startTs !== false && $now < $startTs) {
                return;
            }
        }
        if ($endAt !== '') {
            $endTs = strtotime($endAt);
            if ($endTs !== false && $now > $endTs) {
                return;
            }
        }

        $maxSlides = 20;
        $normalizeAssetUrl = static function (string $url): string {
            $url = trim(str_replace('\\', '/', $url));
            if ($url === '') {
                return '';
            }
            if (preg_match('#^(https?:)?//#i', $url) || strpos($url, 'data:') === 0 || strpos($url, 'blob:') === 0) {
                return $url;
            }
            $uploadsPos = stripos($url, '/uploads/');
            if ($uploadsPos !== false) {
                return substr($url, $uploadsPos);
            }
            if (stripos($url, 'uploads/') === 0) {
                return '/' . ltrim($url, '/');
            }
            return '/' . ltrim($url, '/');
        };

        $slides = [];
        $slidesRaw = (string) Settings::get('STUDIO_MODAL_NOTICE_SLIDES', '');
        if ($slidesRaw !== '') {
            $decodedSlides = json_decode($slidesRaw, true);
            if (is_array($decodedSlides)) {
                foreach ($decodedSlides as $slide) {
                    if (!is_array($slide)) {
                        continue;
                    }
                    $imageUrl = $normalizeAssetUrl((string) ($slide['image_url'] ?? ''));
                    $detail = trim((string) ($slide['detail'] ?? ''));
                    if ($imageUrl === '' && $detail === '') {
                        continue;
                    }
                    $slides[] = [
                        'image_url' => $imageUrl,
                        'detail' => $detail,
                    ];
                }
            }
        }

        if (empty($slides)) {
            $imagesRaw = (string) Settings::get('STUDIO_MODAL_NOTICE_IMAGES', '');
            $legacyImages = [];
            if ($imagesRaw !== '') {
                $decodedImages = json_decode($imagesRaw, true);
                if (is_array($decodedImages)) {
                    foreach ($decodedImages as $img) {
                        $normalized = $normalizeAssetUrl((string) $img);
                        if ($normalized !== '') {
                            $legacyImages[] = $normalized;
                        }
                    }
                }
            }
            if (empty($legacyImages)) {
                $legacyImage = $normalizeAssetUrl((string) Settings::get('STUDIO_MODAL_NOTICE_IMAGE_URL', ''));
                if ($legacyImage !== '') {
                    $legacyImages[] = $legacyImage;
                }
            }

            foreach ($legacyImages as $legacyImageUrl) {
                $slides[] = [
                    'image_url' => $legacyImageUrl,
                    'detail' => '',
                ];
            }
        }

        $slides = array_slice($slides, 0, $maxSlides);
        $images = [];
        foreach ($slides as $slide) {
            $candidate = trim((string) ($slide['image_url'] ?? ''));
            if ($candidate !== '') {
                $images[] = $candidate;
            }
        }
        $images = array_values(array_unique($images));

        $payload = [
            'version' => (string) Settings::get('STUDIO_MODAL_NOTICE_VERSION', ''),
            'show_once' => (string) Settings::get('STUDIO_MODAL_NOTICE_SHOW_ONCE', '0') === '1',
            'badge' => (string) Settings::get('STUDIO_MODAL_NOTICE_BADGE', 'NEW'),
            'title' => (string) Settings::get('STUDIO_MODAL_NOTICE_TITLE', 'New theme drop'),
            'subtitle' => (string) Settings::get('STUDIO_MODAL_NOTICE_SUBTITLE', 'Fantastically trendy and premium'),
            'body' => (string) Settings::get('STUDIO_MODAL_NOTICE_BODY', ''),
            'image_url' => $images[0] ?? $normalizeAssetUrl((string) Settings::get('STUDIO_MODAL_NOTICE_IMAGE_URL', '')),
            'images' => $images,
            'slides' => $slides,
            'max_slides' => $maxSlides,
            'primary_label' => (string) Settings::get('STUDIO_MODAL_NOTICE_PRIMARY_LABEL', 'Explore now'),
            'primary_url' => (string) Settings::get('STUDIO_MODAL_NOTICE_PRIMARY_URL', '/studio/'),
            'secondary_label' => (string) Settings::get('STUDIO_MODAL_NOTICE_SECONDARY_LABEL', 'Maybe later'),
            'secondary_url' => (string) Settings::get('STUDIO_MODAL_NOTICE_SECONDARY_URL', '')
        ];
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payloadJson === false) {
            return;
        }
        $scriptVersion = rawurlencode((string) ($payload['version'] !== '' ? $payload['version'] : time()));
        ?>
        <div id="studioThemeNoticeModal" class="fixed inset-0 z-[140] hidden" aria-hidden="true">
            <div id="studioThemeNoticeBackdrop" class="absolute inset-0 bg-black/75 backdrop-blur-md"></div>
            <div class="relative z-[141] min-h-full flex items-center justify-center p-2 sm:p-4 md:p-6">
                <div
                    class="w-full max-w-[96vw] sm:max-w-2xl lg:max-w-3xl max-h-[92dvh] md:max-h-[88dvh] rounded-2xl md:rounded-3xl border border-white/20 bg-[radial-gradient(circle_at_0%_0%,rgba(244,114,182,0.22),transparent_40%),radial-gradient(circle_at_100%_100%,rgba(125,211,252,0.2),transparent_45%),linear-gradient(150deg,#0f172a,#18181b_45%,#3b0764)] shadow-[0_40px_120px_rgba(0,0,0,0.75)] overflow-y-auto md:overflow-hidden">
                    <button type="button" id="studioThemeNoticeMobileClose"
                        class="md:hidden absolute top-3 right-3 z-20 w-9 h-9 rounded-full border border-white/25 hover:border-white/50 text-white/80 hover:text-white transition">×</button>
                    <div class="grid md:grid-cols-2 md:h-full">
                        <div id="studioThemeNoticeVisual"
                            class="relative min-h-[180px] sm:min-h-[220px] md:min-h-[420px] bg-black/20 transition-all duration-300 ease-out">
                            <img id="studioThemeNoticeImage" src="" alt=""
                                class="w-full h-full object-cover hidden transition-all duration-300 ease-out">
                            <div id="studioThemeNoticeImageFallback"
                                class="w-full h-full flex items-center justify-center text-white/90 text-7xl">◇</div>
                            <div class="absolute inset-0 bg-gradient-to-t from-black/65 to-transparent"></div>
                            <button type="button" id="studioThemeNoticePrev"
                                class="hidden absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full border border-white/35 bg-black/30 text-white hover:bg-black/50 transition">‹</button>
                            <button type="button" id="studioThemeNoticeNext"
                                class="hidden absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full border border-white/35 bg-black/30 text-white hover:bg-black/50 transition">›</button>
                            <div class="absolute left-0 right-0 bottom-3 px-3 flex items-center justify-between gap-2">
                                <span id="studioThemeNoticeCounter"
                                    class="hidden text-[11px] font-semibold px-2 py-1 rounded-full bg-black/45 border border-white/25 text-white/95"></span>
                                <div id="studioThemeNoticePagination" class="hidden ml-auto flex items-center gap-1.5"></div>
                            </div>
                        </div>
                        <div class="p-4 sm:p-6 md:p-8 text-white relative">
                            <button type="button" id="studioThemeNoticeCloseButton"
                                class="absolute top-4 right-4 w-9 h-9 rounded-full border border-white/25 hover:border-white/50 text-white/80 hover:text-white transition">×</button>
                            <div id="studioThemeNoticeTextWrap" class="transition-all duration-300 ease-out">
                                <span id="studioThemeNoticeBadge"
                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-white/15 border border-white/30"></span>
                                <h2 id="studioThemeNoticeTitle"
                                    class="text-xl sm:text-2xl md:text-3xl font-bold mt-4 leading-tight"></h2>
                                <p id="studioThemeNoticeSubtitle" class="text-sm text-fuchsia-100 mt-2"></p>
                                <p id="studioThemeNoticeBody"
                                    class="text-sm text-zinc-100 mt-4 whitespace-pre-line leading-relaxed max-h-[34vh] md:max-h-none overflow-y-auto pr-1">
                                </p>
                            </div>
                            <div class="mt-6 flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2">
                                <a id="studioThemeNoticePrimary" href="#"
                                    class="inline-flex items-center justify-center w-full sm:w-auto px-4 py-2 rounded-xl font-semibold bg-white text-zinc-900 hover:bg-zinc-200 transition"></a>
                                <a id="studioThemeNoticeSecondary" href="#"
                                    class="inline-flex items-center justify-center w-full sm:w-auto px-4 py-2 rounded-xl font-semibold border border-white/30 hover:border-white/60 text-white transition"></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script>
            window.__omuStudioThemeNoticePayload = <?php echo $payloadJson; ?>;
        </script>
        <script src="/api/studio-theme-notice.php?v=<?php echo studio_layout_h($scriptVersion); ?>"></script>
        <?php
    }
}

if (!function_exists('studio_render_creation_shell_start')) {
    function studio_render_creation_shell_start(array $opts = []): void
    {
        $active = (string) ($opts['active'] ?? 'create');
        $userName = (string) ($opts['userName'] ?? '사용자');
        $userCredits = $opts['userCredits'] ?? '-';
        $profileImage = (string) ($opts['profileImage'] ?? '');
        $isAdmin = !empty($opts['isAdmin']);
        $showUser = array_key_exists('showUser', $opts) ? (bool) $opts['showUser'] : true;
        $isLoggedIn = !empty($_SESSION['user_id']) || !empty($_SESSION['admin_logged_in']);
        if (!$isLoggedIn) {
            $showUser = false;
        }
        $logoutUrl = (string) ($opts['logoutUrl'] ?? '/api/auth/logout.php?redirect=/');
        $categoryTitle = (string) ($opts['categoryTitle'] ?? '테마 정하기');
        $showCategorySidebar = array_key_exists('showCategorySidebar', $opts)
            ? (bool) $opts['showCategorySidebar']
            : true;
        $mainMarginClass = $showCategorySidebar ? 'lg:ml-[544px]' : 'lg:ml-64';
        ?>

        <body class="min-h-screen overflow-x-hidden bg-zinc-900 text-zinc-100">
            <?php
            studio_render_desktop_sidebar([
                'active' => $active,
                'userName' => $userName,
                'userCredits' => $userCredits,
                'profileImage' => $profileImage,
                'isAdmin' => $isAdmin,
                'showUser' => $showUser,
                'logoutUrl' => $logoutUrl,
            ]);
            ?>

            <?php
            studio_render_mobile_shell([
                'active' => $active,
                'userName' => $userName,
                'userCredits' => $userCredits,
                'profileImage' => $profileImage,
                'isAdmin' => $isAdmin,
                'showUser' => $showUser,
                'logoutUrl' => $logoutUrl,
            ]);
            ?>

            <?php if ($showCategorySidebar): ?>
                <aside id="categorySidebar"
                    class="fixed top-0 left-0 bottom-0 w-72 bg-zinc-900 border-r border-zinc-800/50 z-[60] lg:z-40 flex flex-col transition-all duration-300 translate-x-[-100%] lg:translate-x-0 lg:left-64">
                    <div id="categoryOverlay" onclick="toggleCategorySidebar()"
                        class="lg:hidden fixed inset-0 bg-black/60 backdrop-blur-sm -z-10 opacity-0 pointer-events-none transition-opacity duration-300">
                    </div>

                    <div class="h-16 flex items-center justify-between px-6 border-b border-zinc-800/50">
                        <h2 class="font-bold text-zinc-200"><?php echo studio_layout_h($categoryTitle); ?></h2>
                        <div class="flex items-center gap-2">
                            <button onclick="toggleCategorySidebar()"
                                class="hidden lg:block p-1.5 rounded-lg hover:bg-zinc-800 text-zinc-500 hover:text-white transition"
                                title="사이드바 접기/열기">
                                <svg id="collapseIcon" class="w-5 h-5 transition-transform duration-300" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                                </svg>
                            </button>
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
                        <div class="animate-pulse space-y-4">
                            <div class="h-8 bg-zinc-800 rounded w-3/4"></div>
                            <div class="h-20 bg-zinc-800 rounded"></div>
                            <div class="h-20 bg-zinc-800 rounded"></div>
                        </div>
                    </div>
                </aside>
            <?php endif; ?>

            <main id="mainContent"
                class="<?php echo studio_layout_h($mainMarginClass); ?> min-h-screen pt-14 lg:pt-0 transition-all duration-300 relative overflow-x-hidden">
                <?php if ($showCategorySidebar): ?>
                    <button id="sidebarExpandBtn" onclick="toggleCategorySidebar()"
                        class="hidden lg:flex fixed left-64 top-1/2 -translate-y-1/2 w-6 h-12 bg-zinc-900 border-y border-r border-zinc-800 rounded-r-xl items-center justify-center text-zinc-500 hover:text-white hover:bg-zinc-800 transition-all z-30 opacity-0 pointer-events-none">
                        <svg class="w-4 h-4 rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                        </svg>
                    </button>
                <?php endif; ?>
                <div class="flex flex-col xl:flex-row min-h-screen">
                    <div class="flex-1 min-w-0 p-4 lg:p-8 overflow-y-auto">
                        <?php
    }
}

if (!function_exists('studio_render_creation_shell_end')) {
    function studio_render_creation_shell_end(array $opts = []): void
    {
        $songs = $opts['songs'] ?? [];
        if (!is_array($songs)) {
            $songs = [];
        }

        $userCredits = $opts['userCredits'] ?? '-';
        $panelClass = (string) ($opts['panelClass'] ?? 'hidden xl:block xl:self-start w-80 flex-shrink-0 border-l border-zinc-800/50 bg-zinc-950/50 xl:sticky xl:top-0 xl:h-screen xl:overflow-y-auto');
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
    if (!function_exists('studio_fetch_panel_song_rows')) {
        function studio_fetch_panel_song_rows($db, string $sql): array
        {
            try {
                $stmt = $db->query($sql);
                return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            } catch (Throwable $e) {
                return [];
            }
        }
    }

    if (!function_exists('studio_render_panel_song_button')) {
        function studio_render_panel_song_button(
            array $song,
            string $subtitle,
            string $fallbackLabel = '이미지 없음',
            bool $expandBody = false,
            string $metaHtml = ''
        ): void {
            $songPayload = studio_song_payload_attr($song);
            $bodyClass = 'flex-1 min-w-0';
            ?>
                <button type="button" onclick="studioPlayPanelSong(<?php echo $songPayload; ?>)"
                    class="w-full text-left flex items-center gap-3 p-2 rounded-lg hover:bg-zinc-700/30 transition cursor-pointer">
                    <div class="w-10 h-10 rounded-lg bg-zinc-800 flex-shrink-0 flex items-center justify-center overflow-hidden">
                        <?php if (!empty($song['image_url'])): ?>
                            <img src="<?php echo studio_layout_h($song['image_url']); ?>" alt="" class="w-full h-full object-cover">
                        <?php else: ?>
                            <span class="text-sm" aria-label="<?php echo studio_layout_h($fallbackLabel); ?>">&#127925;</span>
                        <?php endif; ?>
                    </div>
                    <div class="<?php echo $bodyClass; ?>">
                        <p class="text-sm font-medium truncate">
                            <?php echo studio_layout_h($song['title'] ?? '제목 없음'); ?>
                        </p>
                        <p class="text-xs text-zinc-500 truncate"><?php echo studio_layout_h($subtitle); ?></p>
                    </div>
                    <?php if ($metaHtml !== ''): ?>
                        <div class="shrink-0 pl-1">
                            <?php echo $metaHtml; ?>
                        </div>
                    <?php endif; ?>
                </button>
                <?php
        }
    }

    function studio_render_right_panel(array $opts = []): void
    {
        $songs = $opts['songs'] ?? [];
        if (!is_array($songs))
            $songs = [];
        $panelClass = (string) ($opts['panelClass'] ?? 'hidden xl:block xl:self-start w-80 flex-shrink-0 border-l border-zinc-800/50 bg-zinc-950/50 xl:sticky xl:top-0 xl:h-screen xl:overflow-y-auto');
        $recentContainerId = (string) ($opts['recentContainerId'] ?? 'recentSongs');
        $recentSongs = array_slice($songs, 0, 3);
        $recommendedSongs = array_slice($songs, 0, 3);
        $topLikedSongs = [];
        $topReviewedSongs = [];
        $sidebarSettings = studio_get_sidebar_settings();
        $openChatUrl = studio_normalize_external_url((string) ($sidebarSettings['studio_openchat_url'] ?? ''));
        if (class_exists('Database')) {
            try {
                $db = Database::getInstance()->getConnection();
                $topLikedSongs = studio_fetch_panel_song_rows($db, "
                    SELECT
                        s.id,
                        s.title,
                        s.audio_url,
                        s.image_url,
                        u.name AS user_name,
                        COUNT(sl.id) AS like_count
                    FROM user_songs s
                    LEFT JOIN users u ON u.id = s.user_id
                    INNER JOIN song_likes sl ON sl.song_id = s.id
                    WHERE s.is_public = 1
                    GROUP BY s.id, s.title, s.audio_url, s.image_url, u.name, s.created_at
                    ORDER BY like_count DESC, s.created_at DESC
                    LIMIT 3
                ");
                $topReviewedSongs = studio_fetch_panel_song_rows($db, "
                    SELECT
                        s.id,
                        s.title,
                        s.audio_url,
                        s.image_url,
                        u.name AS user_name,
                        COUNT(sr.id) AS review_count,
                        ROUND(AVG(sr.rating), 1) AS avg_rating
                    FROM user_songs s
                    LEFT JOIN users u ON u.id = s.user_id
                    INNER JOIN song_reviews sr ON sr.song_id = s.id
                    WHERE s.is_public = 1
                    GROUP BY s.id, s.title, s.audio_url, s.image_url, u.name, s.created_at
                    ORDER BY review_count DESC, avg_rating DESC, s.created_at DESC
                    LIMIT 3
                ");
            } catch (Throwable $e) {
                $topLikedSongs = [];
                $topReviewedSongs = [];
            }
        }
        ?>
            <div class="<?php echo studio_layout_h($panelClass); ?>">
                <div class="p-6 space-y-6">
                    <div class="sticky top-6 z-20 bg-gradient-to-r from-yellow-500/15 via-amber-500/10 to-orange-500/15 rounded-2xl border border-yellow-300/30 p-5 backdrop-blur-sm">
                        <p class="text-[11px] uppercase tracking-[0.2em] text-amber-200/80 mb-2">카카오 오픈채팅</p>
                        <h3 class="text-sm font-semibold text-white">오픈채팅방 입장</h3>
                        <p class="text-xs text-zinc-300 mt-2">
                            오픈채팅방 입장 회원에게 <span class="font-semibold text-amber-200">5 크레딧</span>을 제공합니다.
                        </p>
                        <?php if ($openChatUrl !== ''): ?>
                            <a href="<?php echo studio_layout_h($openChatUrl); ?>" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center justify-center mt-4 w-full px-4 py-2.5 rounded-xl bg-yellow-400 text-zinc-950 text-sm font-semibold hover:bg-yellow-300 transition">
                                오픈채팅방 입장 (+5 크레딧)
                            </a>
                        <?php else: ?>
                            <button type="button" disabled
                                class="inline-flex items-center justify-center mt-4 w-full px-4 py-2.5 rounded-xl bg-zinc-700/50 text-zinc-300 text-sm font-semibold cursor-not-allowed">
                                오픈채팅 URL이 아직 설정되지 않았습니다
                            </button>
                        <?php endif; ?>
                    </div>

                    <div class="bg-zinc-800/30 rounded-2xl border border-zinc-700/30 p-5">
                        <h3 class="text-sm font-semibold mb-4">최근 생성 목록</h3>
                        <div id="<?php echo studio_layout_h($recentContainerId); ?>" class="space-y-3">
                            <?php if (empty($recentSongs)): ?>
                                <p class="text-xs text-zinc-500 text-center py-4">아직 생성된 노래가 없습니다.</p>
                            <?php else: ?>
                                <?php foreach ($recentSongs as $song): ?>
                                    <?php
                                    $recentSubtitle = studio_layout_time_ago($song['created_at'] ?? '') ?: '방금 전';
                                    studio_render_panel_song_button(
                                        $song,
                                        $recentSubtitle
                                    );
                                    ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <a href="/studio/library.php" class="inline-flex mt-4 text-xs text-purple-300 hover:text-purple-200">모든 노래 보기</a>
                    </div>

                    <div class="bg-zinc-800/30 rounded-2xl border border-zinc-700/30 p-5">
                        <h3 class="text-sm font-semibold mb-4">추천 노래</h3>
                        <div class="space-y-3">
                            <?php if (empty($recommendedSongs)): ?>
                                <p class="text-xs text-zinc-500 text-center py-4">추천 곡이 없습니다.</p>
                            <?php else: ?>
                                <?php foreach ($recommendedSongs as $song): ?>
                                    <?php
                                    $recommendedSubtitle = (string) ($song['user_name'] ?? $song['artist'] ?? 'OMU User');
                                    studio_render_panel_song_button(
                                        $song,
                                        $recommendedSubtitle
                                    );
                                    ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <a href="/studio/explore.php" class="inline-flex mt-4 text-xs text-purple-300 hover:text-purple-200">모든 노래 보기</a>
                    </div>

                    <div class="bg-zinc-800/30 rounded-2xl border border-zinc-700/30 p-5">
                        <h3 class="text-sm font-semibold mb-4">좋아요 &amp; 리뷰</h3>
                        <div class="space-y-4">
                            <div>
                                <p class="text-[11px] text-zinc-500 mb-2">베스트 좋아요 TOP 3</p>
                                <div class="space-y-2">
                                    <?php if (empty($topLikedSongs)): ?>
                                        <p class="text-xs text-zinc-500">아직 데이터가 없습니다.</p>
                                    <?php else: ?>
                                        <?php foreach ($topLikedSongs as $song): ?>
                                            <?php
                                            $likedSubtitle = (string) ($song['user_name'] ?? 'OMU User');
                                            $likeCount = max(0, (int) ($song['like_count'] ?? 0));
                                            $likeMeta = '<span class="text-[10px] font-semibold px-2 py-1 rounded-full bg-rose-500/20 text-rose-100 border border-rose-300/30">♥ ' . studio_layout_h($likeCount) . '</span>';
                                            studio_render_panel_song_button(
                                                $song,
                                                $likedSubtitle,
                                                '이미지 없음',
                                                true,
                                                $likeMeta
                                            );
                                            ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div>
                                <p class="text-[11px] text-zinc-500 mb-2">베스트 리뷰 TOP 3</p>
                                <div class="space-y-2">
                                    <?php if (empty($topReviewedSongs)): ?>
                                        <p class="text-xs text-zinc-500">아직 데이터가 없습니다.</p>
                                    <?php else: ?>
                                        <?php foreach ($topReviewedSongs as $song): ?>
                                            <?php
                                            $reviewSubtitle = (string) ($song['user_name'] ?? 'OMU User');
                                            $reviewCount = max(0, (int) ($song['review_count'] ?? 0));
                                            $avgRating = isset($song['avg_rating']) ? (float) $song['avg_rating'] : 0.0;
                                            $reviewMeta = '<span class="text-[10px] font-semibold px-2 py-1 rounded-full bg-amber-500/20 text-amber-100 border border-amber-300/30">리뷰 ' . studio_layout_h($reviewCount) . ' · ★' . studio_layout_h(number_format($avgRating, 1)) . '</span>';
                                            studio_render_panel_song_button(
                                                $song,
                                                $reviewSubtitle,
                                                '이미지 없음',
                                                true,
                                                $reviewMeta
                                            );
                                            ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <a href="/studio/explore.php" class="inline-flex mt-4 text-xs text-purple-300 hover:text-purple-200">커뮤니티 반응 보기</a>
                    </div>
                </div>
            </div>
            <?php
    }
}
