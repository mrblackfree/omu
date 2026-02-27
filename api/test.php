<?php
/**
 * API 연결 테스트
 */
header('Content-Type: application/json; charset=utf-8');

// 1. 기본 응답 테스트
$response = [
    'success' => true,
    'message' => 'API is working!',
    'timestamp' => date('Y-m-d H:i:s'),
    'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
];

// 2. DB 연결 테스트
try {
    require_once __DIR__ . '/../load_env.php';
    require_once __DIR__ . '/../app/Core/Database.php';
    
    $db = Database::getInstance()->getConnection();
    $response['db_connected'] = true;
    
    // 3. categories 테이블 확인
    $stmt = $db->query("SHOW TABLES LIKE 'categories'");
    $tableExists = $stmt->rowCount() > 0;
    $response['categories_table_exists'] = $tableExists;
    
    if ($tableExists) {
        $stmt = $db->query("SELECT COUNT(*) as cnt FROM categories");
        $count = $stmt->fetch();
        $response['categories_count'] = $count['cnt'];
    }
    
} catch (Exception $e) {
    $response['db_connected'] = false;
    $response['db_error'] = $e->getMessage();
}

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
