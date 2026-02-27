<?php
/**
 * Public I18N API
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
require_once __DIR__ . '/../app/Core/I18nService.php';

function i18nJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function i18nBody(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function i18nRateLimit(string $key, int $limit, int $windowSec): bool
{
    $bucketKey = 'i18n_rate_' . $key;
    $now = time();
    $history = $_SESSION[$bucketKey] ?? [];
    if (!is_array($history)) {
        $history = [];
    }
    $next = [];
    foreach ($history as $ts) {
        $ts = (int) $ts;
        if (($now - $ts) <= $windowSec) {
            $next[] = $ts;
        }
    }
    if (count($next) >= $limit) {
        $_SESSION[$bucketKey] = $next;
        return false;
    }
    $next[] = $now;
    $_SESSION[$bucketKey] = $next;
    return true;
}

$action = trim((string) ($_GET['action'] ?? $_POST['action'] ?? 'config'));
$body = i18nBody();
if (isset($body['action']) && is_string($body['action']) && trim($body['action']) !== '') {
    $action = trim((string) $body['action']);
}

try {
    $config = I18nService::getConfig();
    $allowedMap = (array) ($config['allowed_map'] ?? []);
    $defaultLang = (string) ($config['default_lang'] ?? 'ko');
    $currentLang = trim((string) ($_SESSION['site_lang'] ?? ($_COOKIE['omu_lang'] ?? $defaultLang)));
    $currentLang = I18nService::normalizeLanguageCode($currentLang);
    if ($currentLang === '' || !isset($allowedMap[$currentLang])) {
        $currentLang = $defaultLang;
    }

    switch ($action) {
        case 'config': {
            i18nJson([
                'success' => true,
                'enabled' => !empty($config['enabled']),
                'default_lang' => $defaultLang,
                'current_lang' => $currentLang,
                'languages' => array_values((array) ($config['languages'] ?? [])),
                'auto_translate' => !empty($config['auto_translate']),
            ]);
            break;
        }

        case 'set_lang': {
            $lang = trim((string) ($body['lang'] ?? $_GET['lang'] ?? $_POST['lang'] ?? ''));
            $lang = I18nService::normalizeLanguageCode($lang);
            if ($lang === '' || !isset($allowedMap[$lang])) {
                throw new Exception('Unsupported language.');
            }
            $_SESSION['site_lang'] = $lang;
            setcookie('omu_lang', $lang, [
                'expires' => time() + (86400 * 365),
                'path' => '/',
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
            i18nJson([
                'success' => true,
                'lang' => $lang,
            ]);
            break;
        }

        case 'translate_batch': {
            if (!i18nRateLimit('translate_batch', 90, 60)) {
                i18nJson([
                    'success' => false,
                    'error' => 'Too many translation requests. Please try again shortly.',
                ], 429);
            }

            $target = trim((string) ($body['target_lang'] ?? ''));
            $target = I18nService::normalizeLanguageCode($target);
            if ($target === '' || !isset($allowedMap[$target])) {
                throw new Exception('Invalid target language.');
            }

            $texts = $body['texts'] ?? [];
            if (!is_array($texts)) {
                throw new Exception('texts must be an array.');
            }
            $batchSize = (int) ($config['batch_size'] ?? 30);
            $maxCount = max(10, min(500, $batchSize * 6));
            if (count($texts) > $maxCount) {
                throw new Exception('Too many texts in one request.');
            }

            $cleanTexts = [];
            foreach ($texts as $text) {
                $t = trim((string) $text);
                if ($t !== '') {
                    $cleanTexts[] = $t;
                }
            }
            $cleanTexts = array_values(array_unique($cleanTexts));

            if (empty($cleanTexts)) {
                $identity = [];
                foreach ($cleanTexts as $text) {
                    $identity[$text] = $text;
                }
                i18nJson([
                    'success' => true,
                    'translations' => $identity,
                    'target_lang' => $target,
                ]);
            }

            $db = null;
            try {
                $db = Database::getInstance()->getConnection();
            } catch (Throwable $e) {
                $db = null;
            }
            $runtimeConfig = $config;
            // JSON locale dictionary (en.json/ko.json) is the primary translation source.
            $runtimeConfig['auto_translate'] = false;
            $runtimeConfig['use_cache'] = false;
            $translated = I18nService::translateBatch($db, $cleanTexts, $target, $runtimeConfig);

            i18nJson([
                'success' => true,
                'translations' => $translated,
                'target_lang' => $target,
            ]);
            break;
        }

        default:
            throw new Exception('Unsupported action.');
    }
} catch (Throwable $e) {
    i18nJson([
        'success' => false,
        'error' => $e->getMessage(),
    ], 400);
}
