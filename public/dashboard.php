<?php
/**
 * Legacy public dashboard entry.
 * Redirect authenticated users to the active Studio dashboard.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_id']) || isset($_SESSION['admin_logged_in']);
if (!$isLoggedIn) {
    header('Location: /public/');
    exit;
}

header('Location: /studio/');
exit;
