<?php
/**
 * Community API - Announcements
 * GET: List announcements (public)
 * POST: Create announcement (admin only)
 * PUT: Update announcement (admin only)
 * DELETE: Delete announcement (admin only)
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

function announcements_json_response(array $payload, int $statusCode = 200): void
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

function announcements_ensure_schema(PDO $db): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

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

    announcements_ensure_column(
        $db,
        'community_announcements',
        'is_pinned',
        "ALTER TABLE community_announcements ADD COLUMN is_pinned TINYINT(1) DEFAULT 0"
    );
    announcements_ensure_column(
        $db,
        'community_announcements',
        'is_active',
        "ALTER TABLE community_announcements ADD COLUMN is_active TINYINT(1) DEFAULT 1"
    );
    announcements_ensure_column(
        $db,
        'community_announcements',
        'author_id',
        "ALTER TABLE community_announcements ADD COLUMN author_id INT DEFAULT NULL"
    );
    announcements_ensure_column(
        $db,
        'community_announcements',
        'created_at',
        "ALTER TABLE community_announcements ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP"
    );
    announcements_ensure_column(
        $db,
        'community_announcements',
        'updated_at',
        "ALTER TABLE community_announcements ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
    );

    $ensured = true;
}

function announcements_seed_defaults(PDO $db): void
{
    static $seeded = false;
    if ($seeded) {
        return;
    }

    $defaults = announcements_default_items();
    $existsStmt = $db->prepare("SELECT id FROM community_announcements WHERE title = :title LIMIT 1");
    $insertStmt = $db->prepare("
        INSERT INTO community_announcements (title, content, is_pinned, is_active, author_id)
        VALUES (:title, :content, :is_pinned, 1, NULL)
    ");

    foreach ($defaults as $item) {
        $title = (string) ($item['title'] ?? '');
        $content = (string) ($item['content'] ?? '');
        if ($title === '' || $content === '') {
            continue;
        }

        $existsStmt->execute([':title' => $title]);
        if ($existsStmt->fetchColumn()) {
            continue;
        }

        $insertStmt->execute([
            ':title' => $title,
            ':content' => $content,
            ':is_pinned' => !empty($item['is_pinned']) ? 1 : 0,
        ]);
    }

    $seeded = true;
}

function announcements_default_items(): array
{
    return [
        [
            'title' => 'The Signature Theme Collection 공개',
            'content' => "OMU 스튜디오의 신규 프리미엄 테마 컬렉션이 적용되었습니다.\n세련된 분위기, 감성 중심 사운드, 영상 친화형 구성을 중심으로 고급스러운 결과물을 빠르게 제작할 수 있습니다.\n테마별 제작에서 원하는 무드를 선택해 바로 시작해보세요.",
            'is_pinned' => 1,
        ],
        [
            'title' => '스튜디오 생성 안정성 및 속도 개선',
            'content' => "카테고리 로딩, 생성 요청, 결과 확인 흐름을 최적화하여 응답 속도와 안정성을 개선했습니다.\n동시 사용량이 높은 시간대에도 더 일관된 품질로 작업할 수 있도록 백엔드 처리 경로를 정리했습니다.",
            'is_pinned' => 0,
        ],
        [
            'title' => '뮤직비디오 제작 워크플로우 고도화',
            'content' => "음원 생성 후 뮤직비디오 제작까지 이어지는 흐름을 더 직관적으로 개선했습니다.\n라이브러리 중심으로 결과물 확인, 재시도, 다운로드까지 빠르게 진행할 수 있습니다.",
            'is_pinned' => 0,
        ],
        [
            'title' => '커뮤니티 안내: 공지/문의 기능 정식 운영',
            'content' => "스튜디오 내 커뮤니티 모달에서 공지사항 확인과 문의 접수를 이용하실 수 있습니다.\n서비스 개선 제안, 오류 제보, 결제/계정 문의는 문의 탭에서 남겨주시면 순차적으로 답변드립니다.",
            'is_pinned' => 0,
        ],
        [
            'title' => '브랜드·상업 활용 가이드 강화',
            'content' => "브랜드명/상황/감정 기반 프롬프트 작성 가이드를 보강했습니다.\n짧고 명확한 목적 문장, 원하는 무드, 사용 맥락을 함께 입력하면 결과 품질이 더욱 안정적으로 향상됩니다.",
            'is_pinned' => 0,
        ],
    ];
}

function announcements_ensure_column(PDO $db, string $table, string $column, string $alterSql): void
{
    if (announcements_table_has_column($db, $table, $column)) {
        return;
    }
    $db->exec($alterSql);
}

function announcements_table_has_column(PDO $db, string $table, string $column): bool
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

try {
    $db = Database::getInstance()->getConnection();
    announcements_ensure_schema($db);
    announcements_seed_defaults($db);

    switch ($method) {
        case 'GET':
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $limit = min(50, max(1, (int) ($_GET['limit'] ?? 20)));
            $offset = ($page - 1) * $limit;

            $countStmt = $db->query("SELECT COUNT(*) FROM community_announcements WHERE is_active = 1");
            $total = (int) $countStmt->fetchColumn();

            $stmt = $db->prepare("
                SELECT id, title, content, is_pinned, created_at, updated_at
                FROM community_announcements
                WHERE is_active = 1
                ORDER BY is_pinned DESC, created_at DESC
                LIMIT :limit OFFSET :offset
            ");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            announcements_json_response([
                'success' => true,
                'announcements' => $stmt->fetchAll(PDO::FETCH_ASSOC),
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
            ]);
            break;

        case 'POST':
            if (!$isAdmin) {
                announcements_json_response(['success' => false, 'error' => '관리자 권한이 필요합니다.'], 403);
            }

            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $title = trim((string) ($input['title'] ?? ''));
            $content = trim((string) ($input['content'] ?? ''));
            $isPinned = !empty($input['is_pinned']) ? 1 : 0;

            if ($title === '' || $content === '') {
                announcements_json_response(['success' => false, 'error' => '제목과 내용을 입력해주세요.'], 400);
            }

            $stmt = $db->prepare("
                INSERT INTO community_announcements (title, content, is_pinned, author_id)
                VALUES (:title, :content, :is_pinned, :author_id)
            ");
            $stmt->execute([
                ':title' => $title,
                ':content' => $content,
                ':is_pinned' => $isPinned,
                ':author_id' => ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null),
            ]);

            announcements_json_response(['success' => true, 'id' => $db->lastInsertId()]);
            break;

        case 'PUT':
            if (!$isAdmin) {
                announcements_json_response(['success' => false, 'error' => '관리자 권한이 필요합니다.'], 403);
            }

            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $id = (int) ($input['id'] ?? 0);
            $title = trim((string) ($input['title'] ?? ''));
            $content = trim((string) ($input['content'] ?? ''));
            $isPinned = !empty($input['is_pinned']) ? 1 : 0;
            $isActive = isset($input['is_active']) ? ((int) $input['is_active']) : 1;

            if ($id <= 0 || $title === '' || $content === '') {
                announcements_json_response(['success' => false, 'error' => 'ID, 제목, 내용을 확인해주세요.'], 400);
            }

            $stmt = $db->prepare("
                UPDATE community_announcements
                SET title = :title, content = :content, is_pinned = :is_pinned, is_active = :is_active
                WHERE id = :id
            ");
            $stmt->execute([
                ':title' => $title,
                ':content' => $content,
                ':is_pinned' => $isPinned,
                ':is_active' => $isActive,
                ':id' => $id,
            ]);

            announcements_json_response(['success' => true]);
            break;

        case 'DELETE':
            if (!$isAdmin) {
                announcements_json_response(['success' => false, 'error' => '관리자 권한이 필요합니다.'], 403);
            }

            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                announcements_json_response(['success' => false, 'error' => 'ID를 확인해주세요.'], 400);
            }

            $stmt = $db->prepare("DELETE FROM community_announcements WHERE id = :id");
            $stmt->execute([':id' => $id]);

            announcements_json_response(['success' => true]);
            break;

        default:
            announcements_json_response(['success' => false, 'error' => 'Method not allowed'], 405);
    }
} catch (Throwable $e) {
    announcements_json_response(['success' => false, 'error' => $e->getMessage()], 500);
}
