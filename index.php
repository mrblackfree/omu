<?php
/**
 * OMU - Main Router
 * 모든 요청은 이곳을 통과하여 적절한 엔트리 포인트로 분기됩니다.
 */

// 요청 URI 파싱
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);

if (preg_match('#^/i/([A-Za-z0-9]{6,24})/?$#', $path, $inviteMatch)) {
    $_GET['ref'] = $inviteMatch[1];
    require_once __DIR__ . '/public/index.php';
    exit;
}

if ($path === '/robots.txt') {
    require_once __DIR__ . '/public/robots.php';
    exit;
}

if ($path === '/sitemap.xml') {
    require_once __DIR__ . '/public/sitemap.php';
    exit;
}

// 디버그 로그 (문제 해결 후 제거)
// error_log("OMU Router: path = " . $path);

// 1. API 라우팅 (/api/로 시작하는 경우)
// 1. API 라우팅 (/api/로 시작하는 경우)
if (preg_match('#^/api/([a-zA-Z0-9_\-/]+\.php)#', $path, $matches)) {
    // 경로 구분자 통일 (Windows 호환성)
    $relativePath = str_replace('/', DIRECTORY_SEPARATOR, '/api/' . $matches[1]);
    $apiFile = __DIR__ . $relativePath;
    
    // 상위 디렉토리 접근 방지
    if (strpos($matches[1], '..') !== false) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Forbidden']);
        exit;
    }
    
    if (file_exists($apiFile)) {
        require_once $apiFile;
        exit;
    } else {
        // 파일이 없을 경우 404 (JSON 응답)
        // 하지만 브라우저에서 직접 접근 시 404 페이지가 뜰 수 있음
        http_response_code(404);
        // header('Content-Type: application/json'); // JSON 강제 제거 (브라우저 접근 고려)
        echo "API endpoint not found: " . htmlspecialchars($matches[1]);
        exit;
    }
}

// 1-b. API 라우팅 (.php 없이 접근하는 경우)
if (preg_match('#^/api/([a-zA-Z0-9_\-/]+)$#', $path, $matches)) {
    $apiFile = __DIR__ . '/api/' . $matches[1] . '.php';
    
    if (strpos($matches[1], '..') !== false) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Forbidden']);
        exit;
    }
    
    if (file_exists($apiFile)) {
        require_once $apiFile;
        exit;
    }
}

// 2. 관리자 페이지 라우팅 (/omu-admin 또는 /master)
if (preg_match('#^/(omu-admin|master)#', $path)) {
    require_once __DIR__ . '/omu-admin/index.php';
    exit;
}

// 3. 스튜디오 라우팅 (/studio)
if (preg_match('#^/studio(/.*)?$#', $path, $matches)) {
    $studioPath = $matches[1] ?? '';
    
    // library.php 라우팅
    if ($studioPath === '/library.php' || $studioPath === '/library') {
        require_once __DIR__ . '/studio/library.php';
        exit;
    }
    
    // 기본 스튜디오 페이지
    require_once __DIR__ . '/studio/index.php';
    exit;
}

// 4. 정적 파일 체크 (images, css, js 등)
$staticExtensions = ['ico', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'css', 'js', 'woff', 'woff2', 'ttf', 'eot', 'mp3', 'mp4', 'webp'];
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

if (in_array($ext, $staticExtensions)) {
    $filePath = __DIR__ . $path;
    if (file_exists($filePath)) {
        $mimeTypes = [
            'ico' => 'image/x-icon',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'css' => 'text/css',
            'js' => 'application/javascript',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'mp3' => 'audio/mpeg',
            'mp4' => 'video/mp4',
            'webp' => 'image/webp',
        ];
        header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
        readfile($filePath);
        exit;
    }
}

// 5. 그 외 모든 요청은 공개(Public) 페이지로 연결
require_once __DIR__ . '/public/index.php';
