<?php
/**
 * OMU - Social Login Driver
 * Google, Kakao, Naver 로그인 처리 핸들러
 */
session_start();

$inviteRefCookieName = 'omu_invite_ref';
$incomingInviteRef = trim((string) ($_GET['ref'] ?? ''));
if ($incomingInviteRef !== '' && preg_match('/^[A-Za-z0-9]{1,24}$/', $incomingInviteRef)) {
    $_SESSION['pending_invite_ref'] = $incomingInviteRef;
    setcookie($inviteRefCookieName, $incomingInviteRef, [
        'expires' => time() + (86400 * 30),
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
} elseif (empty($_SESSION['pending_invite_ref'])) {
    $cookieInviteRef = trim((string) ($_COOKIE[$inviteRefCookieName] ?? ''));
    if ($cookieInviteRef !== '' && preg_match('/^[A-Za-z0-9]{1,24}$/', $cookieInviteRef)) {
        $_SESSION['pending_invite_ref'] = $cookieInviteRef;
    }
}

// 에러 디버깅 (배포 시 제거)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 환경 변수 로드
$envPath = __DIR__ . '/../../load_env.php';
if (file_exists($envPath)) {
    require_once $envPath;
} else {
    die("Error: load_env.php not found");
}

// Settings 클래스 로드 시도 (Optional)
$useSettings = false;
$settingsPath = __DIR__ . '/../../app/Core/Settings.php';
if (file_exists($settingsPath)) {
    try {
        include_once $settingsPath;
        if (class_exists('Settings')) {
            $useSettings = true;
        }
    } catch (Throwable $e) {
        // Settings 로드 실패 무시
        error_log("Settings load failed: " . $e->getMessage());
    }
}

$provider = $_GET['provider'] ?? '';

if (!function_exists('omu_generate_oauth_state')) {
    function omu_generate_oauth_state(string $provider): string
    {
        try {
            $state = bin2hex(random_bytes(16));
        } catch (Throwable $e) {
            $state = sha1($provider . '|' . microtime(true) . '|' . mt_rand());
        }
        $_SESSION['oauth_login_provider'] = $provider;
        $_SESSION['oauth_state_' . $provider] = $state;
        $_SESSION['oauth_started_at'] = time();
        return $state;
    }
}

if ($provider === 'google') {
    // Google OAuth
    $clientId = ($useSettings ? Settings::get('GOOGLE_CLIENT_ID') : '') ?: getenv('GOOGLE_CLIENT_ID');
    $redirectUri = ($useSettings ? Settings::get('GOOGLE_REDIRECT_URI') : '') ?: getenv('GOOGLE_REDIRECT_URI');
    
    // Default Redirect URI if empty
    if (empty($redirectUri)) {
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
        $redirectUri = $protocol . $_SERVER['HTTP_HOST'] . '/api/auth/callback.php?provider=google';
    }
    
    if (!$clientId) {
        die('Google Client ID가 설정되지 않았습니다. 관리자 페이지 또는 .env 파일을 확인해주세요.');
    }
    
    $params = [
        'client_id' => $clientId,
        'redirect_uri' => $redirectUri,
        'response_type' => 'code',
        'scope' => 'email profile openid',
        'access_type' => 'online',
        'state' => omu_generate_oauth_state('google')
    ];
    
    $loginUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    header('Location: ' . $loginUrl);
    exit;
    
} elseif ($provider === 'kakao') {
    // Kakao OAuth
    $clientId = ($useSettings ? Settings::get('KAKAO_CLIENT_ID') : '') ?: getenv('KAKAO_CLIENT_ID');
    $redirectUri = ($useSettings ? Settings::get('KAKAO_REDIRECT_URI') : '') ?: getenv('KAKAO_REDIRECT_URI');
    
    if (empty($redirectUri)) {
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
        $redirectUri = $protocol . $_SERVER['HTTP_HOST'] . '/api/auth/callback.php?provider=kakao';
    }
    
    if (!$clientId) {
        die('Kakao Client ID가 설정되지 않았습니다. 관리자 페이지 또는 .env 파일을 확인해주세요.');
    }
    
    $params = [
        'client_id' => $clientId,
        'redirect_uri' => $redirectUri,
        'response_type' => 'code',
        'scope' => 'account_email profile_nickname profile_image',
        'state' => omu_generate_oauth_state('kakao')
    ];
    
    $loginUrl = 'https://kauth.kakao.com/oauth/authorize?' . http_build_query($params);
    header('Location: ' . $loginUrl);
    exit;
    
} elseif ($provider === 'naver') {
    // Naver OAuth
    $clientId = ($useSettings ? Settings::get('NAVER_CLIENT_ID') : '') ?: getenv('NAVER_CLIENT_ID');
    $redirectUri = ($useSettings ? Settings::get('NAVER_REDIRECT_URI') : '') ?: getenv('NAVER_REDIRECT_URI');
    
    if (empty($redirectUri)) {
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
        $redirectUri = $protocol . $_SERVER['HTTP_HOST'] . '/api/auth/callback.php?provider=naver';
    }
    
    if (!$clientId) {
        die('Naver Client ID가 설정되지 않았습니다. 관리자 페이지 또는 .env 파일을 확인해주세요.');
    }
    
    // Naver requires 'state'
    $state = omu_generate_oauth_state('naver');
    $_SESSION['naver_state'] = $state;
    
    $params = [
        'client_id' => $clientId,
        'redirect_uri' => $redirectUri,
        'response_type' => 'code',
        'state' => $state
    ];
    
    $loginUrl = 'https://nid.naver.com/oauth2.0/authorize?' . http_build_query($params);
    header('Location: ' . $loginUrl);
    exit;
    
} else {
    http_response_code(400);
    die('지원하지 않는 로그인 방식입니다.');
}
