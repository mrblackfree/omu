<?php
/**
 * OMU - Social Login Callback
 * Supports Google, Kakao, Naver OAuth callbacks.
 */

session_start();

require_once __DIR__ . '/../../load_env.php';
require_once __DIR__ . '/../../app/Core/Database.php';
require_once __DIR__ . '/../../app/Core/EmailService.php';
require_once __DIR__ . '/../../app/Core/InviteService.php';

$settingsPath = __DIR__ . '/../../app/Core/Settings.php';
if (is_file($settingsPath)) {
    require_once $settingsPath;
}

function omu_auth_log(string $message, array $context = []): void
{
    $logFile = __DIR__ . '/../../storage/logs/auth_callback.log';
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }

    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message;
    if (!empty($context)) {
        $json = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (is_string($json)) {
            $line .= ' | ' . $json;
        }
    }

    @file_put_contents($logFile, $line . PHP_EOL, FILE_APPEND);
}

function omu_redirect(string $url): void
{
    if (!headers_sent()) {
        header('Location: ' . $url);
        exit;
    }

    echo '<script>location.href=' . json_encode($url, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . ';</script>';
    exit;
}

function omu_setting(string $key, string $fallbackEnv = ''): string
{
    try {
        if (class_exists('Settings')) {
            $value = Settings::get($key, '');
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }
    } catch (Throwable $e) {
        // Ignore setting read failures and fallback to env.
    }

    $envKey = $fallbackEnv !== '' ? $fallbackEnv : $key;
    $envValue = getenv($envKey);
    return is_string($envValue) ? trim($envValue) : '';
}

function omu_default_redirect_uri(string $provider): string
{
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $protocol . $host . '/api/auth/callback.php?provider=' . rawurlencode($provider);
}

function omu_clear_oauth_session(): void
{
    unset(
        $_SESSION['oauth_login_provider'],
        $_SESSION['oauth_started_at'],
        $_SESSION['oauth_state_google'],
        $_SESSION['oauth_state_kakao'],
        $_SESSION['oauth_state_naver'],
        $_SESSION['naver_state']
    );
}

function omu_fail(string $publicMessage, string $internalMessage = ''): void
{
    if ($internalMessage !== '') {
        omu_auth_log('Auth callback failed', ['public' => $publicMessage, 'internal' => $internalMessage]);
    } else {
        omu_auth_log('Auth callback failed', ['public' => $publicMessage]);
    }

    $_SESSION['auth_error_message'] = $publicMessage;
    omu_clear_oauth_session();
    omu_redirect('/?error=auth_failed');
}

function omu_http_request(string $method, string $url, array $params = [], array $headers = [], int $timeout = 15): array
{
    $method = strtoupper(trim($method));
    if ($method === '') {
        $method = 'GET';
    }

    $requestUrl = $url;
    $payload = '';
    if ($method === 'GET' && !empty($params)) {
        $query = http_build_query($params);
        $requestUrl .= (strpos($requestUrl, '?') === false ? '?' : '&') . $query;
    } elseif ($method !== 'GET') {
        $payload = http_build_query($params);
        $hasContentType = false;
        foreach ($headers as $header) {
            if (stripos((string) $header, 'content-type:') === 0) {
                $hasContentType = true;
                break;
            }
        }
        if (!$hasContentType) {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }
    }

    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $requestUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(8, $timeout));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        } elseif ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            if ($payload !== '') {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            }
        }

        $body = curl_exec($ch);
        $curlError = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($body)) {
            $body = '';
        }
        $decoded = json_decode($body, true);
        return [
            'ok' => ($curlError === '' && $status >= 200 && $status < 300),
            'status' => $status,
            'body' => $body,
            'json' => is_array($decoded) ? $decoded : null,
            'error' => $curlError,
        ];
    }

    $contextHeaders = implode("\r\n", $headers);
    $opts = [
        'http' => [
            'method' => $method,
            'timeout' => $timeout,
            'ignore_errors' => true,
            'header' => $contextHeaders,
        ],
    ];
    if ($method !== 'GET' && $payload !== '') {
        $opts['http']['content'] = $payload;
    }

    $context = stream_context_create($opts);
    $body = @file_get_contents($requestUrl, false, $context);
    if (!is_string($body)) {
        $body = '';
    }

    $status = 0;
    if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }

    $decoded = json_decode($body, true);
    return [
        'ok' => ($status >= 200 && $status < 300),
        'status' => $status,
        'body' => $body,
        'json' => is_array($decoded) ? $decoded : null,
        'error' => '',
    ];
}

