<?php
/**
 * Community API - Inquiries (문의하기)
 * GET: List user's own inquiries (user) or all inquiries (admin)
 * POST: Create inquiry (logged-in users)
 * PUT: Admin reply / update status
 * DELETE: Admin delete
 */

ini_set('display_errors', '0');
error_reporting(E_ALL);
if (!ob_get_level()) {
    ob_start();
}

if (session_status() === PHP_SESSION_NONE) {
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params(0, '/', '', $isHttps, true);
    }
    session_start();
}

require_once __DIR__ . '/../../load_env.php';
require_once __DIR__ . '/../../app/Core/Database.php';

function inquiries_json_response(array $payload, int $statusCode = 200): void
{
    if (ob_get_length()) {
        ob_clean();
    }
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
    }
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        $json = json_encode(['success' => false, 'error' => 'JSON encode failure'], JSON_UNESCAPED_UNICODE);
    }
    echo $json !== false ? $json : '{"success":false,"error":"Unknown response error"}';
    exit;
}

function inquiries_ensure_schema(PDO $db): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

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

    inquiries_ensure_column(
        $db,
        'community_inquiries',
        'user_name',
        "ALTER TABLE community_inquiries ADD COLUMN user_name VARCHAR(100) DEFAULT ''"
    );
    inquiries_ensure_column(
        $db,
        'community_inquiries',
        'user_email',
        "ALTER TABLE community_inquiries ADD COLUMN user_email VARCHAR(255) DEFAULT ''"
    );
    inquiries_ensure_column(
        $db,
        'community_inquiries',
        'category',
        "ALTER TABLE community_inquiries ADD COLUMN category VARCHAR(50) DEFAULT 'general'"
    );
    inquiries_ensure_column(
        $db,
        'community_inquiries',
        'status',
        "ALTER TABLE community_inquiries ADD COLUMN status VARCHAR(20) DEFAULT 'pending'"
    );
    inquiries_ensure_column(
        $db,
        'community_inquiries',
        'admin_reply',
        "ALTER TABLE community_inquiries ADD COLUMN admin_reply TEXT DEFAULT NULL"
    );
    inquiries_ensure_column(
        $db,
        'community_inquiries',
        'admin_replied_at',
        "ALTER TABLE community_inquiries ADD COLUMN admin_replied_at DATETIME DEFAULT NULL"
    );
    inquiries_ensure_column(
        $db,
        'community_inquiries',
        'created_at',
        "ALTER TABLE community_inquiries ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP"
    );
    inquiries_ensure_column(
        $db,
        'community_inquiries',
        'updated_at',
        "ALTER TABLE community_inquiries ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
    );

    $ensured = true;
}

function inquiries_ensure_column(PDO $db, string $table, string $column, string $alterSql): void
{
    if (inquiries_table_has_column($db, $table, $column)) {
        return;
    }
    $db->exec($alterSql);
}

