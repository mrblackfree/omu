<?php
require_once __DIR__ . '/../../load_env.php';
require_once __DIR__ . '/../../app/Core/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    $db->exec("
        CREATE TABLE IF NOT EXISTS community_announcements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            is_pinned TINYINT(1) DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            author_id INT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "Table community_announcements: OK\n";

    $db->exec("
        CREATE TABLE IF NOT EXISTS community_inquiries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            user_name VARCHAR(100) DEFAULT '',
            user_email VARCHAR(255) DEFAULT '',
            category VARCHAR(50) DEFAULT 'general',
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            status VARCHAR(20) DEFAULT 'pending',
            admin_reply TEXT DEFAULT NULL,
            admin_replied_at DATETIME DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "Table community_inquiries: OK\n";

    echo "Migration completed successfully!\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
