<?php
/**
 * OMU Studio - Profile Page
 * 사용자 프로필 페이지
 */
session_start();

// Check login
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_logged_in'])) {
    header('Location: /omu-admin/?page=login&redirect=' . urlencode('/studio/profile.php'));
    exit;
}

$userId = $_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? null;
$userName = $_SESSION['user_name'] ?? $_SESSION['admin_user_name'] ?? '사용자';
$userEmail = $_SESSION['user_email'] ?? $_SESSION['admin_user_email'] ?? $_SESSION['admin_email'] ?? '';
$isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

// Load environment
require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../public/includes/seo_meta.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/SubscriptionService.php';
require_once __DIR__ . '/includes/studio_layout.php';

// Get user data
$userData = [
    'credits' => 0,
    'total_songs' => 0,
    'created_at' => date('Y-m-d'),
    'plan' => '무료'
];
$user = [];
$recentSongs = [];
$userReviews = [];
$sidebarSongs = [];

try {
    $db = Database::getInstance()->getConnection();
    
    if ($userId) {
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([(int) $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    // Admin session fallback: resolve actual user by email when id mapping is missing.
    if (empty($user) && !empty($userEmail)) {
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([(string) $userEmail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        if (!empty($user['id'])) {
            $userId = (int) $user['id'];
            $_SESSION['admin_user_id'] = $userId;
        }
    }
    
    if ($user) {
        $userData['credits'] = (int) ($user['credits'] ?? 0);
        $userData['total_songs'] = $user['total_songs_created'] ?? 0;
        $userData['created_at'] = $user['created_at'] ?? date('Y-m-d');
        $userName = $user['name'] ?? $userName;
        $userEmail = $user['email'] ?? $userEmail;
    }

    if (!empty($userId)) {
        $benefits = SubscriptionService::getUserBenefits($db, (int) $userId, false);
        if (!empty($benefits['is_subscription_active'])) {
            $userData['plan'] = (string) ($benefits['plan_name'] ?? $userData['plan']);
        }
    }
    
    // Get recent songs for main content
    $stmt = $db->prepare("SELECT * FROM user_songs WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$userId]);
    $recentSongs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get user's recent reviews
    try {
        $stmt = $db->prepare("
            SELECT
                r.id,
                r.rating,
                r.content,
                r.created_at,
                s.id AS song_id,
                s.title AS song_title
            FROM song_reviews r
            LEFT JOIN user_songs s ON s.id = r.song_id
            WHERE r.user_id = ?
            ORDER BY r.created_at DESC
            LIMIT 5
        ");
        $stmt->execute([$userId]);
        $userReviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $userReviews = [];
    }
    
    // Keep right panel behavior consistent with other studio pages
    $stmt = $db->query("
        SELECT s.*, u.name as user_name 
        FROM user_songs s 
        LEFT JOIN users u ON s.user_id = u.id 
        WHERE s.is_public = 1 
        ORDER BY s.created_at DESC
        LIMIT 8
    ");
    $sidebarSongs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    // Ignore errors
}

$memberSince = date('Y-m', strtotime($userData['created_at']));
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo omu_render_seo_meta(['title' => '내 프로필 - OMU Studio']); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="/images/omu-logo.png">
    <link rel="apple-touch-icon" href="/images/omu-logo.png">
    <style>
        * { font-family: 'Outfit', sans-serif; }
        body { background: #09090b; color: #fff; }
        .glass { background: rgba(24, 24, 27, 0.8); backdrop-filter: blur(20px); }
        .sidebar-link.active {
            background-color: rgba(168, 85, 247, 0.1);
            color: #fff;
            border: 1px solid rgba(168, 85, 247, 0.2);
        }
        
        /* Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #09090b; }
        ::-webkit-scrollbar-thumb { background: #27272a; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #3f3f46; }
    </style>
</head>
<body class="min-h-screen">

    <?php
    studio_render_desktop_sidebar([
        'active' => 'profile',
        'userName' => $userName,
        'profileImage' => $user['profile_image'] ?? '',
        'userCredits' => ($userData['credits'] ?? 0),
        'isAdmin' => $isAdmin,
        'showUser' => true,
        'logoutUrl' => '/api/auth/logout.php?redirect=/'
    ]);
    studio_render_mobile_shell([
        'active' => 'profile',
        'userName' => $userName,
        'profileImage' => $user['profile_image'] ?? '',
        'userCredits' => ($userData['credits'] ?? 0),
        'isAdmin' => $isAdmin,
        'showUser' => true,
        'logoutUrl' => '/api/auth/logout.php?redirect=/'
    ]);
    ?>

    <main class="lg:ml-64 min-h-screen pt-14 lg:pt-0">
        <div class="flex flex-col lg:flex-row min-h-screen">
            <!-- Center Content: Profile Data -->
            <div class="flex-1 p-4 lg:p-8 overflow-y-auto">
                
                <!-- Profile Header -->
                <div class="glass rounded-3xl border border-zinc-800/50 p-6 md:p-8 mb-6">
                    <div class="flex flex-col md:flex-row items-center gap-6">
                        <!-- Avatar -->
                        <div class="w-28 h-28 rounded-full bg-gradient-to-br from-purple-500 to-pink-500 flex items-center justify-center text-4xl font-bold shadow-2xl shadow-purple-500/30 ring-4 ring-zinc-900 overflow-hidden">
                            <?php if (!empty($user['profile_image'])): ?>
                            <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" alt="" class="w-full h-full object-cover">
                            <?php else: ?>
                            <?php echo mb_substr($userName, 0, 1); ?>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Info -->
                        <div class="flex-1 text-center md:text-left">
                            <h1 class="text-2xl font-bold mb-1"><?php echo htmlspecialchars($userName); ?></h1>
                            <p class="text-zinc-400 mb-3"><?php echo htmlspecialchars($userEmail); ?></p>
                            <div class="flex flex-wrap justify-center md:justify-start gap-3">
                                <span class="px-3 py-1 rounded-full bg-purple-500/20 text-purple-400 text-sm border border-purple-500/20">
                                    <?php echo $userData['plan']; ?> 플랜
                                </span>
                                <span class="px-3 py-1 rounded-full bg-zinc-800 text-zinc-400 text-sm">
                                    가입일: <?php echo $memberSince; ?>
                                </span>
                                <?php if ($isAdmin): ?>
                                <span class="px-3 py-1 rounded-full bg-green-500/20 text-green-400 text-sm border border-green-500/20">
                                    관리자
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Actions -->
                        <div class="flex flex-col sm:flex-row gap-3">
                            <a href="/studio/settings.php" class="px-5 py-2.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-sm font-medium transition text-center">
                                설정
                            </a>
                            <a href="/studio/pricing.php" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-purple-600 to-pink-600 text-sm font-medium transition hover:opacity-90 shadow-lg shadow-purple-500/20 text-center">
                                크레딧 충전
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Stats -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div class="glass rounded-2xl border border-zinc-800/50 p-5 text-center hover:bg-zinc-800/50 transition">
                        <p class="text-3xl font-bold text-purple-400 mb-1"><?php echo $userData['credits']; ?></p>
                        <p class="text-sm text-zinc-400">보유 크레딧</p>
                    </div>
                    <div class="glass rounded-2xl border border-zinc-800/50 p-5 text-center hover:bg-zinc-800/50 transition">
                        <p class="text-3xl font-bold text-pink-400 mb-1"><?php echo $userData['total_songs']; ?></p>
                        <p class="text-sm text-zinc-400">생성한 노래</p>
                    </div>
                    <div class="glass rounded-2xl border border-zinc-800/50 p-5 text-center hover:bg-zinc-800/50 transition">
                        <p class="text-3xl font-bold text-blue-400 mb-1"><?php echo count($recentSongs); ?></p>
                        <p class="text-sm text-zinc-400">라이브러리</p>
                    </div>
                    <div class="glass rounded-2xl border border-zinc-800/50 p-5 text-center hover:bg-zinc-800/50 transition">
                        <p class="text-3xl font-bold text-green-400 mb-1">활성</p>
                        <p class="text-sm text-zinc-400">계정 상태</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 2xl:grid-cols-2 gap-6 mb-6">
                    <!-- Recent Songs -->
                    <div class="glass rounded-2xl border border-zinc-800/50 p-6">
                        <div class="flex items-center justify-between mb-5">
                            <h2 class="text-lg font-semibold">최근 생성한 노래</h2>
                            <a href="/studio/library.php" class="text-sm text-purple-400 hover:text-purple-300 transition flex items-center gap-1">
                                전체보기 <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>

                        <?php if (empty($recentSongs)): ?>
                        <div class="text-center py-10">
                            <div class="w-16 h-16 rounded-full bg-zinc-800 flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8 text-zinc-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"/></svg>
                            </div>
                            <p class="text-zinc-500 mb-4">아직 생성한 노래가 없습니다</p>
                            <a href="/studio/" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-500 text-sm font-medium transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                첫 노래 만들기
                            </a>
                        </div>
                        <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($recentSongs as $song): ?>
                            <div class="flex items-center gap-4 p-3 rounded-xl hover:bg-zinc-800/50 transition cursor-pointer" onclick="playSong(<?php echo htmlspecialchars(json_encode([
                                'id' => $song['id'],
                                'title' => $song['title'],
                                'audio_url' => $song['audio_url'],
                                'artist' => $userName
                            ])); ?>)">
                                <div class="w-12 h-12 rounded-lg bg-gradient-to-br from-purple-600/50 to-pink-600/50 flex items-center justify-center flex-shrink-0 relative overflow-hidden">
                                    <?php if (!empty($song['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($song['image_url']); ?>" alt="" class="w-full h-full object-cover">
                                    <?php else: ?>
                                    <svg class="w-5 h-5 text-white/80" fill="currentColor" viewBox="0 0 24 24"><path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z"/></svg>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="font-medium truncate"><?php echo htmlspecialchars($song['title']); ?></p>
                                    <p class="text-xs text-zinc-500"><?php echo date('Y.m.d', strtotime($song['created_at'])); ?> · <?php echo htmlspecialchars($song['style'] ?? 'Auto'); ?></p>
                                </div>
                                <div class="p-2 rounded-full bg-zinc-800 text-white opacity-0 group-hover:opacity-100 transition">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- User Reviews -->
                    <div class="glass rounded-2xl border border-zinc-800/50 p-6">
                        <div class="flex items-center justify-between mb-5">
                            <h2 class="text-lg font-semibold">사용자 리뷰</h2>
                            <a href="/studio/explore.php" class="text-sm text-purple-400 hover:text-purple-300 transition flex items-center gap-1">
                                둘러보기 <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>

                        <?php if (empty($userReviews)): ?>
                        <div class="text-center py-10">
                            <div class="w-16 h-16 rounded-full bg-zinc-800 flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8 text-zinc-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-4l-4 4v-4z"/></svg>
                            </div>
                            <p class="text-zinc-500">아직 작성한 리뷰가 없습니다</p>
                        </div>
                        <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($userReviews as $review): ?>
                            <div class="p-3 rounded-xl hover:bg-zinc-800/50 transition border border-zinc-800/40">
                                <div class="flex items-start justify-between gap-3 mb-1.5">
                                    <p class="font-medium truncate text-sm">
                                        <?php echo htmlspecialchars($review['song_title'] ?? '삭제된 노래'); ?>
                                    </p>
                                    <span class="text-xs text-zinc-500 flex-shrink-0">
                                        <?php echo date('Y.m.d', strtotime($review['created_at'])); ?>
                                    </span>
                                </div>
                                <div class="flex items-center gap-1 mb-2">
                                    <?php $rating = (int)($review['rating'] ?? 0); ?>
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <svg class="w-3.5 h-3.5 <?php echo $i <= $rating ? 'text-yellow-400' : 'text-zinc-700'; ?>" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.922-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.176 0l-2.8 2.034c-.784.57-1.838-.196-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81H7.03a1 1 0 00.95-.69l1.07-3.292z"/></svg>
                                    <?php endfor; ?>
                                </div>
                                <p class="text-sm text-zinc-300 line-clamp-2"><?php echo htmlspecialchars($review['content'] ?? ''); ?></p>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <a href="/studio/settings.php" class="glass rounded-2xl border border-zinc-800/50 p-5 flex items-center gap-4 hover:bg-zinc-800/30 transition group">
                        <div class="w-12 h-12 rounded-xl bg-zinc-800 flex items-center justify-center group-hover:bg-zinc-700 transition">
                            <svg class="w-6 h-6 text-zinc-400 group-hover:text-white transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <div>
                            <h3 class="font-medium">계정 설정</h3>
                            <p class="text-sm text-zinc-500">비밀번호 변경 및 알림 설정</p>
                        </div>
                    </a>
                    
                    <a href="/studio/pricing.php" class="glass rounded-2xl border border-zinc-800/50 p-5 flex items-center gap-4 hover:bg-zinc-800/30 transition group">
                        <div class="w-12 h-12 rounded-xl bg-purple-500/20 flex items-center justify-center group-hover:bg-purple-500/30 transition">
                            <svg class="w-6 h-6 text-purple-400 group-hover:text-purple-300 transition" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm.31-8.86c-1.77-.45-2.34-.94-2.34-1.67 0-.84.79-1.43 2.1-1.43 1.38 0 1.9.66 1.94 1.64h1.71c-.05-1.34-.87-2.57-2.49-2.97V5H10.9v1.69c-1.51.32-2.72 1.3-2.72 2.81 0 1.79 1.49 2.69 3.66 3.21 1.95.46 2.34 1.15 2.34 1.87 0 .53-.39 1.39-2.1 1.39-1.6 0-2.23-.72-2.32-1.64H8.04c.1 1.7 1.36 2.66 2.86 2.97V19h2.34v-1.67c1.52-.29 2.72-1.16 2.73-2.77-.01-2.2-1.9-2.96-3.66-3.42z"/></svg>
                        </div>
                        <div>
                            <h3 class="font-medium">크레딧 충전</h3>
                            <p class="text-sm text-zinc-500">더 많은 노래를 만들어보세요</p>
                        </div>
                    </a>
                </div>
            </div>
            
            <!-- Right Sidebar: Recommended Songs (Same as Explore) -->
            <?php
            studio_render_right_panel([
                'songs' => $sidebarSongs,
                'userCredits' => ($userData['credits'] ?? 0),
                'panelClass' => 'w-full lg:w-80 border-l border-zinc-800/50 bg-zinc-950/50 hidden xl:block',
                'recentContainerId' => 'recentSongs'
            ]);
            ?>
        </div>
    
    <script>
    function playSong(song) {
        if (typeof globalPlayer !== 'undefined') {
            globalPlayer.play(song);
        } else {
            console.error('Global player not loaded');
        }
    }
    </script>

<?php include_once __DIR__ . '/../public/includes/site_footer.php'; ?>

<?php include_once __DIR__ . '/../public/includes/player.php'; ?>

</body>
</html>
