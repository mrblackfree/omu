<?php

class YouTubeIntegrationService
{
    private static bool $settingsLoaded = false;
    private static bool $settingsAvailable = false;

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

    private static function setting(string $key, string $fallbackEnv = ''): string
    {
        self::ensureSettingsLoaded();
        $value = '';
        if (self::$settingsAvailable) {
            try {
                $value = (string) Settings::get($key, '');
            } catch (Throwable $e) {
                $value = '';
            }
        }
        if ($value !== '') {
            return trim($value);
        }
        if ($fallbackEnv !== '') {
            return trim((string) getenv($fallbackEnv));
        }
        return '';
    }

    private static function detectScheme(): string
    {
        $https = (string) ($_SERVER['HTTPS'] ?? '');
        if ($https !== '' && strtolower($https) !== 'off') {
            return 'https';
        }
        $forwarded = (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '');
        if (strtolower($forwarded) === 'https') {
            return 'https';
        }
        return 'http';
    }

    public static function buildAbsoluteUrl(string $path): string
    {
        $path = '/' . ltrim($path, '/');
        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($host === '') {
            return $path;
        }
        return self::detectScheme() . '://' . $host . $path;
    }

    public static function getGoogleOAuthConfig(): array
    {
        $clientId = self::setting('GOOGLE_CLIENT_ID', 'GOOGLE_CLIENT_ID');
        $clientSecret = self::setting('GOOGLE_CLIENT_SECRET', 'GOOGLE_CLIENT_SECRET');
        $redirectUri = self::setting('YOUTUBE_OAUTH_REDIRECT_URI', 'YOUTUBE_OAUTH_REDIRECT_URI');
        if ($redirectUri === '') {
            $redirectUri = self::buildAbsoluteUrl('/api/youtube_oauth.php');
        }
        return [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
        ];
    }

