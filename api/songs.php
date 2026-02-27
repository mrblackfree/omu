<?php
/**
 * OMU - User Songs API
 * Manages user's generated songs
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load dependencies
require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/SubscriptionService.php';
require_once __DIR__ . '/../app/Core/PremiumFeatureService.php';
require_once __DIR__ . '/../app/Core/SongRetentionService.php';

// Check if user is logged in (including admins)
$userId = $_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? null;
$isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

$action = $_GET['action'] ?? 'list';
$inputJson = [];
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $rawBody = file_get_contents('php://input');
    if (is_string($rawBody) && $rawBody !== '') {
        $decoded = json_decode($rawBody, true);
        if (is_array($decoded)) {
            $inputJson = $decoded;
        }
    }
}

/**
 * Create engagement tables on-demand for environments where migrations
 * have not been executed yet.
 */
function ensureSongEngagementTables(PDO $db): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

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

    $ensured = true;
}

function ensureNotificationsTable(PDO $db): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

    $db->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type VARCHAR(20) DEFAULT 'info',
        title VARCHAR(255) NOT NULL,
        message TEXT,
        thumbnail_url VARCHAR(512) DEFAULT NULL,
        link VARCHAR(255),
        is_read TINYINT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_read (user_id, is_read),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $ensured = true;
}

function ensureSongVideoColumns(PDO $db): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

    $checks = [
        ['source_audio_id', 'ALTER TABLE user_songs ADD COLUMN source_audio_id VARCHAR(120) NULL AFTER audio_url'],
        ['source_task_id', 'ALTER TABLE user_songs ADD COLUMN source_task_id VARCHAR(120) NULL AFTER source_audio_id'],
        ['video_task_id', 'ALTER TABLE user_songs ADD COLUMN video_task_id VARCHAR(120) NULL AFTER source_task_id'],
        ['video_url', 'ALTER TABLE user_songs ADD COLUMN video_url TEXT NULL AFTER image_url'],
        ['video_image_url', 'ALTER TABLE user_songs ADD COLUMN video_image_url VARCHAR(1024) NULL AFTER video_url'],
        ['video_status', "ALTER TABLE user_songs ADD COLUMN video_status VARCHAR(32) NULL DEFAULT NULL AFTER video_image_url"],
        ['video_error', 'ALTER TABLE user_songs ADD COLUMN video_error TEXT NULL AFTER video_status'],
        ['video_is_public', 'ALTER TABLE user_songs ADD COLUMN video_is_public TINYINT(1) NOT NULL DEFAULT 0 AFTER video_error'],
        ['video_duration', 'ALTER TABLE user_songs ADD COLUMN video_duration FLOAT NULL AFTER video_is_public'],
        ['video_updated_at', 'ALTER TABLE user_songs ADD COLUMN video_updated_at DATETIME NULL AFTER video_duration'],
        ['video_completed_at', 'ALTER TABLE user_songs ADD COLUMN video_completed_at DATETIME NULL AFTER video_updated_at'],
    ];

    foreach ($checks as [$column, $alterSql]) {
        try {
            $db->query("SELECT {$column} FROM user_songs LIMIT 1");
        } catch (Exception $e) {
            $db->exec($alterSql);
        }
    }

    $ensured = true;
}

function ensureSongStemColumns(PDO $db): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

    $checks = [
        ['stem_vocals_url', 'ALTER TABLE user_songs ADD COLUMN stem_vocals_url TEXT NULL AFTER audio_url'],
        ['stem_instrumental_url', 'ALTER TABLE user_songs ADD COLUMN stem_instrumental_url TEXT NULL AFTER stem_vocals_url'],
        ['stem_drums_url', 'ALTER TABLE user_songs ADD COLUMN stem_drums_url TEXT NULL AFTER stem_instrumental_url'],
        ['stem_bass_url', 'ALTER TABLE user_songs ADD COLUMN stem_bass_url TEXT NULL AFTER stem_drums_url'],
        ['stem_other_url', 'ALTER TABLE user_songs ADD COLUMN stem_other_url TEXT NULL AFTER stem_bass_url'],
        ['stems_status', "ALTER TABLE user_songs ADD COLUMN stems_status VARCHAR(20) NULL DEFAULT NULL AFTER stem_other_url"],
    ];

    foreach ($checks as [$column, $alterSql]) {
        try {
            $db->query("SELECT {$column} FROM user_songs LIMIT 1");
        } catch (Exception $e) {
            $db->exec($alterSql);
        }
    }

    $ensured = true;
}

const DOWNLOAD_WINDOW_DAYS = 15;

function getDownloadDaysRemaining(?string $startAt, int $windowDays = DOWNLOAD_WINDOW_DAYS): ?int
{
    $startAt = trim((string) $startAt);
    if ($startAt === '') {
        return null;
    }

    try {
        $startDay = (new DateTimeImmutable($startAt))->setTime(0, 0, 0);
    } catch (Exception $e) {
        return null;
    }

    $today = (new DateTimeImmutable('now'))->setTime(0, 0, 0);
    $elapsedDays = intval($startDay->diff($today)->format('%r%a'));
    if ($elapsedDays < 0) {
        $elapsedDays = 0;
    }

    return $windowDays - $elapsedDays;
}