function inquiries_table_has_column(PDO $db, string $table, string $column): bool
{
    $stmt = $db->prepare("
        SELECT COUNT(*)
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
    ");
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$userId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
$isLoggedIn = $userId > 0 || $isAdmin;

if (!$isLoggedIn) {
    inquiries_json_response(['success' => false, 'error' => '로그인이 필요합니다.'], 401);
}

try {
    $db = Database::getInstance()->getConnection();
    inquiries_ensure_schema($db);

    switch ($method) {
        case 'GET':
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $limit = min(50, max(1, (int) ($_GET['limit'] ?? 20)));
            $offset = ($page - 1) * $limit;
            $status = trim((string) ($_GET['status'] ?? ''));

            if ($isAdmin) {
                $where = '1=1';
                $params = [];
                if ($status !== '') {
                    $where .= ' AND status = :status';
                    $params[':status'] = $status;
                }

                $countStmt = $db->prepare("SELECT COUNT(*) FROM community_inquiries WHERE {$where}");
                $countStmt->execute($params);
                $total = (int) $countStmt->fetchColumn();

                $stmt = $db->prepare("
                    SELECT id, user_id, user_name, user_email, category, title, content, status,
                           admin_reply, admin_replied_at, created_at, updated_at
                    FROM community_inquiries
                    WHERE {$where}
                    ORDER BY
                        CASE status
                            WHEN 'pending' THEN 0
                            WHEN 'in_progress' THEN 1
                            WHEN 'resolved' THEN 2
                            WHEN 'closed' THEN 3
                            ELSE 9
                        END,
                        created_at DESC
                    LIMIT :limit OFFSET :offset
                ");
                foreach ($params as $k => $v) {
                    $stmt->bindValue($k, $v);
                }
                $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmt->execute();
            } else {
                $countStmt = $db->prepare("SELECT COUNT(*) FROM community_inquiries WHERE user_id = :uid");
                $countStmt->execute([':uid' => $userId]);
                $total = (int) $countStmt->fetchColumn();

                $stmt = $db->prepare("
                    SELECT id, category, title, content, status, admin_reply, admin_replied_at, created_at
                    FROM community_inquiries
                    WHERE user_id = :uid
                    ORDER BY created_at DESC
                    LIMIT :limit OFFSET :offset
                ");
                $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
                $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmt->execute();
            }

            inquiries_json_response([
                'success' => true,
                'inquiries' => $stmt->fetchAll(PDO::FETCH_ASSOC),
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
            ]);
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $category = trim((string) ($input['category'] ?? 'general'));
            $title = trim((string) ($input['title'] ?? ''));
            $content = trim((string) ($input['content'] ?? ''));

            if ($title === '' || $content === '') {
                inquiries_json_response(['success' => false, 'error' => '제목과 내용을 입력해주세요.'], 400);
            }

            $userName = (string) ($_SESSION['user_name'] ?? $_SESSION['user_email'] ?? $_SESSION['admin_email'] ?? '');
            $userEmail = (string) ($_SESSION['user_email'] ?? $_SESSION['admin_email'] ?? '');
            $uid = $userId;

            if ($uid > 0) {
                $userStmt = $db->prepare("SELECT name, email FROM users WHERE id = ? LIMIT 1");
                $userStmt->execute([$uid]);
                $userRow = $userStmt->fetch(PDO::FETCH_ASSOC);
                if ($userRow) {
                    $userName = (string) ($userRow['name'] ?? $userName);
                    $userEmail = (string) ($userRow['email'] ?? $userEmail);
                }
            }

            $stmt = $db->prepare("
                INSERT INTO community_inquiries (user_id, user_name, user_email, category, title, content)
                VALUES (:uid, :uname, :uemail, :category, :title, :content)
            ");
            $stmt->execute([
                ':uid' => $uid,
                ':uname' => $userName,
                ':uemail' => $userEmail,
                ':category' => $category,
                ':title' => $title,
                ':content' => $content,
            ]);

            inquiries_json_response(['success' => true, 'id' => $db->lastInsertId()]);
            break;

        case 'PUT':
            if (!$isAdmin) {
                inquiries_json_response(['success' => false, 'error' => '관리자 권한이 필요합니다.'], 403);
            }

            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $id = (int) ($input['id'] ?? 0);
            $status = trim((string) ($input['status'] ?? ''));
            $adminReply = trim((string) ($input['admin_reply'] ?? ''));

            if ($id <= 0) {
                inquiries_json_response(['success' => false, 'error' => 'ID를 확인해주세요.'], 400);
            }

            $sets = [];
            $params = [':id' => $id];
            if ($status !== '') {
                $sets[] = 'status = :status';
                $params[':status'] = $status;
            }
            if ($adminReply !== '') {
                $sets[] = 'admin_reply = :admin_reply';
                $sets[] = 'admin_replied_at = NOW()';
                $params[':admin_reply'] = $adminReply;
            }

            if (!$sets) {
                inquiries_json_response(['success' => false, 'error' => '변경할 내용이 없습니다.'], 400);
            }

            $sql = "UPDATE community_inquiries SET " . implode(', ', $sets) . " WHERE id = :id";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);

            inquiries_json_response(['success' => true]);
            break;

        case 'DELETE':
            if (!$isAdmin) {
                inquiries_json_response(['success' => false, 'error' => '관리자 권한이 필요합니다.'], 403);
            }

            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                inquiries_json_response(['success' => false, 'error' => 'ID를 확인해주세요.'], 400);
            }

            $stmt = $db->prepare("DELETE FROM community_inquiries WHERE id = :id");
            $stmt->execute([':id' => $id]);
            inquiries_json_response(['success' => true]);
            break;

        default:
            inquiries_json_response(['success' => false, 'error' => 'Method not allowed'], 405);
    }
} catch (Throwable $e) {
    inquiries_json_response(['success' => false, 'error' => $e->getMessage()], 500);
}