    public static function ensureTable(PDO $db): void
    {
        $db->exec("
            CREATE TABLE IF NOT EXISTS user_youtube_connections (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                channel_id VARCHAR(128) DEFAULT NULL,
                channel_title VARCHAR(255) DEFAULT NULL,
                api_key VARCHAR(255) DEFAULT NULL,
                access_token LONGTEXT DEFAULT NULL,
                refresh_token LONGTEXT DEFAULT NULL,
                scope_text TEXT DEFAULT NULL,
                token_expires_at DATETIME DEFAULT NULL,
                connected_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_user_id (user_id),
                INDEX idx_channel_id (channel_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public static function getConnection(PDO $db, int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }
        self::ensureTable($db);
        $stmt = $db->prepare("
            SELECT id, user_id, channel_id, channel_title, api_key, access_token, refresh_token, scope_text, token_expires_at, connected_at, created_at, updated_at
            FROM user_youtube_connections
            WHERE user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function saveConnection(PDO $db, int $userId, array $payload): void
    {
        if ($userId <= 0) {
            return;
        }
        self::ensureTable($db);

        $channelId = trim((string) ($payload['channel_id'] ?? ''));
        $channelTitle = trim((string) ($payload['channel_title'] ?? ''));
        $apiKey = trim((string) ($payload['api_key'] ?? ''));
        $accessToken = trim((string) ($payload['access_token'] ?? ''));
        $refreshToken = trim((string) ($payload['refresh_token'] ?? ''));
        $scopeText = trim((string) ($payload['scope_text'] ?? ''));
        $expiresAt = $payload['token_expires_at'] ?? null;
        if (!is_string($expiresAt) || trim($expiresAt) === '') {
            $expiresAt = null;
        }

        $stmt = $db->prepare("
            INSERT INTO user_youtube_connections
                (user_id, channel_id, channel_title, api_key, access_token, refresh_token, scope_text, token_expires_at, connected_at, created_at, updated_at)
            VALUES
                (?, NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), ?, NOW(), NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                channel_id = IF(VALUES(channel_id) IS NULL, channel_id, VALUES(channel_id)),
                channel_title = IF(VALUES(channel_title) IS NULL, channel_title, VALUES(channel_title)),
                api_key = IF(VALUES(api_key) IS NULL, api_key, VALUES(api_key)),
                access_token = IF(VALUES(access_token) IS NULL, access_token, VALUES(access_token)),
                refresh_token = IF(VALUES(refresh_token) IS NULL, refresh_token, VALUES(refresh_token)),
                scope_text = IF(VALUES(scope_text) IS NULL, scope_text, VALUES(scope_text)),
                token_expires_at = VALUES(token_expires_at),
                connected_at = NOW(),
                updated_at = NOW()
        ");
        $stmt->execute([
            $userId,
            $channelId,
            $channelTitle,
            $apiKey,
            $accessToken,
            $refreshToken,
            $scopeText,
            $expiresAt,
        ]);
    }

    public static function saveApiKey(PDO $db, int $userId, string $apiKey): void
    {
        if ($userId <= 0) {
            return;
        }
        self::ensureTable($db);
        $apiKey = trim($apiKey);
        $stmt = $db->prepare("
            INSERT INTO user_youtube_connections (user_id, api_key, created_at, updated_at)
            VALUES (?, NULLIF(?, ''), NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                api_key = NULLIF(VALUES(api_key), ''),
                updated_at = NOW()
        ");
        $stmt->execute([$userId, $apiKey]);
    }

    public static function disconnect(PDO $db, int $userId): void
    {
        if ($userId <= 0) {
            return;
        }
        self::ensureTable($db);
        $stmt = $db->prepare("
            UPDATE user_youtube_connections
            SET access_token = NULL,
                refresh_token = NULL,
                scope_text = NULL,
                token_expires_at = NULL,
                channel_id = NULL,
                channel_title = NULL,
                updated_at = NOW()
            WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
    }

    public static function isExpired(?string $tokenExpiresAt, int $leewaySeconds = 60): bool
    {
        if ($tokenExpiresAt === null || trim($tokenExpiresAt) === '') {
            return true;
        }
        $ts = strtotime($tokenExpiresAt);
        if ($ts === false) {
            return true;
        }
        return ($ts - $leewaySeconds) <= time();
    }

    private static function curlPostForm(string $url, array $fields): array
    {
        if (!function_exists('curl_init')) {
            throw new Exception('cURL extension is required.');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($fields),
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 45,
        ]);
        $response = curl_exec($ch);
        $curlErr = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($response === false) {
            throw new Exception($curlErr !== '' ? $curlErr : 'Network error');
        }

        $json = json_decode((string) $response, true);
        if ($status < 200 || $status >= 300) {
            $message = '';
            if (is_array($json)) {
                $message = trim((string) ($json['error_description'] ?? $json['error'] ?? ''));
            }
            if ($message === '') {
                $message = 'HTTP ' . $status;
            }
            throw new Exception($message);
        }
        if (!is_array($json)) {
            throw new Exception('Invalid JSON response.');
        }
        return $json;
    }

    private static function curlGetJson(string $url, array $headers = []): array
    {
        if (!function_exists('curl_init')) {
            throw new Exception('cURL extension is required.');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 45,
        ]);
        $response = curl_exec($ch);
        $curlErr = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($response === false) {
            throw new Exception($curlErr !== '' ? $curlErr : 'Network error');
        }

        $json = json_decode((string) $response, true);
        if ($status < 200 || $status >= 300) {
            $message = '';
            if (is_array($json) && isset($json['error'])) {
                if (is_array($json['error'])) {
                    $message = trim((string) ($json['error']['message'] ?? ''));
                } else {
                    $message = trim((string) $json['error']);
                }
            }
            if ($message === '') {
                $message = 'HTTP ' . $status;
            }
            throw new Exception($message);
        }
        if (!is_array($json)) {
            throw new Exception('Invalid JSON response.');
        }
        return $json;
    }

    public static function exchangeAuthCode(array $config, string $code, string $redirectUri): array
    {
        $clientId = trim((string) ($config['client_id'] ?? ''));
        $clientSecret = trim((string) ($config['client_secret'] ?? ''));
        if ($clientId === '' || $clientSecret === '') {
            throw new Exception('Google OAuth credentials are missing.');
        }

        return self::curlPostForm('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);
    }

    public static function refreshAccessToken(array $config, string $refreshToken): array
    {
        $clientId = trim((string) ($config['client_id'] ?? ''));
        $clientSecret = trim((string) ($config['client_secret'] ?? ''));
        if ($clientId === '' || $clientSecret === '') {
            throw new Exception('Google OAuth credentials are missing.');
        }
        $refreshToken = trim($refreshToken);
        if ($refreshToken === '') {
            throw new Exception('Refresh token is missing.');
        }

        return self::curlPostForm('https://oauth2.googleapis.com/token', [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token',
        ]);
    }

    public static function fetchMyChannelMeta(string $accessToken): array
    {
        $accessToken = trim($accessToken);
        if ($accessToken === '') {
            throw new Exception('Access token is required.');
        }

        $json = self::curlGetJson(
            'https://www.googleapis.com/youtube/v3/channels?part=snippet&mine=true&maxResults=1',
            ['Authorization: Bearer ' . $accessToken]
        );

        $items = is_array($json['items'] ?? null) ? $json['items'] : [];
        if (empty($items) || !is_array($items[0])) {
            return [
                'channel_id' => '',
                'channel_title' => '',
            ];
        }

        $item = $items[0];
        $channelId = trim((string) ($item['id'] ?? ''));
        $channelTitle = trim((string) ($item['snippet']['title'] ?? ''));
        return [
            'channel_id' => $channelId,
            'channel_title' => $channelTitle,
        ];
    }

    public static function getValidAccessToken(PDO $db, int $userId, array $config): ?string
    {
        $conn = self::getConnection($db, $userId);
        if (!$conn) {
            return null;
        }

        $accessToken = trim((string) ($conn['access_token'] ?? ''));
        $refreshToken = trim((string) ($conn['refresh_token'] ?? ''));
        $expiresAt = isset($conn['token_expires_at']) ? (string) $conn['token_expires_at'] : null;

        if ($accessToken !== '' && !self::isExpired($expiresAt, 90)) {
            return $accessToken;
        }

        if ($refreshToken === '') {
            return null;
        }

        $refreshed = self::refreshAccessToken($config, $refreshToken);
        $newAccessToken = trim((string) ($refreshed['access_token'] ?? ''));
        if ($newAccessToken === '') {
            return null;
        }
        $newRefreshToken = trim((string) ($refreshed['refresh_token'] ?? ''));
        $expiresIn = (int) ($refreshed['expires_in'] ?? 3600);
        if ($expiresIn <= 0) {
            $expiresIn = 3600;
        }
        $tokenExpiresAt = date('Y-m-d H:i:s', time() + $expiresIn);

        self::saveConnection($db, $userId, [
            'access_token' => $newAccessToken,
            'refresh_token' => $newRefreshToken !== '' ? $newRefreshToken : $refreshToken,
            'scope_text' => trim((string) ($refreshed['scope'] ?? ($conn['scope_text'] ?? ''))),
            'token_expires_at' => $tokenExpiresAt,
            'channel_id' => (string) ($conn['channel_id'] ?? ''),
            'channel_title' => (string) ($conn['channel_title'] ?? ''),
            'api_key' => (string) ($conn['api_key'] ?? ''),
        ]);

        return $newAccessToken;
    }
}

