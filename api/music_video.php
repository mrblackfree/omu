<?php
/**
 * OMU - Music Video API
 * Creates and polls Suno music video generation tasks.
 */

$requestedAction = $_GET['action'] ?? $_POST['action'] ?? 'status';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($requestedAction !== 'download') {
    header('Content-Type: application/json; charset=utf-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/EmailService.php';

define('SUNO_API_KEY', getenv('SUNO_API_KEY'));
define('SUNO_API_BASE', 'https://api.sunoapi.org/api/v1');

$userId = $_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? null;
$isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

if (!$userId && !$isAdmin) {
    if ($requestedAction === 'download') {
        http_response_code(401);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Login required';
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Login required',
            'requireLogin' => true
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

function logVideo(string $message): void
{
    $logFile = __DIR__ . '/../storage/logs/suno_video.log';
    $dir = dirname($logFile);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] ' . $message . "\n", FILE_APPEND);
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

    try {
        $db->exec('CREATE INDEX idx_video_task_id ON user_songs(video_task_id)');
    } catch (Exception $e) {
        // ignore duplicate index errors
    }
    try {
        $db->exec('CREATE INDEX idx_video_public_created ON user_songs(video_is_public, created_at)');
    } catch (Exception $e) {
        // ignore duplicate index errors
    }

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

    try {
        $db->query("SELECT thumbnail_url FROM notifications LIMIT 1");
    } catch (Exception $e) {
        $db->exec("ALTER TABLE notifications ADD COLUMN thumbnail_url VARCHAR(512) DEFAULT NULL AFTER message");
    }

    $ensured = true;
}

function notifyVideoReadyInApp(PDO $db, array $song, string $thumbnailUrl = ''): void
{
    $userId = intval($song['user_id'] ?? 0);
    $songId = intval($song['id'] ?? 0);
    if ($userId <= 0 || $songId <= 0) {
        return;
    }

    ensureNotificationsTable($db);

    $title = trim((string) ($song['title'] ?? 'Music video ready'));
    if ($title === '') {
        $title = 'Music video ready';
    }

    $thumbnail = trim($thumbnailUrl);
    if ($thumbnail === '') {
        $thumbnail = trim((string) ($song['video_image_url'] ?? ''));
    }

    $link = '/studio/library.php?songId=' . $songId;
    $existingStmt = $db->prepare("
        SELECT id
        FROM notifications
        WHERE user_id = ? AND type = 'success' AND link = ?
        LIMIT 1
    ");
    $existingStmt->execute([$userId, $link]);
    if ($existingStmt->fetchColumn()) {
        return;
    }

    $db->prepare("
        INSERT INTO notifications (user_id, type, title, message, thumbnail_url, link)
        VALUES (?, 'success', ?, ?, ?, ?)
    ")->execute([
        $userId,
        $title,
        'Your music video is ready. Check it now in your library.',
        $thumbnail !== '' ? $thumbnail : null,
        $link
    ]);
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

function parseAudioIdFromUrl(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }

    $path = parse_url($url, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
        return '';
    }

    $base = basename($path);
    $base = preg_replace('/\.[a-zA-Z0-9]+$/', '', (string) $base);
    if (!$base) {
        return '';
    }

    return trim($base);
}

function findTaskIdByAudioId(string $audioId): string
{
    $audioId = trim($audioId);
    if ($audioId === '') {
        return '';
    }

    $dir = __DIR__ . '/../storage/tasks';
    if (!is_dir($dir)) {
        return '';
    }

    $files = glob($dir . '/*.json');
    if (!$files) {
        return '';
    }

    foreach ($files as $file) {
        $isMeta = substr($file, -10) === '_meta.json' || substr($file, -16) === '_video_meta.json';
        if ($isMeta) {
            continue;
        }
        $payload = json_decode((string) @file_get_contents($file), true);
        if (!is_array($payload)) {
            continue;
        }

        $rootData = $payload['data'] ?? [];
        $taskId = trim((string) ($rootData['task_id'] ?? $rootData['taskId'] ?? ''));
        $clips = $rootData['data'] ?? $rootData['clips'] ?? [];
        if (!is_array($clips)) {
            continue;
        }

        foreach ($clips as $clip) {
            if (!is_array($clip)) {
                continue;
            }
            $clipAudioId = trim((string) ($clip['id'] ?? $clip['audio_id'] ?? ''));
            if ($clipAudioId !== '' && $clipAudioId === $audioId && $taskId !== '') {
                return $taskId;
            }
        }
    }

    return '';
}

function sunoCreateVideo(string $taskId, string $audioId, string $callbackUrl): array
{
    $endpoint = SUNO_API_BASE . '/mp4/generate';
    $payload = [
        'taskId' => $taskId,
        'audioId' => $audioId,
        'callBackUrl' => $callbackUrl
    ];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $endpoint,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 180,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . SUNO_API_KEY,
        ],
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        throw new Exception('API connection error: ' . $error);
    }

    $data = json_decode((string) $response, true);
    logVideo('Create video response HTTP ' . $httpCode . ': ' . mb_substr((string) $response, 0, 800));

    if ($httpCode !== 200 || !is_array($data) || (($data['code'] ?? 0) !== 200)) {
        throw new Exception((string) ($data['msg'] ?? $data['error'] ?? 'Music video request failed'));
    }

    return $data;
}

function sunoGetVideoStatus(string $taskId): array
{
    $endpoint = SUNO_API_BASE . '/mp4/record-info?taskId=' . urlencode($taskId);
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $endpoint,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . SUNO_API_KEY,
        ],
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        throw new Exception('API connection error: ' . $error);
    }

    $data = json_decode((string) $response, true);
    logVideo('Video status response HTTP ' . $httpCode . ': ' . mb_substr((string) $response, 0, 800));
    if ($httpCode !== 200 || !is_array($data) || (($data['code'] ?? 0) !== 200)) {
        throw new Exception((string) ($data['msg'] ?? $data['error'] ?? 'Video status request failed'));
    }

    return $data;
}