function omu_detect_provider(string $requestedProvider, string $incomingState): string
{
    $supported = ['google', 'kakao', 'naver'];
    $provider = strtolower(trim($requestedProvider));
    if (in_array($provider, $supported, true)) {
        return $provider;
    }

    $sessionProvider = strtolower(trim((string) ($_SESSION['oauth_login_provider'] ?? '')));
    if (in_array($sessionProvider, $supported, true)) {
        return $sessionProvider;
    }

    if ($incomingState !== '') {
        foreach ($supported as $candidate) {
            $expected = trim((string) ($_SESSION['oauth_state_' . $candidate] ?? ''));
            if ($expected !== '' && hash_equals($expected, $incomingState)) {
                return $candidate;
            }
        }
        $naverState = trim((string) ($_SESSION['naver_state'] ?? ''));
        if ($naverState !== '' && hash_equals($naverState, $incomingState)) {
            return 'naver';
        }
    }

    return '';
}

function omu_verify_state(string $provider, string $incomingState): bool
{
    $expected = trim((string) ($_SESSION['oauth_state_' . $provider] ?? ''));
    if ($provider === 'naver' && $expected === '') {
        $expected = trim((string) ($_SESSION['naver_state'] ?? ''));
    }

    if ($expected !== '') {
        return $incomingState !== '' && hash_equals($expected, $incomingState);
    }

    $sessionProvider = strtolower(trim((string) ($_SESSION['oauth_login_provider'] ?? '')));
    $startedAt = (int) ($_SESSION['oauth_started_at'] ?? 0);
    $notExpired = ($startedAt > 0 && (time() - $startedAt) <= 900);
    return $sessionProvider === $provider && $notExpired;
}

function omu_build_google_profile(string $code): array
{
    $clientId = omu_setting('GOOGLE_CLIENT_ID', 'GOOGLE_CLIENT_ID');
    $clientSecret = omu_setting('GOOGLE_CLIENT_SECRET', 'GOOGLE_CLIENT_SECRET');
    $redirectUri = omu_setting('GOOGLE_REDIRECT_URI', 'GOOGLE_REDIRECT_URI');
    if ($redirectUri === '') {
        $redirectUri = omu_default_redirect_uri('google');
    }
    if ($clientId === '' || $clientSecret === '') {
        throw new RuntimeException('Google OAuth credentials are empty');
    }

    $tokenRes = omu_http_request('POST', 'https://oauth2.googleapis.com/token', [
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri' => $redirectUri,
        'grant_type' => 'authorization_code',
        'code' => $code,
    ]);
    $tokenJson = is_array($tokenRes['json'] ?? null) ? $tokenRes['json'] : [];
    $accessToken = trim((string) ($tokenJson['access_token'] ?? ''));
    if ($accessToken === '') {
        throw new RuntimeException('Google access token missing: ' . (string) ($tokenRes['body'] ?? ''));
    }

    $userRes = omu_http_request(
        'GET',
        'https://www.googleapis.com/oauth2/v2/userinfo',
        [],
        ['Authorization: Bearer ' . $accessToken]
    );
    $userJson = is_array($userRes['json'] ?? null) ? $userRes['json'] : [];
    if (($userRes['status'] ?? 0) >= 400 || empty($userJson)) {
        throw new RuntimeException('Google user info fetch failed: ' . (string) ($userRes['body'] ?? ''));
    }

    return [
        'provider' => 'google',
        'provider_id' => trim((string) ($userJson['id'] ?? $userJson['sub'] ?? '')),
        'email' => trim((string) ($userJson['email'] ?? '')),
        'name' => trim((string) ($userJson['name'] ?? '')),
        'profile_image' => trim((string) ($userJson['picture'] ?? '')),
    ];
}

