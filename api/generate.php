<?php
/**
 * OMU - Suno API Integration (V5)
 * Ref: https://docs.sunoapi.org/suno-api/generate-music
 * Uses customMode:false - Suno auto-generates lyrics from description
 */
ob_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
ob_end_clean();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Settings.php';
require_once __DIR__ . '/../app/Core/SubscriptionService.php';
require_once __DIR__ . '/../app/Core/PremiumFeatureService.php';
define('SUNO_API_KEY', getenv('SUNO_API_KEY') ?: 'YOUR_SUNO_API_KEY_HERE');
define('SUNO_API_BASE', 'https://api.sunoapi.org/api/v1');
define('SUNO_MUSIC_MODEL', 'V5');

function checkUserCredits($userId)
{
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT credits, total_songs_created FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user)
            return ['allowed' => false, 'reason' => 'User not found', 'credits' => 0];
        $creditCost = max(0, (int) Settings::get('CREDIT_COST_PER_SONG', 1));
        $credits = (int) ($user['credits'] ?? 0);
        $freeSongs = 1;
        if ($creditCost > 0 && $user['total_songs_created'] >= $freeSongs && $credits < $creditCost) {
            return ['allowed' => false, 'reason' => 'No credits remaining. Please upgrade.', 'credits' => 0];
        }
        return ['allowed' => true, 'credits' => max(0, $credits), 'songs_created' => $user['total_songs_created']];
    } catch (Exception $e) {
        return ['allowed' => false, 'reason' => 'DB error', 'credits' => 0];
    }
}

set_time_limit(300);

function generateMusic($prompt, $vocalGender = null, $isInstrumental = false)
{
    $endpoint = SUNO_API_BASE . '/generate';
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'omu.co.kr';
    $callbackUrl = $protocol . '://' . $host . '/api/callback.php';

    $payload = [
        'customMode' => false,
        'instrumental' => $isInstrumental ?? false,
        'model' => SUNO_MUSIC_MODEL,
        'prompt' => mb_substr($prompt, 0, 500),
        'callBackUrl' => $callbackUrl,
    ];
    if ($vocalGender && in_array($vocalGender, ['m', 'f'])) {
        $payload['vocalGender'] = $vocalGender;
    }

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

    if ($error)
        throw new Exception('API connection error: ' . $error);
    $data = json_decode($response, true);
    if ($httpCode !== 200 || (isset($data['code']) && $data['code'] !== 200)) {
        throw new Exception(($data['msg'] ?? $data['error'] ?? 'API request failed') . ' (HTTP ' . $httpCode . ')');
    }
    return $data;
}

function saveTaskMeta($taskId, $userId, $title, $prompt, $style, $categoryName, $userEmail = '', $userName = '')
{
    $dir = __DIR__ . '/../storage/tasks/';
    if (!is_dir($dir))
        mkdir($dir, 0755, true);

    $flags = JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    $json = json_encode([
        'user_id' => $userId,
        'user_email' => trim((string) $userEmail),
        'admin_email' => trim((string) $userEmail),
        'user_name' => trim((string) $userName),
        'admin_name' => trim((string) $userName),
        'title' => $title,
        'prompt' => $prompt,
        'style' => $style,
        'category_name' => $categoryName,
        'created_at' => date('Y-m-d H:i:s'),
        'saved_to_db' => false
    ], $flags);
    if (!is_string($json)) {
        return;
    }

    $metaFile = $dir . $taskId . '_meta.json';
    $fp = @fopen($metaFile, 'c+');
    if ($fp === false) {
        return;
    }
    if (@flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, $json);
        fflush($fp);
        @flock($fp, LOCK_UN);
    }
    fclose($fp);
}

function isTerminalTaskResult(array $result): bool
{
    $code = isset($result['code']) ? (int) $result['code'] : 0;
    if ($code >= 400) {
        return true;
    }

    $data = $result['data'] ?? null;
    if (!is_array($data)) {
        return false;
    }

    $status = strtoupper(trim((string) ($data['status'] ?? '')));
    if (in_array($status, ['SUCCESS', 'COMPLETE', 'FAILED', 'ERROR', 'GENERATE_AUDIO_FAILED'], true)) {
        return true;
    }

    $callbackType = strtolower(trim((string) ($data['callbackType'] ?? '')));
    return $callbackType === 'complete';
}