function normalizeVideoStatusPayload(array $apiPayload): array
{
    $data = $apiPayload['data'] ?? [];
    $rawStatus = strtoupper(trim((string) ($data['successFlag'] ?? $data['status'] ?? 'PENDING')));
    $status = 'pending';
    if (in_array($rawStatus, ['SUCCESS', 'COMPLETE'], true)) {
        $status = 'complete';
    } elseif (in_array($rawStatus, ['FAILED', 'ERROR', 'GENERATE_VIDEO_FAILED', 'CREATE_TASK_FAILED', 'GENERATE_MP4_FAILED', 'CALLBACK_EXCEPTION'], true)) {
        $status = 'failed';
    }

    $videoUrl = trim((string) (
        $data['response']['videoUrl']
        ?? $data['response']['video_url']
        ?? $data['video_url']
        ?? $data['videoUrl']
        ?? ''
    ));
    $coverUrl = trim((string) ($data['image_url'] ?? $data['imageUrl'] ?? ''));
    $duration = $data['duration'] ?? null;
    $errorMessage = trim((string) ($data['errorMessage'] ?? $data['msg'] ?? ''));

    return [
        'status' => $status,
        'video_url' => $videoUrl,
        'image_url' => $coverUrl,
        'duration' => is_numeric($duration) ? floatval($duration) : null,
        'error' => $errorMessage,
        'raw_status' => $rawStatus,
        'raw_data' => $data,
    ];
}

function getJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function boolLikeToInt($value): int
{
    if (is_bool($value)) {
        return $value ? 1 : 0;
    }
    if (is_numeric($value)) {
        return intval($value) === 1 ? 1 : 0;
    }
    if (is_string($value)) {
        $v = strtolower(trim($value));
        return in_array($v, ['1', 'true', 'yes', 'on'], true) ? 1 : 0;
    }
    return 0;
}

function buildVideoDownloadFileName(string $title): string
{
    $base = trim($title);
    if ($base === '') {
        $base = 'music-video';
    }

    $base = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $base);
    $base = preg_replace('/[\\\\\/:*?"<>|]+/u', ' ', (string) $base);
    $base = preg_replace('/\s+/u', ' ', (string) $base);
    $base = trim((string) $base, " .\t\n\r\0\x0B");
    if ($base === '') {
        $base = 'music-video';
    }

    $base = mb_substr($base, 0, 120, 'UTF-8');
    return $base . '.mp4';
}

function notifyVideoReadyEmail(PDO $db, int $songId, string $videoUrl, string $taskId = ''): void
{
    $stmt = $db->prepare('
        SELECT s.id, s.title, s.user_id, u.email AS user_email, u.name AS user_name
        FROM user_songs s
        LEFT JOIN users u ON u.id = s.user_id
        WHERE s.id = ?
        LIMIT 1
    ');
    $stmt->execute([$songId]);
    $song = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$song) {
        return;
    }

    $userEmail = trim((string) ($song['user_email'] ?? ''));
    if ($userEmail === '' || !filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
        return;
    }

    $host = $_SERVER['HTTP_HOST'] ?? 'omu.co.kr';
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    EmailService::sendTemplate('video_ready', $userEmail, [
        'user_name' => (string) ($song['user_name'] ?? 'Member'),
        'song_title' => (string) ($song['title'] ?? 'Music video'),
        'video_url' => $videoUrl,
        'library_url' => $scheme . '://' . $host . '/studio/library.php',
    ], [
        'source' => 'music_video_status',
        'task_id' => $taskId,
        'song_id' => $songId,
        'user_id' => (int) ($song['user_id'] ?? 0),
    ]);
}