function omu_build_kakao_profile(string $code): array
{
    $clientId = omu_setting('KAKAO_CLIENT_ID', 'KAKAO_CLIENT_ID');
    $clientSecret = omu_setting('KAKAO_CLIENT_SECRET', 'KAKAO_CLIENT_SECRET');
    $redirectUri = omu_setting('KAKAO_REDIRECT_URI', 'KAKAO_REDIRECT_URI');
    if ($redirectUri === '') {
        $redirectUri = omu_default_redirect_uri('kakao');
    }
    if ($clientId === '') {
        throw new RuntimeException('Kakao client id is empty');
    }

    $tokenParams = [
        'grant_type' => 'authorization_code',
        'client_id' => $clientId,
        'redirect_uri' => $redirectUri,
        'code' => $code,
    ];
    if ($clientSecret !== '') {
        $tokenParams['client_secret'] = $clientSecret;
    }

    $tokenRes = omu_http_request('POST', 'https://kauth.kakao.com/oauth/token', $tokenParams);
    $tokenJson = is_array($tokenRes['json'] ?? null) ? $tokenRes['json'] : [];
    $accessToken = trim((string) ($tokenJson['access_token'] ?? ''));
    if ($accessToken === '') {
        throw new RuntimeException('Kakao access token missing: ' . (string) ($tokenRes['body'] ?? ''));
    }

    $userRes = omu_http_request(
        'GET',
        'https://kapi.kakao.com/v2/user/me',
        [],
        ['Authorization: Bearer ' . $accessToken]
    );
    $userJson = is_array($userRes['json'] ?? null) ? $userRes['json'] : [];
    if (($userRes['status'] ?? 0) >= 400 || empty($userJson)) {
        throw new RuntimeException('Kakao user info fetch failed: ' . (string) ($userRes['body'] ?? ''));
    }

    $account = is_array($userJson['kakao_account'] ?? null) ? $userJson['kakao_account'] : [];
    $profile = is_array($account['profile'] ?? null) ? $account['profile'] : [];
    $properties = is_array($userJson['properties'] ?? null) ? $userJson['properties'] : [];

    return [
        'provider' => 'kakao',
        'provider_id' => trim((string) ($userJson['id'] ?? '')),
        'email' => trim((string) ($account['email'] ?? '')),
        'name' => trim((string) ($profile['nickname'] ?? $properties['nickname'] ?? '')),
        'profile_image' => trim((string) ($profile['profile_image_url'] ?? $properties['profile_image'] ?? '')),
    ];
}

function omu_build_naver_profile(string $code, string $state): array
{
    $clientId = omu_setting('NAVER_CLIENT_ID', 'NAVER_CLIENT_ID');
    $clientSecret = omu_setting('NAVER_CLIENT_SECRET', 'NAVER_CLIENT_SECRET');
    $redirectUri = omu_setting('NAVER_REDIRECT_URI', 'NAVER_REDIRECT_URI');
    if ($redirectUri === '') {
        $redirectUri = omu_default_redirect_uri('naver');
    }
    if ($clientId === '' || $clientSecret === '') {
        throw new RuntimeException('Naver OAuth credentials are empty');
    }

    $tokenRes = omu_http_request('GET', 'https://nid.naver.com/oauth2.0/token', [
        'grant_type' => 'authorization_code',
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri' => $redirectUri,
        'code' => $code,
        'state' => $state,
    ]);
    $tokenJson = is_array($tokenRes['json'] ?? null) ? $tokenRes['json'] : [];
    $accessToken = trim((string) ($tokenJson['access_token'] ?? ''));
    if ($accessToken === '') {
        throw new RuntimeException('Naver access token missing: ' . (string) ($tokenRes['body'] ?? ''));
    }

    $userRes = omu_http_request(
        'GET',
        'https://openapi.naver.com/v1/nid/me',
        [],
        ['Authorization: Bearer ' . $accessToken]
    );
    $userJson = is_array($userRes['json'] ?? null) ? $userRes['json'] : [];
    $response = is_array($userJson['response'] ?? null) ? $userJson['response'] : [];
    if (($userRes['status'] ?? 0) >= 400 || empty($response)) {
        throw new RuntimeException('Naver user info fetch failed: ' . (string) ($userRes['body'] ?? ''));
    }

    return [
        'provider' => 'naver',
        'provider_id' => trim((string) ($response['id'] ?? '')),
        'email' => trim((string) ($response['email'] ?? '')),
        'name' => trim((string) ($response['name'] ?? $response['nickname'] ?? '')),
        'profile_image' => trim((string) ($response['profile_image'] ?? '')),
    ];
}

