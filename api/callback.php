<?php
/**
 * OMU - Suno API Callback Handler
 * Saves songs to DB and deducts credits on completion
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Settings.php';
require_once __DIR__ . '/../app/Core/EmailService.php';
require_once __DIR__ . '/../app/Core/InviteService.php';
require_once __DIR__ . '/../app/Core/PremiumFeatureService.php';

$logFile = __DIR__ . '/../storage/logs/suno_callback.log';
$logDir = dirname($logFile);
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

$rawInput = file_get_contents('php://input');
$timestamp = date('Y-m-d H:i:s');
file_put_contents($logFile, "[{$timestamp}] Callback:\n{$rawInput}\n\n", FILE_APPEND);

$data = json_decode($rawInput, true);
if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON']);
    exit;
}

function callbackLog(string $message): void
{
    global $logFile;
    $ts = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[{$ts}] {$message}\n\n", FILE_APPEND);
}

function callbackTaskMetaJsonFlags(): int
{
    $flags = JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    return $flags;
}

function loadCallbackTaskMeta(string $metaFile): array
{
    if (!is_file($metaFile)) {
        return [];
    }
    $raw = @file_get_contents($metaFile);
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        return $decoded;
    }

    $recovered = [];
    if (preg_match('/"user_id"\s*:\s*(\d+)/', $raw, $m)) {
        $recovered['user_id'] = (int) $m[1];
    }
    foreach (['task_id', 'user_email', 'admin_email', 'user_name', 'admin_name', 'title', 'prompt', 'style', 'category_name', 'created_at'] as $key) {
        if (preg_match('/"' . preg_quote($key, '/') . '"\s*:\s*"((?:\\\\.|[^"\\\\])*)"/u', $raw, $m)) {
            $recovered[$key] = stripcslashes((string) $m[1]);
        }
    }
    foreach (['saved_to_db', 'completion_notified', 'completion_email_sent'] as $boolKey) {
        if (preg_match('/"' . preg_quote($boolKey, '/') . '"\s*:\s*(true|false)/i', $raw, $m)) {
            $recovered[$boolKey] = strtolower((string) $m[1]) === 'true';
        }
    }

    if (!empty($recovered)) {
        callbackLog('Recovered malformed task meta: ' . basename($metaFile));
        return $recovered;
    }

    callbackLog('Malformed task meta (unrecoverable): ' . basename($metaFile));
    return [];
}

function persistCallbackTaskMeta(string $metaFile, array $meta): bool
{
    $json = json_encode($meta, callbackTaskMetaJsonFlags());
    if (!is_string($json)) {
        callbackLog('Failed to encode task meta JSON: ' . basename($metaFile));
        return false;
    }

    $fp = @fopen($metaFile, 'c+');
    if ($fp === false) {
        callbackLog('Failed to open task meta file for write: ' . basename($metaFile));
        return false;
    }

    $ok = false;
    if (@flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        rewind($fp);
        $written = fwrite($fp, $json);
        fflush($fp);
        @flock($fp, LOCK_UN);
        $ok = ($written !== false);
    }
    fclose($fp);

    if (!$ok) {
        callbackLog('Failed to persist task meta file: ' . basename($metaFile));
    }
    return $ok;
}

function normalizeSongPayload(array $song, array $meta = [], array $root = []): array
{
    $title = $song['title'] ?? $song['name'] ?? $song['metadata']['title'] ?? '';
    if (empty($title) || $title === 'Untitled' || $title === '...') {
        $title = $meta['title'] ?? '생성된 노래';
    }

    $lyrics = $song['lyrics'] ?? $song['metadata']['lyrics'] ?? $song['prompt'] ?? $song['metadata']['prompt'] ?? '';
    if (!is_string($lyrics)) {
        $lyrics = '';
    }

    return [
        'title' => $title,
        'prompt' => $meta['prompt'] ?? ($song['prompt'] ?? ''),
        'style' => $meta['style'] ?? ($song['tags'] ?? ''),
        'lyrics' => trim($lyrics),
        'source_audio_id' => trim((string) ($song['id'] ?? $song['audio_id'] ?? '')),
        'source_task_id' => trim((string) ($root['task_id'] ?? $root['taskId'] ?? $meta['task_id'] ?? '')),
        // Prefer stable source CDN URL over temporary URL
        'audio_url' => $song['source_audio_url'] ?? $song['audio_url'] ?? $song['audioUrl'] ?? $song['source_stream_audio_url'] ?? $song['stream_audio_url'] ?? $song['streamUrl'] ?? '',
        'image_url' => $song['source_image_url'] ?? $song['image_url'] ?? $song['imageUrl'] ?? $song['metadata']['image_url'] ?? $root['image_url'] ?? $root['imageUrl'] ?? '',
        'duration' => $song['duration'] ?? 0,
    ];
}

function songExistsInLibrary(PDO $db, int $userId, array $song): bool
{
    $sourceAudioId = trim((string) ($song['source_audio_id'] ?? ''));
    if ($sourceAudioId !== '') {
        $stmt = $db->prepare("SELECT id FROM user_songs WHERE user_id = ? AND source_audio_id = ? LIMIT 1");
        $stmt->execute([$userId, $sourceAudioId]);
        if ($stmt->fetchColumn()) {
            return true;
        }
    }

    $sourceTaskId = trim((string) ($song['source_task_id'] ?? ''));
    $audioUrl = trim((string) ($song['audio_url'] ?? ''));
    if ($sourceTaskId !== '' && $audioUrl !== '') {
        $stmt = $db->prepare("SELECT id FROM user_songs WHERE user_id = ? AND source_task_id = ? AND audio_url = ? LIMIT 1");
        $stmt->execute([$userId, $sourceTaskId, $audioUrl]);
        if ($stmt->fetchColumn()) {
            return true;
        }
    }

    return false;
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

function resolveMusicReadyRecipient(PDO $db, int $userId, array $meta = []): array
{
    $email = '';
    $name = '';

    if ($userId > 0) {
        try {
            $stmt = $db->prepare("SELECT email, name FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $email = trim((string) ($row['email'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));
        } catch (Exception $e) {
        }
    }

    if ($email === '') {
        $email = trim((string) ($meta['user_email'] ?? $meta['admin_email'] ?? ''));
    }
    if ($name === '') {
        $name = trim((string) ($meta['user_name'] ?? $meta['admin_name'] ?? ''));
    }
    if ($name === '') {
        $name = '회원';
    }

    return ['email' => $email, 'name' => $name];
}

$taskId = $data['data']['task_id'] ?? $data['data']['taskId'] ?? null;
$callbackType = strtolower(trim((string) ($data['data']['callbackType'] ?? '')));
$statusRaw = strtoupper(trim((string) ($data['data']['status'] ?? $data['status'] ?? '')));
$isFailedCallback = in_array($statusRaw, ['FAILED', 'ERROR', 'GENERATE_AUDIO_FAILED'], true) || ((int) ($data['code'] ?? 200) >= 400);
$songs = $data['data']['data'] ?? $data['data']['clips'] ?? [];
if (!is_array($songs)) {
    $songs = [];
}

if ($taskId) {
    $resultDir = __DIR__ . '/../storage/tasks/';
    if (!is_dir($resultDir)) {
        mkdir($resultDir, 0755, true);
    }
    file_put_contents($resultDir . $taskId . '.json', json_encode($data, callbackTaskMetaJsonFlags()), LOCK_EX);
}

// Only finalize DB save on complete to avoid losing the second song on callbackType=first.
if ($taskId && $callbackType === 'complete' && !empty($songs)) {
    $metaFile = __DIR__ . '/../storage/tasks/' . $taskId . '_meta.json';
    if (file_exists($metaFile)) {
        $meta = loadCallbackTaskMeta($metaFile);
        if (is_array($meta)) {
            try {
                $db = Database::getInstance()->getConnection();
                PremiumFeatureService::bootstrap($db);
                $alreadySaved = (bool) ($meta['saved_to_db'] ?? false);
                $metaPatched = false;

                try {
                    $db->query("SELECT lyrics FROM user_songs LIMIT 1");
                } catch (Exception $e) {
                    $db->exec("ALTER TABLE user_songs ADD COLUMN lyrics TEXT AFTER style");
                }

                try {
                    $db->query("SELECT source_audio_id FROM user_songs LIMIT 1");
                } catch (Exception $e) {
                    $db->exec("ALTER TABLE user_songs ADD COLUMN source_audio_id VARCHAR(120) NULL AFTER audio_url");
                }

                try {
                    $db->query("SELECT source_task_id FROM user_songs LIMIT 1");
                } catch (Exception $e) {
                    $db->exec("ALTER TABLE user_songs ADD COLUMN source_task_id VARCHAR(120) NULL AFTER source_audio_id");
                }
                ensureNotificationsTable($db);

                $userId = (int) ($meta['user_id'] ?? 0);
                if ($userId <= 0) {
                    try {
                        $lookupStmt = $db->prepare("SELECT user_id FROM priority_generation_requests WHERE task_id = ? ORDER BY id DESC LIMIT 1");
                        $lookupStmt->execute([(string) $taskId]);
                        $lookupUserId = (int) $lookupStmt->fetchColumn();
                        if ($lookupUserId > 0) {
                            $userId = $lookupUserId;
                            $meta['user_id'] = $lookupUserId;
                            $metaPatched = true;
                        }
                    } catch (Throwable $ignored) {
                    }
                }
                if ($userId <= 0) {
                    throw new Exception('Invalid task user_id');
                }

                $stmt = $db->prepare("INSERT INTO user_songs (user_id,title,prompt,style,lyrics,audio_url,source_audio_id,source_task_id,image_url,duration,is_public,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,0,NOW())");
                $insertedCount = 0;
                $insertedSongIds = [];
                foreach ($songs as $song) {
                    $normalized = normalizeSongPayload($song, $meta, $data['data'] ?? []);
                    if ($normalized['source_task_id'] === '') {
                        $normalized['source_task_id'] = (string) $taskId;
                    }
                    if (songExistsInLibrary($db, $userId, $normalized)) {
                        continue;
                    }
                    $stmt->execute([
                        $userId,
                        $normalized['title'],
                        $normalized['prompt'],
                        $normalized['style'],
                        $normalized['lyrics'],
                        $normalized['audio_url'],
                        $normalized['source_audio_id'],
                        $normalized['source_task_id'],
                        $normalized['image_url'],
                        $normalized['duration'],
                    ]);
                    $insertedCount++;
                    $insertedSongIds[] = (int) $db->lastInsertId();
                }

                if (!$alreadySaved && $insertedCount > 0) {
                    $creditCost = max(0, (int) Settings::get('CREDIT_COST_PER_SONG', 1));
                    $inviteRewardCredits = max(0, (int) Settings::get('INVITE_REWARD_CREDITS', 2));
                    $inviteRewardResult = null;
                    if ($inviteRewardCredits > 0 && class_exists('InviteService')) {
                        try {
                            $inviteRewardResult = InviteService::rewardInviterForFirstSong($db, (int) $userId, $inviteRewardCredits, [
                                'session_id' => $meta['session_id'] ?? '',
                                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                                'meta_json' => [
                                    'task_id' => (string) $taskId,
                                    'song_count' => (int) count($songs)
                                ]
                            ]);
                        } catch (Throwable $inviteError) {
                            file_put_contents($logFile, "[{$timestamp}] Invite reward error: " . $inviteError->getMessage() . "\n\n", FILE_APPEND);
                        }
                    }

                    $db->prepare("UPDATE users SET credits=GREATEST(0,credits-?),total_songs_created=total_songs_created+1 WHERE id=?")
                        ->execute([$creditCost, $userId]);

                    if (is_array($inviteRewardResult) && !empty($inviteRewardResult['inviter_user_id'])) {
                        try {
                            $db->prepare("INSERT INTO notifications (user_id, type, title, message, link) VALUES (?, 'success', ?, ?, '/studio/settings.php')")
                                ->execute([
                                    (int) $inviteRewardResult['inviter_user_id'],
                                    '초대 보상 지급',
                                    '초대한 친구가 첫 곡을 완성해 +' . (int) ($inviteRewardResult['reward_credits'] ?? 0) . ' 크레딧이 적립되었습니다.'
                                ]);
                        } catch (Exception $e) {
                            // Notification table may not be available in all environments.
                        }
                    }
                }

                $metaChanged = $metaPatched;
                if (!$alreadySaved) {
                    $meta['saved_to_db'] = true;
                    $metaChanged = true;
                }

                $noticeSong = normalizeSongPayload($songs[0] ?? [], $meta, $data['data'] ?? []);
                $noticeSongTitle = $noticeSong['title'] ?? ($meta['title'] ?? '생성된 노래');
                $noticeThumb = $noticeSong['image_url'] ?? null;

                if (empty($meta['completion_notified'])) {
                    try {
                        $db->prepare("INSERT INTO notifications (user_id, type, title, message, thumbnail_url, link) VALUES (?, 'success', ?, ?, ?, '/studio/library.php')")
                            ->execute([$userId, $noticeSongTitle, '노래 생성이 완료되었습니다. 지금 바로 들어보세요.', $noticeThumb]);
                        $meta['completion_notified'] = true;
                        $metaChanged = true;
                    } catch (Exception $e) {
                        file_put_contents($logFile, "[{$timestamp}] Notification Error: " . $e->getMessage() . "\n\n", FILE_APPEND);
                    }
                }

                if (empty($meta['completion_email_sent'])) {
                    try {
                        $recipient = resolveMusicReadyRecipient($db, $userId, $meta);
                        $userEmail = trim((string) ($recipient['email'] ?? ''));
                        if ($userEmail !== '' && filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
                            $host = $_SERVER['HTTP_HOST'] ?? 'omu.co.kr';
                            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                            $sent = EmailService::sendTemplate('music_ready', $userEmail, [
                                'user_name' => (string) ($recipient['name'] ?? '회원'),
                                'song_title' => (string) $noticeSongTitle,
                                'library_url' => $scheme . '://' . $host . '/studio/library.php',
                                'song_count' => (string) count($songs),
                            ], [
                                'source' => 'music_callback',
                                'user_id' => (int) $userId,
                                'task_id' => (string) $taskId,
                            ]);
                            if ($sent) {
                                $meta['completion_email_sent'] = true;
                                $metaChanged = true;
                            } else {
                                file_put_contents($logFile, "[{$timestamp}] Email Error: " . EmailService::getLastError() . "\n\n", FILE_APPEND);
                            }
                        } else {
                            file_put_contents($logFile, "[{$timestamp}] Email Skipped: empty/invalid recipient for task {$taskId}, user {$userId}\n\n", FILE_APPEND);
                        }
                    } catch (Throwable $mailError) {
                        file_put_contents($logFile, "[{$timestamp}] Email Error: " . $mailError->getMessage() . "\n\n", FILE_APPEND);
                    }
                }

                if ($metaChanged) {
                    persistCallbackTaskMeta($metaFile, $meta);
                }

                try {
                    $db->prepare("
                        UPDATE priority_generation_requests
                        SET status = 'complete', updated_at = NOW()
                        WHERE user_id = ? AND task_id = ?
                    ")->execute([$userId, (string) $taskId]);
                } catch (Throwable $e) {
                }

                try {
                    PremiumFeatureService::dispatchUserWebhooks($db, $userId, 'song.completed', [
                        'task_id' => (string) $taskId,
                        'callback_type' => $callbackType,
                        'total_song_count' => count($songs),
                        'inserted_count' => $insertedCount,
                        'inserted_song_ids' => $insertedSongIds,
                        'title' => (string) $noticeSongTitle,
                    ]);
                } catch (Throwable $e) {
                    file_put_contents($logFile, "[{$timestamp}] Webhook Error: " . $e->getMessage() . "\n\n", FILE_APPEND);
                }

                if ($insertedCount > 0) {
                    file_put_contents($logFile, "[{$timestamp}] DB synced for user {$userId}, task {$taskId}, inserted {$insertedCount}\n\n", FILE_APPEND);
                } else {
                    file_put_contents($logFile, "[{$timestamp}] Callback sync skipped insert (already exists) for user {$userId}, task {$taskId}\n\n", FILE_APPEND);
                }
            } catch (Exception $e) {
                file_put_contents($logFile, "[{$timestamp}] DB Error: " . $e->getMessage() . "\n\n", FILE_APPEND);
            }
        }
    }
}

if ($taskId && $isFailedCallback) {
    $metaFile = __DIR__ . '/../storage/tasks/' . $taskId . '_meta.json';
    if (file_exists($metaFile)) {
        $meta = loadCallbackTaskMeta($metaFile);
        $metaUserId = (int) ($meta['user_id'] ?? 0);
        if ($metaUserId > 0) {
            try {
                $db = Database::getInstance()->getConnection();
                PremiumFeatureService::bootstrap($db);
                $db->prepare("
                    UPDATE priority_generation_requests
                    SET status = 'failed', updated_at = NOW()
                    WHERE user_id = ? AND task_id = ?
                ")->execute([$metaUserId, (string) $taskId]);
                PremiumFeatureService::dispatchUserWebhooks($db, $metaUserId, 'song.failed', [
                    'task_id' => (string) $taskId,
                    'status' => $statusRaw !== '' ? $statusRaw : 'FAILED',
                    'message' => (string) ($data['msg'] ?? $data['data']['msg'] ?? 'Song generation failed'),
                ]);
            } catch (Throwable $e) {
                file_put_contents($logFile, "[{$timestamp}] Failure Webhook Error: " . $e->getMessage() . "\n\n", FILE_APPEND);
            }
        }
    }
}

echo json_encode(['success' => true, 'message' => 'Callback received', 'timestamp' => $timestamp]);
