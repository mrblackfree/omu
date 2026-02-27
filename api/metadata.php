<?php
/**
 * Premium API - Monetization Metadata
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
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

function metadataJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function metadataBody(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function metadataRequireLogin(): int
{
    $userId = intval($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
    if ($userId <= 0) {
        metadataJson([
            'success' => false,
            'error' => 'Login required',
            'requireLogin' => true,
        ], 401);
    }
    return $userId;
}

function metadataRequirePaid(PDO $db, int $userId): array
{
    $benefits = PremiumFeatureService::getUserBenefitsSafe($db, $userId);
    if (PremiumFeatureService::isPaidUser($db, $userId)) {
        return $benefits;
    }

    metadataJson([
        'success' => false,
        'error' => 'Premium subscription required.',
        'requireUpgrade' => true,
        'plan_key' => (string) ($benefits['plan_key'] ?? 'free'),
    ], 403);
}

function metadataColumnExists(PDO $db, string $table, string $column): bool
{
    $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function metadataBuildOptions(array $body): array
{
    $keywordsRaw = $body['keywords'] ?? [];
    if (!is_array($keywordsRaw)) {
        $keywordsRaw = preg_split('/[,#\n\r\t]+/u', trim((string) $keywordsRaw)) ?: [];
    }
    $keywords = [];
    foreach ($keywordsRaw as $item) {
        $item = trim((string) $item);
        if ($item === '') {
            continue;
        }
        $keywords[] = mb_substr($item, 0, 32);
        if (count($keywords) >= 10) {
            break;
        }
    }

    return [
        'locale' => mb_substr(trim((string) ($body['locale'] ?? 'ko-KR')), 0, 20),
        'tone' => mb_substr(trim((string) ($body['tone'] ?? 'premium')), 0, 40),
        'target_audience' => mb_substr(trim((string) ($body['target_audience'] ?? '일반 리스너')), 0, 60),
        'call_to_action' => mb_substr(trim((string) ($body['call_to_action'] ?? '')), 0, 120),
        'keywords' => $keywords,
    ];
}

function metadataHydrateRow(array $row): array
{
    $tags = json_decode((string) ($row['tags_json'] ?? '[]'), true);
    $hashtags = json_decode((string) ($row['hashtags_json'] ?? '[]'), true);
    $extra = json_decode((string) ($row['extra_json'] ?? '{}'), true);
    $row['tags'] = is_array($tags) ? $tags : [];
    $row['hashtags'] = is_array($hashtags) ? $hashtags : [];
    $row['extra'] = is_array($extra) ? $extra : [];
    $row['quality_score'] = intval($row['quality_score'] ?? ($row['extra']['quality_score'] ?? 0));
    unset($row['tags_json'], $row['hashtags_json'], $row['extra_json']);
    return $row;
}

function metadataNormalizePlatform(string $platform): string
{
    $platform = strtolower(trim($platform));
    $allowed = ['youtube', 'tiktok', 'instagram', 'spotify', 'applemusic', 'soundcloud'];
    if (!in_array($platform, $allowed, true)) {
        return 'youtube';
    }
    return $platform;
}

function metadataFindSong(PDO $db, int $userId, int $songId): array
{
    $stmt = $db->prepare("
        SELECT id, user_id, title, style, lyrics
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

$action = trim((string) ($_GET['action'] ?? $_POST['action'] ?? 'list'));
$body = metadataBody();
if (isset($body['action']) && is_string($body['action']) && trim($body['action']) !== '') {
    $action = trim((string) $body['action']);
}

try {
    $userId = metadataRequireLogin();
    $db = Database::getInstance()->getConnection();
    PremiumFeatureService::bootstrap($db);
    $hasExtraJson = metadataColumnExists($db, 'monetization_metadata', 'extra_json');
    $hasQualityScore = metadataColumnExists($db, 'monetization_metadata', 'quality_score');
    $selectExtraFields = ($hasExtraJson ? ', m.extra_json' : '') . ($hasQualityScore ? ', m.quality_score' : '');

    switch ($action) {
        case 'status': {
            $benefits = PremiumFeatureService::getUserBenefitsSafe($db, $userId);
            metadataJson([
                'success' => true,
                'is_paid' => PremiumFeatureService::isPaidUser($db, $userId),
                'benefits' => [
                    'plan_key' => (string) ($benefits['plan_key'] ?? 'free'),
                    'plan_name' => (string) ($benefits['plan_name'] ?? 'Free'),
                ],
            ]);
            break;
        }

        case 'list': {
            metadataRequirePaid($db, $userId);

            $stmt = $db->prepare("
                SELECT m.id, m.song_id, m.platform, m.title, m.description, m.tags_json, m.hashtags_json, m.created_at, m.updated_at, s.title AS song_title{$selectExtraFields}
                FROM monetization_metadata m
                LEFT JOIN user_songs s ON s.id = m.song_id
                WHERE m.user_id = ?
                ORDER BY m.updated_at DESC, m.id DESC
            ");
            $stmt->execute([$userId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as &$row) {
                $row = metadataHydrateRow($row);
            }
            unset($row);

            metadataJson([
                'success' => true,
                'items' => $rows,
            ]);
            break;
        }

        case 'generate': {
            metadataRequirePaid($db, $userId);

            $songId = (int) ($body['song_id'] ?? $_POST['song_id'] ?? $_GET['song_id'] ?? 0);
            if ($songId <= 0) {
                throw new Exception('song_id is required.');
            }
            $platform = metadataNormalizePlatform((string) ($body['platform'] ?? $_POST['platform'] ?? $_GET['platform'] ?? 'youtube'));
            $song = metadataFindSong($db, $userId, $songId);
            $options = metadataBuildOptions($body);

            $generated = PremiumFeatureService::generateMetadata($song, $platform, $options);
            $title = trim((string) ($generated['title'] ?? ''));
            $description = trim((string) ($generated['description'] ?? ''));
            $tagsJson = json_encode($generated['tags'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $hashtagsJson = json_encode($generated['hashtags'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $extraJson = json_encode($generated['extra'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $qualityScore = intval($generated['quality_score'] ?? (($generated['extra']['quality_score'] ?? 0)));
            if (!is_string($tagsJson) || !is_string($hashtagsJson)) {
                throw new Exception('Metadata encoding failed.');
            }
            if (!is_string($extraJson)) {
                $extraJson = '{}';
            }

            $columns = "user_id, song_id, platform, title, description, tags_json, hashtags_json";
            $values = "?, ?, ?, ?, ?, ?, ?";
            $updates = "user_id = VALUES(user_id), title = VALUES(title), description = VALUES(description), tags_json = VALUES(tags_json), hashtags_json = VALUES(hashtags_json)";
            $params = [$userId, $songId, $platform, $title, $description, $tagsJson, $hashtagsJson];
            if ($hasExtraJson) {
                $columns .= ", extra_json";
                $values .= ", ?";
                $updates .= ", extra_json = VALUES(extra_json)";
                $params[] = $extraJson;
            }
            if ($hasQualityScore) {
                $columns .= ", quality_score";
                $values .= ", ?";
                $updates .= ", quality_score = VALUES(quality_score)";
                $params[] = $qualityScore;
            }

            $upsert = $db->prepare("
                INSERT INTO monetization_metadata
                    ({$columns}, created_at, updated_at)
                VALUES
                    ({$values}, NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                    {$updates},
                    updated_at = NOW()
            ");
            $upsert->execute($params);

            $select = $db->prepare("
                SELECT id, song_id, platform, title, description, tags_json, hashtags_json, created_at, updated_at" . ($hasExtraJson ? ", extra_json" : "") . ($hasQualityScore ? ", quality_score" : "") . "
                FROM monetization_metadata
                WHERE song_id = ? AND platform = ? AND user_id = ?
                LIMIT 1
            ");
            $select->execute([$songId, $platform, $userId]);
            $saved = $select->fetch(PDO::FETCH_ASSOC);
            if (!$saved) {
                throw new Exception('Failed to save metadata.');
            }
            $saved = metadataHydrateRow($saved);
            $saved['tags'] = is_array($generated['tags'] ?? null) ? $generated['tags'] : $saved['tags'];
            $saved['hashtags'] = is_array($generated['hashtags'] ?? null) ? $generated['hashtags'] : $saved['hashtags'];
            $saved['extra'] = is_array($generated['extra'] ?? null) ? $generated['extra'] : $saved['extra'];
            $saved['quality_score'] = $qualityScore;

            PremiumFeatureService::dispatchUserWebhooks($db, $userId, 'metadata.generated', [
                'metadata_id' => (int) ($saved['id'] ?? 0),
                'song_id' => $songId,
                'platform' => $platform,
                'title' => (string) ($saved['title'] ?? ''),
                'quality_score' => (int) ($saved['quality_score'] ?? 0),
            ]);

            metadataJson([
                'success' => true,
                'metadata' => $saved,
            ]);
            break;
        }

        case 'get': {
            metadataRequirePaid($db, $userId);

            $id = (int) ($body['id'] ?? $_GET['id'] ?? 0);
            $songId = (int) ($body['song_id'] ?? $_GET['song_id'] ?? 0);
            $platform = metadataNormalizePlatform((string) ($body['platform'] ?? $_GET['platform'] ?? 'youtube'));

            if ($id <= 0 && $songId <= 0) {
                throw new Exception('id or song_id is required.');
            }

            if ($id > 0) {
                $stmt = $db->prepare("
                    SELECT id, song_id, platform, title, description, tags_json, hashtags_json, created_at, updated_at" . ($hasExtraJson ? ", extra_json" : "") . ($hasQualityScore ? ", quality_score" : "") . "
                    FROM monetization_metadata
                    WHERE id = ? AND user_id = ?
                    LIMIT 1
                ");
                $stmt->execute([$id, $userId]);
            } else {
                $stmt = $db->prepare("
                    SELECT id, song_id, platform, title, description, tags_json, hashtags_json, created_at, updated_at" . ($hasExtraJson ? ", extra_json" : "") . ($hasQualityScore ? ", quality_score" : "") . "
                    FROM monetization_metadata
                    WHERE song_id = ? AND platform = ? AND user_id = ?
                    LIMIT 1
                ");
                $stmt->execute([$songId, $platform, $userId]);
            }

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new Exception('Metadata not found.');
            }
            $row = metadataHydrateRow($row);

            metadataJson([
                'success' => true,
                'metadata' => $row,
            ]);
            break;
        }

        case 'delete': {
            metadataRequirePaid($db, $userId);
            $id = (int) ($body['id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('Invalid metadata id.');
            }

            $stmt = $db->prepare("DELETE FROM monetization_metadata WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $userId]);
            if ($stmt->rowCount() <= 0) {
                throw new Exception('Metadata not found.');
            }

            metadataJson([
                'success' => true,
                'deleted_id' => $id,
            ]);
            break;
        }

        default:
            throw new Exception('Unsupported action.');
    }
} catch (Throwable $e) {
    metadataJson([
        'success' => false,
        'error' => $e->getMessage(),
    ], 400);
}