function omu_users_columns(PDO $db): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }

    $columns = [];
    $stmt = $db->query('SHOW COLUMNS FROM users');
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $field = (string) ($row['Field'] ?? '');
        if ($field !== '') {
            $columns[$field] = $row;
        }
    }
    $cache = $columns;
    return $columns;
}

function omu_users_has_column(array $columns, string $field): bool
{
    return array_key_exists($field, $columns);
}

function omu_assign_provider_fields(array &$data, array $columns, string $provider, string $providerId): void
{
    if (omu_users_has_column($columns, 'provider')) {
        $data['provider'] = $provider;
    }
    if (omu_users_has_column($columns, 'social_provider')) {
        $data['social_provider'] = $provider;
    }

    if ($providerId === '') {
        return;
    }

    $providerField = $provider . '_id';
    if (omu_users_has_column($columns, $providerField)) {
        $data[$providerField] = $providerId;
    }
    foreach (['provider_id', 'social_id', 'oauth_id', 'provider_uid'] as $genericField) {
        if (omu_users_has_column($columns, $genericField)) {
            $data[$genericField] = $providerId;
        }
    }
}

function omu_find_user(PDO $db, array $columns, string $email, string $provider, string $providerId): ?array
{
    if ($email !== '' && omu_users_has_column($columns, 'email')) {
        $stmt = $db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($row) && !empty($row)) {
            return $row;
        }
    }

    if ($providerId === '') {
        return null;
    }

    $providerCol = '';
    if (omu_users_has_column($columns, 'provider')) {
        $providerCol = 'provider';
    } elseif (omu_users_has_column($columns, 'social_provider')) {
        $providerCol = 'social_provider';
    }

    $candidateFields = [];
    $providerField = $provider . '_id';
    if (omu_users_has_column($columns, $providerField)) {
        $candidateFields[] = ['field' => $providerField, 'needs_provider' => false];
    }
    foreach (['provider_id', 'social_id', 'oauth_id', 'provider_uid'] as $field) {
        if (omu_users_has_column($columns, $field)) {
            $candidateFields[] = ['field' => $field, 'needs_provider' => ($providerCol !== '')];
        }
    }

    foreach ($candidateFields as $candidate) {
        $field = $candidate['field'];
        $sql = 'SELECT * FROM users WHERE `' . $field . '` = ?';
        $params = [$providerId];
        if (!empty($candidate['needs_provider'])) {
            $sql .= ' AND `' . $providerCol . '` = ?';
            $params[] = $provider;
        }
        $sql .= ' LIMIT 1';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($row) && !empty($row)) {
            return $row;
        }
    }

    return null;
}

function omu_random_password_hash(): string
{
    try {
        $raw = bin2hex(random_bytes(24));
    } catch (Throwable $e) {
        $raw = sha1((string) microtime(true) . '|' . mt_rand());
    }
    return password_hash($raw, PASSWORD_DEFAULT);
}

function omu_type_is_numeric(string $type): bool
{
    $type = strtolower($type);
    return (strpos($type, 'int') !== false)
        || (strpos($type, 'decimal') !== false)
        || (strpos($type, 'float') !== false)
        || (strpos($type, 'double') !== false)
        || (strpos($type, 'bit') !== false);
}

function omu_required_fallback_value(string $field, array $column, string $email, string $name, string $provider, string $providerId)
{
    $type = strtolower((string) ($column['Type'] ?? ''));
    $fieldLower = strtolower($field);

    if ($fieldLower === 'email') {
        if ($email !== '') {
            return $email;
        }
        $suffix = $providerId !== '' ? $providerId : substr(md5((string) microtime(true)), 0, 12);
        return $provider . '_' . $suffix . '@users.omu.local';
    }
    if ($fieldLower === 'name') {
        return $name !== '' ? $name : 'OMU User';
    }
    if ($fieldLower === 'password') {
        return omu_random_password_hash();
    }
    if ($fieldLower === 'provider' || $fieldLower === 'social_provider') {
        return $provider;
    }
    if ($fieldLower === 'created_at' || $fieldLower === 'updated_at' || $fieldLower === 'last_login_at') {
        return date('Y-m-d H:i:s');
    }
    if ($fieldLower === 'role') {
        return 'user';
    }

    if (strpos($type, 'datetime') !== false || strpos($type, 'timestamp') !== false) {
        return date('Y-m-d H:i:s');
    }
    if ($type === 'date') {
        return date('Y-m-d');
    }
    if ($type === 'time') {
        return date('H:i:s');
    }
    if (omu_type_is_numeric($type)) {
        return 0;
    }
    if (preg_match('/^enum\((.*)\)$/i', $type, $m)) {
        if (preg_match("/'((?:[^'\\\\]|\\\\.)*)'/", (string) $m[1], $v)) {
            return stripcslashes((string) $v[1]);
        }
        return '';
    }

    return '';
}