function countUserPendingMusicTasks(int $userId, int $windowSeconds = 1800): int
{
    if ($userId <= 0) {
        return 0;
    }

    $tasksDir = __DIR__ . '/../storage/tasks/';
    if (!is_dir($tasksDir)) {
        return 0;
    }

    $metaFiles = glob($tasksDir . '*_meta.json');
    if (!is_array($metaFiles) || empty($metaFiles)) {
        return 0;
    }

    $pendingCount = 0;
    $now = time();

    foreach ($metaFiles as $metaFile) {
        $metaName = basename($metaFile);
        if (substr($metaName, -15) === '_video_meta.json') {
            continue;
        }

        $modifiedAt = @filemtime($metaFile);
        if ($modifiedAt !== false && ($now - $modifiedAt) > $windowSeconds) {
            continue;
        }

        $metaRaw = @file_get_contents($metaFile);
        if (!is_string($metaRaw) || $metaRaw === '') {
            continue;
        }

        $meta = json_decode($metaRaw, true);
        if (!is_array($meta)) {
            continue;
        }

        if ((int) ($meta['user_id'] ?? 0) !== $userId) {
            continue;
        }

        if (!empty($meta['saved_to_db'])) {
            continue;
        }

        $createdAt = strtotime((string) ($meta['created_at'] ?? ''));
        if ($createdAt !== false && ($now - $createdAt) > $windowSeconds) {
            continue;
        }

        $taskId = preg_replace('/_meta\.json$/', '', $metaName);
        if (!is_string($taskId) || $taskId === '') {
            continue;
        }

        $resultFile = $tasksDir . $taskId . '.json';
        if (!is_file($resultFile)) {
            $pendingCount++;
            continue;
        }

        $resultRaw = @file_get_contents($resultFile);
        if (!is_string($resultRaw) || trim($resultRaw) === '') {
            $pendingCount++;
            continue;
        }

        $result = json_decode($resultRaw, true);
        if (!is_array($result)) {
            $pendingCount++;
            continue;
        }

        if (!isTerminalTaskResult($result)) {
            $pendingCount++;
        }
    }

    return $pendingCount;
}