try {
    if (SUNO_API_KEY === '' || SUNO_API_KEY === false || SUNO_API_KEY === null) {
        throw new Exception('Suno API key not configured');
    }

    $db = Database::getInstance()->getConnection();
    ensureSongVideoColumns($db);

    $action = $requestedAction;
    $input = getJsonBody();

    if ($action === 'create') {
        $songId = intval($_POST['song_id'] ?? $input['song_id'] ?? $_GET['song_id'] ?? 0);
        $videoPublic = boolLikeToInt($_POST['video_is_public'] ?? $input['video_is_public'] ?? $_GET['video_is_public'] ?? 0);
        if ($songId <= 0) {
            throw new Exception('Valid song_id is required');
        }

        $stmt = $db->prepare('
            SELECT id, user_id, title, audio_url, source_audio_id, source_task_id
            FROM user_songs
            WHERE id = ?
            LIMIT 1
        ');
        $stmt->execute([$songId]);
        $song = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$song) {
            throw new Exception('Song not found');
        }

        $ownerId = intval($song['user_id'] ?? 0);
        if (!$isAdmin && intval($userId) !== $ownerId) {
            throw new Exception('No permission');
        }

        $audioId = trim((string) ($song['source_audio_id'] ?? ''));
        if ($audioId === '') {
            $audioId = parseAudioIdFromUrl((string) ($song['audio_url'] ?? ''));
        }
        if ($audioId === '') {
            throw new Exception('Cannot resolve audioId for this song');
        }

        $sourceTaskId = trim((string) ($song['source_task_id'] ?? ''));
        if ($sourceTaskId === '') {
            $sourceTaskId = findTaskIdByAudioId($audioId);
        }
        if ($sourceTaskId === '') {
            throw new Exception('Source taskId not found. Please retry with a recently created song.');
        }

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'omu.co.kr';
        $callbackUrl = $protocol . '://' . $host . '/api/video_callback.php';

        $result = sunoCreateVideo($sourceTaskId, $audioId, $callbackUrl);
        $videoTaskId = trim((string) ($result['data']['taskId'] ?? $result['data']['task_id'] ?? ''));
        if ($videoTaskId === '') {
            throw new Exception('No taskId received from Suno API');
        }

        $updateStmt = $db->prepare('
            UPDATE user_songs
            SET
                source_audio_id = ?,
                source_task_id = ?,
                video_task_id = ?,
                video_status = ?,
                video_error = NULL,
                video_is_public = ?,
                video_updated_at = NOW(),
                video_completed_at = NULL
            WHERE id = ?
        ');
        $updateStmt->execute([
            $audioId,
            $sourceTaskId,
            $videoTaskId,
            'pending',
            $videoPublic,
            $songId
        ]);

        $taskDir = __DIR__ . '/../storage/tasks';
        if (!is_dir($taskDir)) {
            mkdir($taskDir, 0755, true);
        }
        file_put_contents($taskDir . '/' . $videoTaskId . '_video_meta.json', json_encode([
            'song_id' => $songId,
            'user_id' => $ownerId,
            'source_task_id' => $sourceTaskId,
            'source_audio_id' => $audioId,
            'video_is_public' => $videoPublic,
            'title' => (string) ($song['title'] ?? ''),
            'created_at' => date('Y-m-d H:i:s')
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        echo json_encode([
            'success' => true,
            'status' => 'pending',
            'taskId' => $videoTaskId,
            'song_id' => $songId,
            'video_is_public' => $videoPublic
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'set_visibility') {
        $songId = intval($_POST['song_id'] ?? $input['song_id'] ?? $_GET['song_id'] ?? 0);
        $videoPublic = boolLikeToInt($_POST['video_is_public'] ?? $input['video_is_public'] ?? $_GET['video_is_public'] ?? 0);
        if ($songId <= 0) {
            throw new Exception('Valid song_id is required');
        }

        $stmt = $db->prepare('SELECT id, user_id FROM user_songs WHERE id = ? LIMIT 1');
        $stmt->execute([$songId]);
        $song = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$song) {
            throw new Exception('Song not found');
        }
        if (!$isAdmin && intval($song['user_id']) !== intval($userId)) {
            throw new Exception('No permission');
        }

        $db->prepare('UPDATE user_songs SET video_is_public = ?, video_updated_at = NOW() WHERE id = ?')
            ->execute([$videoPublic, $songId]);

        echo json_encode([
            'success' => true,
            'video_is_public' => $videoPublic
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'download') {
        $songId = intval($_GET['song_id'] ?? $_GET['id'] ?? $_POST['song_id'] ?? $_POST['id'] ?? $input['song_id'] ?? $input['id'] ?? 0);
        if ($songId <= 0) {
            throw new Exception('Valid song_id is required');
        }

        $stmt = $db->prepare('
            SELECT id, user_id, title, created_at, video_task_id, video_status, video_url, video_image_url, video_duration, video_completed_at
            FROM user_songs
            WHERE id = ?
            LIMIT 1
        ');
        $stmt->execute([$songId]);
        $song = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$song) {
            throw new Exception('Song not found');
        }
        if (!$isAdmin && intval($song['user_id'] ?? 0) !== intval($userId)) {
            throw new Exception('No permission');
        }

        $videoTaskId = trim((string) ($song['video_task_id'] ?? ''));
        $videoUrl = trim((string) ($song['video_url'] ?? ''));
        $videoCompletedAt = trim((string) ($song['video_completed_at'] ?? ''));

        if ($videoTaskId !== '') {
            try {
                $statusResponse = sunoGetVideoStatus($videoTaskId);
                $normalized = normalizeVideoStatusPayload($statusResponse);

                if ($normalized['status'] === 'complete' && $normalized['video_url'] !== '') {
                    $videoImageForUpdate = $normalized['image_url'] !== '' ? $normalized['image_url'] : null;
                    $db->prepare('
                        UPDATE user_songs
                        SET
                            video_status = ?,
                            video_url = ?,
                            video_image_url = COALESCE(?, video_image_url),
                            video_duration = ?,
                            video_error = NULL,
                            video_updated_at = NOW(),
                            video_completed_at = COALESCE(video_completed_at, NOW())
                        WHERE id = ?
                    ')->execute([
                        'complete',
                        $normalized['video_url'],
                        $videoImageForUpdate,
                        $normalized['duration'],
                        $songId
                    ]);
                    $videoUrl = $normalized['video_url'];
                    if ($videoCompletedAt === '') {
                        $videoCompletedAt = date('Y-m-d H:i:s');
                    }
                } elseif ($normalized['status'] === 'failed') {
                    $db->prepare('
                        UPDATE user_songs
                        SET
                            video_status = ?,
                            video_error = ?,
                            video_updated_at = NOW()
                        WHERE id = ?
                    ')->execute([
                        'failed',
                        $normalized['error'] !== '' ? $normalized['error'] : 'Music video generation failed',
                        $songId
                    ]);
                } else {
                    $db->prepare('
                        UPDATE user_songs
                        SET
                            video_status = ?,
                            video_updated_at = NOW()
                        WHERE id = ?
                    ')->execute(['pending', $songId]);
                }
            } catch (Exception $statusError) {
                logVideo('Download refresh skipped for song_id=' . $songId . ' task=' . $videoTaskId . ' error=' . $statusError->getMessage());
            }
        }

        if ($videoUrl === '') {
            throw new Exception('Music video is not ready yet.');
        }

        $downloadBaseAt = $videoCompletedAt !== '' ? $videoCompletedAt : trim((string) ($song['created_at'] ?? ''));
        $remainingDays = getDownloadDaysRemaining($downloadBaseAt);
        if ($remainingDays !== null && $remainingDays <= 0) {
            throw new Exception('裕ㅼ쭅鍮꾨뵒???ㅼ슫濡쒕뱶 媛??湲곌컙(15????留뚮즺?섏뿀?듬땲??');
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $videoUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_HTTPHEADER => [
                'Accept: video/mp4,*/*;q=0.8',
            ],
        ]);
        $binary = curl_exec($ch);
        $httpCode = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
        $contentType = (string) (curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'video/mp4');
        $downloadError = curl_error($ch);
        curl_close($ch);

        if ($downloadError !== '') {
            throw new Exception('Network error occurred while downloading MP4.');
        }
        if ($httpCode >= 400 || !is_string($binary) || $binary === '') {
            throw new Exception('Failed to fetch MP4 file. Please try again later.');
        }

        $downloadFileName = buildVideoDownloadFileName((string) ($song['title'] ?? 'music-video'));
        $asciiFileName = preg_replace('/[^A-Za-z0-9._-]/', '_', $downloadFileName);
        if (!is_string($asciiFileName) || trim($asciiFileName, '._') === '') {
            $asciiFileName = 'music-video.mp4';
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: ' . ($contentType !== '' ? $contentType : 'video/mp4'));
        header('Content-Disposition: attachment; filename="' . $asciiFileName . '"; filename*=UTF-8\'\'' . rawurlencode($downloadFileName));
        header('Content-Length: ' . strlen($binary));
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        echo $binary;
        exit;
    }

    // default: status
    $taskId = trim((string) ($_GET['taskId'] ?? $_GET['task_id'] ?? $_POST['taskId'] ?? $_POST['task_id'] ?? $input['taskId'] ?? $input['task_id'] ?? ''));
    if ($taskId === '') {
        throw new Exception('taskId is required');
    }

    $stmt = $db->prepare('
        SELECT id, user_id, title, video_is_public, video_status, video_completed_at
        FROM user_songs
        WHERE video_task_id = ?
        LIMIT 1
    ');
    $stmt->execute([$taskId]);
    $song = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$song) {
        throw new Exception('Video task not found');
    }

    if (!$isAdmin && intval($song['user_id']) !== intval($userId)) {
        throw new Exception('No permission');
    }

    $statusResponse = sunoGetVideoStatus($taskId);
    $normalized = normalizeVideoStatusPayload($statusResponse);
    $songId = intval($song['id']);
    $videoCompletedAt = trim((string) ($song['video_completed_at'] ?? ''));
    $alreadyCompleted = strtolower((string) ($song['video_status'] ?? '')) === 'complete'
        && $videoCompletedAt !== '';

    if ($normalized['status'] === 'complete' && $normalized['video_url'] !== '') {
        $videoImageForUpdate = $normalized['image_url'] !== '' ? $normalized['image_url'] : null;
        $db->prepare('
            UPDATE user_songs
            SET
                video_status = ?,
                video_url = ?,
                video_image_url = COALESCE(?, video_image_url),
                video_duration = ?,
                video_error = NULL,
                video_updated_at = NOW(),
                video_completed_at = COALESCE(video_completed_at, NOW())
            WHERE id = ?
        ')->execute([
            'complete',
            $normalized['video_url'],
            $videoImageForUpdate,
            $normalized['duration'],
            $songId
        ]);
        if ($videoCompletedAt === '') {
            $videoCompletedAt = date('Y-m-d H:i:s');
        }
        if (!$alreadyCompleted) {
            try {
                notifyVideoReadyInApp($db, $song, (string) ($normalized['image_url'] ?? ''));
            } catch (Throwable $notifyError) {
                logVideo('Video ready notification failed for song_id=' . $songId . ' task=' . $taskId . ' error=' . $notifyError->getMessage());
            }
            try {
                notifyVideoReadyEmail($db, $songId, (string) $normalized['video_url'], $taskId);
            } catch (Throwable $mailError) {
                logVideo('Video ready email failed for song_id=' . $songId . ' task=' . $taskId . ' error=' . $mailError->getMessage());
            }
        }
    } elseif ($normalized['status'] === 'failed') {
        $db->prepare('
            UPDATE user_songs
            SET
                video_status = ?,
                video_error = ?,
                video_updated_at = NOW()
            WHERE id = ?
        ')->execute([
            'failed',
            $normalized['error'] !== '' ? $normalized['error'] : 'Music video generation failed',
            $songId
        ]);
    } else {
        $db->prepare('
            UPDATE user_songs
            SET
                video_status = ?,
                video_updated_at = NOW()
            WHERE id = ?
        ')->execute(['pending', $songId]);
    }

    echo json_encode([
        'success' => true,
        'status' => $normalized['status'],
        'song_id' => $songId,
        'taskId' => $taskId,
        'video_url' => $normalized['video_url'],
        'video_image_url' => $normalized['image_url'],
        'video_duration' => $normalized['duration'],
        'video_completed_at' => $videoCompletedAt !== '' ? $videoCompletedAt : null,
        'video_is_public' => intval($song['video_is_public'] ?? 0),
        'error' => $normalized['status'] === 'failed' ? $normalized['error'] : null
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(400);
    if ($requestedAction === 'download') {
        header('Content-Type: text/plain; charset=utf-8');
        echo $e->getMessage();
    } else {
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }
}