function pushNotification(PDO $db, int $userId, string $type, string $title, string $message, ?string $thumbnailUrl = null, ?string $link = null): void
{
    if ($userId <= 0) {
        return;
    }

    ensureNotificationsTable($db);

    $stmt = $db->prepare("
        INSERT INTO notifications (user_id, type, title, message, thumbnail_url, link)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $userId,
        $type,
        $title,
        $message,
        $thumbnailUrl,
        $link
    ]);
}

function getSongVisibility(PDO $db, int $songId): ?array
{
    $stmt = $db->prepare("SELECT id, user_id, is_public FROM user_songs WHERE id = ?");
    $stmt->execute([$songId]);
    $song = $stmt->fetch(PDO::FETCH_ASSOC);
    return $song ?: null;
}

// Check if user is logged in (except for public actions)
$publicActions = ['public_list', 'reviews', 'download', 'download_options'];
if (!in_array($action, $publicActions, true)) {
    if (!$userId && !$isAdmin) {
        echo json_encode([
            'success' => false,
            'error' => '로그인이 필요합니다.',
            'requireLogin' => true
        ]);
        exit;
    }
}

try {
    $db = Database::getInstance()->getConnection();
    SongRetentionService::purgeExpiredSongs($db);
    PremiumFeatureService::bootstrap($db);

    switch ($action) {
        case 'list':
            ensureSongVideoColumns($db);
            // Get user's songs
            $stmt = $db->prepare("
                SELECT
                    s.id,
                    s.title,
                    s.prompt,
                    s.style,
                    s.lyrics,
                    s.audio_url,
                    s.source_audio_id,
                    s.source_task_id,
                    s.image_url,
                    s.video_task_id,
                    s.video_url,
                    s.video_image_url,
                    s.video_status,
                    s.video_error,
                    s.video_is_public,
                    s.video_duration,
                    s.video_updated_at,
                    s.video_completed_at,
                    s.duration,
                    s.is_public,
                    s.created_at,
                    s.download_count,
                    0 AS like_count,
                    0 AS review_count,
                    0 AS avg_rating
                FROM user_songs s
                WHERE s.user_id = ?
                ORDER BY s.created_at DESC
            ");
            $stmt->execute([$userId]);
            $songs = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Calculate stats
            $thisMonthCount = 0;
            $totalDownloads = 0;
            $currentMonth = date('Y-m');

            foreach ($songs as $song) {
                if (substr($song['created_at'], 0, 7) === $currentMonth) {
                    $thisMonthCount++;
                }
                $totalDownloads += intval($song['download_count'] ?? 0);
            }

            // Get user's credit info
            $creditStmt = $db->prepare("SELECT credits, total_songs_created FROM users WHERE id = ?");
            $creditStmt->execute([$userId]);
            $creditInfo = $creditStmt->fetch(PDO::FETCH_ASSOC);
            $userBenefits = SubscriptionService::getUserBenefits($db, (int) $userId, true);

            echo json_encode([
                'success' => true,
                'songs' => $songs,
                'credits' => $creditInfo['credits'] ?? 0,
                'totalSongs' => $creditInfo['total_songs_created'] ?? 0,
                'thisMonthCount' => $thisMonthCount,
                'totalDownloads' => $totalDownloads,
                'premium' => [
                    'plan_key' => (string) ($userBenefits['plan_key'] ?? 'free'),
                    'plan_name' => (string) ($userBenefits['plan_name'] ?? 'Free'),
                    'hq_download' => !empty($userBenefits['hq_download']),
                    'stem_download' => !empty($userBenefits['stem_download']),
                    'max_pending_tasks' => (int) ($userBenefits['max_pending_tasks'] ?? 1),
                ],
            ]);
            break;

        case 'delete':
            ensureSongEngagementTables($db);
            $songId = $_GET['id'] ?? null;
            if (!$songId) {
                throw new Exception('노래 ID가 필요합니다.');
            }

            // Verify ownership
            $checkStmt = $db->prepare("SELECT id FROM user_songs WHERE id = ? AND user_id = ?");
            $checkStmt->execute([$songId, $userId]);
            if (!$checkStmt->fetch()) {
                throw new Exception('해당 노래를 찾을 수 없습니다.');
            }

            // Delete
            $db->prepare("DELETE FROM song_likes WHERE song_id = ?")->execute([$songId]);
            $db->prepare("DELETE FROM song_reviews WHERE song_id = ?")->execute([$songId]);
            $deleteStmt = $db->prepare("DELETE FROM user_songs WHERE id = ? AND user_id = ?");
            $deleteStmt->execute([$songId, $userId]);

            echo json_encode([
                'success' => true,
                'message' => '노래가 삭제되었습니다.'
            ]);
            break;

        case 'download_options':
            ensureSongStemColumns($db);
            $songId = $_GET['id'] ?? null;
            if (!$songId) {
                throw new Exception('Song ID is required.');
            }

            $stmt = $db->prepare("
                SELECT
                    id, user_id, is_public, title, created_at, audio_url,
                    stem_vocals_url, stem_instrumental_url, stem_drums_url, stem_bass_url, stem_other_url, stems_status
                FROM user_songs
                WHERE id = ?
                LIMIT 1
            ");
            $stmt->execute([$songId]);
            $song = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$song) {
                throw new Exception('Song not found.');
            }

            $isOwner = $userId && intval($song['user_id']) === intval($userId);
            $isPublicSong = intval($song['is_public'] ?? 0) === 1;
            if (!$isAdmin && !$isOwner && !$isPublicSong) {
                throw new Exception('No permission to view download options.');
            }

            $benefits = [
                'plan_key' => 'free',
                'hq_download' => false,
                'stem_download' => false,
            ];
            if (!$isAdmin && $isOwner && $userId) {
                $benefits = SubscriptionService::getUserBenefits($db, (int) $userId, true);
            }

            $remainingDays = getDownloadDaysRemaining((string) ($song['created_at'] ?? ''));
            $withinWindow = $remainingDays === null || $remainingDays > 0;
            $hqAllowed = $isAdmin || ($isOwner && !empty($benefits['hq_download']));
            $stemsAllowed = $isAdmin || ($isOwner && !empty($benefits['stem_download']));
            $audioPathPart = (string) (parse_url((string) ($song['audio_url'] ?? ''), PHP_URL_PATH) ?: '');
            $sourceExt = strtolower((string) pathinfo($audioPathPart, PATHINFO_EXTENSION));
            $losslessExt = ['wav', 'flac', 'aif', 'aiff', 'alac'];
            $wavSourceAvailable = $sourceExt === 'wav';
            $losslessSourceAvailable = in_array($sourceExt, $losslessExt, true);
            $wavEnabled = $withinWindow && $hqAllowed && $wavSourceAvailable;
            $losslessEnabled = $withinWindow && $hqAllowed && $losslessSourceAvailable;
            $wavDisabledReason = !$withinWindow
                ? '기간 만료'
                : (!$hqAllowed ? 'Premium 필요' : (!$wavSourceAvailable ? '원본 WAV 없음' : '사용 불가'));
            $losslessDisabledReason = !$withinWindow
                ? '기간 만료'
                : (!$hqAllowed ? 'Premium 필요' : (!$losslessSourceAvailable ? '원본 무손실 없음' : '사용 불가'));

            $hasStemFiles = false;
            foreach (['stem_vocals_url', 'stem_instrumental_url', 'stem_drums_url', 'stem_bass_url', 'stem_other_url'] as $stemColumn) {
                if (trim((string) ($song[$stemColumn] ?? '')) !== '') {
                    $hasStemFiles = true;
                    break;
                }
            }

            $qualities = [
                [
                    'quality' => 'mp3',
                    'enabled' => $withinWindow,
                    'requires_paid' => false,
                    'download_url' => '/api/songs.php?action=download&id=' . rawurlencode((string) $songId) . '&quality=mp3',
                ],
                [
                    'quality' => 'original',
                    'enabled' => $withinWindow,
                    'requires_paid' => false,
                    'download_url' => '/api/songs.php?action=download&id=' . rawurlencode((string) $songId) . '&quality=original',
                ],
                [
                    'quality' => 'wav',
                    'enabled' => $wavEnabled,
                    'requires_paid' => true,
                    'disabled_reason' => $wavEnabled ? '' : $wavDisabledReason,
                    'download_url' => '/api/songs.php?action=download&id=' . rawurlencode((string) $songId) . '&quality=wav',
                ],
                [
                    'quality' => 'lossless',
                    'enabled' => $losslessEnabled,
                    'requires_paid' => true,
                    'disabled_reason' => $losslessEnabled ? '' : $losslessDisabledReason,
                    'download_url' => '/api/songs.php?action=download&id=' . rawurlencode((string) $songId) . '&quality=lossless',
                ],
            ];

            echo json_encode([
                'success' => true,
                'song_id' => intval($songId),
                'title' => (string) ($song['title'] ?? ''),
                'download_window' => [
                    'within_window' => $withinWindow,
                    'remaining_days' => $remainingDays,
                ],
                'qualities' => $qualities,
                'stems' => [
                    'allowed' => $stemsAllowed,
                    'status' => (string) ($song['stems_status'] ?? ''),
                    'available' => $hasStemFiles,
                    'detail_url' => '/api/songs.php?action=stems&id=' . rawurlencode((string) $songId),
                ],
                'premium' => [
                    'plan_key' => (string) ($benefits['plan_key'] ?? 'free'),
                    'hq_download' => !empty($benefits['hq_download']),
                    'stem_download' => !empty($benefits['stem_download']),
                ],
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'download':
            $songId = $_GET['id'] ?? null;
            if (!$songId) {
                throw new Exception('노래 ID가 필요합니다.');
            }
            $quality = strtolower(trim((string) ($_GET['quality'] ?? 'mp3')));
            $allowedQualities = ['mp3', 'original', 'wav', 'lossless'];
            if (!in_array($quality, $allowedQualities, true)) {
                $quality = 'mp3';
            }

            // Allow download for owner/admin OR public songs
            $stmt = $db->prepare("SELECT id, user_id, is_public, audio_url, title, created_at FROM user_songs WHERE id = ?");
            $stmt->execute([$songId]);
            $song = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$song) {
                throw new Exception('해당 노래를 찾을 수 없습니다.');
            }

            $isOwner = $userId && intval($song['user_id']) === intval($userId);
            $isPublicSong = intval($song['is_public'] ?? 0) === 1;
            if (!$isAdmin && !$isOwner && !$isPublicSong) {
                throw new Exception('다운로드 권한이 없습니다.');
            }

            $isPremiumQuality = in_array($quality, ['wav', 'lossless'], true);
            if ($isPremiumQuality) {
                if (!$isAdmin && !$isOwner) {
                    throw new Exception('고음질 다운로드는 본인 계정에서만 가능합니다.');
                }

                if (!$isAdmin) {
                    $benefits = SubscriptionService::getUserBenefits($db, (int) $userId, true);
                    if (empty($benefits['hq_download'])) {
                        throw new Exception('고음질 다운로드는 Pro Monthly 이상에서 제공됩니다.');
                    }
                }
            }

            $remainingDays = getDownloadDaysRemaining((string) ($song['created_at'] ?? ''));
            if ($remainingDays !== null && $remainingDays <= 0) {
                throw new Exception('음악 다운로드 가능 기간(15일)이 만료되었습니다.');
            }

            $audioUrl = trim((string) ($song['audio_url'] ?? ''));
            if ($audioUrl === '' || !filter_var($audioUrl, FILTER_VALIDATE_URL)) {
                throw new Exception('다운로드 가능한 오디오 URL이 없습니다.');
            }

            // Increment download count
            $updateStmt = $db->prepare("UPDATE user_songs SET download_count = download_count + 1 WHERE id = ?");
            $updateStmt->execute([$songId]);

            // Build filename from title
            $pathPart = parse_url($audioUrl, PHP_URL_PATH) ?: '';
            $ext = strtolower(pathinfo($pathPart, PATHINFO_EXTENSION));
            $allowedExt = ['mp3', 'm4a', 'wav', 'ogg', 'aac', 'flac', 'aif', 'aiff', 'alac'];
            if (!in_array($ext, $allowedExt, true)) {
                $ext = 'mp3';
            }

            if ($quality === 'wav' && $ext !== 'wav') {
                $quality = 'original';
            }

            if ($quality === 'lossless') {
                $losslessExt = ['wav', 'flac', 'aif', 'aiff', 'alac'];
                if (!in_array($ext, $losslessExt, true)) {
                    $quality = 'original';
                }
            }

            $mimeMap = [
                'mp3' => 'audio/mpeg',
                'm4a' => 'audio/mp4',
                'wav' => 'audio/wav',
                'ogg' => 'audio/ogg',
                'aac' => 'audio/aac',
                'flac' => 'audio/flac',
                'aif' => 'audio/aiff',
                'aiff' => 'audio/aiff',
                'alac' => 'audio/mp4',
            ];
            $mime = $mimeMap[$ext] ?? 'application/octet-stream';

            $rawTitle = trim((string) ($song['title'] ?? 'omu-song'));
            $safeTitle = preg_replace('/[\\\\\/:\*\?"<>\|]+/u', ' ', $rawTitle);
            $safeTitle = preg_replace('/\s+/u', ' ', (string) $safeTitle);
            $safeTitle = trim((string) $safeTitle);
            if ($safeTitle === '') {
                $safeTitle = 'omu-song';
            }

            $utf8Filename = $safeTitle . '.' . $ext;
            $asciiBase = preg_replace('/[^A-Za-z0-9 _.-]/', '', $safeTitle);
            $asciiBase = trim((string) $asciiBase);
            if ($asciiBase === '') {
                $asciiBase = 'omu-song';
            }
            $asciiFilename = $asciiBase . '.' . $ext;

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            header('Content-Description: File Transfer');
            header('Content-Type: ' . $mime);
            header('Content-Disposition: attachment; filename="' . $asciiFilename . '"; filename*=UTF-8\'\'' . rawurlencode($utf8Filename));
            header('Cache-Control: no-store, no-cache, must-revalidate');
            header('Pragma: public');
            header('Expires: 0');

            if (function_exists('curl_init')) {
                $ch = curl_init($audioUrl);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_HEADER, false);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
                curl_setopt($ch, CURLOPT_TIMEOUT, 120);
                curl_setopt($ch, CURLOPT_FAILONERROR, true);
                curl_setopt($ch, CURLOPT_WRITEFUNCTION, static function ($ch, $data) {
                    echo $data;
                    return strlen($data);
                });

                $ok = curl_exec($ch);
                $curlErr = $ok === false ? curl_error($ch) : null;
                curl_close($ch);

                if ($ok === false) {
                    throw new Exception('다운로드 스트리밍 실패: ' . $curlErr);
                }
                exit;
            }

            $input = @fopen($audioUrl, 'rb');
            if (!$input) {
                throw new Exception('다운로드 스트리밍 실패');
            }
            fpassthru($input);
            fclose($input);
            exit;
            break;

        case 'stems':
            ensureSongStemColumns($db);
            $songId = $_GET['id'] ?? null;
            if (!$songId) {
                throw new Exception('노래 ID가 필요합니다.');
            }

            $stmt = $db->prepare("
                SELECT id, user_id, is_public, title, stems_status,
                       stem_vocals_url, stem_instrumental_url, stem_drums_url, stem_bass_url, stem_other_url
                FROM user_songs
                WHERE id = ?
                LIMIT 1
            ");
            $stmt->execute([$songId]);
            $song = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$song) {
                throw new Exception('노래를 찾을 수 없습니다.');
            }

            $isOwner = $userId && intval($song['user_id']) === intval($userId);
            if (!$isAdmin && !$isOwner) {
                throw new Exception('스템 파일 조회 권한이 없습니다.');
            }

            if (!$isAdmin) {
                $benefits = SubscriptionService::getUserBenefits($db, (int) $userId, true);
                if (empty($benefits['stem_download'])) {
                    throw new Exception('스템 다운로드는 Pro Monthly 이상에서 제공됩니다.');
                }
            }

            $stemMap = [
                'vocals' => (string) ($song['stem_vocals_url'] ?? ''),
                'instrumental' => (string) ($song['stem_instrumental_url'] ?? ''),
                'drums' => (string) ($song['stem_drums_url'] ?? ''),
                'bass' => (string) ($song['stem_bass_url'] ?? ''),
                'other' => (string) ($song['stem_other_url'] ?? ''),
            ];

            $stems = [];
            foreach ($stemMap as $stemType => $stemUrl) {
                $trimmed = trim($stemUrl);
                if ($trimmed === '' || !filter_var($trimmed, FILTER_VALIDATE_URL)) {
                    continue;
                }
                $stems[] = [
                    'type' => $stemType,
                    'url' => $trimmed,
                    'download_url' => '/api/songs.php?action=download_stem&id=' . rawurlencode((string) $songId) . '&stem=' . rawurlencode($stemType),
                ];
            }

            echo json_encode([
                'success' => true,
                'song_id' => (int) $songId,
                'status' => (string) ($song['stems_status'] ?? ''),
                'available' => !empty($stems),
                'stems' => $stems,
                'message' => empty($stems) ? '스템 파일이 아직 준비되지 않았습니다.' : '',
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'request_stems':
            ensureSongStemColumns($db);
            $songId = $_GET['id'] ?? null;
            if (!$songId) {
                throw new Exception('노래 ID가 필요합니다.');
            }

            $stmt = $db->prepare("SELECT id, user_id FROM user_songs WHERE id = ? LIMIT 1");
            $stmt->execute([$songId]);
            $song = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$song) {
                throw new Exception('노래를 찾을 수 없습니다.');
            }

            $isOwner = $userId && intval($song['user_id']) === intval($userId);
            if (!$isAdmin && !$isOwner) {
                throw new Exception('스템 분리 요청 권한이 없습니다.');
            }

            if (!$isAdmin) {
                $benefits = SubscriptionService::getUserBenefits($db, (int) $userId, true);
                if (empty($benefits['stem_download'])) {
                    throw new Exception('스템 다운로드는 Pro Monthly 이상에서 제공됩니다.');
                }
            }

            $db->prepare("UPDATE user_songs SET stems_status = 'requested' WHERE id = ?")
                ->execute([$songId]);

            echo json_encode([
                'success' => true,
                'song_id' => (int) $songId,
                'status' => 'requested',
                'message' => '스템 분리 요청이 접수되었습니다. 준비가 완료되면 다운로드할 수 있습니다.',
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'download_stem':
            ensureSongStemColumns($db);
            $songId = $_GET['id'] ?? null;
            $stemType = strtolower(trim((string) ($_GET['stem'] ?? '')));
            if (!$songId || $stemType === '') {
                throw new Exception('노래 ID와 stem 타입이 필요합니다.');
            }

            $columnMap = [
                'vocals' => 'stem_vocals_url',
                'instrumental' => 'stem_instrumental_url',
                'drums' => 'stem_drums_url',
                'bass' => 'stem_bass_url',
                'other' => 'stem_other_url',
            ];
            if (!isset($columnMap[$stemType])) {
                throw new Exception('지원하지 않는 stem 타입입니다.');
            }

            $column = $columnMap[$stemType];
            $stmt = $db->prepare("
                SELECT id, user_id, title, created_at, {$column} AS stem_url
                FROM user_songs
                WHERE id = ?
                LIMIT 1
            ");
            $stmt->execute([$songId]);
            $song = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$song) {
                throw new Exception('노래를 찾을 수 없습니다.');
            }

            $isOwner = $userId && intval($song['user_id']) === intval($userId);
            if (!$isAdmin && !$isOwner) {
                throw new Exception('스템 다운로드 권한이 없습니다.');
            }

            if (!$isAdmin) {
                $benefits = SubscriptionService::getUserBenefits($db, (int) $userId, true);
                if (empty($benefits['stem_download'])) {
                    throw new Exception('스템 다운로드는 Pro Monthly 이상에서 제공됩니다.');
                }
            }

            $remainingDays = getDownloadDaysRemaining((string) ($song['created_at'] ?? ''));
            if ($remainingDays !== null && $remainingDays <= 0) {
                throw new Exception('음악 다운로드 가능 기간(15일)이 만료되었습니다.');
            }

            $stemUrl = trim((string) ($song['stem_url'] ?? ''));
            if ($stemUrl === '' || !filter_var($stemUrl, FILTER_VALIDATE_URL)) {
                throw new Exception('다운로드 가능한 stem 파일이 없습니다.');
            }

            $pathPart = parse_url($stemUrl, PHP_URL_PATH) ?: '';
            $ext = strtolower(pathinfo($pathPart, PATHINFO_EXTENSION));
            $allowedExt = ['wav', 'flac', 'mp3', 'm4a', 'aif', 'aiff', 'alac'];
            if (!in_array($ext, $allowedExt, true)) {
                $ext = 'wav';
            }

            $mimeMap = [
                'mp3' => 'audio/mpeg',
                'm4a' => 'audio/mp4',
                'wav' => 'audio/wav',
                'flac' => 'audio/flac',
                'aif' => 'audio/aiff',
                'aiff' => 'audio/aiff',
                'alac' => 'audio/mp4',
            ];
            $mime = $mimeMap[$ext] ?? 'application/octet-stream';

            $rawTitle = trim((string) ($song['title'] ?? 'omu-song'));
            $safeTitle = preg_replace('/[\\\\\/:\*\?"<>\|]+/u', ' ', $rawTitle);
            $safeTitle = preg_replace('/\s+/u', ' ', (string) $safeTitle);
            $safeTitle = trim((string) $safeTitle);
            if ($safeTitle === '') {
                $safeTitle = 'omu-song';
            }

            $utf8Filename = $safeTitle . '-' . $stemType . '.' . $ext;
            $asciiBase = preg_replace('/[^A-Za-z0-9 _.-]/', '', $safeTitle);
            $asciiBase = trim((string) $asciiBase);
            if ($asciiBase === '') {
                $asciiBase = 'omu-song';
            }
            $asciiFilename = $asciiBase . '-' . $stemType . '.' . $ext;

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            header('Content-Description: File Transfer');
            header('Content-Type: ' . $mime);
            header('Content-Disposition: attachment; filename="' . $asciiFilename . '"; filename*=UTF-8\'\'' . rawurlencode($utf8Filename));
            header('Cache-Control: no-store, no-cache, must-revalidate');
            header('Pragma: public');
            header('Expires: 0');

            if (function_exists('curl_init')) {
                $ch = curl_init($stemUrl);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_HEADER, false);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
                curl_setopt($ch, CURLOPT_TIMEOUT, 120);
                curl_setopt($ch, CURLOPT_FAILONERROR, true);
                curl_setopt($ch, CURLOPT_WRITEFUNCTION, static function ($ch, $data) {
                    echo $data;
                    return strlen($data);
                });

                $ok = curl_exec($ch);
                $curlErr = $ok === false ? curl_error($ch) : null;
                curl_close($ch);

                if ($ok === false) {
                    throw new Exception('다운로드 스트리밍 실패: ' . $curlErr);
                }
                exit;
            }

            $input = @fopen($stemUrl, 'rb');
            if (!$input) {
                throw new Exception('다운로드 스트리밍 실패');
            }
            fpassthru($input);
            fclose($input);
            exit;
            break;

        case 'visibility':
            $songId = $_GET['id'] ?? null;
            $isPublic = isset($_GET['is_public']) ? intval($_GET['is_public']) : 0;

            if (!$songId) {
                throw new Exception('?몃옒 ID媛 ?꾩슂?⑸땲??');
            }

            // Verify ownership
            $checkStmt = $db->prepare("SELECT id FROM user_songs WHERE id = ? AND user_id = ?");
            $checkStmt->execute([$songId, $userId]);
            if (!$checkStmt->fetch()) {
                throw new Exception('?대떦 ?몃옒瑜?李얠쓣 ???놁뒿?덈떎.');
            }

            // Update visibility
            $updateStmt = $db->prepare("UPDATE user_songs SET is_public = ? WHERE id = ? AND user_id = ?");
            $updateStmt->execute([$isPublic, $songId, $userId]);

            echo json_encode([
                'success' => true,
                'message' => $isPublic ? '노래가 공개되었습니다.' : '노래가 비공개로 설정되었습니다.',
                'is_public' => $isPublic
            ]);
            break;

        case 'toggle_like':
            ensureSongEngagementTables($db);
            $songId = intval($_POST['song_id'] ?? $inputJson['song_id'] ?? $_GET['song_id'] ?? 0);
            if ($songId <= 0) {
                throw new Exception('유효한 노래 ID가 필요합니다.');
            }

            $song = getSongVisibility($db, $songId);
            if (!$song) {
                throw new Exception('노래를 찾을 수 없습니다.');
            }

            $isOwner = intval($song['user_id']) === intval($userId);
            if (intval($song['is_public']) !== 1 && !$isOwner && !$isAdmin) {
                throw new Exception('비공개 노래에는 좋아요를 누를 수 없습니다.');
            }

            $checkStmt = $db->prepare("SELECT id FROM song_likes WHERE song_id = ? AND user_id = ?");
            $checkStmt->execute([$songId, $userId]);
            $liked = (bool) $checkStmt->fetch(PDO::FETCH_ASSOC);

            if ($liked) {
                $deleteStmt = $db->prepare("DELETE FROM song_likes WHERE song_id = ? AND user_id = ?");
                $deleteStmt->execute([$songId, $userId]);
                $liked = false;
            } else {
                $insertStmt = $db->prepare("INSERT IGNORE INTO song_likes (song_id, user_id) VALUES (?, ?)");
                $insertStmt->execute([$songId, $userId]);
                $liked = true;
            }

            $countStmt = $db->prepare("SELECT COUNT(*) FROM song_likes WHERE song_id = ?");
            $countStmt->execute([$songId]);
            $likeCount = intval($countStmt->fetchColumn());

            echo json_encode([
                'success' => true,
                'liked' => $liked,
                'like_count' => $likeCount
            ]);
            break;

        case 'reviews':
            ensureSongEngagementTables($db);
            $songId = intval($_GET['song_id'] ?? $_GET['id'] ?? 0);
            $limit = min(100, max(1, intval($_GET['limit'] ?? 30)));
            if ($songId <= 0) {
                throw new Exception('유효한 노래 ID가 필요합니다.');
            }

            $song = getSongVisibility($db, $songId);
            if (!$song) {
                throw new Exception('노래를 찾을 수 없습니다.');
            }

            $isOwner = intval($song['user_id']) === intval($userId);
            if (intval($song['is_public']) !== 1 && !$isOwner && !$isAdmin) {
                throw new Exception('비공개 노래는 조회할 수 없습니다.');
            }

            $reviewsStmt = $db->prepare("
                SELECT
                    r.id,
                    r.song_id,
                    r.user_id,
                    r.rating,
                    r.content,
                    r.created_at,
                    r.updated_at,
                    u.name AS user_name
                FROM song_reviews r
                LEFT JOIN users u ON u.id = r.user_id
                WHERE r.song_id = ?
                ORDER BY r.created_at DESC
                LIMIT ?
            ");
            $reviewsStmt->bindValue(1, $songId, PDO::PARAM_INT);
            $reviewsStmt->bindValue(2, $limit, PDO::PARAM_INT);
            $reviewsStmt->execute();
            $reviews = $reviewsStmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($reviews as &$review) {
                $review['can_delete'] = $isAdmin || (intval($review['user_id']) === intval($userId));
            }
            unset($review);

            $summaryStmt = $db->prepare("
                SELECT
                    COUNT(*) AS review_count,
                    ROUND(AVG(rating), 2) AS avg_rating
                FROM song_reviews
                WHERE song_id = ?
            ");
            $summaryStmt->execute([$songId]);
            $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC) ?: ['review_count' => 0, 'avg_rating' => 0];

            $likesStmt = $db->prepare("SELECT COUNT(*) FROM song_likes WHERE song_id = ?");
            $likesStmt->execute([$songId]);
            $likeCount = intval($likesStmt->fetchColumn());

            $likedByMe = false;
            if (!empty($userId)) {
                $likedStmt = $db->prepare("SELECT COUNT(*) FROM song_likes WHERE song_id = ? AND user_id = ?");
                $likedStmt->execute([$songId, $userId]);
                $likedByMe = intval($likedStmt->fetchColumn()) > 0;
            }

            echo json_encode([
                'success' => true,
                'song_id' => $songId,
                'reviews' => $reviews,
                'review_count' => intval($summary['review_count'] ?? 0),
                'avg_rating' => floatval($summary['avg_rating'] ?? 0),
                'like_count' => $likeCount,
                'liked_by_me' => $likedByMe
            ]);
            break;

        case 'add_review':
            ensureSongEngagementTables($db);
            $songId = intval($_POST['song_id'] ?? $inputJson['song_id'] ?? $_GET['song_id'] ?? 0);
            $content = trim((string) ($_POST['content'] ?? $inputJson['content'] ?? ''));
            $ratingRaw = $_POST['rating'] ?? $inputJson['rating'] ?? null;
            $rating = null;
            if ($ratingRaw !== null && $ratingRaw !== '') {
                $rating = intval($ratingRaw);
                if ($rating < 1 || $rating > 5) {
                    throw new Exception('별점은 1~5 사이여야 합니다.');
                }
            }

            if ($songId <= 0) {
                throw new Exception('유효한 노래 ID가 필요합니다.');
            }
            if (mb_strlen($content) < 2) {
                throw new Exception('리뷰는 최소 2자 이상 입력해 주세요.');
            }
            if (mb_strlen($content) > 2000) {
                throw new Exception('리뷰는 최대 2000자까지 입력할 수 있습니다.');
            }

            $song = getSongVisibility($db, $songId);
            if (!$song) {
                throw new Exception('노래를 찾을 수 없습니다.');
            }
            $isOwner = intval($song['user_id']) === intval($userId);
            if (intval($song['is_public']) !== 1 && !$isOwner && !$isAdmin) {
                throw new Exception('비공개 노래에는 리뷰를 작성할 수 없습니다.');
            }

            $songMetaStmt = $db->prepare("SELECT id, user_id, title, image_url FROM user_songs WHERE id = ? LIMIT 1");
            $songMetaStmt->execute([$songId]);
            $songMeta = $songMetaStmt->fetch(PDO::FETCH_ASSOC);
            if (!$songMeta) {
                throw new Exception('노래를 찾을 수 없습니다.');
            }

            $alreadyReviewStmt = $db->prepare("SELECT id FROM song_reviews WHERE song_id = ? AND user_id = ? LIMIT 1");
            $alreadyReviewStmt->execute([$songId, $userId]);
            $isUpdateReview = (bool) $alreadyReviewStmt->fetch(PDO::FETCH_ASSOC);

            $upsertStmt = $db->prepare("
                INSERT INTO song_reviews (song_id, user_id, rating, content, created_at, updated_at)
                VALUES (?, ?, ?, ?, NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                    rating = VALUES(rating),
                    content = VALUES(content),
                    updated_at = NOW()
            ");
            $upsertStmt->execute([$songId, $userId, $rating, $content]);

            $songTitle = trim((string) ($songMeta['title'] ?? '노래'));
            $thumbUrl = trim((string) ($songMeta['image_url'] ?? ''));
            $reviewActionText = $isUpdateReview ? '수정' : '작성';
            $reviewerName = trim((string) (
                $_SESSION['user_name']
                ?? $_SESSION['admin_user_name']
                ?? $_SESSION['user_email']
                ?? $_SESSION['admin_email']
                ?? '사용자'
            ));

            // 알림: 리뷰 작성자 본인에게 저장 알림
            pushNotification(
                $db,
                intval($userId),
                'info',
                '리뷰가 저장되었습니다',
                '"' . $songTitle . '" 리뷰를 ' . $reviewActionText . '했습니다.',
                $thumbUrl !== '' ? $thumbUrl : null,
                '/studio/profile.php'
            );

            // 알림: 노래 작성자에게 새 리뷰 알림
            $songOwnerId = intval($songMeta['user_id'] ?? 0);
            if ($songOwnerId > 0 && $songOwnerId !== intval($userId)) {
                pushNotification(
                    $db,
                    $songOwnerId,
                    'info',
                    '새 리뷰가 도착했어요',
                    $reviewerName . '님이 "' . $songTitle . '"에 리뷰를 ' . $reviewActionText . '했습니다.',
                    $thumbUrl !== '' ? $thumbUrl : null,
                    '/studio/library.php'
                );
            }

            echo json_encode([
                'success' => true,
                'message' => '리뷰가 저장되었습니다.'
            ]);
            break;

        case 'delete_review':
            ensureSongEngagementTables($db);
            $reviewId = intval($_POST['review_id'] ?? $inputJson['review_id'] ?? $_GET['review_id'] ?? 0);
            if ($reviewId <= 0) {
                throw new Exception('유효한 리뷰 ID가 필요합니다.');
            }

            $reviewStmt = $db->prepare("SELECT id, user_id FROM song_reviews WHERE id = ?");
            $reviewStmt->execute([$reviewId]);
            $review = $reviewStmt->fetch(PDO::FETCH_ASSOC);
            if (!$review) {
                throw new Exception('리뷰를 찾을 수 없습니다.');
            }
            if (!$isAdmin && intval($review['user_id']) !== intval($userId)) {
                throw new Exception('본인 리뷰만 삭제할 수 있습니다.');
            }

            $deleteStmt = $db->prepare("DELETE FROM song_reviews WHERE id = ?");
            $deleteStmt->execute([$reviewId]);

            echo json_encode([
                'success' => true,
                'message' => '리뷰가 삭제되었습니다.'
            ]);
            break;

        case 'public_list':
            ensureSongEngagementTables($db);
            ensureSongVideoColumns($db);
            // Get public songs for explore page (no auth required)
            $limit = min(50, intval($_GET['limit'] ?? 24));
            $offset = intval($_GET['offset'] ?? 0);
            $excludeMe = isset($_GET['exclude_me']) && $_GET['exclude_me'] === '1' && !empty($userId);
            $where = "s.is_public = 1";
            $whereParams = [];
            if ($excludeMe) {
                $where .= " AND s.user_id <> ?";
                $whereParams[] = intval($userId);
            }

            $likedSelect = '0 AS liked_by_me';
            $selectParams = [];
            if (!empty($userId)) {
                $likedSelect = "(SELECT COUNT(*) FROM song_likes sl_me WHERE sl_me.song_id = s.id AND sl_me.user_id = ?) AS liked_by_me";
                $selectParams[] = intval($userId);
            }

            $stmt = $db->prepare("
                SELECT
                    s.id,
                    s.title,
                    s.style,
                    s.lyrics,
                    s.audio_url,
                    s.image_url,
                    CASE WHEN s.video_is_public = 1 THEN s.video_url ELSE NULL END AS video_url,
                    CASE WHEN s.video_is_public = 1 THEN s.video_image_url ELSE NULL END AS video_image_url,
                    s.video_status,
                    s.video_is_public,
                    s.video_duration,
                    s.created_at,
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
                WHERE {$where}
                ORDER BY s.created_at DESC
                LIMIT ? OFFSET ?
            ");

            $bindIndex = 1;
            foreach ($selectParams as $value) {
                $stmt->bindValue($bindIndex++, $value, PDO::PARAM_INT);
            }
            foreach ($whereParams as $value) {
                $stmt->bindValue($bindIndex++, $value, PDO::PARAM_INT);
            }
            $stmt->bindValue($bindIndex++, $limit, PDO::PARAM_INT);
            $stmt->bindValue($bindIndex, $offset, PDO::PARAM_INT);
            $stmt->execute();
            $songs = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Count total
            $countStmt = $db->prepare("SELECT COUNT(*) FROM user_songs s WHERE {$where}");
            foreach ($whereParams as $index => $value) {
                $countStmt->bindValue($index + 1, $value, PDO::PARAM_INT);
            }
            $countStmt->execute();
            $total = $countStmt->fetchColumn();

            echo json_encode([
                'success' => true,
                'songs' => $songs,
                'total' => $total
            ]);
            break;

        default:
            throw new Exception('지원하지 않는 action입니다.');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