function omu_is_synthetic_email(string $email): bool
{
    $email = strtolower(trim($email));
    return $email !== '' && substr($email, -16) === '@users.omu.local';
}

function omu_create_user(PDO $db, array $columns, array $profile, int $signupCredits): int
{
    $provider = (string) ($profile['provider'] ?? '');
    $providerId = trim((string) ($profile['provider_id'] ?? ''));
    $email = trim((string) ($profile['email'] ?? ''));
    $name = trim((string) ($profile['name'] ?? ''));
    $profileImage = trim((string) ($profile['profile_image'] ?? ''));

    if ($email === '') {
        $suffix = $providerId !== '' ? $providerId : substr(md5((string) microtime(true)), 0, 12);
        $email = $provider . '_' . $suffix . '@users.omu.local';
    }
    if ($name === '') {
        $name = 'OMU User';
    }

    $data = [];
    if (omu_users_has_column($columns, 'email')) {
        $data['email'] = $email;
    }
    if (omu_users_has_column($columns, 'name')) {
        $data['name'] = $name;
    }
    if (omu_users_has_column($columns, 'profile_image') && $profileImage !== '') {
        $data['profile_image'] = $profileImage;
    }
    if (omu_users_has_column($columns, 'password')) {
        $data['password'] = omu_random_password_hash();
    }
    if (omu_users_has_column($columns, 'credits')) {
        $data['credits'] = max(0, $signupCredits);
    }
    if (omu_users_has_column($columns, 'total_songs_created')) {
        $data['total_songs_created'] = 0;
    }
    if (omu_users_has_column($columns, 'email_notifications')) {
        $data['email_notifications'] = 1;
    }
    if (omu_users_has_column($columns, 'marketing_emails')) {
        $data['marketing_emails'] = 0;
    }
    if (omu_users_has_column($columns, 'role')) {
        $data['role'] = 'user';
    }
    $loginStamp = date('Y-m-d H:i:s');
    foreach (['last_login_at', 'last_login', 'logged_in_at'] as $loginField) {
        if (omu_users_has_column($columns, $loginField)) {
            $data[$loginField] = $loginStamp;
        }
    }

    omu_assign_provider_fields($data, $columns, $provider, $providerId);

    foreach ($columns as $field => $meta) {
        if (array_key_exists($field, $data)) {
            continue;
        }

        $extra = strtolower((string) ($meta['Extra'] ?? ''));
        if (strpos($extra, 'auto_increment') !== false) {
            continue;
        }

        $nullable = strtoupper((string) ($meta['Null'] ?? 'YES')) === 'YES';
        $default = $meta['Default'] ?? null;
        if ($nullable || $default !== null) {
            continue;
        }

        $data[$field] = omu_required_fallback_value($field, $meta, $email, $name, $provider, $providerId);
    }

    if (empty($data)) {
        throw new RuntimeException('No user fields available for insert');
    }

    $fields = array_keys($data);
    $placeholders = implode(',', array_fill(0, count($fields), '?'));
    $sql = 'INSERT INTO users (`' . implode('`,`', $fields) . '`) VALUES (' . $placeholders . ')';
    $stmt = $db->prepare($sql);
    $stmt->execute(array_values($data));

    $userId = (int) $db->lastInsertId();
    if ($userId > 0) {
        return $userId;
    }

    if (omu_users_has_column($columns, 'email')) {
        $lookup = $db->prepare('SELECT id FROM users WHERE email = ? ORDER BY id DESC LIMIT 1');
        $lookup->execute([$email]);
        $userId = (int) $lookup->fetchColumn();
        if ($userId > 0) {
            return $userId;
        }
    }

    throw new RuntimeException('Failed to resolve created user id');
}

