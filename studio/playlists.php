<?php
/**
 * OMU Studio - Saved Playlists
 */
session_start();

require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../public/includes/seo_meta.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Settings.php';
require_once __DIR__ . '/../app/Core/PlaylistService.php';
require_once __DIR__ . '/includes/studio_layout.php';

if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_logged_in'])) {
    header('Location: /');
    exit;
}

$isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$userId = intval($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
$userName = (string) ($_SESSION['user_name'] ?? $_SESSION['user_email'] ?? $_SESSION['admin_user_name'] ?? $_SESSION['admin_email'] ?? '사용자');

$user = [];
$userCredits = 0;
$sidebarSongs = [];
$playlists = [];
$playlistSongsMap = [];
$playlistQuota = [
    'is_paid' => false,
    'free_limit' => 1,
    'used' => 0,
    'remaining' => 1,
    'can_save' => true,
];
$message = '';
$error = '';

if (!function_exists('playlist_page_h')) {
    function playlist_page_h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('playlist_page_songs_payload_attr')) {
    function playlist_page_songs_payload_attr(array $songs): string
    {
        $payload = [];
        foreach ($songs as $song) {
            if (!is_array($song))
                continue;
            $payload[] = [
                'id' => $song['id'] ?? null,
                'song_id' => $song['song_id'] ?? $song['id'] ?? null,
                'title' => $song['title'] ?? '제목 없음',
                'audio_url' => $song['audio_url'] ?? '',
                'artist' => $song['artist'] ?? 'OMU Studio',
                'lyrics' => $song['lyrics'] ?? '',
                'image_url' => $song['image_url'] ?? '/images/omu-logo.png',
                'video_url' => $song['video_url'] ?? '',
            ];
        }
        return playlist_page_h(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}

try {
    $db = Database::getInstance()->getConnection();
    // (권장) 연결 문자셋 보장
    try {
        $db->exec("SET NAMES utf8mb4");
    } catch (Throwable $e) {
    }

    PlaylistService::ensureTables($db);

    if ($userId <= 0 && $isAdmin && !empty($_SESSION['admin_email'])) {
        $adminLookup = $db->prepare("SELECT id, name, profile_image, credits FROM users WHERE email = ? LIMIT 1");
        $adminLookup->execute([$_SESSION['admin_email']]);
        $adminUser = $adminLookup->fetch(PDO::FETCH_ASSOC);
        if ($adminUser) {
            $userId = intval($adminUser['id'] ?? 0);
            $user = $adminUser;
            $userName = (string) ($adminUser['name'] ?? $userName);
            $userCredits = intval($adminUser['credits'] ?? 0);
        }
    }

    if ($userId > 0) {
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $foundUser = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($foundUser) {
            $user = $foundUser;
            $userName = (string) ($foundUser['name'] ?? $userName);
            $userCredits = intval($foundUser['credits'] ?? 0);
        }
    }

    $playlistQuota = $userId > 0
        ? PlaylistService::getSaveQuota($db, $userId)
        : $playlistQuota;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = trim((string) ($_POST['action'] ?? ''));
        if ($action === 'rename_playlist') {
            $playlistId = intval($_POST['playlist_id'] ?? 0);
            $playlistName = trim((string) ($_POST['playlist_name'] ?? ''));
            if ($playlistId <= 0) {
                $error = '유효하지 않은 플레이리스트입니다.';
            } elseif ($playlistName === '') {
                $error = '플레이리스트 제목을 입력해 주세요.';
            } else {
                try {
                    $renamed = PlaylistService::renamePlaylist($db, $playlistId, $playlistName, $userId, false);
                    if ($renamed) {
                        $message = '플레이리스트 제목을 수정했습니다.';
                    } else {
                        $error = '플레이리스트를 수정할 수 없습니다.';
                    }
                } catch (Throwable $e) {
                    $error = '플레이리스트 제목 수정 중 오류가 발생했습니다.';
                }
            }
        } elseif ($action === 'delete_playlist') {
            $playlistId = intval($_POST['playlist_id'] ?? 0);
            if ($playlistId <= 0) {
                $error = '유효하지 않은 플레이리스트입니다.';
            } else {
                $deleted = PlaylistService::deletePlaylist($db, $playlistId, $userId, false);
                if ($deleted) {
                    $message = '플레이리스트를 삭제했습니다.';
                } else {
                    $error = '플레이리스트를 삭제할 수 없습니다.';
                }
            }
        }
    }

    $playlists = $userId > 0 ? PlaylistService::getUserPlaylists($db, $userId) : [];

    if (!empty($playlists)) {
        $playlistIds = array_map(static fn(array $row): int => intval($row['id'] ?? 0), $playlists);
        $playlistIds = array_values(array_filter($playlistIds, static fn(int $id): bool => $id > 0));

        if (!empty($playlistIds)) {
            $placeholders = implode(',', array_fill(0, count($playlistIds), '?'));
            $songStmt = $db->prepare("
                SELECT
                    id,
                    playlist_id,
                    song_id,
                    title,
                    artist,
                    audio_url,
                    image_url,
                    video_url,
                    lyrics,
                    sort_order
                FROM playlist_songs
                WHERE playlist_id IN ($placeholders)
                ORDER BY playlist_id ASC, sort_order ASC, id ASC
            ");
            $songStmt->execute($playlistIds);
            $allSongs = $songStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($allSongs as $song) {
                $playlistId = intval($song['playlist_id'] ?? 0);
                if ($playlistId <= 0)
                    continue;
                if (!isset($playlistSongsMap[$playlistId]))
                    $playlistSongsMap[$playlistId] = [];
                $playlistSongsMap[$playlistId][] = $song;
            }
        }
    }

    foreach ($playlists as &$playlist) {
        $playlistId = intval($playlist['id'] ?? 0);
        $songs = $playlistSongsMap[$playlistId] ?? [];
        $playlist['songs'] = $songs;

        if (empty($playlist['thumbnail_url']) && !empty($songs[0]['image_url'])) {
            $playlist['thumbnail_url'] = (string) $songs[0]['image_url'];
        }
    }
    unset($playlist);

    $sidebarStmt = $db->query("
        SELECT s.*, u.name AS user_name
        FROM user_songs s
        LEFT JOIN users u ON u.id = s.user_id
        WHERE s.is_public = 1
        ORDER BY s.created_at DESC
        LIMIT 6
    ");
    $sidebarSongs = $sidebarStmt ? $sidebarStmt->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (Throwable $e) {
    $error = '플레이리스트를 불러오지 못했습니다.';
}
?>
<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo omu_render_seo_meta(['title' => '플레이리스트 - OMU Studio']); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="/js/text-repair-global.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" href="/images/omu-logo.png">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: #09090b;
            color: #fafafa;
        }

        .playlist-card {
            transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
        }

        .playlist-card:hover {
            transform: translateY(-2px);
            border-color: rgba(34, 211, 238, 0.4);
            box-shadow: 0 18px 40px rgba(8, 47, 73, 0.35);
        }

        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }

        ::-webkit-scrollbar-thumb {
            background: #3f3f46;
            border-radius: 999px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }
    </style>
</head>

<body class="min-h-screen">
    <?php
    studio_render_desktop_sidebar([
        'active' => 'playlists',
        'userName' => $userName,
        'profileImage' => $user['profile_image'] ?? '',
        'userCredits' => $userCredits,
        'isAdmin' => $isAdmin,
        'showUser' => true,
        'logoutUrl' => '/api/auth/logout.php?redirect=/'
    ]);
    studio_render_mobile_shell([
        'active' => 'playlists',
        'userName' => $userName,
        'profileImage' => $user['profile_image'] ?? '',
        'userCredits' => $userCredits,
        'isAdmin' => $isAdmin,
        'showUser' => true,
        'logoutUrl' => '/api/auth/logout.php?redirect=/'
    ]);
    ?>

    <main class="lg:ml-64 min-h-screen pt-14 lg:pt-0">
        <div class="flex flex-col lg:flex-row min-h-screen">
            <section class="flex-1 px-3 sm:px-4 lg:px-6 py-5 lg:py-7">
                <div
                    class="rounded-3xl border border-cyan-400/25 bg-[linear-gradient(130deg,rgba(34,211,238,0.18),rgba(8,47,73,0.45),rgba(9,9,11,0.96))] p-5 sm:p-7 mb-6">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="text-xs uppercase tracking-[0.24em] text-cyan-100/80">Playlists</p>
                            <h1 class="mt-2 text-2xl sm:text-3xl font-bold">저장한 플레이리스트</h1>
                            <p class="mt-2 text-sm text-zinc-200/90">플레이어에서 저장한 곡 목록을 카드로 관리하고 바로 재생해보세요.</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-zinc-300">전체 플레이리스트</p>
                            <p class="text-3xl font-extrabold text-cyan-200">
                                <?php echo number_format(count($playlists)); ?></p>
                        </div>
                    </div>
                </div>

                <?php if ($message !== ''): ?>
                    <div
                        class="mb-5 rounded-xl border border-emerald-500/40 bg-emerald-500/15 px-4 py-3 text-sm text-emerald-100">
                        <?php echo playlist_page_h($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="mb-5 rounded-xl border border-red-500/40 bg-red-500/15 px-4 py-3 text-sm text-red-100">
                        <?php echo playlist_page_h($error); ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($playlistQuota['is_paid'])): ?>
                    <div class="mb-5 rounded-2xl border border-amber-300/30 bg-amber-200/10 p-4 sm:p-5">
                        <p class="text-sm font-semibold text-amber-100">무료 플랜은 플레이리스트 1개까지 저장할 수 있습니다.</p>
                        <p class="text-xs text-amber-50/80 mt-1">
                            현재 사용: <?php echo number_format((int) ($playlistQuota['used'] ?? 0)); ?> /
                            <?php echo number_format((int) ($playlistQuota['free_limit'] ?? 1)); ?>
                            <?php if (!empty($playlistQuota['can_save'])): ?>
                                (추가 가능: <?php echo number_format((int) ($playlistQuota['remaining'] ?? 0)); ?>개)
                            <?php else: ?>
                                (무료 한도를 모두 사용했습니다)
                            <?php endif; ?>
                        </p>
                        <a href="/studio/pricing.php"
                            class="inline-flex mt-3 items-center px-3 py-2 rounded-lg bg-amber-300 text-zinc-900 text-sm font-semibold hover:bg-amber-200 transition">
                            유료 플랜 보기
                        </a>
                    </div>
                <?php endif; ?>

                <?php if (empty($playlists)): ?>
                    <div class="rounded-2xl border border-zinc-800 bg-zinc-900/55 p-8 text-center">
                        <div
                            class="w-14 h-14 mx-auto rounded-2xl bg-zinc-800/80 flex items-center justify-center text-cyan-200 mb-4">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 19V6l12-3v13M9 10l12-3M5 20h14"></path>
                            </svg>
                        </div>
                        <h2 class="text-lg font-semibold">저장된 플레이리스트가 없습니다.</h2>
                        <p class="mt-2 text-sm text-zinc-400">탐색/플레이어에서 곡을 담은 뒤 <span
                                class="text-zinc-200 font-medium">저장</span> 버튼으로 플레이리스트를 만들 수 있습니다.</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
                        <?php foreach ($playlists as $playlist): ?>
                            <?php
                            $playlistId = intval($playlist['id'] ?? 0);
                            $songs = is_array($playlist['songs'] ?? null) ? $playlist['songs'] : [];
                            $thumbnailUrl = trim((string) ($playlist['thumbnail_url'] ?? ''));
                            if ($thumbnailUrl === '')
                                $thumbnailUrl = '/images/omu-logo.png';
                            $songCount = intval($playlist['song_count'] ?? count($songs));
                            ?>
                            <article class="playlist-card rounded-2xl border border-zinc-800 bg-zinc-900/70 overflow-hidden">
                                <div class="relative aspect-[16/9] bg-zinc-950">
                                    <img src="<?php echo playlist_page_h($thumbnailUrl); ?>" alt=""
                                        class="w-full h-full object-cover">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent"></div>
                                    <div class="absolute left-3 bottom-3 flex items-center gap-2">
                                        <span
                                            class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-semibold bg-black/60 border border-white/20 text-white">
                                            <?php echo number_format($songCount); ?>곡
                                        </span>
                                    </div>
                                </div>
                                <div class="p-4">
                                    <form method="POST" class="flex items-center gap-2">
                                        <input type="hidden" name="action" value="rename_playlist">
                                        <input type="hidden" name="playlist_id" value="<?php echo $playlistId; ?>">
                                        <input type="text" name="playlist_name"
                                            value="<?php echo playlist_page_h($playlist['name'] ?? 'My Playlist'); ?>"
                                            maxlength="120"
                                            class="flex-1 min-w-0 px-3 py-2 rounded-lg bg-zinc-800 border border-zinc-700 text-sm text-zinc-100 focus:outline-none focus:border-cyan-400/70">
                                        <button type="submit"
                                            class="px-3 py-2 rounded-lg border border-cyan-400/40 text-cyan-200 text-sm hover:bg-cyan-500/10 transition">
                                            수정
                                        </button>
                                    </form>
                                    <p class="mt-1 text-xs text-zinc-400">
                                        업데이트:
                                        <?php echo !empty($playlist['updated_at']) ? playlist_page_h(date('Y-m-d H:i', strtotime((string) $playlist['updated_at']))) : '-'; ?>
                                    </p>

                                    <div class="mt-3 flex flex-wrap items-center gap-2">
                                        <button type="button" onclick="playSavedPlaylist(this)"
                                            data-playlist-songs="<?php echo playlist_page_songs_payload_attr($songs); ?>"
                                            data-start-index="0"
                                            class="px-3 py-1.5 rounded-lg bg-cyan-500/20 border border-cyan-400/40 text-cyan-100 text-sm font-semibold hover:bg-cyan-500/30 transition">
                                            전체 재생
                                        </button>
                                    </div>

                                    <details class="mt-3 rounded-xl border border-zinc-800/80 bg-zinc-950/40">
                                        <summary
                                            class="cursor-pointer list-none px-3 py-2 text-xs text-zinc-300 font-medium flex items-center justify-between">
                                            <span>곡 목록 보기</span>
                                            <span><?php echo number_format($songCount); ?>곡</span>
                                        </summary>
                                        <div class="px-3 pb-3 space-y-2 max-h-44 overflow-y-auto"
                                            data-playlist-songs="<?php echo playlist_page_songs_payload_attr($songs); ?>">
                                            <?php if (empty($songs)): ?>
                                                <p class="text-xs text-zinc-500 py-2">곡 데이터가 없습니다.</p>
                                            <?php else: ?>
                                                <?php foreach ($songs as $songIndex => $song): ?>
                                                    <button type="button" onclick="playSavedPlaylistAt(this)"
                                                        data-play-index="<?php echo (int) $songIndex; ?>"
                                                        class="w-full text-left flex items-center gap-2 rounded-lg border border-zinc-800 bg-zinc-900/70 px-2 py-1.5 hover:bg-zinc-800/80 transition">
                                                        <span
                                                            class="w-7 h-7 rounded-md bg-cyan-500/20 text-cyan-100 flex items-center justify-center flex-shrink-0"
                                                            aria-hidden="true">
                                                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                                                                <path d="M8 5v14l11-7z"></path>
                                                            </svg>
                                                        </span>
                                                        <div class="min-w-0">
                                                            <p class="text-xs text-zinc-100 truncate">
                                                                <?php echo playlist_page_h($song['title'] ?? '제목 없음'); ?></p>
                                                            <p class="text-[11px] text-zinc-500 truncate">
                                                                <?php echo playlist_page_h($song['artist'] ?? 'OMU Studio'); ?></p>
                                                        </div>
                                                    </button>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </details>

                                    <form method="POST" class="mt-3" onsubmit="return confirm('이 플레이리스트를 삭제할까요?');">
                                        <input type="hidden" name="action" value="delete_playlist">
                                        <input type="hidden" name="playlist_id" value="<?php echo $playlistId; ?>">
                                        <button type="submit"
                                            class="w-full px-3 py-2 rounded-lg border border-red-400/35 text-red-200 hover:bg-red-500/15 text-sm transition">
                                            플레이리스트 삭제
                                        </button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <?php
            studio_render_right_panel([
                'songs' => $sidebarSongs,
                'userCredits' => $userCredits
            ]);
            ?>
        </div>
    </main>

    <?php include_once __DIR__ . '/../public/includes/player.php'; ?>
    <?php include_once __DIR__ . '/includes/notification_ui.php'; ?>

    <script>
        function getGlobalPlayerInstance() {
            if (window.globalPlayer && typeof window.globalPlayer === 'object') {
                return window.globalPlayer;
            }
            if (typeof globalPlayer !== 'undefined' && globalPlayer && typeof globalPlayer === 'object') {
                return globalPlayer;
            }
            return null;
        }

        function parsePlaylistPayload(raw) {
            if (!raw || typeof raw !== 'string') return null;
            try { return JSON.parse(raw); } catch (error) { return null; }
        }

        function ensureGlobalPlayerReady() {
            const player = getGlobalPlayerInstance();
            return !!(player && typeof player.play === 'function');
        }

        function playSavedPlaylist(button) {
            if (!ensureGlobalPlayerReady()) return;
            const player = getGlobalPlayerInstance();
            if (!player) return;

            const payload = parsePlaylistPayload(button.getAttribute('data-playlist-songs'));
            const rawIndex = Number(button.getAttribute('data-start-index'));
            const startIndex = Number.isFinite(rawIndex) ? Math.max(0, rawIndex) : 0;
            if (!Array.isArray(payload) || payload.length === 0) {
                if (typeof player.showPlaylistToast === 'function') {
                    player.showPlaylistToast('재생할 곡이 없습니다.');
                }
                return;
            }
            const safeIndex = Math.min(startIndex, payload.length - 1);
            if (typeof player.setPlaylist === 'function') {
                player.setPlaylist(payload, safeIndex);
                const targetSong = payload[safeIndex] || null;
                const targetAudio = String(
                    targetSong?.audio_url
                    || targetSong?.stream_url
                    || targetSong?.stream_audio_url
                    || targetSong?.source_audio_url
                    || ''
                );
                const activeAudio = String(player.currentSong?.audio_url || '');

                if (
                    targetSong
                    && (
                        !activeAudio
                        || (targetAudio !== '' && activeAudio !== targetAudio)
                        || player.isPlaying !== true
                    )
                ) {
                    player.play(payload[safeIndex]);
                }
            } else {
                player.play(payload[safeIndex]);
            }
        }

        function playSavedPlaylistAt(button) {
            if (!button) return;
            const container = button.closest('[data-playlist-songs]');
            if (!container) return;

            const rawIndex = Number(button.getAttribute('data-play-index'));
            const startIndex = Number.isFinite(rawIndex) ? Math.max(0, rawIndex) : 0;

            playSavedPlaylist({
                getAttribute(name) {
                    if (name === 'data-playlist-songs') {
                        return container.getAttribute('data-playlist-songs');
                    }
                    if (name === 'data-start-index') {
                        return String(startIndex);
                    }
                    return null;
                }
            });
        }

    </script>
</body>

</html>
