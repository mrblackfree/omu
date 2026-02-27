<?php
/**
 * OMU - Suno API Status Checker
 * Polls task status and saves result
 */
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Settings.php';
require_once __DIR__ . '/../app/Core/EmailService.php';
require_once __DIR__ . '/../app/Core/PremiumFeatureService.php';
define('SUNO_API_KEY', getenv('SUNO_API_KEY'));
define('SUNO_API_BASE', 'https://api.sunoapi.org/api/v1');

function logSuno($msg)
{
    $logFile = __DIR__ . '/../storage/logs/suno_api.log';
    if (!is_dir(dirname($logFile))) {
        mkdir(dirname($logFile), 0755, true);
    }
    file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n", FILE_APPEND);
}

function taskMetaJsonFlags(): int
{
    $flags = JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    return $flags;
}

function loadTaskMetaFile(string $metaFile): array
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
        logSuno('Recovered malformed task meta: ' . basename($metaFile));
        return $recovered;
    }

    logSuno('Malformed task meta (unrecoverable): ' . basename($metaFile));
    return [];
}

function persistTaskMetaFile(string $metaFile, array $meta): bool
{
    $json = json_encode($meta, taskMetaJsonFlags());
    if (!is_string($json)) {
        logSuno('Failed to encode task meta JSON: ' . basename($metaFile));
        return false;
    }

    $fp = @fopen($metaFile, 'c+');
    if ($fp === false) {
        logSuno('Failed to open task meta file for write: ' . basename($metaFile));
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
        logSuno('Failed to persist task meta file: ' . basename($metaFile));
    }
    return $ok;
}

function getTaskResult($taskId)
{
    $ch = curl_init();
    $url = SUNO_API_BASE . '/generate/record-info?taskId=' . urlencode($taskId);
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . SUNO_API_KEY],
    ]);
    $r = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    logSuno("Query Record (taskId): {$taskId}, HTTP: {$httpCode}, Response: " . mb_substr((string) $r, 0, 500));
    return json_decode($r, true);
}

function extractClips($payloadData)
{
    if (!is_array($payloadData)) {
        return [];
    }

    if (isset($payloadData[0]) && is_array($payloadData[0])) {
        return $payloadData;
    }

    $clips = $payloadData['data'] ?? $payloadData['clips'] ?? [];
    return is_array($clips) ? $clips : [];
}

function inferTaskStatus(array $taskData): string
{
    $status = strtoupper(trim((string) ($taskData['status'] ?? '')));
    if (in_array($status, ['SUCCESS', 'COMPLETE'], true)) {
        return 'complete';
    }
    if (in_array($status, ['FAILED', 'ERROR', 'GENERATE_AUDIO_FAILED'], true)) {
        return 'failed';
    }

    $callbackType = strtolower(trim((string) ($taskData['callbackType'] ?? '')));
    if ($callbackType === 'complete') {
        return 'complete';
    }
    if (in_array($callbackType, ['failed', 'error'], true)) {
        return 'failed';
    }

    return 'pending';
}

