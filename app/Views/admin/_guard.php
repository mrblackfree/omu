<?php
// Admin view access guard (prevents non-admin members from direct access)
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

$isAdminSession = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$isNormalUserSession = isset($_SESSION['user_id']) && !$isAdminSession;
$allowGuest = defined('OMU_ADMIN_ALLOW_GUEST') && OMU_ADMIN_ALLOW_GUEST === true;

if (!$isAdminSession && ($isNormalUserSession || !$allowGuest)) {
    http_response_code(403);
    header('Location: /?error=admin_only');
    exit;
}
