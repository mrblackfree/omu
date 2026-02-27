<?php require_once __DIR__ . '/_guard.php'; ?>
<?php
$pageTitles = [
    'dashboard' => '대시보드',
    'categories' => '카테고리 관리',
    'users' => '사용자 관리',
    'credits' => '크레딧 관리',
    'subscriptions' => '구독 관리',
    'payment_settings' => '결제 설정',
    'email_settings' => '이메일 설정',
    'songs' => '음원 관리',
    'playlists' => '플레이리스트 관리',
    'samples' => '샘플 관리',
    'settings' => '사이트 설정',
    'seo_settings' => 'SEO 설정',
    'studio_modal_notice' => '스튜디오 공지',
    'legal' => '약관/정책',
];
$currentTitle = $pageTitles[$view] ?? '관리자 패널';

$menuItems = [
    ['key' => 'dashboard', 'label' => '대시보드', 'href' => '/omu-admin/?page=dashboard'],
    ['key' => 'categories', 'label' => '카테고리 관리', 'href' => '/omu-admin/?page=categories'],
    ['key' => 'users', 'label' => '사용자 관리', 'href' => '/omu-admin/?page=users'],
    ['key' => 'credits', 'label' => '크레딧 관리', 'href' => '/omu-admin/?page=credits'],
    ['key' => 'subscriptions', 'label' => '구독 관리', 'href' => '/omu-admin/?page=subscriptions'],
    ['key' => 'payment_settings', 'label' => '결제 설정', 'href' => '/omu-admin/?page=payment_settings'],
    ['key' => 'email_settings', 'label' => '이메일 설정', 'href' => '/omu-admin/?page=email_settings'],
    ['key' => 'songs', 'label' => '음원 관리', 'href' => '/omu-admin/?page=songs'],
    ['key' => 'playlists', 'label' => '플레이리스트 관리', 'href' => '/omu-admin/?page=playlists'],
    ['key' => 'samples', 'label' => '샘플 관리', 'href' => '/omu-admin/?page=samples'],
    ['key' => 'settings', 'label' => '사이트 설정', 'href' => '/omu-admin/?page=settings'],
    ['key' => 'seo_settings', 'label' => 'SEO 설정', 'href' => '/omu-admin/?page=seo_settings'],
    ['key' => 'studio_modal_notice', 'label' => '스튜디오 공지', 'href' => '/omu-admin/?page=studio_modal_notice'],
    ['key' => 'legal', 'label' => '약관/정책', 'href' => '/omu-admin/?page=legal'],
];
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OMU 관리자</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php
    $i18nClientPath = __DIR__ . '/../../../js/i18n-client.js';
    if (is_file($i18nClientPath)) {
        echo "<script>\n" . file_get_contents($i18nClientPath) . "\n</script>\n";
    } else {
        echo '<script defer src="/js/i18n-client.js"></script>' . "\n";
    }
    ?>
    <script src="/api/text-repair-global.php"></script>
    <link href="https://fonts.googleapis.com/css2?family=Pretendard:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="/images/omu-logo.png">
    <link rel="apple-touch-icon" href="/images/omu-logo.png">
    <style>
        body { font-family: 'Pretendard', sans-serif; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">
    <div id="adminSidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden" onclick="closeAdminSidebar()"></div>

    <aside id="adminSidebar" class="fixed inset-y-0 left-0 z-40 w-72 lg:w-64 bg-gray-900 text-white flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out">
        <div class="p-6 border-b border-gray-800/80 flex items-center justify-between">
            <h1 class="text-2xl font-bold tracking-wider text-purple-400">OMU Admin</h1>
            <button type="button" class="lg:hidden text-gray-400 hover:text-white" onclick="closeAdminSidebar()" aria-label="사이드바 닫기">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <nav class="flex-1 px-4 py-4 space-y-2 overflow-y-auto">
            <?php foreach ($menuItems as $item): ?>
                <a href="<?php echo htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>"
                    class="flex items-center px-4 py-3 rounded-lg hover:bg-gray-800 transition <?php echo $view === $item['key'] ? 'bg-gray-800 text-purple-400' : 'text-gray-300'; ?>"
                    onclick="closeAdminSidebar()">
                    <span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                </a>
            <?php endforeach; ?>

            <div class="border-t border-gray-800 my-4"></div>
            <p class="px-4 py-2 text-xs text-gray-500 uppercase tracking-wider">바로가기</p>

            <a href="/public/" class="flex items-center px-4 py-3 rounded-lg hover:bg-gray-800 transition text-gray-400" target="_blank" rel="noopener">
                <span>메인 사이트</span>
            </a>
            <a href="/studio/" class="flex items-center px-4 py-3 rounded-lg hover:bg-gray-800 transition text-gray-400" target="_blank" rel="noopener">
                <span>스튜디오</span>
            </a>
        </nav>

        <div class="p-6 border-t border-gray-800">
            <a href="/omu-admin/?page=logout" class="flex items-center text-gray-400 hover:text-white transition w-full text-left">
                <span>로그아웃</span>
            </a>
        </div>
    </aside>

    <main class="lg:ml-64 min-h-screen">
        <header class="bg-white shadow-sm sticky top-0 z-20 border-b border-gray-100">
            <div class="px-4 sm:px-6 lg:px-8 py-4 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" class="lg:hidden p-2 rounded-lg border border-gray-200 text-gray-600" onclick="openAdminSidebar()" aria-label="메뉴 열기">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <h2 class="text-lg sm:text-xl font-semibold text-gray-800 truncate"><?php echo htmlspecialchars($currentTitle, ENT_QUOTES, 'UTF-8'); ?></h2>
                </div>

                <div class="flex items-center space-x-4 shrink-0">
                    <div data-omu-lang-switcher data-i18n-ignore="1">
                        <label class="inline-flex items-center">
                            <select data-omu-lang-select onchange="window.__omuHandleLanguageChange && window.__omuHandleLanguageChange(this.value)" class="h-9 rounded-full border border-gray-300 bg-white px-3 text-xs text-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-400" aria-label="Language">
                                <option value="ko">한국어</option>
                                <option value="en">English</option>
                            </select>
                        </label>
                    </div>
                    <a href="/public/" target="_blank" rel="noopener" class="text-sm text-gray-500 hover:text-purple-600 transition">사이트 보기</a>
                    <a href="/studio/" target="_blank" rel="noopener" class="text-sm text-gray-500 hover:text-purple-600 transition">스튜디오 보기</a>
                    <div class="h-6 w-px bg-gray-200"></div>
                    <span class="text-sm text-gray-600">관리자</span>
                    <div class="w-8 h-8 rounded-full bg-purple-100 flex items-center justify-center text-purple-600 font-bold">A</div>
                </div>
            </div>
        </header>

        <div class="p-4 sm:p-6 lg:p-8">
            <?php
            $viewPath = __DIR__ . "/$view.php";
            if (file_exists($viewPath)) {
                include $viewPath;
            } else {
                echo "<div class='bg-white p-6 rounded-xl shadow-sm'>페이지를 찾을 수 없습니다: " . htmlspecialchars($view, ENT_QUOTES, 'UTF-8') . "</div>";
            }
            ?>
        </div>

        <?php
        $siteFooterOptions = ['theme' => 'light'];
        include_once __DIR__ . '/../../../public/includes/site_footer.php';
        ?>
    </main>

    <script>
        function openAdminSidebar() {
            const sidebar = document.getElementById('adminSidebar');
            const overlay = document.getElementById('adminSidebarOverlay');
            if (sidebar) sidebar.classList.remove('-translate-x-full');
            if (overlay) overlay.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeAdminSidebar() {
            const sidebar = document.getElementById('adminSidebar');
            const overlay = document.getElementById('adminSidebarOverlay');
            if (sidebar) sidebar.classList.add('-translate-x-full');
            if (overlay) overlay.classList.add('hidden');
            document.body.style.overflow = '';
        }

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 1024) {
                document.body.style.overflow = '';
                const overlay = document.getElementById('adminSidebarOverlay');
                if (overlay) overlay.classList.add('hidden');
            }
        });
    </script>
</body>
</html>