function normalizeSong(array $song, array $meta = [], array $root = [])
{
    $title = $song['title'] ?? $song['name'] ?? $song['metadata']['title'] ?? '';
    if (empty($title) || $title === 'Untitled' || $title === '...' || mb_strlen((string) $title) < 2) {
        $title = $meta['title'] ?? '생성된 노래';
    }

    $lyrics = $song['lyrics'] ?? $song['metadata']['lyrics'] ?? $song['prompt'] ?? $song['metadata']['prompt'] ?? '';
    if (!is_string($lyrics)) {
        $lyrics = '';
    }

    $audioUrl = $song['source_audio_url'] ?? $song['audio_url'] ?? $song['audioUrl'] ?? $song['source_stream_audio_url'] ?? $song['stream_audio_url'] ?? $song['streamUrl'] ?? '';
    $streamUrl = $song['source_stream_audio_url'] ?? $song['stream_audio_url'] ?? $song['streamUrl'] ?? $song['source_audio_url'] ?? $song['audio_url'] ?? $song['audioUrl'] ?? '';

    return [
        'title' => $title,
        'audio_url' => $audioUrl,
        'stream_url' => $streamUrl,
        'source_audio_id' => trim((string) ($song['id'] ?? $song['audio_id'] ?? '')),
        'source_task_id' => trim((string) ($root['task_id'] ?? $root['taskId'] ?? $meta['task_id'] ?? '')),
        'image_url' => $song['source_image_url'] ?? $song['image_url'] ?? $song['imageUrl'] ?? $song['metadata']['image_url'] ?? $root['image_url'] ?? $root['imageUrl'] ?? '',
        'lyrics' => trim($lyrics),
        'duration' => $song['duration'] ?? 0,
        'prompt' => $meta['prompt'] ?? ($song['prompt'] ?? ''),
        'style' => $meta['style'] ?? ($song['tags'] ?? 'Korean Ballad'),
    ];
}

function saveSongToLibrary($userId, $d)
{
    try {
        $db = Database::getInstance()->getConnection();

        try {
            $db->query('SELECT lyrics FROM user_songs LIMIT 1');
        } catch (Exception $e) {
            $db->exec('ALTER TABLE user_songs ADD COLUMN lyrics TEXT AFTER style');
        }

        try {
            $db->query('SELECT source_audio_id FROM user_songs LIMIT 1');
        } catch (Exception $e) {
            $db->exec('ALTER TABLE user_songs ADD COLUMN source_audio_id VARCHAR(120) NULL AFTER audio_url');
        }

        try {
            $db->query('SELECT source_task_id FROM user_songs LIMIT 1');
        } catch (Exception $e) {
            $db->exec('ALTER TABLE user_songs ADD COLUMN source_task_id VARCHAR(120) NULL AFTER source_audio_id');
        }

        $sourceAudioId = trim((string) ($d['source_audio_id'] ?? ''));
        $sourceTaskId = trim((string) ($d['source_task_id'] ?? ''));
        $audioUrl = trim((string) ($d['audio_url'] ?? ''));

        if ($sourceAudioId !== '') {
            $dupStmt = $db->prepare('SELECT id FROM user_songs WHERE user_id = ? AND source_audio_id = ? LIMIT 1');
            $dupStmt->execute([(int) $userId, $sourceAudioId]);
            $existingId = $dupStmt->fetchColumn();
            if ($existingId) {
                return 0;
            }
        }

        if ($sourceTaskId !== '' && $audioUrl !== '') {
            $dupStmt = $db->prepare('SELECT id FROM user_songs WHERE user_id = ? AND source_task_id = ? AND audio_url = ? LIMIT 1');
            $dupStmt->execute([(int) $userId, $sourceTaskId, $audioUrl]);
            $existingId = $dupStmt->fetchColumn();
            if ($existingId) {
                return 0;
            }
        }

        $stmt = $db->prepare('INSERT INTO user_songs (user_id,title,prompt,style,lyrics,audio_url,source_audio_id,source_task_id,image_url,duration,is_public,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,0,NOW())');
        $stmt->execute([
            $userId,
            $d['title'] ?? '생성된 노래',
            $d['prompt'] ?? '',
            $d['style'] ?? '',
            $d['lyrics'] ?? '',
            $audioUrl,
            $sourceAudioId,
            $sourceTaskId,
            $d['image_url'] ?? '',
            $d['duration'] ?? 0,
        ]);
        return $db->lastInsertId();
    } catch (Exception $e) {
        logSuno('DB Save Error: ' . $e->getMessage());
        return false;
    }
}

