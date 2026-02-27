<?php
/**
 * OMU - Admin Panel Entry Point
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../app/Controllers/Admin/DashboardController.php';

$isAdminLoggedIn = !empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$requestedPage = trim((string) ($_GET['page'] ?? ''));
$page = $requestedPage !== '' ? $requestedPage : ($isAdminLoggedIn ? 'dashboard' : 'login');

$publicPages = ['login', 'authenticate'];
if (!$isAdminLoggedIn && !in_array($page, $publicPages, true)) {
    header('Location: /omu-admin/?page=login');
    exit;
}

$controller = new DashboardController();
$routes = [
    'login' => 'login',
    'authenticate' => 'authenticate',
    'logout' => 'logout',
    'dashboard' => 'index',
    'categories' => 'categories',
    'users' => 'users',
    'credits' => 'credits',
    'subscriptions' => 'subscriptions',
    'settings' => 'settings',
    'seo_settings' => 'seoSettings',
    'studio_modal_notice' => 'studioModalNotice',
    'payment_settings' => 'paymentSettings',
    'email_settings' => 'emailSettings',
    'samples' => 'samples',
    'songs' => 'songs',
    'playlists' => 'playlists',
    'legal' => 'legal',
];

if (!isset($routes[$page])) {
    $page = $isAdminLoggedIn ? 'dashboard' : 'login';
}

$method = $routes[$page];
$controller->{$method}();
