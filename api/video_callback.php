<?php
/**
 * OMU - Suno Music Video Callback
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/EmailService.php';
require_once __DIR__ . '/../app/Core/PremiumFeatureService.php';

function logVideoCallback(string $message): void
{
    $logFile = __DIR__ . '/../storage/logs/suno_video_callback.log';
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

function normalizeStatus(string $raw): string
{
    $raw = strtoupper(trim($raw));
    if (in_array($raw, ['SUCCESS', 'COMPLETE'], true)) {
        return 'complete';
    }
    if (in_array($raw, ['FAILED', 'ERROR', 'GENERATE_VIDEO_FAILED', 'CREATE_TASK_FAILED', 'GENERATE_MP4_FAILED', 'CALLBACK_EXCEPTION'], true)) {
        return 'failed';
    }
    return 'pending';
}

try {
    $raw = file_get_contents('php://input');
    logVideoCallback('Payload: ' . $raw);

    $payload = json_decode((string) $raw, true);
    if (!is_array($payload)) {
        throw new Exception('Invalid JSON');
    }

    $data = $payload['data'] ?? [];
    $taskId = trim((string) ($data['task_id'] ?? $data['taskId'] ?? ''));
    if ($taskId === '') {
        throw new Exception('task_id missing');
    }

    $status = normalizeStatus((string) ($data['successFlag'] ?? $data['status'] ?? (($payload['code'] ?? 0) === 200 ? 'SUCCESS' : 'FAILED')));
    $videoUrl = trim((string) (
        $data['response']['videoUrl']
        ?? $data['response']['video_url']
        ?? $data['video_url']
        ?? $data['videoUrl']
        ?? ''
    ));
    $coverUrl = trim((string) ($data['image_url'] ?? $data['imageUrl'] ?? ''));
    $duration = $data['duration'] ?? null;
    $errorMessage = trim((string) ($data['errorMessage'] ?? $data['msg'] ?? $payload['msg'] ?? ''));

    $db = Database::getInstance()->getConnection();
    PremiumFeatureService::bootstrap($db);
    ensureSongVideoColumns($db);

    $stmt = $db->prepare('
        SELECT
            s.id,
            s.user_id,
            s.title,
            s.video_is_public,
            s.video_status,
            s.video_completed_at,
            u.email AS user_email,
            u.name AS user_name
        FROM user_songs s
        LEFT JOIN users u ON u.id = s.user_id
        WHERE s.video_task_id = ?
        LIMIT 1
    ');
    $stmt->execute([$taskId]);
    $song = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$song) {
        echo json_encode(['success' => true, 'message' => 'task ignored']);
        exit;
    }

    $alreadyCompleted = strtolower((string) ($song['video_status'] ?? '')) === 'complete'
        && trim((string) ($song['video_completed_at'] ?? '')) !== '';

    if ($status === 'complete' && $videoUrl !== '') {
        $videoImageForUpdate = $coverUrl !== '' ? $coverUrl : null;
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
            $videoUrl,
            $videoImageForUpdate,
            is_numeric($duration) ? floatval($duration) : null,
            intval($song['id'])
        ]);

        if (!$alreadyCompleted) {
            try {
                ensureNotificationsTable($db);
                $db->prepare('
                    INSERT INTO notifications (user_id, type, title, message, thumbnail_url, link)
                    VALUES (?, ?, ?, ?, ?, ?)
                ')->execute([
                    intval($song['user_id']),
                    'success',
                    (string) ($song['title'] ?? '뮤직비디오 생성 완료'),
                    '뮤직비디오 생성이 완료되었습니다. 라이브러리에서 바로 확인해 보세요.',
                    $coverUrl !== '' ? $coverUrl : null,
                    '/studio/library.php?songId=' . intval($song['id'] ?? 0)
                ]);
            } catch (Exception $e) {
                logVideoCallback('Notification error: ' . $e->getMessage());
            }

            try {
                $userEmail = trim((string) ($song['user_email'] ?? ''));
                if ($userEmail !== '' && filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
                    $host = $_SERVER['HTTP_HOST'] ?? 'omu.co.kr';
                    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                    EmailService::sendTemplate('video_ready', $userEmail, [
                        'user_name' => (string) ($song['user_name'] ?? '회원'),
                        'song_title' => (string) ($song['title'] ?? '뮤직비디오'),
                        'video_url' => (string) $videoUrl,
                        'library_url' => $scheme . '://' . $host . '/studio/library.php',
                    ], [
                        'source' => 'video_callback',
                        'task_id' => $taskId,
                        'user_id' => (int) ($song['user_id'] ?? 0),
                    ]);
                }
            } catch (Throwable $mailError) {
                logVideoCallback('Email error: ' . $mailError->getMessage());
            }

            try {
                PremiumFeatureService::dispatchUserWebhooks($db, (int) ($song['user_id'] ?? 0), 'video.completed', [
                    'task_id' => $taskId,
                    'song_id' => (int) ($song['id'] ?? 0),
                    'song_title' => (string) ($song['title'] ?? ''),
                    'video_url' => (string) $videoUrl,
                    'video_image_url' => $coverUrl !== '' ? $coverUrl : null,
                ]);
            } catch (Throwable $webhookError) {
                logVideoCallback('Webhook error: ' . $webhookError->getMessage());
            }
        }
    } elseif ($status === 'failed') {
        $db->prepare('
            UPDATE user_songs
            SET
                video_status = ?,
                video_error = ?,
                video_updated_at = NOW()
            WHERE id = ?
        ')->execute([
            'failed',
            $errorMessage !== '' ? $errorMessage : 'Music video generation failed',
            intval($song['id'])
        ]);

        try {
            PremiumFeatureService::dispatchUserWebhooks($db, (int) ($song['user_id'] ?? 0), 'video.failed', [
                'task_id' => $taskId,
                'song_id' => (int) ($song['id'] ?? 0),
                'song_title' => (string) ($song['title'] ?? ''),
                'error' => $errorMessage !== '' ? $errorMessage : 'Music video generation failed',
            ]);
        } catch (Throwable $webhookError) {
            logVideoCallback('Webhook error: ' . $webhookError->getMessage());
        }
    } else {
        $db->prepare('
            UPDATE user_songs
            SET
                video_status = ?,
                video_updated_at = NOW()
            WHERE id = ?
        ')->execute([
            'pending',
            intval($song['id'])
        ]);
    }

    // Save raw callback for troubleshooting
    $taskDir = __DIR__ . '/../storage/tasks';
    if (!is_dir($taskDir)) {
        mkdir($taskDir, 0755, true);
    }
    file_put_contents($taskDir . '/' . $taskId . '_video_callback.json', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    http_response_code(400);
    logVideoCallback('Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
