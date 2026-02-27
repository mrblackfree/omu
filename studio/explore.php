<?php
/**
 * OMU Studio - Explore Page
 * 공개된 사용자 음악 둘러보기 페이지
 */
session_start();

$isLoggedIn = isset($_SESSION['user_id']) || isset($_SESSION['admin_logged_in']);
$userId = intval($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
$userName = $_SESSION['user_name'] ?? $_SESSION['admin_user_name'] ?? $_SESSION['admin_name'] ?? '';
$userCredits = 0;

require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../public/includes/seo_meta.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/SongRetentionService.php';
require_once __DIR__ . '/includes/studio_layout.php';

// Get public songs for main area
$publicSongs = [];
$totalSongs = 0;
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 24;
$offset = ($page - 1) * $perPage;
$sharedSongId = max(0, intval($_GET['song'] ?? 0));
$sharedSong = null;

// Get sidebar songs
$sidebarSongs = [];
$user = [];

try {
    $db = Database::getInstance()->getConnection();
    SongRetentionService::purgeExpiredSongs($db);

    $db->exec("
        CREATE TABLE IF NOT EXISTS song_likes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            song_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_song_like_user (song_id, user_id),
            KEY idx_song_likes_song (song_id),
            KEY idx_song_likes_user (user_id),
            KEY idx_song_likes_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $db->exec("
        CREATE TABLE IF NOT EXISTS song_reviews (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            song_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            rating TINYINT UNSIGNED NULL,
            content TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_song_review_user (song_id, user_id),
            KEY idx_song_reviews_song (song_id),
            KEY idx_song_reviews_user (user_id),
            KEY idx_song_reviews_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    
    // Count total public songs
    $stmt = $db->query("SELECT COUNT(*) FROM user_songs WHERE is_public = 1");
    $totalSongs = $stmt->fetchColumn();
    
    // Get public songs with engagement info
    $likedSelect = '0 AS liked_by_me';
    $params = [];
    if (!empty($userId)) {
        $likedSelect = "(SELECT COUNT(*) FROM song_likes sl_me WHERE sl_me.song_id = s.id AND sl_me.user_id = ?) AS liked_by_me";
        $params[] = intval($userId);
    }

    $stmt = $db->prepare("
        SELECT
            s.*,
            u.name as user_name,
            COALESCE(lc.like_count, 0) AS like_count,
            COALESCE(rc.review_count, 0) AS review_count,
            COALESCE(rc.avg_rating, 0) AS avg_rating,
            {$likedSelect}
        FROM user_songs s
        LEFT JOIN users u ON s.user_id = u.id
        LEFT JOIN (
            SELECT song_id, COUNT(*) AS like_count
            FROM song_likes
            GROUP BY song_id
        ) lc ON lc.song_id = s.id
        LEFT JOIN (
            SELECT song_id, COUNT(*) AS review_count, ROUND(AVG(rating), 2) AS avg_rating
            FROM song_reviews
            GROUP BY song_id
        ) rc ON rc.song_id = s.id
        WHERE s.is_public = 1
        ORDER BY s.created_at DESC
        LIMIT ? OFFSET ?
    ");
    foreach ($params as $idx => $value) {
        $stmt->bindValue($idx + 1, $value, PDO::PARAM_INT);
    }
    $stmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $publicSongs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($sharedSongId > 0) {
        $sharedLikedSelect = '0 AS liked_by_me';
        $sharedSelectParams = [];
        if (!empty($userId)) {
            $sharedLikedSelect = "(SELECT COUNT(*) FROM song_likes sl_me WHERE sl_me.song_id = s.id AND sl_me.user_id = ?) AS liked_by_me";
            $sharedSelectParams[] = intval($userId);
        }

        $sharedStmt = $db->prepare("
            SELECT
                s.*,
                u.name as user_name,
                COALESCE(lc.like_count, 0) AS like_count,
                COALESCE(rc.review_count, 0) AS review_count,
                COALESCE(rc.avg_rating, 0) AS avg_rating,
                {$sharedLikedSelect}
            FROM user_songs s
            LEFT JOIN users u ON s.user_id = u.id
            LEFT JOIN (
                SELECT song_id, COUNT(*) AS like_count
                FROM song_likes
                GROUP BY song_id
            ) lc ON lc.song_id = s.id
            LEFT JOIN (
                SELECT song_id, COUNT(*) AS review_count, ROUND(AVG(rating), 2) AS avg_rating
                FROM song_reviews
                GROUP BY song_id
            ) rc ON rc.song_id = s.id
            WHERE s.is_public = 1 AND s.id = ?
            LIMIT 1
        ");
        $sharedBindIndex = 1;
        foreach ($sharedSelectParams as $value) {
            $sharedStmt->bindValue($sharedBindIndex++, $value, PDO::PARAM_INT);
        }
        $sharedStmt->bindValue($sharedBindIndex, $sharedSongId, PDO::PARAM_INT);
        $sharedStmt->execute();
        $sharedSong = $sharedStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    
    // Resolve admin session to local user row when id is missing.
    if ($userId <= 0 && isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true && !empty($_SESSION['admin_email'])) {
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

    // Get recommendations for sidebar (Random for now)
    $stmt = $db->query("
        SELECT s.*, u.name as user_name 
        FROM user_songs s 
        LEFT JOIN users u ON s.user_id = u.id 
        WHERE s.is_public = 1 
        ORDER BY RAND() 
        LIMIT 5
    ");
    $sidebarSongs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get user info if logged in (for sidebar credits)
    if ($userId > 0) {
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $foundUser = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($foundUser) {
            $user = $foundUser;
            $userName = $foundUser['name'] ?? $userName;
            $userCredits = intval($foundUser['credits'] ?? 0);
        }
    }
    
} catch (Exception $e) {
    // Ignore
}

$totalPages = ceil($totalSongs / $perPage);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo omu_render_seo_meta(['title' => '공개 음원 듣기 - OMU Studio']); ?>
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
        .song-card { transition: all 0.3s ease; }
        .song-card:hover { transform: translateY(-4px); }
        .song-card:hover .play-overlay { opacity: 1; }
        .play-overlay { transition: opacity 0.3s ease; }
        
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
        'active' => 'explore',
        'userName' => $userName ?: ($_SESSION['user_email'] ?? $_SESSION['admin_email'] ?? '사용자'),
        'profileImage' => $user['profile_image'] ?? '',
        'userCredits' => $userCredits,
        'isAdmin' => (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true),
        'showUser' => $isLoggedIn,
        'logoutUrl' => '/api/auth/logout.php?redirect=/'
    ]);
    studio_render_mobile_shell([
        'active' => 'explore',
        'userName' => $userName,
        'profileImage' => $user['profile_image'] ?? '',
        'userCredits' => $userCredits,
        'isAdmin' => (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true),
        'showUser' => $isLoggedIn,
        'logoutUrl' => '/api/auth/logout.php?redirect=/'
    ]);
    ?>

    <!-- Main Content -->
    <main class="lg:ml-64 min-h-screen pt-14 lg:pt-0">
        <div class="flex flex-col lg:flex-row min-h-screen">
            <!-- Center Content: Explore Grid -->
            <div class="flex-1 p-4 lg:p-8 overflow-y-auto">
                
                <!-- Explore Header -->
                <div
                    class="relative mb-8 overflow-hidden rounded-3xl border border-zinc-700/50 bg-[linear-gradient(120deg,rgba(59,130,246,0.18),rgba(17,24,39,0.9),rgba(16,185,129,0.16))]">
                    <div
                        class="absolute inset-0 bg-[radial-gradient(circle_at_18%_20%,rgba(96,165,250,0.18),transparent_48%),radial-gradient(circle_at_82%_24%,rgba(16,185,129,0.14),transparent_52%)]">
                    </div>
                    <div class="relative px-6 lg:px-8 py-6 lg:py-8">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                            <div class="flex items-start gap-4">
                                <div
                                    class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-400 to-emerald-500 flex items-center justify-center shadow-lg shadow-sky-500/30 ring-1 ring-white/20 flex-shrink-0">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999A5.002 5.002 0 006 10a4.5 4.5 0 00-3 8.5z" />
                                    </svg>
                                </div>
                                <div>
                                    <h1 class="text-2xl lg:text-3xl font-bold tracking-tight mb-1">공개 음원 듣기</h1>
                                    <p class="text-sm text-zinc-200/90">다른 사용자가 만든 공개된 노래를 발견하고, 재생목록에 담아 감상해 보세요.</p>
                                    <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                                        <span class="px-2.5 py-1 rounded-full bg-sky-400/20 text-sky-100 border border-sky-300/35">실시간 공개곡</span>
                                        <span class="px-2.5 py-1 rounded-full bg-emerald-400/20 text-emerald-100 border border-emerald-300/35">추천 탐색</span>
                                        <span class="px-2.5 py-1 rounded-full bg-white/10 text-zinc-100 border border-white/20">플레이리스트 담기</span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="hidden lg:flex items-center gap-4 mr-2">
                                    <button onclick="toggleNotificationBox()"
                                        class="notif-trigger group relative flex items-center gap-3 px-4 py-2.5 rounded-2xl bg-zinc-900/70 border border-zinc-700/60 hover:bg-zinc-800/70 transition shadow-[0_8px_20px_rgba(0,0,0,0.35)]">
                                        <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-white/5 border border-white/10">
                                            <svg class="w-5 h-5 text-zinc-300 group-hover:text-white transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                            </svg>
                                        </span>
                                        <div class="flex flex-col leading-tight">
                                            <span class="text-[10px] uppercase tracking-[0.2em] text-zinc-500">Inbox</span>
                                            <span class="text-sm font-semibold text-zinc-100 group-hover:text-white transition">메세지함</span>
                                        </div>
                                        <span id="notifBadgeDesktop" class="ml-auto text-[11px] font-semibold px-2.5 py-1 rounded-full bg-rose-500/20 text-rose-100 border border-rose-300/40 hidden">0</span>
                                    </button>
                                </div>
                                <a href="/studio/"
                                    class="flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-500 font-medium transition shadow-lg shadow-purple-600/20">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    <span>테마별 제작</span>
                                </a>
                            </div>
                        </div>

                        <!-- Filter Tabs -->
                        <div class="mt-5 flex items-center gap-2 bg-zinc-900/50 p-1 rounded-xl w-fit border border-zinc-700/60">
                            <button class="px-4 py-2 rounded-lg bg-zinc-800 text-white text-sm font-medium shadow-sm">전체</button>
                            <button class="px-4 py-2 rounded-lg text-zinc-300 text-sm font-medium hover:text-white transition">최신</button>
                            <button class="px-4 py-2 rounded-lg text-zinc-300 text-sm font-medium hover:text-white transition">인기</button>
                        </div>
                    </div>
                </div>

                <div id="kakaoExternalOpenBanner" class="hidden mb-6 rounded-2xl border border-amber-300/40 bg-amber-500/10 px-4 py-4">
                    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-amber-100">카카오 인앱에서는 재생이 끊길 수 있습니다.</p>
                            <p class="mt-1 text-xs text-amber-50/90">외부 브라우저(Chrome/Safari)에서 열면 끊김이 훨씬 줄어듭니다.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                id="kakaoExternalOpenBtn"
                                type="button"
                                class="inline-flex items-center justify-center rounded-lg bg-amber-300 px-4 py-2 text-sm font-semibold text-zinc-900 hover:bg-amber-200 transition">
                                외부 브라우저에서 열기
                            </button>
                            <button
                                id="kakaoExternalDismissBtn"
                                type="button"
                                class="inline-flex items-center justify-center rounded-lg border border-zinc-500/50 px-3 py-2 text-sm text-zinc-200 hover:bg-zinc-800/60 transition">
                                닫기
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (empty($publicSongs)): ?>
                <!-- Empty State -->
                <div class="text-center py-20 bg-zinc-900/30 rounded-3xl border border-zinc-800/50">
                    <div class="w-20 h-20 rounded-full bg-zinc-800 flex items-center justify-center mx-auto mb-6">
                        <svg class="w-10 h-10 text-zinc-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"/></svg>
                    </div>
                    <h2 class="text-xl font-semibold mb-2">아직 공개된 노래가 없습니다</h2>
                    <p class="text-zinc-500 mb-6">첫 번째 노래를 공개해보세요!</p>
                    <a href="/studio/" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-purple-600 hover:bg-purple-500 font-medium transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        노래 만들기
                    </a>
                </div>
                <?php else: ?>
                
                <!-- Songs Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                    <?php foreach ($publicSongs as $song): ?>
                    <?php 
                        $isLiked = intval($song['liked_by_me'] ?? 0) > 0;
                        $hasReviews = intval($song['review_count'] ?? 0) > 0;
                        $durationDisplay = '0:00';
                        $rawDuration = $song['duration'] ?? null;
                        if (is_numeric($rawDuration)) {
                            $seconds = max(0, (int) round(floatval($rawDuration)));
                            $durationDisplay = sprintf('%d:%02d', floor($seconds / 60), $seconds % 60);
                        } elseif (is_string($rawDuration) && trim($rawDuration) !== '') {
                            $rawDuration = trim($rawDuration);
                            if (preg_match('/^\d+:\d{2}$/', $rawDuration)) {
                                $durationDisplay = $rawDuration;
                            } elseif (preg_match('/^\d+:\d{2}:\d{2}$/', $rawDuration)) {
                                $parts = explode(':', $rawDuration);
                                $durationDisplay = sprintf('%d:%02d', ((int) $parts[0] * 60) + (int) $parts[1], (int) $parts[2]);
                            }
                        }
                        $videoPublic = intval($song['video_is_public'] ?? 0) === 1;
                        $videoUrl = $videoPublic ? trim((string) ($song['video_url'] ?? '')) : '';
                        $videoImageUrl = $videoPublic ? trim((string) ($song['video_image_url'] ?? '')) : '';
                        $hasPublicVideo = $videoUrl !== '';
                        $songData = htmlspecialchars(json_encode([
                            'id' => $song['id'],
                            'title' => $song['title'],
                            'audio_url' => $song['audio_url'],
                            'artist' => $song['user_name'] ?? 'OMU User',
                            'lyrics' => $song['lyrics'] ?? '',
                            'image_url' => $song['image_url'] ?? '',
                            'video_url' => $videoUrl,
                            'video_image_url' => $videoImageUrl,
                            'video_is_public' => $videoPublic ? 1 : 0,
                            'like_count' => intval($song['like_count'] ?? 0),
                            'review_count' => intval($song['review_count'] ?? 0),
                            'avg_rating' => floatval($song['avg_rating'] ?? 0),
                            'liked_by_me' => intval($song['liked_by_me'] ?? 0) > 0
                        ]));
                    ?>
                    <div class="song-card group cursor-pointer" onclick="playSong(<?php echo $songData; ?>)">
                        <!-- Thumbnail -->
                        <div class="relative aspect-square rounded-xl overflow-hidden mb-3 bg-gradient-to-br from-purple-600/30 to-pink-600/30 shadow-lg group-hover:shadow-purple-500/20 transition-all duration-300"
                            onclick="openSongQuickActions(event, <?php echo $songData; ?>)">
                            <?php if (!empty($song['image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($song['image_url']); ?>" alt="" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                            <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center bg-zinc-900 group-hover:scale-110 transition-transform duration-500">
                                <svg class="w-8 h-8 text-zinc-700" fill="currentColor" viewBox="0 0 24 24"><path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z"/></svg>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Play Overlay -->
                            <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                <div class="w-9 h-9 rounded-full bg-purple-600 flex items-center justify-center shadow-lg transform scale-90 group-hover:scale-100 transition-transform duration-300">
                                    <svg class="w-4 h-4 text-white ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                </div>
                            </div>

                            <!-- Like / Review badges (Bottom Left) -->
                            <div class="absolute bottom-2 left-2 z-20 flex items-center gap-1.5">
                                <button
                                    type="button"
                                    class="song-like-btn inline-flex items-center gap-1.5 px-2 py-1 rounded-lg backdrop-blur-md text-[11px] font-medium border transition <?php echo $isLiked ? 'bg-red-500/25 border-red-300/60 text-red-100 hover:bg-red-500/35' : 'bg-black/60 border-white/20 text-zinc-100 hover:bg-black/75'; ?>"
                                    data-song-id="<?php echo intval($song['id']); ?>"
                                    data-liked="<?php echo $isLiked ? '1' : '0'; ?>"
                                    onclick="toggleSongLike(event, <?php echo intval($song['id']); ?>, this)">
                                    <span class="song-like-icon"><?php echo $isLiked ? '♥' : '♡'; ?></span>
                                    <span class="song-like-count"><?php echo intval($song['like_count'] ?? 0); ?></span>
                                </button>
                                <button
                                    type="button"
                                    class="song-review-btn inline-flex items-center gap-1.5 px-2 py-1 rounded-lg backdrop-blur-md text-[11px] font-medium border transition <?php echo $hasReviews ? 'bg-yellow-400/25 border-yellow-200/60 text-yellow-100 hover:bg-yellow-400/35' : 'bg-black/60 border-white/20 text-zinc-100 hover:bg-black/75'; ?>"
                                    data-song-id="<?php echo intval($song['id']); ?>"
                                    data-has-review="<?php echo $hasReviews ? '1' : '0'; ?>"
                                    onclick="openReviewModal(event, <?php echo $songData; ?>)">
                                    <span>리뷰</span>
                                    <span class="song-review-count"><?php echo intval($song['review_count'] ?? 0); ?></span>
                                </button>
                            </div>
                            
                            <!-- Duration Badge -->
                            <div class="absolute top-2 right-2 px-2 py-1 rounded bg-black/60 backdrop-blur-md text-xs font-medium">
                                <?php echo htmlspecialchars($durationDisplay, ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <?php if ($hasPublicVideo): ?>
                            <div class="absolute top-2 left-2 px-2 py-1 rounded bg-emerald-500/80 text-[11px] font-semibold text-white">
                                VIDEO
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Info -->
                        <h3 class="font-bold text-sm truncate mb-1 text-zinc-100 group-hover:text-purple-400 transition">
                            <?php echo htmlspecialchars($song['title']); ?>
                        </h3>
                        <div class="flex items-center justify-between">
                            <p class="text-xs text-zinc-500 truncate max-w-[60%]">
                                <?php echo htmlspecialchars($song['user_name'] ?? '사용자'); ?>
                            </p>
                            <div class="flex items-center gap-2">
                                <span class="song-avg-rating text-[10px] text-zinc-400" data-song-id="<?php echo intval($song['id']); ?>">★ <?php echo number_format(floatval($song['avg_rating'] ?? 0), 1); ?></span>
                                <span class="text-[10px] text-zinc-600"><?php echo date('m.d', strtotime($song['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="flex justify-center gap-2 mt-10">
                    <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>" class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 transition">
                        이전
                    </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?page=<?php echo $i; ?>" 
                       class="px-4 py-2 rounded-lg <?php echo $i === $page ? 'bg-purple-600' : 'bg-zinc-800 hover:bg-zinc-700'; ?> transition">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>" class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 transition">
                        다음
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <?php endif; ?>
            </div>
            
            <?php
            studio_render_right_panel([
                'songs' => $sidebarSongs,
                'userCredits' => $userCredits,
                'panelClass' => 'w-full lg:w-80 border-l border-zinc-800/50 bg-zinc-950/50 hidden xl:block',
                'recentContainerId' => 'recentSongs'
            ]);
            ?>
        </div>
    </main>

    <!-- Thumbnail Action Menu -->
    <div id="songQuickActionMenu"
        class="hidden fixed z-[120] w-56 rounded-2xl border border-zinc-700 bg-zinc-950/95 backdrop-blur-xl shadow-2xl">
        <div class="px-4 pt-3 pb-2 border-b border-zinc-800/80">
            <p class="text-xs text-zinc-500 mb-1">노래 빠른 액션</p>
            <p id="songQuickActionTitle" class="text-sm font-semibold truncate text-white"></p>
        </div>
        <div class="p-2 space-y-1">
            <button type="button" onclick="playQuickActionSong()"
                class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-zinc-200 hover:bg-zinc-800 transition">
                <svg class="w-4 h-4 text-purple-400" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M8 5v14l11-7z" />
                </svg>
                재생
            </button>
            <button type="button" onclick="addQuickActionSongToPlaylist()"
                class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-zinc-200 hover:bg-zinc-800 transition">
                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                플레이리스트에 담기
            </button>
            <button id="quickActionPlayVideoBtn" type="button" onclick="playQuickActionVideo()"
                class="hidden w-full flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-zinc-200 hover:bg-zinc-800 transition">
                <svg class="w-4 h-4 text-cyan-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14m-6 4h2a2 2 0 002-2V8a2 2 0 00-2-2H9a2 2 0 00-2 2v8a2 2 0 002 2z" />
                </svg>
                뮤직비디오 재생
            </button>
        </div>
    </div>

    <!-- Song Review Modal -->
    <div id="songReviewModal" class="hidden fixed inset-0 z-[130]">
        <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" onclick="closeReviewModal()"></div>
        <div class="absolute inset-0 flex items-center justify-center p-4">
            <div class="w-full max-w-3xl max-h-[90vh] rounded-3xl border border-zinc-700 bg-zinc-950 shadow-2xl overflow-hidden">
                <div class="flex items-start justify-between gap-4 p-5 border-b border-zinc-800">
                    <div class="flex items-start gap-4 min-w-0">
                        <img id="reviewModalThumb" src="" alt="" class="w-16 h-16 rounded-xl object-cover bg-zinc-800">
                        <div class="min-w-0">
                            <h3 id="reviewModalTitle" class="text-lg font-semibold text-white truncate"></h3>
                            <p id="reviewModalArtist" class="text-sm text-zinc-400 truncate"></p>
                            <div class="mt-2 flex items-center gap-2 text-xs text-zinc-300">
                                <span id="reviewModalLikeCount">♡ 0</span>
                                <span id="reviewModalReviewCount">리뷰 0</span>
                                <span id="reviewModalAvgRating">★ 0.0</span>
                            </div>
                        </div>
                    </div>
                    <button type="button" onclick="closeReviewModal()" aria-label="닫기" class="p-2 rounded-lg text-zinc-400 hover:text-white hover:bg-zinc-800">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="p-5 space-y-4 overflow-y-auto max-h-[calc(90vh-110px)]">
                    <div class="flex items-center gap-2">
                        <button id="reviewModalLikeButton" type="button" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-sm text-zinc-100" onclick="toggleModalSongLike()">♡ 좋아요</button>
                        <button type="button" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-sm text-zinc-100" onclick="playModalSong()">재생</button>
                        <button type="button" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-sm text-zinc-100" onclick="addModalSongToPlaylist()">플레이리스트 담기</button>
                    </div>

                    <div id="reviewWriteBox" class="rounded-2xl border border-zinc-800 bg-zinc-900/50 p-4">
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <p class="text-sm font-medium text-zinc-100">리뷰 작성</p>
                            <select id="reviewRating" class="px-2 py-1 rounded-lg bg-zinc-800 border border-zinc-700 text-sm text-zinc-100">
                                <option value="">별점 없음</option>
                                <option value="5">★★★★★ (5)</option>
                                <option value="4">★★★★☆ (4)</option>
                                <option value="3">★★★☆☆ (3)</option>
                                <option value="2">★★☆☆☆ (2)</option>
                                <option value="1">★☆☆☆☆ (1)</option>
                            </select>
                        </div>
                        <textarea id="reviewContent" rows="3" maxlength="2000" class="w-full px-3 py-2 rounded-xl border border-zinc-700 bg-zinc-900 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="이 노래에 대한 감상을 남겨주세요."></textarea>
                        <div class="mt-3 flex items-center justify-end gap-2">
                            <button type="button" onclick="submitReview()" class="px-4 py-2 rounded-lg bg-purple-600 hover:bg-purple-500 text-sm font-medium text-white">저장</button>
                        </div>
                    </div>

                    <div id="reviewLoginHint" class="hidden rounded-2xl border border-zinc-800 bg-zinc-900/50 p-4 text-sm text-zinc-300">
                        리뷰와 좋아요는 로그인 후 사용할 수 있습니다.
                    </div>

                    <div>
                        <h4 class="text-sm font-medium text-zinc-100 mb-3">리뷰 목록</h4>
                        <div id="reviewList" class="space-y-3"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let quickActionSong = null;
        let currentReviewSong = null;
        const isLoggedIn = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;
        const sharedSongIdFromQuery = <?php echo (int) $sharedSongId; ?>;
        const sharedSongFromServer = <?php echo json_encode($sharedSong, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        let sharedSongAutoPlayed = false;
        const KAKAO_EXTERNAL_BANNER_DISMISSED_KEY = 'omu_kakao_external_banner_dismissed_v1';

        function isKakaoInAppBrowser() {
            return /KAKAOTALK/i.test(String(navigator.userAgent || ''));
        }

        function getSharedSongIdFromLocation() {
            const params = new URLSearchParams(window.location.search);
            const songId = Number(params.get('song') || sharedSongIdFromQuery || 0);
            return Number.isFinite(songId) ? songId : 0;
        }

        function isSharedAutoplayRequested() {
            const params = new URLSearchParams(window.location.search);
            const autoplayParam = String(params.get('autoplay') || '1').toLowerCase();
            return autoplayParam !== '0' && autoplayParam !== 'false' && autoplayParam !== 'off';
        }

        function shouldShowKakaoExternalBanner() {
            if (!isKakaoInAppBrowser()) return false;
            if (sessionStorage.getItem(KAKAO_EXTERNAL_BANNER_DISMISSED_KEY) === '1') return false;
            if (!isSharedAutoplayRequested()) return false;
            return getSharedSongIdFromLocation() > 0;
        }

        function buildChromeIntentUrl(rawUrl) {
            try {
                const parsed = new URL(rawUrl);
                const scheme = parsed.protocol === 'http:' ? 'http' : 'https';
                const pathWithQuery = `${parsed.host}${parsed.pathname}${parsed.search}${parsed.hash}`;
                return `intent://${pathWithQuery}#Intent;scheme=${scheme};package=com.android.chrome;end`;
            } catch (err) {
                return '';
            }
        }

        function openCurrentPageInExternalBrowser() {
            const targetUrl = window.location.href;
            const encodedUrl = encodeURIComponent(targetUrl);
            const ua = String(navigator.userAgent || '');
            const isAndroid = /Android/i.test(ua);

            if (isKakaoInAppBrowser()) {
                if (isAndroid) {
                    const intentUrl = buildChromeIntentUrl(targetUrl);
                    if (intentUrl) {
                        window.location.href = intentUrl;
                    }
                    window.setTimeout(() => {
                        window.location.href = `kakaotalk://web/openExternal?url=${encodedUrl}`;
                    }, 250);
                    window.setTimeout(() => {
                        window.open(targetUrl, '_blank');
                    }, 750);
                    return;
                }

                window.location.href = `kakaotalk://web/openExternal?url=${encodedUrl}`;
                window.setTimeout(() => {
                    window.open(targetUrl, '_blank');
                }, 600);
                return;
            }

            window.open(targetUrl, '_blank');
        }

        function initKakaoExternalOpenBanner() {
            const banner = document.getElementById('kakaoExternalOpenBanner');
            if (!banner) return;
            if (!shouldShowKakaoExternalBanner()) return;

            const openBtn = document.getElementById('kakaoExternalOpenBtn');
            const dismissBtn = document.getElementById('kakaoExternalDismissBtn');

            banner.classList.remove('hidden');

            if (openBtn) {
                openBtn.addEventListener('click', openCurrentPageInExternalBrowser);
            }
            if (dismissBtn) {
                dismissBtn.addEventListener('click', () => {
                    sessionStorage.setItem(KAKAO_EXTERNAL_BANNER_DISMISSED_KEY, '1');
                    banner.classList.add('hidden');
                });
            }
        }

        function escapeHtml(input) {
            const text = String(input ?? '');
            return text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/\"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function safeSongTitle(song) {
            return song && song.title ? song.title : '제목 없음';
        }

        function normalizeSharedSongForPlayer(song) {
            if (!song || typeof song !== 'object') return null;
            const audioUrl = String(song.audio_url || '').trim();
            if (!audioUrl) return null;
            return {
                ...song,
                id: Number(song.id || song.song_id || 0),
                title: String(song.title || '제목 없음'),
                audio_url: audioUrl,
                artist: String(song.user_name || song.artist || 'OMU User'),
                lyrics: String(song.lyrics || ''),
                image_url: String(song.image_url || ''),
                video_url: String(song.video_url || ''),
                video_image_url: String(song.video_image_url || ''),
                video_is_public: Number(song.video_is_public || 0),
                is_public: Number(song.is_public || 1)
            };
        }

        function tryAutoPlaySharedSongFromQuery() {
            if (sharedSongAutoPlayed) return;

            const params = new URLSearchParams(window.location.search);
            const songParam = Number(params.get('song') || sharedSongIdFromQuery || 0);
            if (!Number.isFinite(songParam) || songParam <= 0) return;

            const autoplayParam = String(params.get('autoplay') || '1').toLowerCase();
            if (autoplayParam === '0' || autoplayParam === 'false' || autoplayParam === 'off') return;

            const normalizedSong = normalizeSharedSongForPlayer(sharedSongFromServer);
            if (!normalizedSong || Number(normalizedSong.id) !== songParam) return;

            const tryPlay = () => {
                if (typeof playSong === 'function') {
                    playSong(normalizedSong);
                    sharedSongAutoPlayed = true;
                    return true;
                }
                if (typeof globalPlayer !== 'undefined' && globalPlayer && typeof globalPlayer.play === 'function') {
                    globalPlayer.play(normalizedSong);
                    sharedSongAutoPlayed = true;
                    return true;
                }
                return false;
            };

            if (tryPlay()) return;

            let retries = 0;
            const timer = window.setInterval(() => {
                retries += 1;
                if (tryPlay() || retries >= 25) {
                    window.clearInterval(timer);
                }
            }, 120);
        }

        async function requestSongsApi(action, method = 'GET', payload = null) {
            const url = method === 'GET'
                ? `/api/songs.php?action=${encodeURIComponent(action)}`
                : `/api/songs.php?action=${encodeURIComponent(action)}`;

            const options = {
                method,
                credentials: 'same-origin',
                headers: {}
            };

            if (payload && method !== 'GET') {
                options.headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(payload);
            }

            const response = await fetch(url, options);
            const data = await response.json();
            if (!data.success) {
                const error = data.error || '요청 처리에 실패했습니다.';
                const needLogin = !!data.requireLogin;
                throw { error, needLogin };
            }
            return data;
        }

        function openSongQuickActions(event, song) {
            event.preventDefault();
            event.stopPropagation();

            quickActionSong = song;

            const menu = document.getElementById('songQuickActionMenu');
            const title = document.getElementById('songQuickActionTitle');
            const playVideoBtn = document.getElementById('quickActionPlayVideoBtn');
            if (!menu || !title) return;

            title.textContent = safeSongTitle(song);
            if (playVideoBtn) {
                const hasVideo = !!(song && song.video_url);
                playVideoBtn.classList.toggle('hidden', !hasVideo);
            }
            menu.classList.remove('hidden');

            const vw = window.innerWidth;
            const vh = window.innerHeight;
            const rect = menu.getBoundingClientRect();
            const menuWidth = rect.width || 224;
            const menuHeight = rect.height || 140;
            const gap = 12;

            let left = event.clientX + gap;
            let top = event.clientY + gap;

            if (left + menuWidth > vw - gap) left = vw - menuWidth - gap;
            if (top + menuHeight > vh - gap) top = vh - menuHeight - gap;
            if (left < gap) left = gap;
            if (top < gap) top = gap;

            menu.style.left = `${left}px`;
            menu.style.top = `${top}px`;
        }

        function closeSongQuickActions() {
            const menu = document.getElementById('songQuickActionMenu');
            if (!menu) return;
            menu.classList.add('hidden');
            quickActionSong = null;
        }

        function playQuickActionSong() {
            if (!quickActionSong) return;
            if (typeof playSong === 'function') {
                playSong(quickActionSong);
            } else if (typeof globalPlayer !== 'undefined' && typeof globalPlayer.play === 'function') {
                globalPlayer.play(quickActionSong);
            }
            closeSongQuickActions();
        }

        function addQuickActionSongToPlaylist() {
            if (!quickActionSong) return;
            if (typeof globalPlayer === 'undefined' || typeof globalPlayer.addToPlaylist !== 'function') {
                alert('플레이어를 찾을 수 없습니다.');
                return;
            }

            globalPlayer.addToPlaylist(quickActionSong);

            if (!globalPlayer.currentSong) {
                globalPlayer.play(quickActionSong);
            } else if (typeof globalPlayer.togglePlaylist === 'function') {
                const panel = document.getElementById('playerPlaylistPanel');
                if (panel && panel.classList.contains('hidden')) {
                    globalPlayer.togglePlaylist();
                }
            }

            closeSongQuickActions();
        }

        function playQuickActionVideo() {
            if (!quickActionSong || !quickActionSong.video_url) return;
            if (typeof playSong === 'function') {
                playSong(quickActionSong);
            } else if (typeof globalPlayer !== 'undefined' && typeof globalPlayer.play === 'function') {
                globalPlayer.play(quickActionSong);
            }
            closeSongQuickActions();
        }

        function applyExploreLikeButtonState(button, liked) {
            if (!button) return;
            button.classList.remove('bg-red-500/25', 'border-red-300/60', 'text-red-100', 'hover:bg-red-500/35');
            button.classList.remove('bg-black/60', 'border-white/20', 'text-zinc-100', 'hover:bg-black/75');
            if (liked) {
                button.classList.add('bg-red-500/25', 'border-red-300/60', 'text-red-100', 'hover:bg-red-500/35');
            } else {
                button.classList.add('bg-black/60', 'border-white/20', 'text-zinc-100', 'hover:bg-black/75');
            }
        }

        function applyExploreReviewButtonState(button, hasReview) {
            if (!button) return;
            button.classList.remove('bg-yellow-400/25', 'border-yellow-200/60', 'text-yellow-100', 'hover:bg-yellow-400/35');
            button.classList.remove('bg-black/60', 'border-white/20', 'text-zinc-100', 'hover:bg-black/75');
            if (hasReview) {
                button.classList.add('bg-yellow-400/25', 'border-yellow-200/60', 'text-yellow-100', 'hover:bg-yellow-400/35');
            } else {
                button.classList.add('bg-black/60', 'border-white/20', 'text-zinc-100', 'hover:bg-black/75');
            }
        }

        function updateLikeUi(songId, likeCount, liked) {
            const buttons = document.querySelectorAll(`.song-like-btn[data-song-id=\"${songId}\"]`);
            buttons.forEach((button) => {
                button.dataset.liked = liked ? '1' : '0';
                const icon = button.querySelector('.song-like-icon');
                const count = button.querySelector('.song-like-count');
                if (icon) icon.textContent = liked ? '♥' : '♡';
                if (count) count.textContent = String(likeCount);
                applyExploreLikeButtonState(button, liked);
            });

            const modalCount = document.getElementById('reviewModalLikeCount');
            const modalButton = document.getElementById('reviewModalLikeButton');
            if (currentReviewSong && Number(currentReviewSong.id) === Number(songId)) {
                currentReviewSong.like_count = Number(likeCount || 0);
                currentReviewSong.liked_by_me = !!liked;
                if (modalCount) modalCount.textContent = `${liked ? '♥' : '♡'} ${likeCount}`;
                if (modalButton) modalButton.textContent = `${liked ? '♥' : '♡'} 좋아요`;
            }
        }

        function updateReviewStatsUi(reviewCount, avgRating) {
            const reviewCountEl = document.getElementById('reviewModalReviewCount');
            const avgRatingEl = document.getElementById('reviewModalAvgRating');
            if (reviewCountEl) reviewCountEl.textContent = `리뷰 ${reviewCount}`;
            if (avgRatingEl) avgRatingEl.textContent = `★ ${Number(avgRating || 0).toFixed(1)}`;
        }

        function updateReviewUi(songId, reviewCount, avgRating) {
            const reviewButtons = document.querySelectorAll(`button[data-song-id=\"${songId}\"] .song-review-count`);
            reviewButtons.forEach((node) => {
                node.textContent = String(reviewCount);
            });
            const reviewBtnNodes = document.querySelectorAll(`.song-review-btn[data-song-id=\"${songId}\"]`);
            reviewBtnNodes.forEach((button) => {
                button.dataset.hasReview = Number(reviewCount || 0) > 0 ? '1' : '0';
                applyExploreReviewButtonState(button, Number(reviewCount || 0) > 0);
            });
            const avgNodes = document.querySelectorAll(`.song-avg-rating[data-song-id=\"${songId}\"]`);
            avgNodes.forEach((node) => {
                node.textContent = `★ ${Number(avgRating || 0).toFixed(1)}`;
            });
        }

        async function toggleSongLike(event, songId, buttonEl) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }

            if (!isLoggedIn) {
                alert('로그인 후 좋아요를 사용할 수 있습니다.');
                return;
            }

            if (buttonEl) buttonEl.disabled = true;
            try {
                const data = await requestSongsApi('toggle_like', 'POST', { song_id: Number(songId) });
                updateLikeUi(songId, data.like_count || 0, !!data.liked);
            } catch (err) {
                alert(err.error || '좋아요 처리 중 오류가 발생했습니다.');
            } finally {
                if (buttonEl) buttonEl.disabled = false;
            }
        }

        function openReviewModal(event, song) {
            event.preventDefault();
            event.stopPropagation();

            currentReviewSong = song;

            const modal = document.getElementById('songReviewModal');
            const thumb = document.getElementById('reviewModalThumb');
            const title = document.getElementById('reviewModalTitle');
            const artist = document.getElementById('reviewModalArtist');
            const writeBox = document.getElementById('reviewWriteBox');
            const loginHint = document.getElementById('reviewLoginHint');

            if (thumb) {
                thumb.src = song.image_url || '/images/omu-logo.png';
                thumb.onerror = function () { this.src = '/images/omu-logo.png'; };
            }
            if (title) title.textContent = safeSongTitle(song);
            if (artist) artist.textContent = song.artist || 'OMU User';

            if (writeBox) writeBox.classList.toggle('hidden', !isLoggedIn);
            if (loginHint) loginHint.classList.toggle('hidden', isLoggedIn);

            updateLikeUi(song.id, Number(song.like_count || 0), !!song.liked_by_me);
            updateReviewStatsUi(Number(song.review_count || 0), Number(song.avg_rating || 0));

            if (modal) modal.classList.remove('hidden');
            loadSongReviews(song.id);
        }

        function closeReviewModal() {
            const modal = document.getElementById('songReviewModal');
            if (modal) modal.classList.add('hidden');
            currentReviewSong = null;
            const list = document.getElementById('reviewList');
            if (list) list.innerHTML = '';
        }

        function renderReviews(reviews) {
            const list = document.getElementById('reviewList');
            if (!list) return;

            if (!Array.isArray(reviews) || reviews.length === 0) {
                list.innerHTML = '<div class="text-sm text-zinc-500 py-4">아직 등록된 리뷰가 없습니다.</div>';
                return;
            }

            list.innerHTML = reviews.map((review) => {
                const rating = review.rating ? '★'.repeat(Number(review.rating)) + '☆'.repeat(5 - Number(review.rating)) : '별점 없음';
                const createdAt = escapeHtml(review.created_at || '');
                const userName = escapeHtml(review.user_name || '사용자');
                const content = escapeHtml(review.content || '');
                const deleteButton = review.can_delete
                    ? `<button type=\"button\" class=\"px-2 py-1 text-xs rounded-md bg-zinc-800 hover:bg-zinc-700 text-zinc-200\" onclick=\"deleteSongReview(${Number(review.id)})\">삭제</button>`
                    : '';
                return `
                    <div class=\"rounded-xl border border-zinc-800 bg-zinc-900/50 p-3\">
                        <div class=\"flex items-center justify-between gap-2 mb-2\">
                            <div>
                                <p class=\"text-sm text-zinc-100 font-medium\">${userName}</p>
                                <p class=\"text-xs text-zinc-400\">${rating} · ${createdAt}</p>
                            </div>
                            ${deleteButton}
                        </div>
                        <p class=\"text-sm text-zinc-200 whitespace-pre-wrap break-words\">${content}</p>
                    </div>
                `;
            }).join('');
        }

        async function loadSongReviews(songId) {
            try {
                const response = await fetch(`/api/songs.php?action=reviews&song_id=${encodeURIComponent(songId)}&limit=100`, {
                    credentials: 'same-origin'
                });
                const data = await response.json();
                if (!data.success) {
                    throw new Error(data.error || '리뷰를 불러오지 못했습니다.');
                }

                renderReviews(data.reviews || []);
                updateReviewStatsUi(data.review_count || 0, data.avg_rating || 0);
                updateReviewUi(songId, data.review_count || 0, data.avg_rating || 0);
                updateLikeUi(songId, data.like_count || 0, !!data.liked_by_me);

                if (currentReviewSong && Number(currentReviewSong.id) === Number(songId)) {
                    currentReviewSong.review_count = Number(data.review_count || 0);
                    currentReviewSong.avg_rating = Number(data.avg_rating || 0);
                    currentReviewSong.like_count = Number(data.like_count || 0);
                    currentReviewSong.liked_by_me = !!data.liked_by_me;
                }
            } catch (err) {
                const list = document.getElementById('reviewList');
                if (list) {
                    list.innerHTML = `<div class=\"text-sm text-red-400 py-4\">${escapeHtml(err.message || '리뷰를 불러오지 못했습니다.')}</div>`;
                }
            }
        }

        async function submitReview() {
            if (!currentReviewSong) return;
            if (!isLoggedIn) {
                alert('로그인 후 리뷰를 작성할 수 있습니다.');
                return;
            }

            const contentEl = document.getElementById('reviewContent');
            const ratingEl = document.getElementById('reviewRating');
            const content = (contentEl?.value || '').trim();
            const rating = ratingEl?.value || '';

            if (content.length < 2) {
                alert('리뷰는 2자 이상 입력해 주세요.');
                return;
            }

            try {
                await requestSongsApi('add_review', 'POST', {
                    song_id: Number(currentReviewSong.id),
                    content,
                    rating: rating === '' ? null : Number(rating)
                });

                if (contentEl) contentEl.value = '';
                if (ratingEl) ratingEl.value = '';
                await loadSongReviews(currentReviewSong.id);
            } catch (err) {
                if (err.needLogin) {
                    alert('로그인 후 리뷰를 작성할 수 있습니다.');
                    return;
                }
                alert(err.error || '리뷰 저장 중 오류가 발생했습니다.');
            }
        }

        async function deleteSongReview(reviewId) {
            if (!confirm('리뷰를 삭제하시겠습니까?')) return;
            try {
                await requestSongsApi('delete_review', 'POST', { review_id: Number(reviewId) });
                if (currentReviewSong) {
                    await loadSongReviews(currentReviewSong.id);
                }
            } catch (err) {
                alert(err.error || '리뷰 삭제 중 오류가 발생했습니다.');
            }
        }

        function playModalSong() {
            if (!currentReviewSong) return;
            if (typeof playSong === 'function') {
                playSong(currentReviewSong);
            } else if (typeof globalPlayer !== 'undefined' && typeof globalPlayer.play === 'function') {
                globalPlayer.play(currentReviewSong);
            }
            closeReviewModal();
        }

        function addModalSongToPlaylist() {
            if (!currentReviewSong) return;
            if (typeof globalPlayer === 'undefined' || typeof globalPlayer.addToPlaylist !== 'function') {
                alert('플레이어를 찾을 수 없습니다.');
                return;
            }
            globalPlayer.addToPlaylist(currentReviewSong);
            if (!globalPlayer.currentSong && typeof globalPlayer.play === 'function') {
                globalPlayer.play(currentReviewSong);
            }
        }

        async function toggleModalSongLike() {
            if (!currentReviewSong) return;
            await toggleSongLike(null, currentReviewSong.id, document.getElementById('reviewModalLikeButton'));
        }

        document.addEventListener('click', function (event) {
            const menu = document.getElementById('songQuickActionMenu');
            if (!menu || menu.classList.contains('hidden')) return;
            if (!menu.contains(event.target)) {
                closeSongQuickActions();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeSongQuickActions();
                closeReviewModal();
            }
        });

        window.addEventListener('load', () => {
            initKakaoExternalOpenBanner();
            tryAutoPlaySharedSongFromQuery();
        });
    </script>

<?php include_once __DIR__ . '/../public/includes/site_footer.php'; ?>

<?php include_once __DIR__ . '/../public/includes/player.php'; ?>

<?php include_once __DIR__ . '/includes/notification_ui.php'; ?>
</body>
</html>
