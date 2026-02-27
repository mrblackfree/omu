<?php
/**
 * Premium API - Content Packages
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

function packagesJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function packagesBody(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function packagesRequireLogin(): int
{
    $userId = intval($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
    if ($userId <= 0) {
        packagesJson([
            'success' => false,
            'error' => 'Login required',
            'requireLogin' => true,
        ], 401);
    }
    return $userId;
}

function packagesRequirePaid(PDO $db, int $userId): array
{
    $benefits = PremiumFeatureService::getUserBenefitsSafe($db, $userId);
    if (PremiumFeatureService::isPaidUser($db, $userId)) {
        return $benefits;
    }

    packagesJson([
        'success' => false,
        'error' => 'Premium subscription required.',
        'requireUpgrade' => true,
        'plan_key' => (string) ($benefits['plan_key'] ?? 'free'),
    ], 403);
}

function packagesColumnExists(PDO $db, string $table, string $column): bool
{
    $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function packagesBuildOptions(array $body): array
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
        $keywords[] = mb_substr($item, 0, 28);
        if (count($keywords) >= 8) {
            break;
        }
    }

    return [
        'goal' => mb_substr(trim((string) ($body['goal'] ?? 'engagement')), 0, 40),
        'tone' => mb_substr(trim((string) ($body['tone'] ?? 'premium')), 0, 40),
        'audience' => mb_substr(trim((string) ($body['audience'] ?? 'general')), 0, 60),
        'locale' => mb_substr(trim((string) ($body['locale'] ?? 'ko-KR')), 0, 20),
        'brand_name' => mb_substr(trim((string) ($body['brand_name'] ?? 'OMU')), 0, 60),
        'keywords' => $keywords,
    ];
}

function packagesHydrateRow(array $row): array
{
    $decoded = json_decode((string) ($row['package_json'] ?? ''), true);
    $strategyDecoded = json_decode((string) ($row['strategy_json'] ?? ''), true);
    $row['package'] = is_array($decoded) ? $decoded : null;
    $row['strategy'] = is_array($strategyDecoded) ? $strategyDecoded : ((is_array($row['package']) && isset($row['package']['strategy']) && is_array($row['package']['strategy'])) ? $row['package']['strategy'] : null);
    $row['schema_version'] = (string) ($row['schema_version'] ?? (is_array($row['package']) ? ($row['package']['schema_version'] ?? 'v1') : 'v1'));
    unset($row['package_json'], $row['strategy_json']);
    return $row;
}

function packagesFindOwnedSong(PDO $db, int $userId, int $songId): array
{
    $stmt = $db->prepare("
        SELECT id, user_id, title, style, lyrics, audio_url, duration, created_at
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
$body = packagesBody();
if (isset($body['action']) && is_string($body['action']) && trim($body['action']) !== '') {
    $action = trim((string) $body['action']);
}

try {
    $userId = packagesRequireLogin();
    $db = Database::getInstance()->getConnection();
    PremiumFeatureService::bootstrap($db);
    $hasSchemaVersion = packagesColumnExists($db, 'generated_content_packages', 'schema_version');
    $hasStrategyJson = packagesColumnExists($db, 'generated_content_packages', 'strategy_json');
    $selectExtraFields = ($hasSchemaVersion ? ', p.schema_version' : '') . ($hasStrategyJson ? ', p.strategy_json' : '');
    $writeExtraFields = ($hasSchemaVersion ? ', schema_version' : '') . ($hasStrategyJson ? ', strategy_json' : '');
    $writeExtraPlaceholders = ($hasSchemaVersion ? ', ?' : '') . ($hasStrategyJson ? ', ?' : '');
    $updateExtraParts = [];
    if ($hasSchemaVersion) {
        $updateExtraParts[] = 'schema_version = VALUES(schema_version)';
    }
    if ($hasStrategyJson) {
        $updateExtraParts[] = 'strategy_json = VALUES(strategy_json)';
    }
    $updateExtraSql = !empty($updateExtraParts) ? (', ' . implode(', ', $updateExtraParts)) : '';

    switch ($action) {
        case 'status': {
            $benefits = PremiumFeatureService::getUserBenefitsSafe($db, $userId);
            packagesJson([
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
            packagesRequirePaid($db, $userId);

            $stmt = $db->prepare("
                SELECT p.id, p.song_id, p.package_name, p.package_json, p.status, p.created_at, p.updated_at, s.title AS song_title{$selectExtraFields}
                FROM generated_content_packages p
                LEFT JOIN user_songs s ON s.id = p.song_id
                WHERE p.user_id = ?
                ORDER BY p.updated_at DESC, p.id DESC
            ");
            $stmt->execute([$userId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as &$row) {
                $row = packagesHydrateRow($row);
            }
            unset($row);

            packagesJson([
                'success' => true,
                'packages' => $rows,
            ]);
            break;
        }

        case 'generate': {
            packagesRequirePaid($db, $userId);
            $songId = (int) ($body['song_id'] ?? $_POST['song_id'] ?? $_GET['song_id'] ?? 0);
            if ($songId <= 0) {
                throw new Exception('song_id is required.');
            }

            $song = packagesFindOwnedSong($db, $userId, $songId);
            $packageName = trim((string) ($body['package_name'] ?? ''));
            $options = packagesBuildOptions($body);
            if ($packageName === '') {
                $packageName = trim((string) ($song['title'] ?? 'Untitled')) . ' Package';
            }
            if (mb_strlen($packageName) > 120) {
                $packageName = mb_substr($packageName, 0, 120);
            }

            $package = PremiumFeatureService::buildContentPackage($song, $options);
            $packageJson = json_encode($package, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $strategyJson = json_encode($package['strategy'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (!is_string($packageJson) || $packageJson === '') {
                throw new Exception('Failed to build package payload.');
            }
            if (!is_string($strategyJson)) {
                $strategyJson = '{}';
            }

            $upsert = $db->prepare("
                INSERT INTO generated_content_packages (user_id, song_id, package_name, package_json, status{$writeExtraFields}, created_at, updated_at)
                VALUES (?, ?, ?, ?, 'ready'{$writeExtraPlaceholders}, NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                    package_name = VALUES(package_name),
                    package_json = VALUES(package_json),
                    status = 'ready'{$updateExtraSql},
                    updated_at = NOW()
            ");
            $upsertParams = [$userId, $songId, $packageName, $packageJson];
            if ($hasSchemaVersion) {
                $upsertParams[] = (string) ($package['schema_version'] ?? 'v2');
            }
            if ($hasStrategyJson) {
                $upsertParams[] = $strategyJson;
            }
            $upsert->execute($upsertParams);

            $select = $db->prepare("
                SELECT id, user_id, song_id, package_name, package_json, status, created_at, updated_at" . ($hasSchemaVersion ? ", schema_version" : "") . ($hasStrategyJson ? ", strategy_json" : "") . "
                FROM generated_content_packages
                WHERE user_id = ? AND song_id = ?
                LIMIT 1
            ");
            $select->execute([$userId, $songId]);
            $saved = packagesHydrateRow($select->fetch(PDO::FETCH_ASSOC) ?: []);
            $saved['package'] = $package;
            $saved['strategy'] = is_array($package['strategy'] ?? null) ? $package['strategy'] : [];

            PremiumFeatureService::dispatchUserWebhooks($db, $userId, 'content.package.generated', [
                'song_id' => $songId,
                'song_title' => (string) ($song['title'] ?? ''),
                'package_id' => (int) ($saved['id'] ?? 0),
                'package_name' => (string) ($saved['package_name'] ?? $packageName),
                'schema_version' => (string) ($saved['schema_version'] ?? 'v1'),
            ]);

            packagesJson([
                'success' => true,
                'package' => $saved,
            ]);
            break;
        }

        case 'get': {
            packagesRequirePaid($db, $userId);

            $id = (int) ($body['id'] ?? $_GET['id'] ?? 0);
            $songId = (int) ($body['song_id'] ?? $_GET['song_id'] ?? 0);
            if ($id <= 0 && $songId <= 0) {
                throw new Exception('id or song_id is required.');
            }

            if ($id > 0) {
                $stmt = $db->prepare("
                    SELECT id, user_id, song_id, package_name, package_json, status, created_at, updated_at" . ($hasSchemaVersion ? ", schema_version" : "") . ($hasStrategyJson ? ", strategy_json" : "") . "
                    FROM generated_content_packages
                    WHERE id = ? AND user_id = ?
                    LIMIT 1
                ");
                $stmt->execute([$id, $userId]);
            } else {
                $stmt = $db->prepare("
                    SELECT id, user_id, song_id, package_name, package_json, status, created_at, updated_at" . ($hasSchemaVersion ? ", schema_version" : "") . ($hasStrategyJson ? ", strategy_json" : "") . "
                    FROM generated_content_packages
                    WHERE song_id = ? AND user_id = ?
                    LIMIT 1
                ");
                $stmt->execute([$songId, $userId]);
            }

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new Exception('Package not found.');
            }
            $row = packagesHydrateRow($row);

            packagesJson([
                'success' => true,
                'package' => $row,
            ]);
            break;
        }

        case 'delete': {
            packagesRequirePaid($db, $userId);
            $id = (int) ($body['id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('Invalid package id.');
            }

            $stmt = $db->prepare("DELETE FROM generated_content_packages WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $userId]);
            if ($stmt->rowCount() <= 0) {
                throw new Exception('Package not found.');
            }

            packagesJson([
                'success' => true,
                'deleted_id' => $id,
            ]);
            break;
        }

        default:
            throw new Exception('Unsupported action.');
    }
} catch (Throwable $e) {
    packagesJson([
        'success' => false,
        'error' => $e->getMessage(),
    ], 400);
}
