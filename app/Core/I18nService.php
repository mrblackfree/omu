<?php

class I18nService
{
    private static bool $settingsLoaded = false;
    private static bool $settingsAvailable = false;
    private static array $localeMapCache = [];

    public static function normalizeLanguageCode(string $code): string
    {
        $code = strtolower(trim($code));
        $code = str_replace('_', '-', $code);
        if (!preg_match('/^[a-z]{2,3}(?:-[a-z0-9]{2,8})?$/', $code)) {
            return '';
        }
        return $code;
    }

    public static function getDefaultLanguages(): array
    {
        return [
            ['code' => 'ko', 'label' => 'Korean', 'native_label' => '한국어'],
            ['code' => 'en', 'label' => 'English', 'native_label' => 'English'],
        ];
    }

    private static function normalizeLanguageLabel(string $value): string
    {
        $value = str_replace("\u{FEFF}", '', $value);
        $value = str_replace("\u{FFFD}", '', $value);
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        $value = preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?: $value;
        $value = preg_replace('/^[^A-Za-z0-9\x{00C0}-\x{024F}\x{1100}-\x{11FF}\x{3130}-\x{318F}\x{AC00}-\x{D7AF}]+/u', '', $value) ?: $value;
        return trim($value);
    }

    private static function canonicalLanguageLabels(string $code, string $label, string $native): array
    {
        if ($code === 'ko') {
            return ['label' => 'Korean', 'native_label' => '한국어'];
        }
        if ($code === 'en') {
            return ['label' => 'English', 'native_label' => 'English'];
        }

        $label = self::normalizeLanguageLabel($label);
        $native = self::normalizeLanguageLabel($native);
        if ($label === '') {
            $label = strtoupper($code);
        }
        if ($native === '') {
            $native = $label;
        }

        return ['label' => $label, 'native_label' => $native];
    }