function omu_update_user(PDO $db, array $columns, array $existing, array $profile): void
{
    $provider = (string) ($profile['provider'] ?? '');
    $providerId = trim((string) ($profile['provider_id'] ?? ''));
    $email = trim((string) ($profile['email'] ?? ''));
    $name = trim((string) ($profile['name'] ?? ''));
    $profileImage = trim((string) ($profile['profile_image'] ?? ''));

    $updates = [];
    $params = [];

    if ($name !== '' && omu_users_has_column($columns, 'name') && $name !== (string) ($existing['name'] ?? '')) {
        $updates[] = '`name` = ?';
        $params[] = $name;
    }

    if ($profileImage !== '' && omu_users_has_column($columns, 'profile_image') && $profileImage !== (string) ($existing['profile_image'] ?? '')) {
        $updates[] = '`profile_image` = ?';
        $params[] = $profileImage;
    }

    if ($email !== '' && omu_users_has_column($columns, 'email')) {
        $existingEmail = trim((string) ($existing['email'] ?? ''));
        $shouldUpdateEmail = ($existingEmail === '' || omu_is_synthetic_email($existingEmail));
        if ($shouldUpdateEmail && $email !== $existingEmail) {
            $updates[] = '`email` = ?';
            $params[] = $email;
        }
    }

    $providerFields = [];
    if (omu_users_has_column($columns, 'provider')) {
        $providerFields[] = 'provider';
    }
    if (omu_users_has_column($columns, 'social_provider')) {
        $providerFields[] = 'social_provider';
    }
    foreach ($providerFields as $field) {
        if ($provider !== '' && $provider !== (string) ($existing[$field] ?? '')) {
            $updates[] = '`' . $field . '` = ?';
            $params[] = $provider;
        }
    }

    if ($providerId !== '') {
        $idFields = [];
        $providerSpecificField = $provider . '_id';
        if (omu_users_has_column($columns, $providerSpecificField)) {
            $idFields[] = $providerSpecificField;
        }
        foreach (['provider_id', 'social_id', 'oauth_id', 'provider_uid'] as $field) {
            if (omu_users_has_column($columns, $field)) {
                $idFields[] = $field;
            }
        }
        foreach ($idFields as $field) {
            if ($providerId !== (string) ($existing[$field] ?? '')) {
                $updates[] = '`' . $field . '` = ?';
                $params[] = $providerId;
            }
        }
    }

    $loginStamp = date('Y-m-d H:i:s');
    foreach (['last_login_at', 'last_login', 'logged_in_at'] as $loginField) {
        if (omu_users_has_column($columns, $loginField)) {
            $updates[] = '`' . $loginField . '` = ?';
            $params[] = $loginStamp;
        }
    }

    if (empty($updates)) {
        return;
    }

    $params[] = (int) ($existing['id'] ?? 0);
    $sql = 'UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = ? LIMIT 1';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
}

function omu_load_user(PDO $db, int $userId): array
{
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $row : [];
}