function deductCredit($userId)
{
    try {
        $db = Database::getInstance()->getConnection();
        $creditCost = max(0, (int) Settings::get('CREDIT_COST_PER_SONG', 1));
        $db->prepare('UPDATE users SET credits=GREATEST(0,credits-?),total_songs_created=total_songs_created+1 WHERE id=?')
            ->execute([$creditCost, $userId]);
        return true;
    } catch (Exception $e) {
        return false;
    }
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

function sendMusicReadySignals(PDO $db, int $userId, array $songs, string $taskId, array &$meta, string $source): bool
{
    if ($userId <= 0 || empty($songs)) {
        return false;
    }

    ensureNotificationsTable($db);
    $metaChanged = false;

    $firstSong = $songs[0] ?? [];
    $titleForNotice = (string) ($firstSong['title'] ?? $meta['title'] ?? '생성된 노래');
    $thumbForNotice = $firstSong['image_url'] ?? null;

    if (empty($meta['completion_notified'])) {
        $db->prepare("INSERT INTO notifications (user_id, type, title, message, thumbnail_url, link) VALUES (?, 'success', ?, ?, ?, '/studio/library.php')")
            ->execute([$userId, $titleForNotice, '노래 생성이 완료되었습니다. 지금 바로 들어보세요.', $thumbForNotice]);
        $meta['completion_notified'] = true;
        $metaChanged = true;
    }

    if (empty($meta['completion_email_sent'])) {
        $recipient = resolveMusicReadyRecipient($db, $userId, $meta);
        $userEmail = trim((string) ($recipient['email'] ?? ''));
        if ($userEmail !== '' && filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
            $host = $_SERVER['HTTP_HOST'] ?? 'omu.co.kr';
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $sent = EmailService::sendTemplate('music_ready', $userEmail, [
                'user_name' => (string) ($recipient['name'] ?? '회원'),
                'song_title' => $titleForNotice,
                'library_url' => $scheme . '://' . $host . '/studio/library.php',
                'song_count' => (string) count($songs),
            ], [
                'source' => $source,
                'user_id' => $userId,
                'task_id' => $taskId,
            ]);

            if ($sent) {
                $meta['completion_email_sent'] = true;
                $metaChanged = true;
            } else {
                logSuno('music_ready email failed: task=' . $taskId . ', user_id=' . $userId . ', error=' . EmailService::getLastError());
            }
        } else {
            logSuno('music_ready email skipped: task=' . $taskId . ', user_id=' . $userId . ', reason=' . ($userEmail === '' ? 'empty-recipient' : 'invalid-recipient'));
        }
    }

    return $metaChanged;
}

function syncPriorityRequestStatus(PDO $db, int $userId, string $taskId, string $status): void
{
    static $bootstrapped = false;

    if ($userId <= 0) {
        return;
    }

    $taskId = trim($taskId);
    if ($taskId === '') {
        return;
    }

    $normalizedStatus = strtolower(trim($status));
    if (!in_array($normalizedStatus, ['queued', 'pending', 'complete', 'failed'], true)) {
        $normalizedStatus = 'pending';
    }

    try {
        if (!$bootstrapped) {
            PremiumFeatureService::bootstrap($db);
            $bootstrapped = true;
        }

        $stmt = $db->prepare("
            UPDATE priority_generation_requests
            SET status = ?, updated_at = NOW()
            WHERE user_id = ? AND task_id = ?
        ");
        $stmt->execute([$normalizedStatus, $userId, $taskId]);
    } catch (Throwable $e) {
        logSuno('Priority sync error: ' . $e->getMessage());
    }
}

function buildCompleteResponse(array $songs, $saved = false)
{
    $first = $songs[0] ?? [
        'title' => '생성된 노래',
        'audio_url' => '',
        'stream_url' => '',
        'image_url' => '',
        'lyrics' => '',
        'duration' => 0,
    ];

    return [
        'success' => true,
        'status' => 'complete',
        'songs' => $songs,
        // Backward compatibility
        'title' => $first['title'],
        'audio_url' => $first['audio_url'],
        'stream_url' => $first['stream_url'],
        'image_url' => $first['image_url'],
        'lyrics' => $first['lyrics'],
        'duration' => $first['duration'],
        'saved' => $saved,
    ];
}

try {
    $taskId = $_GET['taskId'] ?? null;
    if (!$taskId) {
        throw new Exception('taskId required');
    }

    $metaFile = __DIR__ . '/../storage/tasks/' . $taskId . '_meta.json';
    $resultFile = __DIR__ . '/../storage/tasks/' . $taskId . '.json';

    if (file_exists($resultFile)) {
        $meta = loadTaskMetaFile($metaFile);
        if (!is_array($meta)) {
            $meta = [];
        }
        if (($meta['task_id'] ?? '') === '') {
            $meta['task_id'] = $taskId;
        }

        $rd = json_decode(file_get_contents($resultFile), true);
        $rdData = is_array($rd['data'] ?? null) ? $rd['data'] : [];
        $localStatus = inferTaskStatus($rdData);

        if ($localStatus === 'complete') {
            $rawSongs = extractClips($rdData);
            if (!empty($rawSongs)) {
                $songs = [];
                foreach ($rawSongs as $song) {
                    $songs[] = normalizeSong($song, $meta, $rdData);
                }

                $saved = (bool) ($meta['saved_to_db'] ?? false);
                $userId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
                $metaChanged = false;
                if ($userId > 0 && !$saved && !isset($_SESSION['saved_task_' . $taskId])) {
                    $insertedCount = 0;
                    foreach ($songs as $song) {
                        $savedId = (int) saveSongToLibrary($userId, [
                            'title' => $song['title'],
                            'prompt' => $song['prompt'],
                            'style' => $song['style'],
                            'lyrics' => $song['lyrics'],
                            'audio_url' => $song['audio_url'],
                            'source_audio_id' => $song['source_audio_id'] ?? '',
                            'source_task_id' => $song['source_task_id'] ?? $taskId,
                            'image_url' => $song['image_url'],
                            'duration' => $song['duration'],
                        ]);
                        if ($savedId > 0) {
                            $insertedCount++;
                        }
                    }
                    if ($insertedCount > 0) {
                        deductCredit($userId);
                    }

                    $meta['saved_to_db'] = true;
                    $saved = true;
                    $metaChanged = true;
                    $_SESSION['saved_task_' . $taskId] = true;
                }

                if ($userId > 0) {
                    try {
                        $db = Database::getInstance()->getConnection();
                        if (sendMusicReadySignals($db, $userId, $songs, (string) $taskId, $meta, 'music_status_cached')) {
                            $metaChanged = true;
                        }
                    } catch (Exception $e) {
                        logSuno('Signal error (cached): ' . $e->getMessage());
                    }
                }

                if ($metaChanged) {
                    persistTaskMetaFile($metaFile, $meta);
                }

                if ($userId > 0) {
                    try {
                        $db = Database::getInstance()->getConnection();
                        syncPriorityRequestStatus($db, $userId, (string) $taskId, 'complete');
                    } catch (Throwable $e) {
                        logSuno('Priority sync error (cached complete): ' . $e->getMessage());
                    }
                }

                echo json_encode(buildCompleteResponse($songs, $saved), JSON_UNESCAPED_UNICODE);
                exit;
            }
        } elseif ($localStatus === 'failed') {
            $failedUserId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
            if ($failedUserId <= 0) {
                $failedUserId = (int) ($meta['user_id'] ?? 0);
            }
            if ($failedUserId > 0) {
                try {
                    $db = Database::getInstance()->getConnection();
                    syncPriorityRequestStatus($db, $failedUserId, (string) $taskId, 'failed');
                } catch (Throwable $e) {
                    logSuno('Priority sync error (cached failed): ' . $e->getMessage());
                }
            }

            echo json_encode([
                'success' => false,
                'status' => 'failed',
                'error' => $rdData['errorMessage'] ?? $rd['msg'] ?? '생성 실패'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $data = getTaskResult($taskId);
    if (!$data || !isset($data['data'])) {
        logSuno('Invalid API Response for ' . $taskId . ': ' . json_encode($data));
        if (isset($data['status']) && (int) $data['status'] === 404) {
            echo json_encode(['success' => true, 'status' => 'pending', 'message' => 'Task not yet available...'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        throw new Exception('Invalid API response.');
    }

    $td = $data['data'];
    $status = inferTaskStatus($td);

    if ($status === 'complete') {
        $clips = extractClips($td);
        if (empty($clips)) {
            echo json_encode(['success' => true, 'status' => 'pending', 'message' => '음악 생성 중입니다...'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $meta = loadTaskMetaFile($metaFile);
        if (!is_array($meta)) {
            $meta = [];
        }
        if (($meta['task_id'] ?? '') === '') {
            $meta['task_id'] = $taskId;
        }
        $songs = [];
        foreach ($clips as $clip) {
            $songs[] = normalizeSong($clip, $meta ?: [], $td);
        }

        $userId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);

        $saved = (bool) ($meta['saved_to_db'] ?? false);
        $metaChanged = false;
        if ($userId && !isset($_SESSION['saved_task_' . $taskId])) {
            if (!$saved) {
                $insertedCount = 0;
                foreach ($songs as $song) {
                    $savedId = (int) saveSongToLibrary($userId, [
                        'title' => $song['title'],
                        'prompt' => $song['prompt'],
                        'style' => $song['style'],
                        'lyrics' => $song['lyrics'],
                        'audio_url' => $song['audio_url'],
                        'source_audio_id' => $song['source_audio_id'] ?? '',
                        'source_task_id' => $song['source_task_id'] ?? $taskId,
                        'image_url' => $song['image_url'],
                        'duration' => $song['duration'],
                    ]);
                    if ($savedId > 0) {
                        $insertedCount++;
                    }
                }

                if ($insertedCount > 0) {
                    deductCredit($userId);
                }

                $meta['saved_to_db'] = true;
                $saved = true;
                $metaChanged = true;
            }
            $_SESSION['saved_task_' . $taskId] = true;
        }

        if ($userId > 0) {
            try {
                $db = Database::getInstance()->getConnection();
                if (sendMusicReadySignals($db, $userId, $songs, (string) $taskId, $meta, 'music_status_poll')) {
                    $metaChanged = true;
                }
            } catch (Exception $e) {
                logSuno('Signal error (poll): ' . $e->getMessage());
            }
        }

        if ($metaChanged) {
            persistTaskMetaFile($metaFile, $meta);
        }

        if ($userId > 0) {
            try {
                $db = Database::getInstance()->getConnection();
                syncPriorityRequestStatus($db, $userId, (string) $taskId, 'complete');
            } catch (Throwable $e) {
                logSuno('Priority sync error (poll complete): ' . $e->getMessage());
            }
        }

        echo json_encode(buildCompleteResponse($songs, $saved), JSON_UNESCAPED_UNICODE);
    } elseif ($status === 'failed') {
        $failedUserId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
        if ($failedUserId <= 0) {
            $meta = loadTaskMetaFile($metaFile);
            $failedUserId = (int) ($meta['user_id'] ?? 0);
        }
        if ($failedUserId > 0) {
            try {
                $db = Database::getInstance()->getConnection();
                syncPriorityRequestStatus($db, $failedUserId, (string) $taskId, 'failed');
            } catch (Throwable $e) {
                logSuno('Priority sync error (poll failed): ' . $e->getMessage());
            }
        }

        echo json_encode(['success' => false, 'status' => 'failed', 'error' => $td['errorMessage'] ?? '생성 실패'], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['success' => true, 'status' => 'pending', 'message' => '음악 생성 중입니다...'], JSON_UNESCAPED_UNICODE);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
