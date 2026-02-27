<?php

if (!function_exists('studio_creation_bootstrap')) {
    function studio_creation_bootstrap(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }

        if (!headers_sent()) {
            header('Content-Type: text/html; charset=UTF-8');
        }

        require_once __DIR__ . '/../../load_env.php';
        require_once __DIR__ . '/../../public/includes/seo_meta.php';

        $isLoggedIn = isset($_SESSION['user_id']) || isset($_SESSION['admin_logged_in']);
        $userName = $_SESSION['user_email'] ?? $_SESSION['admin_email'] ?? 'Guest';
        $isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
        $sessionUserId = $_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? null;

        require_once __DIR__ . '/../../app/Core/Database.php';
        require_once __DIR__ . '/studio_layout.php';

        $user = [];
        $userCredits = 0;
        $sidebarSongs = [];

        if ($sessionUserId) {
            try {
                $db = Database::getInstance()->getConnection();
                $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([(int) $sessionUserId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
                if (!empty($user)) {
                    $userName = (string) ($user['name'] ?? $userName);
                    $userCredits = (int) ($user['credits'] ?? 0);
                }
            } catch (Exception $e) {
                // Ignore user bootstrap failures to keep page accessible.
            }
        }

        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->query(
                "SELECT s.*, u.name AS user_name
                 FROM user_songs s
                 LEFT JOIN users u ON s.user_id = u.id
                 WHERE s.is_public = 1
                 ORDER BY s.created_at DESC
                 LIMIT 8"
            );
            $sidebarSongs = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (Exception $e) {
            // Ignore sidebar fetch failures.
        }

        return [
            'user' => $user,
            'userName' => $userName,
            'userCredits' => $userCredits,
            'sidebarSongs' => $sidebarSongs,
            'isLoggedIn' => $isLoggedIn,
            'isAdmin' => $isAdmin,
        ];
    }
}


