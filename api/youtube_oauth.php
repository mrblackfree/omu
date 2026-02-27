<?php
/**
 * YouTube OAuth connect/disconnect callback endpoint
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/PremiumFeatureService.php';
require_once __DIR__ . '/../app/Core/YouTubeIntegrationService.php';

function ytOAuthUser(): array
{
    $userId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
    $isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    return [$userId, $isAdmin];
}

function ytOAuthRedirect(string $status, string $message = ''): void
{
    $query = ['yt_oauth' => $status];
    if (trim($message) !== '') {
        $query['yt_msg'] = $message;
    }
    $url = '/studio/premium_tools.php?' . http_build_query($query);
    header('Location: ' . $url);
    exit;
}

function ytOAuthRequireAccess(PDO $db, int $userId, bool $isAdmin): void
{
    if ($userId <= 0) {
        ytOAuthRedirect('error', '로그인이 필요합니다.');
    }
    if ($isAdmin) {
        return;
    }
    if (!PremiumFeatureService::isPaidUser($db, $userId)) {
        ytOAuthRedirect('error', '프리미엄 사용자만 유튜브 연동을 사용할 수 있습니다.');
    }
}

[$userId, $isAdmin] = ytOAuthUser();
$db = Database::getInstance()->getConnection();
PremiumFeatureService::bootstrap($db);
ytOAuthRequireAccess($db, $userId, $isAdmin);

$config = YouTubeIntegrationService::getGoogleOAuthConfig();
$clientId = trim((string) ($config['client_id'] ?? ''));
$clientSecret = trim((string) ($config['client_secret'] ?? ''));
$redirectUri = trim((string) ($config['redirect_uri'] ?? ''));

if ($clientId === '' || $clientSecret === '') {
    ytOAuthRedirect('error', 'Google OAuth 설정이 비어 있습니다. 관리자 페이지에서 GOOGLE_CLIENT_ID/SECRET을 설정해 주세요.');
}

$action = trim((string) ($_GET['action'] ?? ''));
$incomingCode = trim((string) ($_GET['code'] ?? ''));
$incomingState = trim((string) ($_GET['state'] ?? ''));
$incomingError = trim((string) ($_GET['error'] ?? ''));

if ($action === 'disconnect') {
    try {
        YouTubeIntegrationService::disconnect($db, $userId);
        ytOAuthRedirect('disconnected', '유튜브 계정 연결이 해제되었습니다.');
    } catch (Throwable $e) {
        ytOAuthRedirect('error', '연결 해제 중 오류가 발생했습니다: ' . $e->getMessage());
    }
}

if ($incomingError !== '') {
    $desc = trim((string) ($_GET['error_description'] ?? $incomingError));
    ytOAuthRedirect('error', '구글 인증이 취소되었거나 실패했습니다: ' . $desc);
}

$isCallback = ($incomingCode !== '' || $incomingState !== '');
if (!$isCallback) {
    $state = bin2hex(random_bytes(32));
    $_SESSION['youtube_oauth_state'] = $state;
    $_SESSION['youtube_oauth_user_id'] = $userId;
    $_SESSION['youtube_oauth_started_at'] = time();

    $params = [
        'client_id' => $clientId,
        'redirect_uri' => $redirectUri,
        'response_type' => 'code',
        'scope' => implode(' ', [
            'https://www.googleapis.com/auth/youtube.upload',
            'https://www.googleapis.com/auth/youtube.readonly',
        ]),
        'access_type' => 'offline',
        'include_granted_scopes' => 'true',
        'prompt' => 'consent',
        'state' => $state,
    ];
    $authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    header('Location: ' . $authUrl);
    exit;
}

$sessionState = trim((string) ($_SESSION['youtube_oauth_state'] ?? ''));
$sessionUserId = (int) ($_SESSION['youtube_oauth_user_id'] ?? 0);
$startedAt = (int) ($_SESSION['youtube_oauth_started_at'] ?? 0);

unset($_SESSION['youtube_oauth_state'], $_SESSION['youtube_oauth_user_id'], $_SESSION['youtube_oauth_started_at']);

if ($incomingCode === '') {
    ytOAuthRedirect('error', '인증 코드가 없습니다.');
}
if ($sessionState === '' || !hash_equals($sessionState, $incomingState)) {
    ytOAuthRedirect('error', '인증 상태 값이 일치하지 않습니다. 다시 시도해 주세요.');
}
if ($sessionUserId <= 0 || $sessionUserId !== $userId) {
    ytOAuthRedirect('error', '인증 세션이 만료되었거나 사용자 정보가 다릅니다.');
}
if ($startedAt > 0 && (time() - $startedAt) > 1200) {
    ytOAuthRedirect('error', '인증 시간이 만료되었습니다. 다시 연결해 주세요.');
}

try {
    $token = YouTubeIntegrationService::exchangeAuthCode($config, $incomingCode, $redirectUri);
    $accessToken = trim((string) ($token['access_token'] ?? ''));
    if ($accessToken === '') {
        throw new Exception('Access token 발급에 실패했습니다.');
    }

    $existing = YouTubeIntegrationService::getConnection($db, $userId) ?: [];
    $refreshToken = trim((string) ($token['refresh_token'] ?? ''));
    if ($refreshToken === '') {
        $refreshToken = trim((string) ($existing['refresh_token'] ?? ''));
    }

    $expiresIn = (int) ($token['expires_in'] ?? 3600);
    if ($expiresIn <= 0) {
        $expiresIn = 3600;
    }
    $expiresAt = date('Y-m-d H:i:s', time() + $expiresIn);

    $channelId = '';
    $channelTitle = '';
    try {
        $meta = YouTubeIntegrationService::fetchMyChannelMeta($accessToken);
        $channelId = trim((string) ($meta['channel_id'] ?? ''));
        $channelTitle = trim((string) ($meta['channel_title'] ?? ''));
    } catch (Throwable $metaError) {
        $channelId = trim((string) ($existing['channel_id'] ?? ''));
        $channelTitle = trim((string) ($existing['channel_title'] ?? ''));
    }

    YouTubeIntegrationService::saveConnection($db, $userId, [
        'access_token' => $accessToken,
        'refresh_token' => $refreshToken,
        'scope_text' => trim((string) ($token['scope'] ?? '')),
        'token_expires_at' => $expiresAt,
        'channel_id' => $channelId,
        'channel_title' => $channelTitle,
        'api_key' => trim((string) ($existing['api_key'] ?? '')),
    ]);

    ytOAuthRedirect('connected', '유튜브 계정 연결이 완료되었습니다.');
} catch (Throwable $e) {
    ytOAuthRedirect('error', '유튜브 OAuth 처리 중 오류가 발생했습니다: ' . $e->getMessage());
}