// === Main Handler ===
$priorityRequestId = 0;
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST')
        throw new Exception('POST only');

    $userId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
    if ($userId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Login required', 'requireLogin' => true]);
        exit;
    }

    $cc = checkUserCredits($userId);
    if (!$cc['allowed']) {
        echo json_encode(['success' => false, 'error' => $cc['reason'], 'requireUpgrade' => true, 'credits' => 0]);
        exit;
    }

    $db = Database::getInstance()->getConnection();
    $userEmailForTask = '';
    $userNameForTask = '';
    try {
        $userProfileStmt = $db->prepare("SELECT email, name FROM users WHERE id = ? LIMIT 1");
        $userProfileStmt->execute([$userId]);
        $userProfile = $userProfileStmt->fetch(PDO::FETCH_ASSOC);
        $userEmailForTask = trim((string) ($userProfile['email'] ?? ''));
        $userNameForTask = trim((string) ($userProfile['name'] ?? ''));
    } catch (Exception $e) {
    }
    if ($userEmailForTask === '') {
        $userEmailForTask = trim((string) ($_SESSION['user_email'] ?? $_SESSION['admin_email'] ?? ''));
    }
    if ($userNameForTask === '') {
        $userNameForTask = trim((string) ($_SESSION['user_name'] ?? ''));
        if ($userNameForTask === '' && $userEmailForTask !== '' && strpos($userEmailForTask, '@') !== false) {
            $userNameForTask = explode('@', $userEmailForTask)[0];
        }
    }

    PremiumFeatureService::bootstrap($db);
    $benefits = SubscriptionService::getUserBenefits($db, (int) $userId, true);
    $planPendingLimit = max(1, (int) ($benefits['max_pending_tasks'] ?? 1));
    $maxPendingTasks = $planPendingLimit;
    $pendingWindowMinutes = max(5, (int) Settings::get('MUSIC_PENDING_TASK_WINDOW_MINUTES', 30));
    $currentPendingTasks = countUserPendingMusicTasks((int) $userId, $pendingWindowMinutes * 60);

    if ($currentPendingTasks >= $maxPendingTasks) {
        $creditsNow = max(0, (int) ($cc['credits'] ?? 0));
        $queueMessage = "현재 계정의 동시 생성 한도를 초과했습니다. ";
        $queueMessage .= "지금 진행 중인 작업 수: {$currentPendingTasks}/{$maxPendingTasks}. ";
        $queueMessage .= "작업 완료 후 이어서 생성할 수 있습니다. ";
        $queueMessage .= "현재 크레딧: {$creditsNow}. ";
        $queueMessage .= "작업이 오래 멈춘 경우 {$pendingWindowMinutes}분 후 자동으로 제한이 해제됩니다.";
        echo json_encode([
            'success' => false,
            'error' => $queueMessage,
            'code' => 'QUEUE_LIMIT_REACHED',
            'pending_tasks' => $currentPendingTasks,
            'max_pending_tasks' => $maxPendingTasks,
            'plan_pending_limit' => $planPendingLimit,
            'priority_tier' => (int) ($benefits['priority_tier'] ?? 0),
            'credits' => $creditsNow,
            'plan_key' => (string) ($benefits['plan_key'] ?? 'free'),
            'requireUpgrade' => false,
            'can_continue_after_current' => true,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $name = trim($input['name'] ?? '');
    $categoryId = intval($input['category_id'] ?? 0);
    $voice = strtolower(trim((string) ($input['voice'] ?? 'female')));
    $lang = $input['lang'] ?? 'ko';
    $categoryMode = strtolower(trim((string)($input['category_mode'] ?? '')));
    $isInstrumental = !empty($input['instrumental']) && $input['instrumental'] === true;
    $additionalPrompt = trim($input['additional_prompt'] ?? '');
    $promptTemplateInput = trim($input['prompt_template'] ?? '');
    $categoryNameInput = trim($input['category_name'] ?? '');

    if (empty($name))
        throw new Exception('Name is required');
    if (!$categoryId)
        throw new Exception('Category is required');

    $allowedVoices = ['female', 'male', 'duet', 'group'];
    if (!in_array($voice, $allowedVoices, true)) {
        $voice = 'female';
    }

    $stmt = $db->prepare("SELECT id, name, prompt_template, description FROM categories WHERE id = ?");
    $stmt->execute([$categoryId]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$category) {
        if ($promptTemplateInput !== '') {
            $categoryName = $categoryNameInput !== '' ? $categoryNameInput : 'Custom';
            $promptTemplate = $promptTemplateInput;
        } else {
            throw new Exception('Category not found');
        }
    } else {
        $categoryName = $category['name'];
        $promptTemplate = $category['prompt_template'] ?? '';
    }
    $categoryNameLower = mb_strtolower((string)$categoryName, 'UTF-8');

    // Fallback mode detection by category name when category_mode is missing
    if ($categoryMode === '') {
        if (strpos($categoryNameLower, '브랜드') !== false || strpos($categoryNameLower, 'brand') !== false) {
            $categoryMode = 'brand';
        } elseif (
            strpos($categoryNameLower, 'bgm') !== false
            || strpos($categoryNameLower, '배경') !== false
            || strpos($categoryNameLower, 'instrumental') !== false
        ) {
            $categoryMode = 'bgm';
        } elseif (
            strpos($categoryNameLower, '애니') !== false
            || strpos($categoryNameLower, 'animation') !== false
            || strpos($categoryNameLower, 'cartoon') !== false
            || strpos($categoryNameLower, '키즈') !== false
            || strpos($categoryNameLower, '어린이') !== false
        ) {
            $categoryMode = 'animation';
        } else {
            $categoryMode = 'default';
        }
    }

    if ($categoryMode === 'bgm') {
        $isInstrumental = true;
    }

    // Build prompt from category template
    $templatePrompt = str_replace(
        ['{{name}}', '{{date}}', '{{keyword}}'],
        [$name, date('Y-m-d'), ''],
        $promptTemplate
    );

    // Voice description
    $voiceMap = [
        'female' => 'Solo female vocalist',
        'male' => 'Solo male vocalist',
        'duet' => 'Duet with two distinct vocalists',
        'group' => '3+ member mixed vocal group'
    ];
    $voiceDesc = $voiceMap[$voice] ?? 'Female vocalist';
    $voiceInstructionMap = [
        'female' => 'Use a solo female lead vocal (one singer only) throughout',
        'male' => 'Use a solo male lead vocal (one singer only) throughout',
        'duet' => 'Use a true duet with two distinct vocalists. The pair can be male+male, female+female, or male+female; if same gender, ensure clearly different timbres (e.g., soprano vs alto, tenor vs baritone). Alternate lines and harmonize in the chorus',
        'group' => 'Use a vocal group with at least three distinct singers. Include both male and female voices with clearly different timbres, and layer harmonies for an ensemble hook',
    ];
    $voiceInstruction = $voiceInstructionMap[$voice] ?? $voiceInstructionMap['female'];

    // Language
    $langMap = [
        'ko' => 'Korean',
        'en' => 'English',
        'ja' => 'Japanese',
        'zh' => 'Chinese'
    ];
    $langDesc = $langMap[$lang] ?? 'Korean';

    // Build prompt by mode
    if ($categoryMode === 'brand') {
        $style = "Brand song, catchy, memorable, {$voiceDesc}";
        $richPrompt = "Create a complete {$langDesc} brand song for brand '{$name}'. ";
        $richPrompt .= "Vocal requirement: {$voiceInstruction}. ";
        $richPrompt .= "Category: {$categoryName}. ";
        if (!empty($templatePrompt)) {
            $richPrompt .= "Brand context: {$templatePrompt}. ";
        }
        if (!empty($additionalPrompt)) {
            $richPrompt .= "Brand message: {$additionalPrompt}. ";
        }
        $richPrompt .= "Style: {$style}. ";
        $richPrompt .= "IMPORTANT: Mention brand name '{$name}' clearly in hook/chorus. ";
        $richPrompt .= "Lyrics language: {$langDesc}.";
    } elseif ($categoryMode === 'bgm') {
        $style = "Instrumental BGM, cinematic, emotional, no vocals";
        $richPrompt = "Create an instrumental background music track (no vocals, no lyrics). ";
        $richPrompt .= "Use case/title: {$name}. ";
        $richPrompt .= "Category: {$categoryName}. ";
        if (!empty($templatePrompt)) {
            $richPrompt .= "Mood context: {$templatePrompt}. ";
        }
        if (!empty($additionalPrompt)) {
            $richPrompt .= "Detailed direction: {$additionalPrompt}. ";
        }
        $richPrompt .= "Style: {$style}. Focus on atmosphere, arrangement, and clear emotional arc.";
    } elseif ($categoryMode === 'animation') {
        $style = "Kids animation OST, bright, playful, sing-along, family-safe, {$voiceDesc}";
        $richPrompt = "Create a complete {$langDesc} kids animation OST song for ages 4-10. ";
        $richPrompt .= "Character or story title: {$name}. ";
        $richPrompt .= "Vocal requirement: {$voiceInstruction}. ";
        $richPrompt .= "Category: {$categoryName}. ";
        if (!empty($templatePrompt)) {
            $richPrompt .= "Story context: {$templatePrompt}. ";
        }
        if (!empty($additionalPrompt)) {
            $richPrompt .= "Scene and message: {$additionalPrompt}. ";
        }
        $richPrompt .= "Style: {$style}. ";
        $richPrompt .= "Use very simple words, short repeatable lines, and clear call-and-response hooks that children can sing easily. ";
        $richPrompt .= "Keep tone innocent and cheerful. ";
        $richPrompt .= "Strictly avoid mature romance, sensual vibe, nightlife or club mood, profanity, violence, horror, or heavy angst. ";
        $richPrompt .= "Avoid direct references to copyrighted franchise names or character names. ";
        $richPrompt .= "Lyrics language: {$langDesc}.";
    } else {
        // Default song mode
        $style = "K-pop ballad, warm, heartfelt, {$voiceDesc}";
        $richPrompt = "Create a complete {$langDesc} song for {$name}. ";
        $richPrompt .= "Vocal requirement: {$voiceInstruction}. ";
        $richPrompt .= "Category: {$categoryName}. ";

        if (!empty($templatePrompt)) {
            $richPrompt .= "Context: {$templatePrompt}. ";
        }

        if (!empty($additionalPrompt)) {
            $richPrompt .= "Details: {$additionalPrompt}. ";
        }

        $richPrompt .= "Style: {$style}. ";
        $richPrompt .= "IMPORTANT: Include the name '{$name}' in the lyrics. ";
        $richPrompt .= "Lyrics language: {$langDesc}.";
    }

    // Trim to 500 chars
    $richPrompt = mb_substr($richPrompt, 0, 500);

    // Map vocalGender (API supports m/f only)
    $vocalGender = null;
    if ($categoryMode !== 'bgm' && $voice === 'female')
        $vocalGender = 'f';
    if ($categoryMode !== 'bgm' && $voice === 'male')
        $vocalGender = 'm';
    if ($categoryMode !== 'bgm' && $voice === 'group')
        $vocalGender = null;
    if ($categoryMode === 'bgm')
        $vocalGender = null;

    // Build title
    if ($categoryMode === 'brand') {
        $title = $name . ' 브랜드송';
    } elseif ($categoryMode === 'bgm') {
        $title = $name . ' BGM';
    } elseif ($categoryMode === 'animation') {
        $title = $name . ' 애니메이션 OST';
    } else {
        $title = $name . (($lang === 'ko') ? "을(를) 위한 노래" : "'s Song");
    }

    if (SUNO_API_KEY === 'YOUR_SUNO_API_KEY_HERE' || empty(SUNO_API_KEY)) {
        throw new Exception('Suno API key not configured');
    }

    $auditPayload = [
        'name' => $name,
        'category_id' => $categoryId,
        'category_mode' => $categoryMode,
        'voice' => $voice,
        'lang' => $lang,
        'instrumental' => $isInstrumental,
        'prompt' => $richPrompt,
    ];
    $priorityRequestId = PremiumFeatureService::logPriorityRequest($db, (int) $userId, $benefits, $auditPayload);

    $result = generateMusic($richPrompt, $vocalGender, $isInstrumental);
    file_put_contents(__DIR__ . '/../storage/logs/suno_api.log', "[" . date('Y-m-d H:i:s') . "] Generate Response: " . json_encode($result) . "\n", FILE_APPEND);

    if (isset($result['data']['taskId'])) {
        $taskId = $result['data']['taskId'];
        saveTaskMeta($taskId, $userId, $title, $richPrompt, $style, $categoryName, $userEmailForTask, $userNameForTask);
        PremiumFeatureService::updatePriorityRequest($db, $priorityRequestId, 'pending', (string) $taskId);
        echo json_encode([
            'success' => true,
            'taskId' => $taskId,
            'title' => $title,
            'prompt' => $richPrompt,
            'style' => $style,
            'category_name' => $categoryName,
            'category_mode' => $categoryMode,
            'voice' => $voice,
            'status' => 'pending'
        ], JSON_UNESCAPED_UNICODE);
    } else {
        PremiumFeatureService::updatePriorityRequest($db, $priorityRequestId, 'failed', null);
        throw new Exception('No task ID received from API');
    }
} catch (Exception $e) {
    try {
        if ($priorityRequestId > 0) {
            $dbErrorSafe = Database::getInstance()->getConnection();
            PremiumFeatureService::updatePriorityRequest($dbErrorSafe, $priorityRequestId, 'failed', null);
        }
    } catch (Throwable $ignored) {
    }
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
