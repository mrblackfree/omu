<?php
/**
 * Premium API - User Webhooks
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

function webhooksJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function webhooksBody(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function webhooksUserId(): int
{
    return intval($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
}

function webhooksRequirePaid(PDO $db, int $userId): array
{
    $benefits = PremiumFeatureService::getUserBenefitsSafe($db, $userId);
    if (PremiumFeatureService::isPaidUser($db, $userId)) {
        return $benefits;
    }

    webhooksJson([
        'success' => false,
        'error' => 'Premium subscription required.',
        'requireUpgrade' => true,
        'plan_key' => (string) ($benefits['plan_key'] ?? 'free'),
    ], 403);
}

function webhooksAllowedEvents(): array
{
    return [
        '*',
        'webhook.test',
        'song.completed',
        'song.failed',
        'video.completed',
        'video.failed',
        'metadata.generated',
        'content.package.generated',
    ];
}

function webhooksNormalizeEvent(string $event): string
{
    $event = trim($event);
    if ($event === '') {
        return '*';
    }
    if (in_array($event, webhooksAllowedEvents(), true)) {
        return $event;
    }
    throw new Exception('Unsupported event name.');
}

function webhooksSendSingle(PDO $db, array $hook, string $eventName, array $payload): array
{
    $hookId = intval($hook['id'] ?? 0);
    $userId = intval($hook['user_id'] ?? 0);
    $url = trim((string) ($hook['endpoint_url'] ?? ''));
    $secret = (string) ($hook['secret_key'] ?? '');

    if ($hookId <= 0 || $userId <= 0 || $url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
        throw new Exception('Invalid webhook row.');
    }

    $bodyData = [
        'event' => $eventName,
        'timestamp' => date('c'),
        'data' => $payload,
    ];
    $body = json_encode($bodyData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($body)) {
        $body = '{}';
    }
    $signature = hash_hmac('sha256', $body, $secret);

    $statusCode = null;
    $responseBody = '';
    $success = 0;

    try {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'X-OMU-Event: ' . $eventName,
                'X-OMU-Signature: sha256=' . $signature,
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
            curl_setopt($ch, CURLOPT_TIMEOUT, 12);
            $resp = curl_exec($ch);
            $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($resp === false) {
                $responseBody = (string) curl_error($ch);
            } else {
                $responseBody = (string) $resp;
            }
            curl_close($ch);
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\n"
                        . "X-OMU-Event: {$eventName}\r\n"
                        . "X-OMU-Signature: sha256={$signature}\r\n",
                    'content' => $body,
                    'timeout' => 12,
                    'ignore_errors' => true,
                ],
            ]);
            $resp = @file_get_contents($url, false, $context);
            $responseBody = is_string($resp) ? $resp : '';
            $statusCode = 0;
            if (isset($http_response_header) && is_array($http_response_header)) {
                foreach ($http_response_header as $line) {
                    if (preg_match('/\s(\d{3})\s/', $line, $m)) {
                        $statusCode = intval($m[1]);
                        break;
                    }
                }
            }
        }

        if ($statusCode >= 200 && $statusCode < 300) {
            $success = 1;
        }
    } catch (Throwable $e) {
        $responseBody = $e->getMessage();
    }

    $insert = $db->prepare("
        INSERT INTO webhook_deliveries
            (webhook_id, user_id, event_name, payload_json, status_code, response_body, is_success, created_at)
        VALUES
            (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $insert->execute([
        $hookId,
        $userId,
        $eventName,
        $body,
        $statusCode,
        mb_substr($responseBody, 0, 4000),
        $success,
    ]);

    return [
        'status_code' => $statusCode,
        'response_body' => $responseBody,
        'is_success' => $success === 1,
    ];
}

$action = trim((string) ($_GET['action'] ?? $_POST['action'] ?? 'list'));
$body = webhooksBody();
if (isset($body['action']) && is_string($body['action']) && trim($body['action']) !== '') {
    $action = trim((string) $body['action']);
}

try {
    $userId = webhooksUserId();
    if ($userId <= 0) {
        webhooksJson([
            'success' => false,
            'error' => 'Login required',
            'requireLogin' => true,
        ], 401);
    }

    $db = Database::getInstance()->getConnection();
    PremiumFeatureService::bootstrap($db);
    webhooksRequirePaid($db, $userId);

    switch ($action) {
        case 'status': {
            $benefits = PremiumFeatureService::getUserBenefitsSafe($db, $userId);
            webhooksJson([
                'success' => true,
                'is_paid' => PremiumFeatureService::isPaidUser($db, $userId),
                'benefits' => [
                    'plan_key' => (string) ($benefits['plan_key'] ?? 'free'),
                    'plan_name' => (string) ($benefits['plan_name'] ?? 'Free'),
                ],
                'allowed_events' => webhooksAllowedEvents(),
            ]);
            break;
        }

        case 'list': {
            $stmt = $db->prepare("
                SELECT id, event_name, endpoint_url, is_active, created_at, updated_at
                FROM user_webhooks
                WHERE user_id = ?
                ORDER BY updated_at DESC, id DESC
            ");
            $stmt->execute([$userId]);
            $hooks = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            webhooksJson([
                'success' => true,
                'webhooks' => $hooks,
                'allowed_events' => webhooksAllowedEvents(),
            ]);
            break;
        }

        case 'create': {
            $eventName = webhooksNormalizeEvent((string) ($body['event_name'] ?? '*'));
            $endpointUrl = trim((string) ($body['endpoint_url'] ?? ''));
            $isActive = array_key_exists('is_active', $body) ? (!empty($body['is_active']) ? 1 : 0) : 1;
            $secretKey = trim((string) ($body['secret_key'] ?? ''));
            if ($secretKey === '') {
                $secretKey = PremiumFeatureService::createShareToken(24);
            }

            if ($endpointUrl === '' || !filter_var($endpointUrl, FILTER_VALIDATE_URL)) {
                throw new Exception('Valid endpoint_url is required.');
            }
            if (mb_strlen($endpointUrl) > 700) {
                throw new Exception('endpoint_url is too long.');
            }
            if (mb_strlen($secretKey) > 120) {
                $secretKey = mb_substr($secretKey, 0, 120);
            }

            $insert = $db->prepare("
                INSERT INTO user_webhooks (user_id, event_name, endpoint_url, secret_key, is_active, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())
            ");
            $insert->execute([$userId, $eventName, $endpointUrl, $secretKey, $isActive]);
            $id = (int) $db->lastInsertId();

            $select = $db->prepare("
                SELECT id, event_name, endpoint_url, secret_key, is_active, created_at, updated_at
                FROM user_webhooks
                WHERE id = ? AND user_id = ?
                LIMIT 1
            ");
            $select->execute([$id, $userId]);

            webhooksJson([
                'success' => true,
                'webhook' => $select->fetch(PDO::FETCH_ASSOC),
            ]);
            break;
        }

        case 'update': {
            $id = (int) ($body['id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('Invalid webhook id.');
            }

            $select = $db->prepare("
                SELECT id, user_id, event_name, endpoint_url, secret_key, is_active
                FROM user_webhooks
                WHERE id = ? AND user_id = ?
                LIMIT 1
            ");
            $select->execute([$id, $userId]);
            $existing = $select->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                throw new Exception('Webhook not found.');
            }

            $updates = [];
            $params = [];

            if (array_key_exists('event_name', $body)) {
                $updates[] = "event_name = ?";
                $params[] = webhooksNormalizeEvent((string) $body['event_name']);
            }
            if (array_key_exists('endpoint_url', $body)) {
                $endpointUrl = trim((string) $body['endpoint_url']);
                if ($endpointUrl === '' || !filter_var($endpointUrl, FILTER_VALIDATE_URL)) {
                    throw new Exception('Valid endpoint_url is required.');
                }
                $updates[] = "endpoint_url = ?";
                $params[] = mb_strlen($endpointUrl) > 700 ? mb_substr($endpointUrl, 0, 700) : $endpointUrl;
            }
            if (array_key_exists('secret_key', $body)) {
                $secretKey = trim((string) $body['secret_key']);
                if ($secretKey === '') {
                    throw new Exception('secret_key cannot be empty.');
                }
                if (mb_strlen($secretKey) > 120) {
                    $secretKey = mb_substr($secretKey, 0, 120);
                }
                $updates[] = "secret_key = ?";
                $params[] = $secretKey;
            }
            if (array_key_exists('is_active', $body)) {
                $updates[] = "is_active = ?";
                $params[] = !empty($body['is_active']) ? 1 : 0;
            }

            if (empty($updates)) {
                throw new Exception('No fields to update.');
            }
            $updates[] = "updated_at = NOW()";
            $params[] = $id;
            $params[] = $userId;

            $sql = "UPDATE user_webhooks SET " . implode(', ', $updates) . " WHERE id = ? AND user_id = ?";
            $db->prepare($sql)->execute($params);

            $reload = $db->prepare("
                SELECT id, event_name, endpoint_url, secret_key, is_active, created_at, updated_at
                FROM user_webhooks
                WHERE id = ? AND user_id = ?
                LIMIT 1
            ");
            $reload->execute([$id, $userId]);

            webhooksJson([
                'success' => true,
                'webhook' => $reload->fetch(PDO::FETCH_ASSOC),
            ]);
            break;
        }

        case 'delete': {
            $id = (int) ($body['id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('Invalid webhook id.');
            }

            $stmt = $db->prepare("DELETE FROM user_webhooks WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $userId]);
            if ($stmt->rowCount() <= 0) {
                throw new Exception('Webhook not found.');
            }

            webhooksJson([
                'success' => true,
                'deleted_id' => $id,
            ]);
            break;
        }

        case 'deliveries': {
            $limit = (int) ($body['limit'] ?? $_GET['limit'] ?? 50);
            $limit = max(1, min(200, $limit));
            $webhookId = (int) ($body['webhook_id'] ?? $_GET['webhook_id'] ?? 0);

            if ($webhookId > 0) {
                $sql = "
                    SELECT d.id, d.webhook_id, d.event_name, d.status_code, d.response_body, d.is_success, d.created_at
                    FROM webhook_deliveries d
                    INNER JOIN user_webhooks w ON w.id = d.webhook_id
                    WHERE w.user_id = ? AND d.webhook_id = ?
                    ORDER BY d.id DESC
                    LIMIT {$limit}
                ";
                $stmt = $db->prepare($sql);
                $stmt->execute([$userId, $webhookId]);
            } else {
                $sql = "
                    SELECT d.id, d.webhook_id, d.event_name, d.status_code, d.response_body, d.is_success, d.created_at
                    FROM webhook_deliveries d
                    INNER JOIN user_webhooks w ON w.id = d.webhook_id
                    WHERE w.user_id = ?
                    ORDER BY d.id DESC
                    LIMIT {$limit}
                ";
                $stmt = $db->prepare($sql);
                $stmt->execute([$userId]);
            }

            webhooksJson([
                'success' => true,
                'deliveries' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            ]);
            break;
        }

        case 'test': {
            $id = (int) ($body['id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('Invalid webhook id.');
            }

            $stmt = $db->prepare("
                SELECT id, user_id, event_name, endpoint_url, secret_key, is_active
                FROM user_webhooks
                WHERE id = ? AND user_id = ?
                LIMIT 1
            ");
            $stmt->execute([$id, $userId]);
            $hook = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$hook) {
                throw new Exception('Webhook not found.');
            }
            if ((int) ($hook['is_active'] ?? 0) !== 1) {
                throw new Exception('Webhook is inactive.');
            }

            $eventName = webhooksNormalizeEvent((string) ($body['event_name'] ?? 'webhook.test'));
            if ($eventName === '*') {
                $eventName = 'webhook.test';
            }
            $payload = is_array($body['payload'] ?? null) ? $body['payload'] : [
                'message' => 'OMU webhook test delivery',
                'sent_at' => date('c'),
                'hook_id' => $id,
            ];

            $result = webhooksSendSingle($db, $hook, $eventName, $payload);
            webhooksJson([
                'success' => true,
                'result' => $result,
            ]);
            break;
        }

        default:
            throw new Exception('Unsupported action.');
    }
} catch (Throwable $e) {
    webhooksJson([
        'success' => false,
        'error' => $e->getMessage(),
    ], 400);
}
