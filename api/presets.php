<?php
/**
 * Premium API - Style Presets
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

function presetsJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function presetsBody(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function presetsNormalizeTags($raw): string
{
    if (is_array($raw)) {
        $parts = [];
        foreach ($raw as $tag) {
            $tag = trim((string) $tag);
            if ($tag !== '') {
                $parts[] = $tag;
            }
        }
        return implode(', ', array_values(array_unique($parts)));
    }

    $text = trim((string) $raw);
    if ($text === '') {
        return '';
    }
    $pieces = preg_split('/[,#\n\r]+/', $text) ?: [];
    $clean = [];
    foreach ($pieces as $piece) {
        $piece = trim((string) $piece);
        if ($piece !== '') {
            $clean[] = $piece;
        }
    }
    return implode(', ', array_values(array_unique($clean)));
}

function presetsExtractTagsFromPrompt(string $prompt): string
{
    $prompt = trim($prompt);
    if ($prompt === '') {
        return '';
    }
    $tokens = preg_split('/[\s,.;:!?\(\)\[\]\{\}\-\/\\\\]+/u', mb_strtolower($prompt, 'UTF-8')) ?: [];
    $stop = [
        'and', 'the', 'with', 'for', 'from', 'into', 'this', 'that', 'track', 'song',
        'music', 'make', 'create', 'generate', 'style', 'tone', 'mood', 'feel', 'like',
        '있는', '하고', '그리고', '에서', '으로', '처럼', '느낌', '음악', '노래', '분위기', '스타일'
    ];
    $out = [];
    foreach ($tokens as $token) {
        $token = trim((string) $token);
        if ($token === '' || mb_strlen($token) < 2 || mb_strlen($token) > 24) {
            continue;
        }
        if (in_array($token, $stop, true)) {
            continue;
        }
        if (!in_array($token, $out, true)) {
            $out[] = $token;
        }
        if (count($out) >= 8) {
            break;
        }
    }
    return implode(', ', $out);
}

function presetsLimitByPlan(array $benefits): int
{
    $plan = strtolower(trim((string) ($benefits['plan_key'] ?? '')));
    if ($plan === 'team' || $plan === 'enterprise') {
        return 300;
    }
    if ($plan === 'pro' || $plan === 'premium') {
        return 120;
    }
    if ($plan === 'basic' || $plan === 'starter') {
        return 60;
    }
    return 80;
}

function presetsRequirePaid(PDO $db, int $userId): array
{
    $benefits = PremiumFeatureService::getUserBenefitsSafe($db, $userId);
    $isPaid = PremiumFeatureService::isPaidUser($db, $userId);
    if ($isPaid) {
        return $benefits;
    }

    presetsJson([
        'success' => false,
        'error' => 'Premium subscription required.',
        'requireUpgrade' => true,
        'plan_key' => (string) ($benefits['plan_key'] ?? 'free'),
    ], 403);
}

$userId = intval($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
if ($userId <= 0) {
    presetsJson([
        'success' => false,
        'error' => 'Login required',
        'requireLogin' => true,
    ], 401);
}

$action = trim((string) ($_GET['action'] ?? $_POST['action'] ?? 'list'));
$body = presetsBody();
if (isset($body['action']) && is_string($body['action']) && trim($body['action']) !== '') {
    $action = trim((string) $body['action']);
}

try {
    $db = Database::getInstance()->getConnection();
    PremiumFeatureService::bootstrap($db);

    switch ($action) {
        case 'status': {
            $benefits = PremiumFeatureService::getUserBenefitsSafe($db, $userId);
            presetsJson([
                'success' => true,
                'is_paid' => PremiumFeatureService::isPaidUser($db, $userId),
                'benefits' => [
                    'plan_key' => (string) ($benefits['plan_key'] ?? 'free'),
                    'plan_name' => (string) ($benefits['plan_name'] ?? 'Free'),
                    'priority_tier' => (int) ($benefits['priority_tier'] ?? 0),
                ],
            ]);
            break;
        }

        case 'list': {
            $benefits = presetsRequirePaid($db, $userId);
            $q = trim((string) ($_GET['q'] ?? $body['q'] ?? ''));
            $categoryMode = trim((string) ($_GET['category_mode'] ?? $body['category_mode'] ?? ''));
            $limit = (int) ($_GET['limit'] ?? $body['limit'] ?? 200);
            $limit = max(1, min(500, $limit));

            $where = ["user_id = ?"];
            $params = [$userId];
            if ($q !== '') {
                $where[] = "(name LIKE ? OR prompt_seed LIKE ? OR style_tags LIKE ?)";
                $like = '%' . $q . '%';
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }
            if ($categoryMode !== '') {
                $where[] = "category_mode = ?";
                $params[] = mb_substr($categoryMode, 0, 40);
            }
            $stmt = $db->prepare("
                SELECT id, name, prompt_seed, style_tags, category_mode, usage_count, is_default, created_at, updated_at
                FROM user_style_presets
                WHERE " . implode(' AND ', $where) . "
                ORDER BY is_default DESC, updated_at DESC, id DESC
                LIMIT {$limit}
            ");
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $summary = [
                'total' => count($rows),
                'default_count' => 0,
                'top_used' => null,
            ];
            foreach ($rows as $row) {
                if ((int) ($row['is_default'] ?? 0) === 1) {
                    $summary['default_count']++;
                }
                if ($summary['top_used'] === null || (int) ($row['usage_count'] ?? 0) > (int) ($summary['top_used']['usage_count'] ?? -1)) {
                    $summary['top_used'] = [
                        'id' => (int) ($row['id'] ?? 0),
                        'name' => (string) ($row['name'] ?? ''),
                        'usage_count' => (int) ($row['usage_count'] ?? 0),
                    ];
                }
            }

            presetsJson([
                'success' => true,
                'presets' => $rows,
                'summary' => $summary,
                'benefits' => [
                    'plan_key' => (string) ($benefits['plan_key'] ?? 'free'),
                    'plan_name' => (string) ($benefits['plan_name'] ?? 'Free'),
                ],
            ]);
            break;
        }

        case 'create': {
            $benefits = presetsRequirePaid($db, $userId);

            $name = trim((string) ($body['name'] ?? ''));
            $promptSeed = trim((string) ($body['prompt_seed'] ?? ''));
            $styleTags = presetsNormalizeTags($body['style_tags'] ?? '');
            $categoryMode = trim((string) ($body['category_mode'] ?? 'music'));
            $isDefault = !empty($body['is_default']) ? 1 : 0;

            if ($name === '') {
                throw new Exception('Preset name is required.');
            }
            if ($promptSeed === '') {
                throw new Exception('Prompt seed is required.');
            }
            if (mb_strlen($name) > 120) {
                $name = mb_substr($name, 0, 120);
            }
            if (mb_strlen($categoryMode) > 40) {
                $categoryMode = mb_substr($categoryMode, 0, 40);
            }
            if ($styleTags === '') {
                $styleTags = presetsExtractTagsFromPrompt($promptSeed);
            }

            $countStmt = $db->prepare("SELECT COUNT(*) FROM user_style_presets WHERE user_id = ?");
            $countStmt->execute([$userId]);
            $currentCount = (int) $countStmt->fetchColumn();
            $maxAllowed = presetsLimitByPlan($benefits);
            if ($currentCount >= $maxAllowed) {
                throw new Exception("Preset limit reached ({$maxAllowed}). Remove an old preset or upgrade plan.");
            }

            if ($isDefault === 1) {
                $db->prepare("UPDATE user_style_presets SET is_default = 0 WHERE user_id = ?")->execute([$userId]);
            }

            $stmt = $db->prepare("
                INSERT INTO user_style_presets (user_id, name, prompt_seed, style_tags, category_mode, usage_count, is_default, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, 0, ?, NOW(), NOW())
            ");
            $stmt->execute([$userId, $name, $promptSeed, $styleTags, $categoryMode !== '' ? $categoryMode : 'music', $isDefault]);
            $presetId = (int) $db->lastInsertId();

            $select = $db->prepare("
                SELECT id, name, prompt_seed, style_tags, category_mode, usage_count, is_default, created_at, updated_at
                FROM user_style_presets
                WHERE id = ? AND user_id = ?
                LIMIT 1
            ");
            $select->execute([$presetId, $userId]);

            presetsJson([
                'success' => true,
                'preset' => $select->fetch(PDO::FETCH_ASSOC),
            ]);
            break;
        }

        case 'update': {
            presetsRequirePaid($db, $userId);

            $presetId = (int) ($body['id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);
            if ($presetId <= 0) {
                throw new Exception('Invalid preset id.');
            }

            $check = $db->prepare("SELECT id FROM user_style_presets WHERE id = ? AND user_id = ? LIMIT 1");
            $check->execute([$presetId, $userId]);
            if (!$check->fetchColumn()) {
                throw new Exception('Preset not found.');
            }

            $name = trim((string) ($body['name'] ?? ''));
            $promptSeed = trim((string) ($body['prompt_seed'] ?? ''));
            $styleTagsProvided = array_key_exists('style_tags', $body);
            $styleTags = $styleTagsProvided ? presetsNormalizeTags($body['style_tags']) : '';
            $categoryMode = trim((string) ($body['category_mode'] ?? ''));
            $isDefaultProvided = array_key_exists('is_default', $body);
            $isDefault = !empty($body['is_default']) ? 1 : 0;

            if ($isDefaultProvided && $isDefault === 1) {
                $db->prepare("UPDATE user_style_presets SET is_default = 0 WHERE user_id = ?")->execute([$userId]);
            }

            $updates = [];
            $params = [];
            if ($name !== '') {
                if (mb_strlen($name) > 120) {
                    $name = mb_substr($name, 0, 120);
                }
                $updates[] = "name = ?";
                $params[] = $name;
            }
            if ($promptSeed !== '') {
                $updates[] = "prompt_seed = ?";
                $params[] = $promptSeed;
            }
            if ($styleTagsProvided) {
                $updates[] = "style_tags = ?";
                $params[] = $styleTags;
            }
            if ($categoryMode !== '') {
                if (mb_strlen($categoryMode) > 40) {
                    $categoryMode = mb_substr($categoryMode, 0, 40);
                }
                $updates[] = "category_mode = ?";
                $params[] = $categoryMode;
            }
            if ($isDefaultProvided) {
                $updates[] = "is_default = ?";
                $params[] = $isDefault;
            }

            if (empty($updates)) {
                throw new Exception('No fields to update.');
            }

            $updates[] = "updated_at = NOW()";
            $params[] = $presetId;
            $params[] = $userId;

            $sql = "UPDATE user_style_presets SET " . implode(', ', $updates) . " WHERE id = ? AND user_id = ?";
            $db->prepare($sql)->execute($params);

            $select = $db->prepare("
                SELECT id, name, prompt_seed, style_tags, category_mode, usage_count, is_default, created_at, updated_at
                FROM user_style_presets
                WHERE id = ? AND user_id = ?
                LIMIT 1
            ");
            $select->execute([$presetId, $userId]);
            presetsJson([
                'success' => true,
                'preset' => $select->fetch(PDO::FETCH_ASSOC),
            ]);
            break;
        }

        case 'set_default': {
            presetsRequirePaid($db, $userId);
            $presetId = (int) ($body['id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);
            if ($presetId <= 0) {
                throw new Exception('Invalid preset id.');
            }

            $check = $db->prepare("SELECT id FROM user_style_presets WHERE id = ? AND user_id = ? LIMIT 1");
            $check->execute([$presetId, $userId]);
            if (!$check->fetchColumn()) {
                throw new Exception('Preset not found.');
            }

            $db->beginTransaction();
            try {
                $db->prepare("UPDATE user_style_presets SET is_default = 0 WHERE user_id = ?")->execute([$userId]);
                $db->prepare("UPDATE user_style_presets SET is_default = 1, updated_at = NOW() WHERE id = ? AND user_id = ?")->execute([$presetId, $userId]);
                $db->commit();
            } catch (Throwable $txe) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $txe;
            }

            presetsJson([
                'success' => true,
                'default_id' => $presetId,
            ]);
            break;
        }

        case 'delete': {
            presetsRequirePaid($db, $userId);
            $presetId = (int) ($body['id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);
            if ($presetId <= 0) {
                throw new Exception('Invalid preset id.');
            }

            $stmt = $db->prepare("DELETE FROM user_style_presets WHERE id = ? AND user_id = ?");
            $stmt->execute([$presetId, $userId]);
            if ($stmt->rowCount() <= 0) {
                throw new Exception('Preset not found.');
            }

            presetsJson([
                'success' => true,
                'deleted_id' => $presetId,
            ]);
            break;
        }

        case 'mark_used': {
            presetsRequirePaid($db, $userId);
            $presetId = (int) ($body['id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);
            if ($presetId <= 0) {
                throw new Exception('Invalid preset id.');
            }

            $stmt = $db->prepare("
                UPDATE user_style_presets
                SET usage_count = usage_count + 1, updated_at = NOW()
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$presetId, $userId]);

            presetsJson([
                'success' => true,
                'id' => $presetId,
            ]);
            break;
        }

        case 'learn_from_song': {
            presetsRequirePaid($db, $userId);
            $songId = (int) ($body['song_id'] ?? $_POST['song_id'] ?? $_GET['song_id'] ?? 0);
            if ($songId <= 0) {
                throw new Exception('song_id is required.');
            }

            $songStmt = $db->prepare("
                SELECT id, title, prompt, style
                FROM user_songs
                WHERE id = ? AND user_id = ?
                LIMIT 1
            ");
            $songStmt->execute([$songId, $userId]);
            $song = $songStmt->fetch(PDO::FETCH_ASSOC);
            if (!$song) {
                throw new Exception('Song not found.');
            }

            $name = trim((string) ($body['name'] ?? ''));
            if ($name === '') {
                $name = (string) ($song['title'] ?? 'Learned Preset') . ' Preset';
            }
            if (mb_strlen($name) > 120) {
                $name = mb_substr($name, 0, 120);
            }

            $promptSeed = trim((string) ($song['prompt'] ?? ''));
            if ($promptSeed === '') {
                $promptSeed = 'Follow the mood and arrangement style from this reference song.';
            }
            $styleTags = presetsNormalizeTags((string) ($song['style'] ?? ''));
            $categoryMode = trim((string) ($body['category_mode'] ?? 'music'));

            $insert = $db->prepare("
                INSERT INTO user_style_presets (user_id, name, prompt_seed, style_tags, category_mode, usage_count, is_default, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, 0, 0, NOW(), NOW())
            ");
            $insert->execute([$userId, $name, $promptSeed, $styleTags, $categoryMode !== '' ? $categoryMode : 'music']);
            $presetId = (int) $db->lastInsertId();

            $select = $db->prepare("
                SELECT id, name, prompt_seed, style_tags, category_mode, usage_count, is_default, created_at, updated_at
                FROM user_style_presets
                WHERE id = ? AND user_id = ?
                LIMIT 1
            ");
            $select->execute([$presetId, $userId]);

            presetsJson([
                'success' => true,
                'preset' => $select->fetch(PDO::FETCH_ASSOC),
                'source_song_id' => $songId,
            ]);
            break;
        }

        case 'suggest': {
            presetsRequirePaid($db, $userId);

            $keyword = trim((string) ($body['keyword'] ?? $_GET['keyword'] ?? ''));
            $categoryMode = trim((string) ($body['category_mode'] ?? $_GET['category_mode'] ?? 'music'));

            $recentStmt = $db->prepare("
                SELECT name, style_tags, prompt_seed
                FROM user_style_presets
                WHERE user_id = ?
                ORDER BY usage_count DESC, updated_at DESC
                LIMIT 3
            ");
            $recentStmt->execute([$userId]);
            $recent = $recentStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $recommendedPrompt = "Compose a polished track with clear hook and dynamic arrangement.";
            if ($keyword !== '') {
                $recommendedPrompt .= " Focus keyword: " . $keyword . ".";
            }
            if ($categoryMode !== '') {
                $recommendedPrompt .= " Category mode: " . $categoryMode . ".";
            }
            if (!empty($recent)) {
                $recommendedPrompt .= " Blend style from your top presets: ";
                $chunks = [];
                foreach ($recent as $item) {
                    $chunks[] = trim((string) ($item['name'] ?? 'Preset'));
                }
                $recommendedPrompt .= implode(', ', $chunks) . ".";
            }

            $songStmt = $db->prepare("
                SELECT title, style
                FROM user_songs
                WHERE user_id = ?
                ORDER BY created_at DESC
                LIMIT 3
            ");
            $songStmt->execute([$userId]);
            $songs = $songStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            if (!empty($songs)) {
                $styles = [];
                foreach ($songs as $song) {
                    $st = trim((string) ($song['style'] ?? ''));
                    if ($st !== '') {
                        $styles[] = $st;
                    }
                }
                if (!empty($styles)) {
                    $recommendedPrompt .= " Reference recent song styles: " . implode(', ', array_slice($styles, 0, 3)) . ".";
                }
            }

            presetsJson([
                'success' => true,
                'suggestion' => [
                    'name' => $keyword !== '' ? ucfirst($keyword) . ' Signature' : 'Suggested Signature',
                    'prompt_seed' => $recommendedPrompt,
                    'style_tags' => $keyword !== '' ? $keyword . ', omu, premium' : 'omu, signature, premium',
                    'category_mode' => $categoryMode !== '' ? $categoryMode : 'music',
                ],
            ]);
            break;
        }

        default:
            throw new Exception('Unsupported action.');
    }
} catch (Throwable $e) {
    presetsJson([
        'success' => false,
        'error' => $e->getMessage(),
    ], 400);
}
