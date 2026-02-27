<?php
/**
 * OMU - Notifications API
 */
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../app/Core/Database.php';

$action = $_GET['action'] ?? '';

try {
    $db = Database::getInstance()->getConnection();
    $userId = intval($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
    $isAdminLoggedIn = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

    // Fallback for admin sessions where only email was preserved.
    if ($userId <= 0 && $isAdminLoggedIn && !empty($_SESSION['admin_email'])) {
        $adminLookup = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $adminLookup->execute([$_SESSION['admin_email']]);
        $userId = intval($adminLookup->fetchColumn() ?: 0);
    }

    if ($userId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Login required']);
        exit;
    }

    // Auto-create table if not exists (Internal check)
    $db->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type VARCHAR(20) DEFAULT 'info',
        title VARCHAR(255) NOT NULL,
        message TEXT,
        thumbnail_url VARCHAR(512) DEFAULT NULL,
        link VARCHAR(255),
        is_read TINYINT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_read (user_id, is_read),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Backward compatibility for existing DBs
    try {
        $db->query("SELECT thumbnail_url FROM notifications LIMIT 1");
    } catch (Exception $e) {
        $db->exec("ALTER TABLE notifications ADD COLUMN thumbnail_url VARCHAR(512) DEFAULT NULL AFTER message");
    }

    switch ($action) {
        case 'list':
            $limit = intval($_GET['limit'] ?? 20);
            $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = :userId ORDER BY created_at DESC LIMIT :limit");
            $stmt->bindValue(':userId', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            echo json_encode(['success' => true, 'notifications' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'unread_count':
            $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
            $stmt->execute([$userId]);
            echo json_encode(['success' => true, 'count' => intval($stmt->fetchColumn())]);
            break;

        case 'read':
            $id = intval($_GET['id'] ?? 0);
            if ($id) {
                $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
                $stmt->execute([$id, $userId]);
            }
            echo json_encode(['success' => true]);
            break;

        case 'read_all':
            $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
            $stmt->execute([$userId]);
            echo json_encode(['success' => true]);
            break;

        case 'add_test': // For testing
            $stmt = $db->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'info', '테스트 알림', '알림 시스템이 활성화되었습니다.')");
            $stmt->execute([$userId]);
            echo json_encode(['success' => true]);
            break;

        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
