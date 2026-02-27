<?php
/**
 * Premium API - YouTube Upload Tools
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/PremiumFeatureService.php';
require_once __DIR__ . '/../app/Core/YouTubeIntegrationService.php';

function ytToolsJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ytToolsBody(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function ytToolsRequireLogin(): array
{
    $userId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
    $isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    if ($userId <= 0) {
        ytToolsJson([
            'success' => false,
            'error' => 'Login required.',
            'requireLogin' => true,
        ], 401);
    }
    return ['user_id' => $userId, 'is_admin' => $isAdmin];
}

function ytToolsRequirePremiumOrAdmin(PDO $db, int $userId, bool $isAdmin): array
{
    $benefits = PremiumFeatureService::getUserBenefitsSafe($db, $userId);
    $isPaid = PremiumFeatureService::isPaidUser($db, $userId);
    if ($isPaid || $isAdmin) {
        return ['benefits' => $benefits, 'is_paid' => $isPaid];
    }
    ytToolsJson([
        'success' => false,
        'error' => 'Premium subscription required.',
        'requireUpgrade' => true,
        'plan_key' => (string) ($benefits['plan_key'] ?? 'free'),
    ], 403);
}

function ytToolsNormalizePrivacy(string $raw): string
{
    $value = strtolower(trim($raw));
    if (!in_array($value, ['public', 'unlisted', 'private'], true)) {
        return 'public';
    }
    return $value;
}

function ytToolsNormalizeText(string $value, int $maxLength): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    return mb_substr($value, 0, $maxLength);
}

function ytToolsNormalizeTags($raw, int $maxItems = 20): array
{
    $items = [];
    if (is_array($raw)) {
        $items = $raw;
    } else {
        $text = trim((string) $raw);
        if ($text !== '') {
            $items = preg_split('/[,#\n\r\t]+/u', $text) ?: [];
        }
    }

    $out = [];
    $seen = [];
    foreach ($items as $item) {
        $tag = trim((string) $item);
        if ($tag === '') {
            continue;
        }
        $tag = preg_replace('/\s+/u', ' ', $tag);
        $tag = mb_substr($tag, 0, 30);
        $key = mb_strtolower($tag, 'UTF-8');
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $out[] = $tag;
        if (count($out) >= $maxItems) {
            break;
        }
    }
    return $out;
}

function ytToolsFindOwnedSong(PDO $db, int $userId, int $songId): array
{
    $stmt = $db->prepare("
        SELECT id, user_id, title, style, lyrics, video_url, video_image_url, image_url, created_at
        FROM user_songs
        WHERE id = ? AND user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$songId, $userId]);
    $song = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$song) {
        throw new Exception('Song not found.');
    }
    return $song;
}

function ytToolsListOwnedVideos(PDO $db, int $userId, int $limit = 60): array
{
    $limit = max(1, min(120, $limit));
    $stmt = $db->prepare("
        SELECT id, title, video_url, video_image_url, image_url, created_at
        FROM user_songs
        WHERE user_id = ?
          AND video_url IS NOT NULL
          AND TRIM(video_url) <> ''
        ORDER BY created_at DESC
        LIMIT {$limit}
    ");
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as &$row) {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['title'] = (string) ($row['title'] ?? 'Untitled');
        $row['video_url'] = (string) ($row['video_url'] ?? '');
        $row['thumb_url'] = (string) ($row['video_image_url'] ?? $row['image_url'] ?? '');
    }
    unset($row);
    return $rows;
}

function ytToolsExtractGoogleError(string $body): string
{
    $decoded = json_decode($body, true);
    if (is_array($decoded) && isset($decoded['error'])) {
        if (is_array($decoded['error']) && isset($decoded['error']['message']) && is_string($decoded['error']['message'])) {
            return trim($decoded['error']['message']);
        }
        if (is_string($decoded['error'])) {
            return trim($decoded['error']);
        }
    }
    $body = trim($body);
    if ($body === '') {
        return 'Unknown YouTube API error.';
    }
    return mb_substr($body, 0, 300);
}

function ytToolsDownloadVideo(string $url): array
{
    if (!function_exists('curl_init')) {
        throw new Exception('cURL extension is required for YouTube upload.');
    }

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        throw new Exception('Invalid video URL.');
    }

    $tmp = tempnam(sys_get_temp_dir(), 'omu_yt_');
    if ($tmp === false) {
        throw new Exception('Failed to prepare temporary file.');
    }
    $targetPath = $tmp . '.mp4';
    @rename($tmp, $targetPath);
    if (file_exists($tmp)) {
        @unlink($tmp);
    }

    $fp = fopen($targetPath, 'wb');
    if (!$fp) {
        @unlink($targetPath);
        throw new Exception('Failed to open temporary file.');
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_FILE => $fp,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 1200,
        CURLOPT_FAILONERROR => false,
        CURLOPT_USERAGENT => 'OMUStudio/1.0',
    ]);
    $ok = curl_exec($ch);
    $curlErr = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    fclose($fp);

    if ($ok === false || $status < 200 || $status >= 300) {
        @unlink($targetPath);
        $reason = $curlErr !== '' ? $curlErr : ('HTTP ' . $status);
        throw new Exception('Failed to download video file: ' . $reason);
    }

    $size = (int) @filesize($targetPath);
    if ($size <= 0) {
        @unlink($targetPath);
        throw new Exception('Downloaded video is empty.');
    }

    $mime = 'video/mp4';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detected = (string) finfo_file($finfo, $targetPath);
            finfo_close($finfo);
            if ($detected !== '') {
                $mime = $detected;
            }
        }
    }
    if (strpos($mime, 'video/') !== 0) {
        $mime = 'video/mp4';
    }

    return [
        'path' => $targetPath,
        'size' => $size,
        'mime' => $mime,
    ];
}

function ytToolsStartResumableUpload(string $accessToken, array $metadata, int $fileSize, string $mime): string
{
    if (!function_exists('curl_init')) {
        throw new Exception('cURL extension is required for YouTube upload.');
    }

    $body = json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($body) || $body === '') {
        throw new Exception('Failed to build YouTube upload metadata.');
    }

    $ch = curl_init('https://www.googleapis.com/upload/youtube/v3/videos?part=snippet,status&uploadType=resumable');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json; charset=UTF-8',
            'Content-Length: ' . strlen($body),
            'X-Upload-Content-Length: ' . $fileSize,
            'X-Upload-Content-Type: ' . $mime,
            'Expect:',
        ],
    ]);
    $response = curl_exec($ch);
    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new Exception('YouTube upload session start failed: ' . ($error !== '' ? $error : 'unknown error'));
    }
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    $headerText = substr($response, 0, $headerSize);
    $bodyText = substr($response, $headerSize);
    if ($status < 200 || $status >= 300) {
        throw new Exception('YouTube upload session start failed: ' . ytToolsExtractGoogleError($bodyText));
    }

    $location = '';
    $lines = preg_split("/\r\n|\n|\r/", $headerText) ?: [];
    foreach ($lines as $line) {
        if (stripos($line, 'Location:') === 0) {
            $location = trim(substr($line, 9));
        }
    }
    if ($location === '') {
        throw new Exception('YouTube upload session URL was not returned.');
    }

    return $location;
}

function ytToolsUploadBinary(string $uploadUrl, string $accessToken, string $path, int $size, string $mime): array
{
    if (!function_exists('curl_init')) {
        throw new Exception('cURL extension is required for YouTube upload.');
    }
    $fp = fopen($path, 'rb');
    if (!$fp) {
        throw new Exception('Failed to open downloaded video for upload.');
    }

    $ch = curl_init($uploadUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 1800,
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_UPLOAD => true,
        CURLOPT_INFILE => $fp,
        CURLOPT_INFILESIZE => $size,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: ' . $mime,
            'Content-Length: ' . $size,
            'Expect:',
        ],
    ]);
    $response = curl_exec($ch);
    $curlErr = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    fclose($fp);

    if ($response === false) {
        throw new Exception('YouTube binary upload failed: ' . ($curlErr !== '' ? $curlErr : 'unknown error'));
    }
    if ($status < 200 || $status >= 300) {
        throw new Exception('YouTube binary upload failed: ' . ytToolsExtractGoogleError((string) $response));
    }

    $decoded = json_decode((string) $response, true);
    if (!is_array($decoded)) {
        throw new Exception('YouTube upload response is invalid.');
    }

    return $decoded;
}

$action = trim((string) ($_GET['action'] ?? $_POST['action'] ?? 'status'));
$body = ytToolsBody();
if (isset($body['action']) && is_string($body['action']) && trim($body['action']) !== '') {
    $action = trim((string) $body['action']);
}

try {
    $auth = ytToolsRequireLogin();
    $userId = (int) $auth['user_id'];
    $isAdmin = !empty($auth['is_admin']);
    $db = Database::getInstance()->getConnection();
    PremiumFeatureService::bootstrap($db);

    switch ($action) {
        case 'status': {
            $benefits = PremiumFeatureService::getUserBenefitsSafe($db, $userId);
            $isPaid = PremiumFeatureService::isPaidUser($db, $userId);
            $conn = YouTubeIntegrationService::getConnection($db, $userId);
            $connected = false;
            if (is_array($conn)) {
                $connected = trim((string) ($conn['refresh_token'] ?? '')) !== '' || trim((string) ($conn['access_token'] ?? '')) !== '';
            }
            ytToolsJson([
                'success' => true,
                'is_paid' => $isPaid,
                'is_admin' => $isAdmin,
                'can_use' => ($isPaid || $isAdmin),
                'benefits' => [
                    'plan_key' => (string) ($benefits['plan_key'] ?? 'free'),
                    'plan_name' => (string) ($benefits['plan_name'] ?? 'Free'),
                ],
                'oauth' => [
                    'connected' => $connected,
                    'channel_id' => is_array($conn) ? (string) ($conn['channel_id'] ?? '') : '',
                    'channel_title' => is_array($conn) ? (string) ($conn['channel_title'] ?? '') : '',
                    'has_api_key' => is_array($conn) ? (trim((string) ($conn['api_key'] ?? '')) !== '') : false,
                    'oauth_start_url' => '/api/youtube_oauth.php?action=start',
                    'oauth_disconnect_url' => '/api/youtube_oauth.php?action=disconnect',
                ],
            ]);
            break;
        }

        case 'save_key': {
            ytToolsRequirePremiumOrAdmin($db, $userId, $isAdmin);
            $apiKey = trim((string) ($body['api_key'] ?? ''));
            YouTubeIntegrationService::saveApiKey($db, $userId, $apiKey);
            ytToolsJson([
                'success' => true,
                'saved' => true,
                'has_api_key' => ($apiKey !== ''),
            ]);
            break;
        }

        case 'disconnect': {
            ytToolsRequirePremiumOrAdmin($db, $userId, $isAdmin);
            YouTubeIntegrationService::disconnect($db, $userId);
            ytToolsJson([
                'success' => true,
                'disconnected' => true,
            ]);
            break;
        }

        case 'videos': {
            ytToolsRequirePremiumOrAdmin($db, $userId, $isAdmin);
            $limit = (int) ($_GET['limit'] ?? $body['limit'] ?? 60);
            $videos = ytToolsListOwnedVideos($db, $userId, $limit);
            ytToolsJson([
                'success' => true,
                'videos' => $videos,
            ]);
            break;
        }

        case 'metadata': {
            ytToolsRequirePremiumOrAdmin($db, $userId, $isAdmin);
            $songId = (int) ($body['song_id'] ?? $_GET['song_id'] ?? 0);
            if ($songId <= 0) {
                throw new Exception('song_id is required.');
            }
            $song = ytToolsFindOwnedSong($db, $userId, $songId);
            $options = [
                'locale' => ytToolsNormalizeText((string) ($body['locale'] ?? 'ko-KR'), 20),
                'tone' => ytToolsNormalizeText((string) ($body['tone'] ?? 'premium'), 40),
                'target_audience' => ytToolsNormalizeText((string) ($body['target_audience'] ?? '음악 청취자'), 60),
                'call_to_action' => ytToolsNormalizeText((string) ($body['call_to_action'] ?? ''), 120),
                'keywords' => ytToolsNormalizeTags($body['keywords'] ?? $body['tags'] ?? [], 10),
            ];
            $generated = PremiumFeatureService::generateMetadata($song, 'youtube', $options);

            $title = ytToolsNormalizeText((string) ($body['title'] ?? $generated['title'] ?? ''), 95);
            $description = ytToolsNormalizeText((string) ($body['description'] ?? $generated['description'] ?? ''), 4900);
            $tags = ytToolsNormalizeTags($body['tags'] ?? ($generated['tags'] ?? []), 20);

            ytToolsJson([
                'success' => true,
                'metadata' => [
                    'song_id' => (int) ($song['id'] ?? 0),
                    'title' => $title,
                    'description' => $description,
                    'tags' => $tags,
                    'hashtags' => is_array($generated['hashtags'] ?? null) ? $generated['hashtags'] : [],
                    'quality_score' => (int) ($generated['quality_score'] ?? 0),
                ],
            ]);
            break;
        }

        case 'upload': {
            ytToolsRequirePremiumOrAdmin($db, $userId, $isAdmin);

            $songId = (int) ($body['song_id'] ?? 0);
            if ($songId <= 0) {
                throw new Exception('song_id is required.');
            }

            $apiKey = trim((string) ($body['api_key'] ?? ''));
            if ($apiKey !== '') {
                YouTubeIntegrationService::saveApiKey($db, $userId, $apiKey);
            }

            $song = ytToolsFindOwnedSong($db, $userId, $songId);
            $videoUrl = trim((string) ($song['video_url'] ?? ''));
            if ($videoUrl === '') {
                throw new Exception('선택한 곡에 업로드 가능한 뮤직비디오가 없습니다.');
            }

            $accessToken = trim((string) ($body['access_token'] ?? ''));
            if ($accessToken === '') {
                $accessToken = (string) (YouTubeIntegrationService::getValidAccessToken($db, $userId, YouTubeIntegrationService::getGoogleOAuthConfig()) ?? '');
            }
            if ($accessToken === '') {
                throw new Exception('유튜브 계정 연결 후 다시 시도해 주세요.');
            }

            $generated = PremiumFeatureService::generateMetadata($song, 'youtube', [
                'locale' => 'ko-KR',
                'tone' => ytToolsNormalizeText((string) ($body['tone'] ?? 'premium'), 40),
                'keywords' => ytToolsNormalizeTags($body['tags'] ?? [], 10),
            ]);

            $title = ytToolsNormalizeText((string) ($body['title'] ?? $generated['title'] ?? ''), 95);
            if ($title === '') {
                $title = ytToolsNormalizeText((string) ($song['title'] ?? 'OMU Music Video'), 95);
            }
            $description = ytToolsNormalizeText((string) ($body['description'] ?? $generated['description'] ?? ''), 4900);
            $tags = ytToolsNormalizeTags($body['tags'] ?? ($generated['tags'] ?? []), 20);
            $privacyStatus = ytToolsNormalizePrivacy((string) ($body['privacy_status'] ?? 'public'));

            $downloaded = null;
            try {
                $downloaded = ytToolsDownloadVideo($videoUrl);
                $metadata = [
                    'snippet' => [
                        'title' => $title,
                        'description' => $description,
                        'tags' => $tags,
                        'categoryId' => '10',
                        'defaultLanguage' => 'ko',
                        'defaultAudioLanguage' => 'ko',
                    ],
                    'status' => [
                        'privacyStatus' => $privacyStatus,
                        'selfDeclaredMadeForKids' => false,
                    ],
                ];

                $uploadSessionUrl = ytToolsStartResumableUpload(
                    $accessToken,
                    $metadata,
                    (int) $downloaded['size'],
                    (string) $downloaded['mime']
                );
                $uploaded = ytToolsUploadBinary(
                    $uploadSessionUrl,
                    $accessToken,
                    (string) $downloaded['path'],
                    (int) $downloaded['size'],
                    (string) $downloaded['mime']
                );

                $videoId = trim((string) ($uploaded['id'] ?? ''));
                if ($videoId === '') {
                    throw new Exception('YouTube video ID가 반환되지 않았습니다.');
                }

                ytToolsJson([
                    'success' => true,
                    'video_id' => $videoId,
                    'youtube_url' => 'https://www.youtube.com/watch?v=' . rawurlencode($videoId),
                    'youtube_studio_url' => 'https://studio.youtube.com/video/' . rawurlencode($videoId) . '/edit',
                    'metadata' => [
                        'title' => $title,
                        'description' => $description,
                        'tags' => $tags,
                        'privacy_status' => $privacyStatus,
                    ],
                ]);
            } finally {
                if (is_array($downloaded) && isset($downloaded['path']) && is_string($downloaded['path']) && $downloaded['path'] !== '') {
                    @unlink($downloaded['path']);
                }
            }
            break;
        }

        default:
            throw new Exception('Unsupported action.');
    }
} catch (Throwable $e) {
    ytToolsJson([
        'success' => false,
        'error' => $e->getMessage(),
    ], 400);
}