try {
    $incomingProvider = (string) ($_GET['provider'] ?? '');
    $incomingState = trim((string) ($_GET['state'] ?? ''));
    $provider = omu_detect_provider($incomingProvider, $incomingState);

    if ($provider === '') {
        omu_fail('Unsupported social login provider', 'provider detect failed');
    }

    $providerError = trim((string) ($_GET['error'] ?? ''));
    if ($providerError !== '') {
        $errorDescription = trim((string) ($_GET['error_description'] ?? $_GET['error_reason'] ?? ''));
        omu_fail('Social login was canceled or failed', $providerError . ' ' . $errorDescription);
    }

    $code = trim((string) ($_GET['code'] ?? ''));
    if ($code === '') {
        omu_fail('OAuth code is missing');
    }

    if (!omu_verify_state($provider, $incomingState)) {
        omu_fail('Invalid OAuth state. Please retry login.', 'provider=' . $provider);
    }

    $startedAt = (int) ($_SESSION['oauth_started_at'] ?? 0);
    if ($startedAt > 0 && (time() - $startedAt) > 900) {
        omu_fail('OAuth session expired. Please retry login.');
    }

    if ($provider === 'google') {
        $profile = omu_build_google_profile($code);
    } elseif ($provider === 'kakao') {
        $profile = omu_build_kakao_profile($code);
    } elseif ($provider === 'naver') {
        $profile = omu_build_naver_profile($code, $incomingState);
    } else {
        omu_fail('Unsupported social login provider', 'provider=' . $provider);
    }

    $profile['provider'] = $provider;
    $profile['provider_id'] = trim((string) ($profile['provider_id'] ?? ''));
    $profile['email'] = trim((string) ($profile['email'] ?? ''));
    $profile['name'] = trim((string) ($profile['name'] ?? ''));
    $profile['profile_image'] = trim((string) ($profile['profile_image'] ?? ''));

    if ($profile['provider_id'] === '' && $profile['email'] === '') {
        omu_fail('Unable to identify social account', 'both provider_id and email are empty');
    }

    $db = Database::getInstance()->getConnection();
    $columns = omu_users_columns($db);

    $signupCredits = (int) omu_setting('SIGNUP_WELCOME_CREDITS', 'SIGNUP_WELCOME_CREDITS');
    if ($signupCredits < 0) {
        $signupCredits = 0;
    }

    $existingUser = omu_find_user($db, $columns, $profile['email'], $provider, $profile['provider_id']);
    $isNewUser = false;
    if (is_array($existingUser) && !empty($existingUser)) {
        omu_update_user($db, $columns, $existingUser, $profile);
        $userId = (int) ($existingUser['id'] ?? 0);
    } else {
        $userId = omu_create_user($db, $columns, $profile, $signupCredits);
        $isNewUser = true;
    }

    if ($userId <= 0) {
        omu_fail('Failed to resolve user account', 'user_id <= 0 after upsert');
    }

    $user = omu_load_user($db, $userId);
    if (empty($user)) {
        omu_fail('Failed to load user account after login', 'user row empty');
    }

    $userName = trim((string) ($user['name'] ?? $profile['name'] ?? ''));
    if ($userName === '') {
        $userName = 'OMU User';
    }
    $userEmail = trim((string) ($user['email'] ?? $profile['email'] ?? ''));
    $userProfileImage = trim((string) ($user['profile_image'] ?? $profile['profile_image'] ?? ''));
    $userCredits = (int) ($user['credits'] ?? 0);

    if ($isNewUser && class_exists('InviteService')) {
        $inviteRef = trim((string) ($_SESSION['pending_invite_ref'] ?? ($_COOKIE['omu_invite_ref'] ?? '')));
        if ($inviteRef !== '' && InviteService::isValidCode($inviteRef)) {
            try {
                InviteService::attributeSignupByCode($db, $userId, $inviteRef, [
                    'session_id' => session_id(),
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                    'meta_json' => ['source' => 'social_login', 'provider' => $provider],
                ]);
            } catch (Throwable $inviteError) {
                omu_auth_log('Invite attribution failed', [
                    'user_id' => $userId,
                    'ref' => $inviteRef,
                    'error' => $inviteError->getMessage(),
                ]);
            }
        }
    }

    if ($isNewUser && $userEmail !== '' && filter_var($userEmail, FILTER_VALIDATE_EMAIL) && !omu_is_synthetic_email($userEmail)) {
        try {
            EmailService::sendTemplate('user_signup_welcome', $userEmail, [
                'user_name' => $userName,
            ], [
                'source' => 'social_login',
                'provider' => $provider,
                'user_id' => $userId,
            ]);
        } catch (Throwable $mailError) {
            omu_auth_log('Welcome email send failed', [
                'user_id' => $userId,
                'email' => $userEmail,
                'error' => $mailError->getMessage(),
            ]);
        }
    }

    unset(
        $_SESSION['admin_logged_in'],
        $_SESSION['admin_id'],
        $_SESSION['admin_email'],
        $_SESSION['admin_name'],
        $_SESSION['admin_user_id'],
        $_SESSION['admin_user_name'],
        $_SESSION['admin_user_email']
    );

    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $userName;
    $_SESSION['user_email'] = $userEmail;
    $_SESSION['user_credits'] = $userCredits;
    if ($userProfileImage !== '') {
        $_SESSION['user_profile_image'] = $userProfileImage;
    } else {
        unset($_SESSION['user_profile_image']);
    }

    unset($_SESSION['pending_invite_ref'], $_SESSION['auth_error_message']);
    @setcookie('omu_invite_ref', '', time() - 3600, '/');
    omu_clear_oauth_session();

    omu_auth_log('Social login success', [
        'provider' => $provider,
        'user_id' => $userId,
        'is_new' => $isNewUser ? 1 : 0,
    ]);

    omu_redirect('/studio/explore.php');
} catch (Throwable $e) {
    omu_fail('Social login processing failed', $e->getMessage());
}