    private static function normalizeTextKey(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }
        return preg_replace('/\s+/u', ' ', $text) ?: $text;
    }

    private static function loadLocaleMap(string $targetLang): array
    {
        $targetLang = self::normalizeLanguageCode($targetLang);
        if ($targetLang === '') {
            return [];
        }
        if (array_key_exists($targetLang, self::$localeMapCache)) {
            return self::$localeMapCache[$targetLang];
        }

        $candidates = [
            __DIR__ . '/../../locales/' . $targetLang . '.json',
            __DIR__ . '/../../i18n/' . $targetLang . '.json',
        ];

        $rawMap = [];
        foreach ($candidates as $path) {
            if (!is_file($path)) {
                continue;
            }
            $json = file_get_contents($path);
            if (!is_string($json) || trim($json) === '') {
                continue;
            }
            $decoded = json_decode($json, true);
            if (!is_array($decoded)) {
                continue;
            }

            $candidateMap = [];
            $strings = (isset($decoded['strings']) && is_array($decoded['strings'])) ? $decoded['strings'] : [];
            $sourceIndex = (isset($decoded['source_index']) && is_array($decoded['source_index'])) ? $decoded['source_index'] : [];

            if (!empty($strings)) {
                foreach ($strings as $key => $translated) {
                    if ((!is_string($key) && !is_int($key)) || (!is_string($translated) && !is_numeric($translated))) {
                        continue;
                    }
                    $text = trim((string) $translated);
                    if ($text === '') {
                        continue;
                    }
                    $candidateMap[(string) $key] = $text;
                }
            }

            if (!empty($sourceIndex) && !empty($strings)) {
                foreach ($sourceIndex as $source => $key) {
                    if ((!is_string($source) && !is_int($source)) || (!is_string($key) && !is_int($key))) {
                        continue;
                    }
                    $sourceText = trim((string) $source);
                    $lookupKey = (string) $key;
                    $translated = $strings[$lookupKey] ?? null;
                    if (!is_string($translated) && !is_numeric($translated)) {
                        continue;
                    }
                    $translatedText = trim((string) $translated);
                    if ($sourceText === '' || $translatedText === '') {
                        continue;
                    }
                    $candidateMap[$sourceText] = $translatedText;
                }
            }

            if (isset($decoded['translations']) && is_array($decoded['translations'])) {
                foreach ($decoded['translations'] as $source => $translated) {
                    if ((!is_string($source) && !is_int($source)) || (!is_string($translated) && !is_numeric($translated))) {
                        continue;
                    }
                    $sourceText = trim((string) $source);
                    $translatedText = trim((string) $translated);
                    if ($sourceText === '' || $translatedText === '') {
                        continue;
                    }
                    if (!isset($candidateMap[$sourceText])) {
                        $candidateMap[$sourceText] = $translatedText;
                    }
                }
            }

            if (empty($candidateMap)) {
                foreach ($decoded as $source => $translated) {
                    if ((!is_string($source) && !is_int($source)) || (!is_string($translated) && !is_numeric($translated))) {
                        continue;
                    }
                    $sourceText = trim((string) $source);
                    $translatedText = trim((string) $translated);
                    if ($sourceText === '' || $translatedText === '') {
                        continue;
                    }
                    $candidateMap[$sourceText] = $translatedText;
                }
            }
            $rawMap = $candidateMap;
            break;
        }

        $map = [];
        foreach ($rawMap as $source => $translated) {
            if (!is_string($source) && !is_int($source)) {
                continue;
            }
            if (!is_string($translated) && !is_numeric($translated)) {
                continue;
            }
            $src = (string) $source;
            $dst = trim((string) $translated);
            if ($src === '' || $dst === '') {
                continue;
            }
            $map[$src] = $dst;
            $normalized = self::normalizeTextKey($src);
            if ($normalized !== '') {
                $map[$normalized] = $dst;
            }
        }

        self::$localeMapCache[$targetLang] = $map;
        return $map;
    }

    private static function findLocaleTranslation(array $localeMap, string $text): ?string
    {
        if (isset($localeMap[$text])) {
            return (string) $localeMap[$text];
        }
        $normalized = self::normalizeTextKey($text);
        if ($normalized !== '' && isset($localeMap[$normalized])) {
            return (string) $localeMap[$normalized];
        }
        return null;
    }

    private static function ensureSettingsLoaded(): void
    {
        if (self::$settingsLoaded) {
            return;
        }
        self::$settingsLoaded = true;
        $settingsPath = __DIR__ . '/Settings.php';
        if (!file_exists($settingsPath)) {
            return;
        }
        try {
            require_once $settingsPath;
            self::$settingsAvailable = class_exists('Settings');
        } catch (Throwable $e) {
            self::$settingsAvailable = false;
        }
    }

    private static function setting(string $key, string $default = ''): string
    {
        self::ensureSettingsLoaded();
        if (!self::$settingsAvailable) {
            return $default;
        }
        try {
            return (string) Settings::get($key, $default);
        } catch (Throwable $e) {
            return $default;
        }
    }

    public static function parseLanguagesInput(string $raw): array
    {
        $raw = trim($raw);
        $items = [];

        if ($raw !== '') {
            $decoded = null;
            if (substr($raw, 0, 1) === '[') {
                $decoded = json_decode($raw, true);
            }
            if (is_array($decoded)) {
                $items = $decoded;
            } else {
                $lines = preg_split('/\R/u', $raw) ?: [];
                foreach ($lines as $line) {
                    $line = trim((string) $line);
                    if ($line === '' || strpos($line, '#') === 0) {
                        continue;
                    }
                    $parts = preg_split('/[|,]+/u', $line) ?: [];
                    $items[] = [
                        'code' => trim((string) ($parts[0] ?? '')),
                        'label' => trim((string) ($parts[1] ?? '')),
                        'native_label' => trim((string) ($parts[2] ?? '')),
                    ];
                }
            }
        }

        $out = [];
        $seen = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $code = self::normalizeLanguageCode((string) ($item['code'] ?? ''));
            if ($code === '' || isset($seen[$code])) {
                continue;
            }
            $label = trim((string) ($item['label'] ?? ''));
            $native = trim((string) ($item['native_label'] ?? ''));
            $labels = self::canonicalLanguageLabels($code, $label, $native);
            $label = (string) ($labels['label'] ?? strtoupper($code));
            $native = (string) ($labels['native_label'] ?? $label);
            $seen[$code] = true;
            $out[] = [
                'code' => $code,
                'label' => mb_substr($label, 0, 80),
                'native_label' => mb_substr($native, 0, 80),
            ];
        }

        if (empty($out)) {
            $out = self::getDefaultLanguages();
            foreach ($out as $lang) {
                $code = self::normalizeLanguageCode((string) ($lang['code'] ?? ''));
                if ($code !== '') {
                    $seen[$code] = true;
                }
            }
        }

        $mustHave = self::getDefaultLanguages();
        foreach ($mustHave as $lang) {
            $code = (string) ($lang['code'] ?? '');
            if ($code === '' || isset($seen[$code])) {
                continue;
            }
            $out[] = $lang;
            $seen[$code] = true;
        }

        return array_values($out);
    }

    public static function getConfig(): array
    {
        $enabled = trim(self::setting('I18N_ENABLED', '1')) !== '0';
        $defaultLang = self::normalizeLanguageCode(self::setting('I18N_DEFAULT_LANG', 'ko'));
        if ($defaultLang === '') {
            $defaultLang = 'ko';
        }

        $rawLanguages = self::setting('I18N_LANGUAGES_JSON', '');
        $languages = self::parseLanguagesInput($rawLanguages);

        $hasDefault = false;
        foreach ($languages as $lang) {
            if ((string) ($lang['code'] ?? '') === $defaultLang) {
                $hasDefault = true;
                break;
            }
        }
        if (!$hasDefault) {
            $labels = self::canonicalLanguageLabels($defaultLang, '', '');
            array_unshift($languages, [
                'code' => $defaultLang,
                'label' => (string) ($labels['label'] ?? strtoupper($defaultLang)),
                'native_label' => (string) ($labels['native_label'] ?? strtoupper($defaultLang)),
            ]);
        }

        $autoTranslate = trim(self::setting('I18N_AUTO_TRANSLATE', '1')) !== '0';
        $provider = trim(self::setting('I18N_TRANSLATION_PROVIDER', 'google_free'));
        if ($provider === '') {
            $provider = 'google_free';
        }

        $maxTextLength = (int) trim(self::setting('I18N_MAX_TEXT_LENGTH', '1200'));
        if ($maxTextLength < 40) {
            $maxTextLength = 40;
        } elseif ($maxTextLength > 3000) {
            $maxTextLength = 3000;
        }

        $batchSize = (int) trim(self::setting('I18N_BATCH_SIZE', '30'));
        if ($batchSize < 5) {
            $batchSize = 5;
        } elseif ($batchSize > 100) {
            $batchSize = 100;
        }

        $allowed = [];
        foreach ($languages as $lang) {
            $code = (string) ($lang['code'] ?? '');
            if ($code !== '') {
                $allowed[$code] = true;
            }
        }

        return [
            'enabled' => $enabled,
            'default_lang' => $defaultLang,
            'languages' => $languages,
            'allowed_map' => $allowed,
            'auto_translate' => $autoTranslate,
            'provider' => $provider,
            'max_text_length' => $maxTextLength,
            'batch_size' => $batchSize,
        ];
    }

    public static function ensureCacheTable(PDO $db): void
    {
        $db->exec("
            CREATE TABLE IF NOT EXISTS i18n_translations (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                source_hash CHAR(40) NOT NULL,
                source_text TEXT NOT NULL,
                source_lang VARCHAR(16) NOT NULL DEFAULT 'auto',
                target_lang VARCHAR(16) NOT NULL,
                translated_text TEXT NOT NULL,
                provider VARCHAR(40) NOT NULL DEFAULT 'google_free',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_hash_target (source_hash, target_lang),
                INDEX idx_target_lang (target_lang)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    private static function getCached(PDO $db, string $text, string $targetLang): ?string
    {
        $hash = sha1($text);
        $stmt = $db->prepare("
            SELECT translated_text
            FROM i18n_translations
            WHERE source_hash = ? AND target_lang = ?
            LIMIT 1
        ");
        $stmt->execute([$hash, $targetLang]);
        $value = $stmt->fetchColumn();
        if (!is_string($value) || $value === '') {
            return null;
        }
        return $value;
    }

    private static function saveCache(PDO $db, string $text, string $targetLang, string $translated, string $provider = 'google_free'): void
    {
        $hash = sha1($text);
        $stmt = $db->prepare("
            INSERT INTO i18n_translations
                (source_hash, source_text, source_lang, target_lang, translated_text, provider, created_at, updated_at)
            VALUES
                (?, ?, 'auto', ?, ?, ?, NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                source_text = VALUES(source_text),
                translated_text = VALUES(translated_text),
                provider = VALUES(provider),
                updated_at = NOW()
        ");
        $stmt->execute([$hash, $text, $targetLang, $translated, $provider]);
    }

    private static function extractGoogleTranslatedText($payload): string
    {
        if (!is_array($payload) || !isset($payload[0]) || !is_array($payload[0])) {
            return '';
        }
        $parts = [];
        foreach ($payload[0] as $chunk) {
            if (is_array($chunk) && isset($chunk[0]) && is_string($chunk[0])) {
                $parts[] = $chunk[0];
            }
        }
        return trim(implode('', $parts));
    }

    private static function requestGoogleTranslate(string $text, string $targetLang): string
    {
        $baseUrl = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=auto&tl=' .
            rawurlencode($targetLang) . '&dt=t&q=' . rawurlencode($text);
        $urls = [$baseUrl, preg_replace('#^https://#i', 'http://', $baseUrl)];
        $lastError = '';

        if (function_exists('curl_init')) {
            foreach ($urls as $url) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 10,
                    CURLOPT_TIMEOUT => 25,
                    CURLOPT_USERAGENT => 'OMU-I18N/1.0',
                ]);
                $response = curl_exec($ch);
                $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                $error = curl_error($ch);
                curl_close($ch);

                if ($response === false) {
                    $lastError = $error !== '' ? $error : 'Translation request failed.';
                    continue;
                }
                if ($status < 200 || $status >= 300) {
                    $lastError = 'Translation API HTTP ' . $status;
                    continue;
                }

                $decoded = json_decode((string) $response, true);
                $translated = self::extractGoogleTranslatedText($decoded);
                if ($translated === '') {
                    $lastError = 'Translation result is empty.';
                    continue;
                }
                return $translated;
            }
        }

        if (!ini_get('allow_url_fopen')) {
            throw new Exception($lastError !== '' ? $lastError : 'No HTTP client available for translation.');
        }

        foreach ($urls as $url) {
            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => "User-Agent: OMU-I18N/1.0\r\n",
                    'timeout' => 25,
                    'ignore_errors' => true,
                ],
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ],
            ]);
            $response = @file_get_contents($url, false, $context);
            if ($response === false || trim((string) $response) === '') {
                $lastError = 'Translation request failed.';
                continue;
            }

            $decoded = json_decode((string) $response, true);
            $translated = self::extractGoogleTranslatedText($decoded);
            if ($translated === '') {
                $lastError = 'Translation result is empty.';
                continue;
            }
            return $translated;
        }

        throw new Exception($lastError !== '' ? $lastError : 'Translation request failed.');
    }

    private static function splitLongText(string $text, int $maxLength): array
    {
        $text = trim($text);
        if ($text === '') {
            return [];
        }
        if (mb_strlen($text) <= $maxLength) {
            return [$text];
        }

        $segments = preg_split('/(?<=[\.\!\?\。\!\?]|\n)/u', $text) ?: [$text];
        $chunks = [];
        $current = '';

        foreach ($segments as $segment) {
            $segment = (string) $segment;
            if ($segment === '') {
                continue;
            }

            if (mb_strlen($segment) > $maxLength) {
                if ($current !== '') {
                    $chunks[] = $current;
                    $current = '';
                }
                $len = mb_strlen($segment);
                for ($i = 0; $i < $len; $i += $maxLength) {
                    $chunks[] = mb_substr($segment, $i, $maxLength);
                }
                continue;
            }

            if ($current === '') {
                $current = $segment;
                continue;
            }

            if (mb_strlen($current . $segment) <= $maxLength) {
                $current .= $segment;
            } else {
                $chunks[] = $current;
                $current = $segment;
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    private static function translateText(string $text, string $targetLang, int $maxLength): string
    {
        if (mb_strlen($text) <= $maxLength) {
            return self::requestGoogleTranslate($text, $targetLang);
        }

        $chunks = self::splitLongText($text, $maxLength);
        if (empty($chunks)) {
            return $text;
        }

        $translatedChunks = [];
        foreach ($chunks as $chunk) {
            $translatedChunks[] = self::requestGoogleTranslate($chunk, $targetLang);
        }

        return trim(implode(' ', $translatedChunks));
    }

    public static function translateBatch(?PDO $db, array $texts, string $targetLang, array $config): array
    {
        $cacheEnabled = $db instanceof PDO;
        if ($cacheEnabled) {
            try {
                self::ensureCacheTable($db);
            } catch (Throwable $e) {
                $cacheEnabled = false;
            }
        }

        $targetLang = self::normalizeLanguageCode($targetLang);
        if ($targetLang === '') {
            throw new Exception('Invalid target language.');
        }

        $maxLength = (int) ($config['max_text_length'] ?? 1200);
        if ($maxLength < 40) {
            $maxLength = 40;
        }

        $provider = (string) ($config['provider'] ?? 'google_free');
        $autoTranslate = !empty($config['auto_translate']);
        $useCache = $cacheEnabled && !isset($config['use_cache'])
            ? true
            : ($cacheEnabled && !empty($config['use_cache']));
        // In strict dictionary mode (auto translate disabled), ignore stale cache values.
        if (!$autoTranslate && !array_key_exists('use_cache', $config)) {
            $useCache = false;
        }
        $localeMap = self::loadLocaleMap($targetLang);
        $result = [];

        foreach ($texts as $raw) {
            $text = trim((string) $raw);
            if ($text === '') {
                continue;
            }
            if (isset($result[$text])) {
                continue;
            }

            $localeTranslated = self::findLocaleTranslation($localeMap, $text);
            if (is_string($localeTranslated) && $localeTranslated !== '') {
                $result[$text] = $localeTranslated;
                continue;
            }

            if ($useCache) {
                try {
                    $cached = self::getCached($db, $text, $targetLang);
                    if (is_string($cached) && $cached !== '') {
                        $result[$text] = $cached;
                        continue;
                    }
                } catch (Throwable $e) {
                    $useCache = false;
                }
            }

            if (!$autoTranslate) {
                $result[$text] = $text;
                continue;
            }

            try {
                $translated = self::translateText($text, $targetLang, $maxLength);
                if ($translated === '') {
                    $translated = $text;
                }
                $result[$text] = $translated;
                if ($useCache) {
                    try {
                        self::saveCache($db, $text, $targetLang, $translated, $provider);
                    } catch (Throwable $e) {
                        $useCache = false;
                    }
                }
            } catch (Throwable $e) {
                $result[$text] = $text;
            }
        }

        return $result;
    }
}


