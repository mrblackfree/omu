<?php
/**
 * OMU - Category API
 * CRUD operations for categories with prompts
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../app/Core/Database.php';

session_start();

function checkAdminAuth()
{
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Admin login required']);
        exit;
    }
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';

try {
    $db = Database::getInstance()->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database connection error']);
    exit;
}

switch ($method) {
    case 'GET':
        handleGet($db, $action);
        break;

    case 'POST':
        checkAdminAuth();
        handlePost($db, $action);
        break;

    case 'PUT':
        checkAdminAuth();
        handlePut($db, $action);
        break;

    case 'DELETE':
        checkAdminAuth();
        handleDelete($db, $action);
        break;

    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
        break;
}

function handleGet(PDO $db, string $action): void
{
    $requestedKind = normalizeCreationKind($_GET['kind'] ?? '');
    $includeInactive = (string) ($_GET['include_inactive'] ?? '0') === '1';

    switch ($action) {
        case 'history': {
            checkAdminAuth();
            $entity = trim((string) ($_GET['entity'] ?? 'category'));
            $limit = (int) ($_GET['limit'] ?? 30);
            if ($limit <= 0) {
                $limit = 30;
            }
            $limit = min($limit, 100);

            $logs = fetchAdminChangeLogs($db, $entity, $limit);
            echo json_encode(['success' => true, 'data' => $logs]);
            return;
        }

        case 'list': {
            $rows = fetchActiveCategories($db, false, !$includeInactive);
            $rows = prepareCategoryRowsForOutput($db, $rows, $requestedKind);
            echo json_encode(['success' => true, 'data' => $rows]);
            return;
        }

        case 'tree': {
            $rows = fetchActiveCategories($db, false);
            $rows = prepareCategoryRowsForOutput($db, $rows, $requestedKind);
            $tree = buildTree($rows);
            echo json_encode(['success' => true, 'data' => $tree]);
            return;
        }

        case 'top': {
            $rows = fetchActiveCategories($db, false);
            $rows = prepareCategoryRowsForOutput($db, $rows, $requestedKind);
            $top = array_values(array_filter($rows, static function (array $row): bool {
                return normalizeCategoryLevel($row['level'] ?? '') === 'top';
            }));
            echo json_encode(['success' => true, 'data' => $top]);
            return;
        }

        case 'sub': {
            $parentId = (int) ($_GET['parent_id'] ?? 0);
            $stmt = $db->prepare('SELECT * FROM categories WHERE parent_id = ? AND is_active = 1 ORDER BY sort_order, id');
            $stmt->execute([$parentId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $rows = prepareCategoryRowsForOutput($db, $rows, $requestedKind);
            echo json_encode(['success' => true, 'data' => $rows]);
            return;
        }

        case 'detail': {
            $id = (int) ($_GET['id'] ?? 0);
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'ID is required']);
                return;
            }

            $row = fetchCategoryById($db, $id);
            if (!$row) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Category not found']);
                return;
            }

            $prepared = prepareCategoryRowsForOutput($db, [$row], null);
            echo json_encode(['success' => true, 'data' => $prepared[0] ?? null]);
            return;
        }

        case 'prompt': {
            $id = (int) ($_GET['id'] ?? 0);
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'ID is required']);
                return;
            }

            $stmt = $db->prepare('SELECT id, name, prompt_template FROM categories WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Category not found']);
                return;
            }

            echo json_encode(['success' => true, 'data' => $row]);
            return;
        }

        case 'for-frontend': {
            $rows = fetchActiveCategories($db, true);
            $rows = prepareCategoryRowsForOutput($db, $rows, $requestedKind);
            $tree = buildTreeForFrontend($rows);
            echo json_encode(['success' => true, 'data' => $tree]);
            return;
        }

        default: {
            $rows = fetchActiveCategories($db, false);
            $rows = prepareCategoryRowsForOutput($db, $rows, $requestedKind);
            $top = array_values(array_filter($rows, static function (array $row): bool {
                return normalizeCategoryLevel($row['level'] ?? '') === 'top';
            }));
            echo json_encode(['success' => true, 'data' => $top]);
            return;
        }
    }
}

function handlePost(PDO $db, string $action): void
{
    if ($action === 'rollback') {
        $data = readJsonRequestBody();
        if (!$data) {
            $data = $_POST;
        }
        handleRollback($db, $data);
        return;
    }

    if ($action === 'seed-genre-defaults') {
        handleSeedGenreDefaults($db);
        return;
    }
    if ($action === 'seed-situation-defaults') {
        handleSeedSituationDefaults($db);
        return;
    }
    if ($action === 'seed-emotion-defaults') {
        handleSeedEmotionDefaults($db);
        return;
    }
    if ($action === 'seed-purpose-defaults') {
        handleSeedPurposeDefaults($db);
        return;
    }
    if ($action === 'seed-all-defaults') {
        handleSeedAllDefaults($db);
        return;
    }
    if ($action === 'seed-theme-kid-animation' || $action === 'seed-theme-animation-ost-top') {
        handleSeedThemeKidAnimation($db);
        return;
    }

    $data = readJsonRequestBody();
    if (!$data) {
        $data = $_POST;
    }

    $name = trim((string) ($data['name'] ?? ''));
    if ($name === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Category name is required']);
        return;
    }

    $slug = trim((string) ($data['slug'] ?? ''));
    if ($slug === '') {
        $slug = createSlug($name);
    }

    $icon = trim((string) ($data['icon'] ?? ''));
    $description = trim((string) ($data['description'] ?? ''));
    $promptTemplate = trim((string) ($data['prompt_template'] ?? ''));

    $level = normalizeCategoryLevel($data['level'] ?? 'top');
    if (!in_array($level, ['top', 'sub', 'item'], true)) {
        $level = 'top';
    }

    $parentId = parseNullableInt($data['parent_id'] ?? null);
    if ($level === 'top') {
        $parentId = null;
    }

    $sortOrder = (int) ($data['sort_order'] ?? 0);
    $requestedKind = normalizeCreationKind($data['creation_kind'] ?? '');
    $creationKind = resolveCreationKindForWrite($db, $requestedKind, $parentId, $slug, $name, null);

    try {
        $before = null;
        $hasKindColumn = categoriesHasColumn($db, 'creation_kind');

        if ($hasKindColumn) {
            $stmt = $db->prepare(
                'INSERT INTO categories (name, slug, icon, description, prompt_template, level, parent_id, sort_order, creation_kind) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $slug, $icon, $description, $promptTemplate, $level, $parentId, $sortOrder, $creationKind]);
        } else {
            $stmt = $db->prepare(
                'INSERT INTO categories (name, slug, icon, description, prompt_template, level, parent_id, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $slug, $icon, $description, $promptTemplate, $level, $parentId, $sortOrder]);
        }

        $createdId = (int) $db->lastInsertId();
        $after = fetchCategorySnapshotById($db, $createdId);
        logAdminChange(
            $db,
            'category',
            (string) $createdId,
            'create',
            $before,
            $after,
            'Created category: ' . $name
        );

        echo json_encode(['success' => true, 'id' => $createdId, 'message' => 'Category created successfully']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to create category: ' . $e->getMessage()]);
    }
}

function handlePut(PDO $db, string $action): void
{
    $data = readJsonRequestBody();

    if ($action === 'reorder') {
        handleReorder($db, $data);
        return;
    }

    $id = (int) ($data['id'] ?? ($_GET['id'] ?? 0));
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'ID is required']);
        return;
    }

    if ($action === 'prompt') {
        $promptTemplate = trim((string) ($data['prompt_template'] ?? ''));
        try {
            $before = fetchCategorySnapshotById($db, $id);
            $stmt = $db->prepare('UPDATE categories SET prompt_template = ? WHERE id = ?');
            $stmt->execute([$promptTemplate, $id]);
            $after = fetchCategorySnapshotById($db, $id);
            logAdminChange(
                $db,
                'category',
                (string) $id,
                'prompt',
                $before,
                $after,
                'Updated prompt template'
            );
            echo json_encode(['success' => true, 'message' => 'Prompt updated successfully']);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update prompt: ' . $e->getMessage()]);
        }
        return;
    }

    $name = trim((string) ($data['name'] ?? ''));
    if ($name === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Category name is required']);
        return;
    }

    $slug = trim((string) ($data['slug'] ?? ''));
    if ($slug === '') {
        $slug = createSlug($name);
    }

    $icon = trim((string) ($data['icon'] ?? ''));
    $description = trim((string) ($data['description'] ?? ''));
    $promptTemplate = trim((string) ($data['prompt_template'] ?? ''));

    $level = normalizeCategoryLevel($data['level'] ?? 'top');
    if (!in_array($level, ['top', 'sub', 'item'], true)) {
        $level = 'top';
    }

    $parentId = parseNullableInt($data['parent_id'] ?? null);
    if ($level === 'top') {
        $parentId = null;
    }

    $sortOrder = (int) ($data['sort_order'] ?? 0);
    $isActive = isset($data['is_active']) ? (int) $data['is_active'] : 1;

    $requestedKind = normalizeCreationKind($data['creation_kind'] ?? '');
    $creationKind = resolveCreationKindForWrite($db, $requestedKind, $parentId, $slug, $name, $id);

    try {
        $before = fetchCategorySnapshotById($db, $id);
        $hasKindColumn = categoriesHasColumn($db, 'creation_kind');

        if ($hasKindColumn) {
            $stmt = $db->prepare(
                'UPDATE categories SET name = ?, slug = ?, icon = ?, description = ?, prompt_template = ?, level = ?, parent_id = ?, sort_order = ?, is_active = ?, creation_kind = ? WHERE id = ?'
            );
            $stmt->execute([$name, $slug, $icon, $description, $promptTemplate, $level, $parentId, $sortOrder, $isActive, $creationKind, $id]);
        } else {
            $stmt = $db->prepare(
                'UPDATE categories SET name = ?, slug = ?, icon = ?, description = ?, prompt_template = ?, level = ?, parent_id = ?, sort_order = ?, is_active = ? WHERE id = ?'
            );
            $stmt->execute([$name, $slug, $icon, $description, $promptTemplate, $level, $parentId, $sortOrder, $isActive, $id]);
        }

        $after = fetchCategorySnapshotById($db, $id);
        logAdminChange(
            $db,
            'category',
            (string) $id,
            'update',
            $before,
            $after,
            'Updated category: ' . $name
        );

        echo json_encode(['success' => true, 'message' => 'Category updated successfully']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to update category: ' . $e->getMessage()]);
    }
}

function handleReorder(PDO $db, array $data): void
{
    $updates = $data['updates'] ?? null;
    if (!is_array($updates) || empty($updates)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'updates is required']);
        return;
    }

    $hasKindColumn = categoriesHasColumn($db, 'creation_kind');

    try {
        $db->beginTransaction();
        $beforeSnapshots = [];
        $updatedIds = [];

        $count = 0;
        foreach ($updates as $update) {
            $id = (int) ($update['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $updatedIds[] = $id;
            $beforeSnapshots[] = fetchCategorySnapshotById($db, $id);

            $level = normalizeCategoryLevel($update['level'] ?? '');
            if (!in_array($level, ['top', 'sub', 'item'], true)) {
                $level = 'item';
            }

            $parentId = parseNullableInt($update['parent_id'] ?? null);
            if ($level === 'top') {
                $parentId = null;
            }

            $sortOrder = (int) ($update['sort_order'] ?? 0);
            $requestedKind = normalizeCreationKind($update['creation_kind'] ?? '');
            $creationKind = resolveCreationKindForWrite($db, $requestedKind, $parentId, '', '', $id);

            if ($hasKindColumn) {
                $stmt = $db->prepare('UPDATE categories SET parent_id = ?, level = ?, sort_order = ?, creation_kind = ? WHERE id = ?');
                $stmt->execute([$parentId, $level, $sortOrder, $creationKind, $id]);
            } else {
                $stmt = $db->prepare('UPDATE categories SET parent_id = ?, level = ?, sort_order = ? WHERE id = ?');
                $stmt->execute([$parentId, $level, $sortOrder, $id]);
            }

            $count++;
        }

        $db->commit();
        $afterSnapshots = [];
        foreach ($updatedIds as $updatedId) {
            $afterSnapshots[] = fetchCategorySnapshotById($db, (int) $updatedId);
        }
        logAdminChange(
            $db,
            'category_reorder',
            (string) $count,
            'reorder',
            array_values(array_filter($beforeSnapshots)),
            array_values(array_filter($afterSnapshots)),
            'Reordered ' . $count . ' categories'
        );

        echo json_encode(['success' => true, 'message' => 'Category order updated', 'updated' => $count]);
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to reorder categories: ' . $e->getMessage()]);
    }
}

function handleDelete(PDO $db, string $action): void
{
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'ID is required']);
        return;
    }

    try {
        $before = fetchCategorySnapshotById($db, $id);
        $stmt = $db->prepare('UPDATE categories SET is_active = 0 WHERE id = ?');
        $stmt->execute([$id]);
        $after = fetchCategorySnapshotById($db, $id);
        logAdminChange(
            $db,
            'category',
            (string) $id,
            'delete',
            $before,
            $after,
            'Soft-deleted category id=' . $id
        );
        echo json_encode(['success' => true, 'message' => 'Category deleted successfully']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to delete category: ' . $e->getMessage()]);
    }
}

function runSeedHandlerCapture(PDO $db, string $label, callable $handler): array
{
    $previousCode = http_response_code();
    ob_start();

    try {
        $handler($db);
    } catch (Throwable $e) {
        $raw = trim((string) ob_get_clean());
        http_response_code($previousCode > 0 ? $previousCode : 200);
        return [
            'success' => false,
            'label' => $label,
            'error' => $e->getMessage(),
            'raw' => $raw,
        ];
    }

    $raw = trim((string) ob_get_clean());
    $statusCode = (int) http_response_code();
    http_response_code($previousCode > 0 ? $previousCode : 200);

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [
            'success' => false,
            'label' => $label,
            'error' => 'Invalid seed response',
            'raw' => $raw,
            'status_code' => $statusCode,
        ];
    }

    $decoded['label'] = $label;
    $decoded['status_code'] = $statusCode;
    return $decoded;
}

function handleSeedAllDefaults(PDO $db): void
{
    $results = [
        'genre' => runSeedHandlerCapture($db, 'genre', 'handleSeedGenreDefaults'),
        'situation' => runSeedHandlerCapture($db, 'situation', 'handleSeedSituationDefaults'),
        'emotion' => runSeedHandlerCapture($db, 'emotion', 'handleSeedEmotionDefaults'),
        'purpose' => runSeedHandlerCapture($db, 'purpose', 'handleSeedPurposeDefaults'),
        'theme_animation' => runSeedHandlerCapture($db, 'theme_animation', 'handleSeedThemeKidAnimation'),
    ];

    $overallSuccess = true;
    $totalCreated = 0;
    $totalUpdated = 0;
    $totalDeactivated = 0;
    $totalPromptRefreshed = 0;
    $failed = [];

    foreach ($results as $key => $row) {
        if (!is_array($row) || !($row['success'] ?? false)) {
            $overallSuccess = false;
            $failed[$key] = is_array($row) ? (string) ($row['error'] ?? 'unknown error') : 'invalid response';
            continue;
        }

        $totalCreated += (int) ($row['created'] ?? 0);
        $totalUpdated += (int) ($row['updated'] ?? 0);
        $totalDeactivated += (int) ($row['deactivated'] ?? 0);
        $totalPromptRefreshed += (int) ($row['prompt_refreshed'] ?? 0);
    }

    if (!$overallSuccess) {
        http_response_code(207);
    }

    echo json_encode([
        'success' => $overallSuccess,
        'message' => $overallSuccess ? 'All category seeds applied' : 'Some seeds failed',
        'created' => $totalCreated,
        'updated' => $totalUpdated,
        'deactivated' => $totalDeactivated,
        'prompt_refreshed' => $totalPromptRefreshed,
        'failed' => $failed,
        'results' => $results,
    ]);
}

function expandSparseSubcategoryItems(array $seed, string $creationKind, int $minItems = 5): array
{
    $kind = normalizeCreationKind($creationKind);
    if ($kind === '') {
        $kind = 'genre';
    }
    $minItems = max(5, $minItems);

    foreach ($seed as $topIndex => $top) {
        $topName = trim((string) ($top['name'] ?? ''));
        $topSlug = trim((string) ($top['slug'] ?? ''));
        $subcategories = is_array($top['subcategories'] ?? null) ? array_values($top['subcategories']) : [];

        foreach ($subcategories as $subIndex => $sub) {
            $subName = trim((string) ($sub['name'] ?? ''));
            $subSlug = trim((string) ($sub['slug'] ?? ''));
            $items = is_array($sub['items'] ?? null) ? array_values($sub['items']) : [];
            $itemCount = count($items);

            if ($itemCount > 2) {
                continue;
            }

            $needed = $minItems - $itemCount;
            if ($needed <= 0) {
                continue;
            }

            $existingSlugs = [];
            foreach ($items as $item) {
                $existingSlug = trim((string) ($item['slug'] ?? ''));
                if ($existingSlug !== '') {
                    $existingSlugs[$existingSlug] = true;
                }
            }

            $basePrompt = $itemCount > 0 ? trim((string) ($items[0]['prompt_template'] ?? '')) : '';
            $baseSlug = $subSlug !== '' ? $subSlug : createSlug(($topSlug !== '' ? $topSlug : 'category') . '-' . ($subName !== '' ? $subName : 'sub'));
            if ($baseSlug === '') {
                $baseSlug = 'seed-sub';
            }

            for ($i = 0; $i < $needed; $i++) {
                $variantNumber = $itemCount + $i + 1;
                $variantLabel = sparseSeedVariantLabel($variantNumber);
                $candidateSlug = $baseSlug . '-var-' . $variantNumber;
                $suffix = 1;
                while (isset($existingSlugs[$candidateSlug])) {
                    $candidateSlug = $baseSlug . '-var-' . $variantNumber . '-' . $suffix;
                    $suffix++;
                }
                $existingSlugs[$candidateSlug] = true;

                $items[] = [
                    'name' => sparseSeedItemName($subName, $variantLabel),
                    'slug' => $candidateSlug,
                    'icon' => (string) ($sub['icon'] ?? ($top['icon'] ?? '🎵')),
                    'description' => sparseSeedItemDescription($subName, $variantLabel),
                    'prompt_template' => sparseSeedItemPrompt($kind, $topName, $subName, $variantLabel, $basePrompt),
                ];
            }

            $sub['items'] = $items;
            $subcategories[$subIndex] = $sub;
        }

        $top['subcategories'] = $subcategories;
        $seed[$topIndex] = $top;
    }

    return $seed;
}

function sparseSeedVariantLabel(int $variantNumber): string
{
    if ($variantNumber <= 2) {
        return '코어 믹스';
    }
    if ($variantNumber === 3) {
        return '스토리 컷';
    }
    if ($variantNumber === 4) {
        return '하이라이트 컷';
    }
    if ($variantNumber === 5) {
        return '후크 포커스';
    }
    if ($variantNumber === 6) {
        return '리듬 포커스';
    }
    return '확장 버전 ' . $variantNumber;
}

function sparseSeedItemName(string $subName, string $variantLabel): string
{
    $base = trim($subName) !== '' ? trim($subName) : 'Subcategory';
    return $base . ' ' . $variantLabel;
}

function sparseSeedItemDescription(string $subName, string $variantLabel): string
{
    $base = trim($subName) !== '' ? trim($subName) : '하위 카테고리';
    return $base . ' 확장 옵션 (' . $variantLabel . ')';
}

function sparseSeedItemPrompt(
    string $creationKind,
    string $topName,
    string $subName,
    string $variantLabel,
    string $basePrompt
): string {
    $top = trim($topName) !== '' ? trim($topName) : 'category';
    $sub = trim($subName) !== '' ? trim($subName) : 'subcategory';

    $kindPrompt = [
        'genre' => 'Create a polished genre variation for "{{name}}" with a fresh hook, contrast in arrangement, and cleaner section transitions.',
        'situation' => 'Create a scene-driven variation for "{{name}}" that improves storytelling clarity and gives distinct intro, lift, and payoff moments.',
        'emotion' => 'Create an emotional variation for "{{name}}" with deeper mood contrast, expressive melodic contour, and a memorable refrain.',
        'purpose' => 'Create a purpose-focused variation for "{{name}}" optimized for practical use with clear pacing, concise hooks, and stable structure.',
        'theme' => 'Create a theme variation for "{{name}}" with clearer character identity, repeatable motifs, and balanced energy flow.',
    ];
    $prompt = $kindPrompt[$creationKind] ?? $kindPrompt['genre'];

    if ($basePrompt !== '') {
        $prompt .= ' Keep this core direction: ' . $basePrompt . ' ';
    } else {
        $prompt .= ' Keep category identity aligned with top "' . $top . '" and sub "' . $sub . '". ';
    }

    $prompt .= 'Variant focus: ' . $variantLabel . '.';
    return trim($prompt);
}

function handleSeedGenreDefaults(PDO $db): void
{
    $seed = expandSparseSubcategoryItems(getGenreDefaultCategorySeed(), 'genre', 5);
    $hasKindColumn = categoriesHasColumn($db, 'creation_kind');

    $created = 0;
    $updated = 0;
    $deactivated = 0;

    try {
        $db->beginTransaction();

        foreach ($seed as $topIndex => $top) {
            $topPayload = [
                'name' => (string) ($top['name'] ?? ''),
                'slug' => (string) ($top['slug'] ?? ''),
                'icon' => (string) ($top['icon'] ?? ''),
                'description' => (string) ($top['description'] ?? ''),
                'prompt_template' => '',
                'level' => 'top',
                'parent_id' => null,
                'sort_order' => $topIndex + 1,
                'creation_kind' => 'genre',
            ];
            $topResult = upsertSeedCategoryNode($db, $topPayload, $hasKindColumn);
            $topId = (int) $topResult['id'];
            if ($topResult['created']) {
                $created++;
            } elseif ($topResult['updated']) {
                $updated++;
            }

            $subcategories = is_array($top['subcategories'] ?? null) ? $top['subcategories'] : [];
            foreach ($subcategories as $subIndex => $sub) {
                $subPayload = [
                    'name' => (string) ($sub['name'] ?? ''),
                    'slug' => (string) ($sub['slug'] ?? ''),
                    'icon' => (string) ($sub['icon'] ?? ''),
                    'description' => (string) ($sub['description'] ?? ''),
                    'prompt_template' => '',
                    'level' => 'sub',
                    'parent_id' => $topId,
                    'sort_order' => $subIndex + 1,
                    'creation_kind' => 'genre',
                ];
                $subResult = upsertSeedCategoryNode($db, $subPayload, $hasKindColumn);
                $subId = (int) $subResult['id'];
                if ($subResult['created']) {
                    $created++;
                } elseif ($subResult['updated']) {
                    $updated++;
                }

                $items = is_array($sub['items'] ?? null) ? $sub['items'] : [];
                foreach ($items as $itemIndex => $item) {
                    $itemPayload = [
                        'name' => (string) ($item['name'] ?? ''),
                        'slug' => (string) ($item['slug'] ?? ''),
                        'icon' => (string) ($item['icon'] ?? ''),
                        'description' => (string) ($item['description'] ?? ''),
                        'prompt_template' => (string) ($item['prompt_template'] ?? ''),
                        'level' => 'item',
                        'parent_id' => $subId,
                        'sort_order' => $itemIndex + 1,
                        'creation_kind' => 'genre',
                    ];
                    $itemResult = upsertSeedCategoryNode($db, $itemPayload, $hasKindColumn);
                    if ($itemResult['created']) {
                        $created++;
                    } elseif ($itemResult['updated']) {
                        $updated++;
                    }
                }
            }
        }

        $deactivated = deactivateCategoryBranchBySlug($db, 'genre-animation-ost', 'genre');

        $db->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Genre defaults seeded',
            'created' => $created,
            'updated' => $updated,
            'deactivated' => $deactivated,
        ]);
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to seed genre defaults: ' . $e->getMessage(),
        ]);
    }
}

function handleSeedSituationDefaults(PDO $db): void
{
    $seed = expandSparseSubcategoryItems(getSituationDefaultCategorySeed(), 'situation', 5);
    $hasKindColumn = categoriesHasColumn($db, 'creation_kind');

    $created = 0;
    $updated = 0;

    try {
        $db->beginTransaction();

        foreach ($seed as $topIndex => $top) {
            $topPayload = [
                'name' => (string) ($top['name'] ?? ''),
                'slug' => (string) ($top['slug'] ?? ''),
                'icon' => (string) ($top['icon'] ?? ''),
                'description' => (string) ($top['description'] ?? ''),
                'prompt_template' => '',
                'level' => 'top',
                'parent_id' => null,
                'sort_order' => $topIndex + 1,
                'creation_kind' => 'situation',
            ];
            $topResult = upsertSeedCategoryNode($db, $topPayload, $hasKindColumn);
            $topId = (int) $topResult['id'];
            if ($topResult['created']) {
                $created++;
            } elseif ($topResult['updated']) {
                $updated++;
            }

            $subcategories = is_array($top['subcategories'] ?? null) ? $top['subcategories'] : [];
            foreach ($subcategories as $subIndex => $sub) {
                $subPayload = [
                    'name' => (string) ($sub['name'] ?? ''),
                    'slug' => (string) ($sub['slug'] ?? ''),
                    'icon' => (string) ($sub['icon'] ?? ''),
                    'description' => (string) ($sub['description'] ?? ''),
                    'prompt_template' => '',
                    'level' => 'sub',
                    'parent_id' => $topId,
                    'sort_order' => $subIndex + 1,
                    'creation_kind' => 'situation',
                ];
                $subResult = upsertSeedCategoryNode($db, $subPayload, $hasKindColumn);
                $subId = (int) $subResult['id'];
                if ($subResult['created']) {
                    $created++;
                } elseif ($subResult['updated']) {
                    $updated++;
                }

                $items = is_array($sub['items'] ?? null) ? $sub['items'] : [];
                foreach ($items as $itemIndex => $item) {
                    $itemPayload = [
                        'name' => (string) ($item['name'] ?? ''),
                        'slug' => (string) ($item['slug'] ?? ''),
                        'icon' => (string) ($item['icon'] ?? ''),
                        'description' => (string) ($item['description'] ?? ''),
                        'prompt_template' => (string) ($item['prompt_template'] ?? ''),
                        'level' => 'item',
                        'parent_id' => $subId,
                        'sort_order' => $itemIndex + 1,
                        'creation_kind' => 'situation',
                    ];
                    $itemResult = upsertSeedCategoryNode($db, $itemPayload, $hasKindColumn);
                    if ($itemResult['created']) {
                        $created++;
                    } elseif ($itemResult['updated']) {
                        $updated++;
                    }
                }
            }
        }

        $db->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Situation defaults seeded',
            'created' => $created,
            'updated' => $updated,
        ]);
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to seed situation defaults: ' . $e->getMessage(),
        ]);
    }
}

function handleSeedEmotionDefaults(PDO $db): void
{
    $seed = expandSparseSubcategoryItems(getEmotionDefaultCategorySeed(), 'emotion', 5);
    $hasKindColumn = categoriesHasColumn($db, 'creation_kind');

    $created = 0;
    $updated = 0;

    try {
        $db->beginTransaction();

        foreach ($seed as $topIndex => $top) {
            $topPayload = [
                'name' => (string) ($top['name'] ?? ''),
                'slug' => (string) ($top['slug'] ?? ''),
                'icon' => (string) ($top['icon'] ?? ''),
                'description' => (string) ($top['description'] ?? ''),
                'prompt_template' => '',
                'level' => 'top',
                'parent_id' => null,
                'sort_order' => $topIndex + 1,
                'creation_kind' => 'emotion',
            ];
            $topResult = upsertSeedCategoryNode($db, $topPayload, $hasKindColumn);
            $topId = (int) $topResult['id'];
            if ($topResult['created']) {
                $created++;
            } elseif ($topResult['updated']) {
                $updated++;
            }

            $subcategories = is_array($top['subcategories'] ?? null) ? $top['subcategories'] : [];
            foreach ($subcategories as $subIndex => $sub) {
                $subPayload = [
                    'name' => (string) ($sub['name'] ?? ''),
                    'slug' => (string) ($sub['slug'] ?? ''),
                    'icon' => (string) ($sub['icon'] ?? ''),
                    'description' => (string) ($sub['description'] ?? ''),
                    'prompt_template' => '',
                    'level' => 'sub',
                    'parent_id' => $topId,
                    'sort_order' => $subIndex + 1,
                    'creation_kind' => 'emotion',
                ];
                $subResult = upsertSeedCategoryNode($db, $subPayload, $hasKindColumn);
                $subId = (int) $subResult['id'];
                if ($subResult['created']) {
                    $created++;
                } elseif ($subResult['updated']) {
                    $updated++;
                }

                $items = is_array($sub['items'] ?? null) ? $sub['items'] : [];
                foreach ($items as $itemIndex => $item) {
                    $itemPayload = [
                        'name' => (string) ($item['name'] ?? ''),
                        'slug' => (string) ($item['slug'] ?? ''),
                        'icon' => (string) ($item['icon'] ?? ''),
                        'description' => (string) ($item['description'] ?? ''),
                        'prompt_template' => (string) ($item['prompt_template'] ?? ''),
                        'level' => 'item',
                        'parent_id' => $subId,
                        'sort_order' => $itemIndex + 1,
                        'creation_kind' => 'emotion',
                    ];
                    $itemResult = upsertSeedCategoryNode($db, $itemPayload, $hasKindColumn);
                    if ($itemResult['created']) {
                        $created++;
                    } elseif ($itemResult['updated']) {
                        $updated++;
                    }
                }
            }
        }

        $db->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Emotion defaults seeded',
            'created' => $created,
            'updated' => $updated,
        ]);
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to seed emotion defaults: ' . $e->getMessage(),
        ]);
    }
}

function handleSeedPurposeDefaults(PDO $db): void
{
    $seed = expandSparseSubcategoryItems(getPurposeDefaultCategorySeed(), 'purpose', 5);
    $hasKindColumn = categoriesHasColumn($db, 'creation_kind');

    $created = 0;
    $updated = 0;

    try {
        $db->beginTransaction();

        foreach ($seed as $topIndex => $top) {
            $topPayload = [
                'name' => (string) ($top['name'] ?? ''),
                'slug' => (string) ($top['slug'] ?? ''),
                'icon' => (string) ($top['icon'] ?? ''),
                'description' => (string) ($top['description'] ?? ''),
                'prompt_template' => '',
                'level' => 'top',
                'parent_id' => null,
                'sort_order' => $topIndex + 1,
                'creation_kind' => 'purpose',
            ];
            $topResult = upsertSeedCategoryNode($db, $topPayload, $hasKindColumn);
            $topId = (int) $topResult['id'];
            if ($topResult['created']) {
                $created++;
            } elseif ($topResult['updated']) {
                $updated++;
            }

            $subcategories = is_array($top['subcategories'] ?? null) ? $top['subcategories'] : [];
            foreach ($subcategories as $subIndex => $sub) {
                $subPayload = [
                    'name' => (string) ($sub['name'] ?? ''),
                    'slug' => (string) ($sub['slug'] ?? ''),
                    'icon' => (string) ($sub['icon'] ?? ''),
                    'description' => (string) ($sub['description'] ?? ''),
                    'prompt_template' => '',
                    'level' => 'sub',
                    'parent_id' => $topId,
                    'sort_order' => $subIndex + 1,
                    'creation_kind' => 'purpose',
                ];
                $subResult = upsertSeedCategoryNode($db, $subPayload, $hasKindColumn);
                $subId = (int) $subResult['id'];
                if ($subResult['created']) {
                    $created++;
                } elseif ($subResult['updated']) {
                    $updated++;
                }

                $items = is_array($sub['items'] ?? null) ? $sub['items'] : [];
                foreach ($items as $itemIndex => $item) {
                    $itemPayload = [
                        'name' => (string) ($item['name'] ?? ''),
                        'slug' => (string) ($item['slug'] ?? ''),
                        'icon' => (string) ($item['icon'] ?? ''),
                        'description' => (string) ($item['description'] ?? ''),
                        'prompt_template' => (string) ($item['prompt_template'] ?? ''),
                        'level' => 'item',
                        'parent_id' => $subId,
                        'sort_order' => $itemIndex + 1,
                        'creation_kind' => 'purpose',
                    ];
                    $itemResult = upsertSeedCategoryNode($db, $itemPayload, $hasKindColumn);
                    if ($itemResult['created']) {
                        $created++;
                    } elseif ($itemResult['updated']) {
                        $updated++;
                    }
                }
            }
        }

        $db->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Purpose defaults seeded',
            'created' => $created,
            'updated' => $updated,
        ]);
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to seed purpose defaults: ' . $e->getMessage(),
        ]);
    }
}

function deactivateCategoryBranchBySlug(PDO $db, string $slug, ?string $creationKind = null): int
{
    $normalizedSlug = trim($slug);
    if ($normalizedSlug === '') {
        return 0;
    }

    $hasKindColumn = categoriesHasColumn($db, 'creation_kind');
    if ($creationKind !== null && $creationKind !== '' && $hasKindColumn) {
        $stmt = $db->prepare('SELECT id FROM categories WHERE slug = ? AND creation_kind = ? ORDER BY id LIMIT 1');
        $stmt->execute([$normalizedSlug, normalizeCreationKind($creationKind)]);
    } else {
        $stmt = $db->prepare('SELECT id FROM categories WHERE slug = ? ORDER BY id LIMIT 1');
        $stmt->execute([$normalizedSlug]);
    }

    $rootId = (int) ($stmt->fetchColumn() ?: 0);
    if ($rootId <= 0) {
        return 0;
    }

    return deactivateCategoryBranchById($db, $rootId);
}

function deactivateCategoryBranchById(PDO $db, int $rootId): int
{
    if ($rootId <= 0) {
        return 0;
    }

    $allIds = [];
    $pending = [$rootId];

    while (!empty($pending)) {
        $batch = [];
        foreach ($pending as $id) {
            $id = (int) $id;
            if ($id <= 0 || isset($allIds[$id])) {
                continue;
            }
            $allIds[$id] = true;
            $batch[] = $id;
        }

        if (empty($batch)) {
            break;
        }

        $placeholders = implode(',', array_fill(0, count($batch), '?'));
        $childStmt = $db->prepare("SELECT id FROM categories WHERE parent_id IN ($placeholders)");
        $childStmt->execute($batch);

        $pending = [];
        foreach ($childStmt->fetchAll(PDO::FETCH_COLUMN) as $childId) {
            $childId = (int) $childId;
            if ($childId > 0 && !isset($allIds[$childId])) {
                $pending[] = $childId;
            }
        }
    }

    $ids = array_keys($allIds);
    if (empty($ids)) {
        return 0;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $updateStmt = $db->prepare("UPDATE categories SET is_active = 0 WHERE id IN ($placeholders)");
    $updateStmt->execute($ids);

    return (int) $updateStmt->rowCount();
}

function handleSeedThemeKidAnimation(PDO $db): void
{
    $hasKindColumn = categoriesHasColumn($db, 'creation_kind');
    $created = 0;
    $updated = 0;

    try {
        $db->beginTransaction();

        $topPayload = [
            'name' => '애니메이션',
            'slug' => 'theme-animation-ost',
            'icon' => '🎬',
            'description' => '어린이/가족용 애니메이션 장면에 맞춘 OST 카테고리',
            'prompt_template' => '',
            'level' => 'top',
            'parent_id' => null,
            'sort_order' => 9,
            'creation_kind' => 'theme',
        ];
        $topResult = upsertSeedCategoryNode($db, $topPayload, $hasKindColumn);
        $animationTopId = (int) $topResult['id'];
        if ($topResult['created']) {
            $created++;
        } elseif ($topResult['updated']) {
            $updated++;
        }

        $subcategories = [
            [
                'name' => '싱어롱·동요',
                'slug' => 'theme-animation-singalong',
                'icon' => '🎤',
                'description' => '아기상어/동요 계열의 반복 훅 중심 OST',
                'items' => [
                    [
                        'name' => '아기상어 스타일 바다송',
                        'slug' => 'kid-animation-baby-shark',
                        'icon' => '🦈',
                        'description' => '반복 훅과 율동이 쉬운 바다 테마 키즈송',
                        'prompt_template' => 'Create a Korean kids sing along for "{{name}}" for ages 4-8. Use a bouncy 4/4 beat, repeating two line hook, simple ocean words, and easy call and response. Keep melody short, playful, and safe for preschool dance time. No mature tone.',
                    ],
                    [
                        'name' => '전래/동요 스타일 친구송',
                        'slug' => 'kid-animation-nursery-rhyme',
                        'icon' => '🎵',
                        'description' => '친구·놀이 주제의 밝고 쉬운 동요형 OST',
                        'prompt_template' => 'Write a nursery rhyme style animation song for "{{name}}" for ages 4-8. Use very simple words, short sentences, and clear rhyme pairs. Keep a gentle bright groove, friendly story flow, and a chorus children can sing after one listen.',
                    ],
                    [
                        'name' => '알파벳 리듬송',
                        'slug' => 'kid-animation-alphabet-chant',
                        'icon' => '🔤',
                        'description' => '글자와 소리를 반복해 익히는 학습형 OST',
                        'prompt_template' => 'Create an alphabet chant style kids animation song for "{{name}}" for ages 4-8. Use short repeatable letter sounds, claps, and clear rhythm blocks. Keep lyrics very simple, educational, and fun for classroom sing along.',
                    ],
                    [
                        'name' => '손뼉 짝짝 댄스',
                        'slug' => 'kid-animation-clap-dance',
                        'icon' => '👏',
                        'description' => '손뼉·발구르기 동작 중심의 참여형 OST',
                        'prompt_template' => 'Write an action based kids dance song for "{{name}}" with clap, stomp, and jump cues. Use very short lines, call-and-response pattern, and a repetitive hook children can follow instantly. Keep tone bright, playful, and age-appropriate.',
                    ],
                ],
            ],
            [
                'name' => '동물 친구·구조대',
                'slug' => 'theme-animation-animal-friends',
                'icon' => '🐾',
                'description' => '동물 캐릭터와 구조/모험 테마',
                'items' => [
                    [
                        'name' => '동물 친구 탐험송',
                        'slug' => 'kid-animation-animal-adventure',
                        'icon' => '🐾',
                        'description' => '동물 캐릭터와 함께하는 모험 테마 OST',
                        'prompt_template' => 'Create a kids adventure song for "{{name}}" with friendly animal characters. Use cheerful rhythm, group claps, and repeatable chant lines. Focus on kindness, sharing, and curiosity. Keep everything innocent, easy, and classroom friendly.',
                    ],
                    [
                        'name' => '슈퍼펫 구조대송',
                        'slug' => 'kid-animation-super-pet-rescue',
                        'icon' => '🐶',
                        'description' => '귀여운 동물 히어로가 활약하는 구조 테마송',
                        'prompt_template' => 'Compose a rescue team kids song for "{{name}}" with super pet heroes. Use brisk but light tempo, whistle accents, and a simple mission chant. Lyrics should teach empathy and helping others. Keep tone cute and non scary.',
                    ],
                    [
                        'name' => '정글 사파리 탐험대',
                        'slug' => 'kid-animation-jungle-safari',
                        'icon' => '🦁',
                        'description' => '정글 친구들과 탐험하는 신나는 모험 OST',
                        'prompt_template' => 'Create a jungle safari kids song for "{{name}}" with friendly animal calls, bouncy percussion, and simple adventure lyrics. Keep chorus repetitive and easy for ages 4-9, focusing on curiosity, safety, and teamwork.',
                    ],
                    [
                        'name' => '농장 친구 퍼레이드',
                        'slug' => 'kid-animation-farm-parade',
                        'icon' => '🐮',
                        'description' => '농장 동물 친구들이 함께하는 행진형 OST',
                        'prompt_template' => 'Compose a farm parade animation song for "{{name}}" with cheerful march rhythm, playful call-and-response lines, and easy animal sound hooks. Keep language simple, warm, and suitable for preschool and elementary sing along.',
                    ],
                ],
            ],
            [
                'name' => '프린세스·판타지 뮤지컬',
                'slug' => 'theme-animation-fantasy-musical',
                'icon' => '👑',
                'description' => '디즈니 감성/판타지 세계관 중심 뮤지컬 OST',
                'items' => [
                    [
                        'name' => '디즈니 감성 위시송',
                        'slug' => 'kid-animation-disney-wish',
                        'icon' => '✨',
                        'description' => '꿈과 소망을 담은 판타지 뮤지컬 스타일',
                        'prompt_template' => 'Create a magical kids musical song for "{{name}}" for ages 5-10. Start soft and wondrous, then rise to a big hopeful chorus. Use simple dream and courage language, singable phrases, and warm family friendly emotion without mature romance.',
                    ],
                    [
                        'name' => '프린세스 판타지 발라드',
                        'slug' => 'kid-animation-princess-ballad',
                        'icon' => '👑',
                        'description' => '공주 서사에 어울리는 감성 판타지 발라드',
                        'prompt_template' => 'Write a princess fantasy kids ballad for "{{name}}" with gentle piano and strings. Keep lines short, pure, and easy to sing. Story arc should move from small worry to brave smile. Keep tone childlike, kind, and safe for all ages.',
                    ],
                    [
                        'name' => '레인보우 유니콘 댄스송',
                        'slug' => 'kid-animation-rainbow-unicorn',
                        'icon' => '🦄',
                        'description' => '무지개 판타지 무드의 반짝이는 댄스 OST',
                        'prompt_template' => 'Create a rainbow unicorn kids dance song for "{{name}}" with sparkle bells and bounce pop rhythm. Use positive affirmations, playful rhymes, and a repeated hook. Keep lyrics very simple and joyful for group sing along in kindergarten.',
                    ],
                    [
                        'name' => '숲속 요정 반짝송',
                        'slug' => 'kid-animation-forest-fairy',
                        'icon' => '🧚',
                        'description' => '숲의 요정 세계를 담은 맑고 밝은 OST',
                        'prompt_template' => 'Compose a forest fairy kids song for "{{name}}" with light flute, soft harp, and tiny percussion. Emphasize wonder, nature, and kindness with easy child vocabulary. Keep chorus short, catchy, and calm enough for young listeners.',
                    ],
                    [
                        'name' => '바다 인어 판타지송',
                        'slug' => 'kid-animation-mermaid-fantasy',
                        'icon' => '🧜',
                        'description' => '신비로운 바닷속 세계를 표현한 판타지 OST',
                        'prompt_template' => 'Create an undersea mermaid kids song for "{{name}}" with flowing melody and gentle rhythmic sway. Use bright sea imagery and simple hopeful words. Keep hook easy for ages 4-9 and avoid dramatic or mature emotional language.',
                    ],
                ],
            ],
            [
                'name' => '모험·액션 히어로',
                'slug' => 'theme-animation-hero-adventure',
                'icon' => '🦸',
                'description' => '출동/대결/승리 장면 중심의 에너지 OST',
                'items' => [
                    [
                        'name' => '히어로 팀워크 승리송',
                        'slug' => 'kid-animation-hero-team',
                        'icon' => '🦸',
                        'description' => '협동·용기를 강조한 엔딩형 히어로 테마',
                        'prompt_template' => 'Write a hero team kids anthem for "{{name}}" focused on teamwork, courage, and helping friends. Use energetic but clean drums, simple call and response, and a victory chorus that children can shout together. Keep tone positive and non violent.',
                    ],
                    [
                        'name' => '우주 로켓 모험송',
                        'slug' => 'kid-animation-space-rocket',
                        'icon' => '🚀',
                        'description' => '별과 행성을 누비는 신나는 우주 탐험 OST',
                        'prompt_template' => 'Create a space rocket kids adventure song for "{{name}}" with count down moments and bouncing synth rhythm. Use easy words about stars, planets, and discovery. Keep chorus very repetitive and cheerful for elementary age sing along.',
                    ],
                    [
                        'name' => '공룡 친구 파워송',
                        'slug' => 'kid-animation-dino-power',
                        'icon' => '🦖',
                        'description' => '공룡 캐릭터와 에너지를 살린 파워풀 키즈송',
                        'prompt_template' => 'Compose a dinosaur friend kids song for "{{name}}" with stomping but playful rhythm. Use fun roar style chant syllables and simple movement cues. Keep mood exciting yet gentle, never scary, and safe for preschool and lower grade children.',
                    ],
                    [
                        'name' => '해적 보물 지도송',
                        'slug' => 'kid-animation-pirate-treasure',
                        'icon' => '🏴‍☠️',
                        'description' => '보물찾기 스토리 중심의 리듬감 있는 모험송',
                        'prompt_template' => 'Write a pirate treasure kids song for "{{name}}" with march bounce rhythm and funny group shouts. Focus on map clues, teamwork, and friendship reward. Keep words simple, silly, and clean. Avoid dark danger or aggressive tone.',
                    ],
                    [
                        'name' => '로봇 변신 액션송',
                        'slug' => 'kid-animation-robot-transform',
                        'icon' => '🤖',
                        'description' => '변신 장면에 어울리는 강렬하고 세련된 키즈 OST',
                        'prompt_template' => 'Create a robot transform kids song for "{{name}}" with crisp synth hooks and short transform chant cues. Keep lyrics easy, bright, and confidence building. Focus on problem solving and teamwork, not battle aggression or mature attitude.',
                    ],
                    [
                        'name' => '서커스 점프점프송',
                        'slug' => 'kid-animation-circus-jump',
                        'icon' => '🎪',
                        'description' => '곡예와 퍼레이드 무드의 활기찬 키즈송',
                        'prompt_template' => 'Compose a circus jump kids song for "{{name}}" with lively brass, snare rolls, and stop go dance cues. Use short playful phrases and repetitive jump hook lines. Keep energy high but friendly, suitable for children choreography practice.',
                    ],
                ],
            ],
            [
                'name' => '일상·학습·놀이',
                'slug' => 'theme-animation-daily-learning',
                'icon' => '🏫',
                'description' => '학교/놀이/생활 스토리형 에피소드 OST',
                'items' => [
                    [
                        'name' => '마법학교 주문송',
                        'slug' => 'kid-animation-magic-school',
                        'icon' => '🪄',
                        'description' => '주문과 모험이 펼쳐지는 판타지 스쿨 OST',
                        'prompt_template' => 'Write a magic school kids song for "{{name}}" with whimsical bells and pizzicato strings. Include simple spell words that repeat in rhythm and a warm friendship chorus. Keep language easy for ages 5-10 and tone educational and kind.',
                    ],
                    [
                        'name' => '쿠킹 파티 리듬송',
                        'slug' => 'kid-animation-cooking-party',
                        'icon' => '🧁',
                        'description' => '요리 놀이 장면에 맞는 경쾌한 파티형 OST',
                        'prompt_template' => 'Create a cooking party kids song for "{{name}}" with kitchen style percussion and cheerful groove. Use step by step action words that children can follow and sing. Keep lyrics simple, healthy, cooperative, and fun for class activities.',
                    ],
                    [
                        'name' => '학교 우정 등굣길송',
                        'slug' => 'kid-animation-school-friendship',
                        'icon' => '🏫',
                        'description' => '등교 시간의 설렘과 우정을 담은 밝은 OST',
                        'prompt_template' => 'Compose a school friendship kids song for "{{name}}" with bright acoustic pop feel, claps, and call and response chorus. Focus on sharing, learning, and daily small wins. Keep melody and lyrics easy enough for elementary sing along.',
                    ],
                ],
            ],
            [
                'name' => '휴식·취침',
                'slug' => 'theme-animation-bedtime',
                'icon' => '🌙',
                'description' => '하루 마무리 장면에 맞춘 안정형 OST',
                'items' => [
                    [
                        'name' => '캠핑 모닥불 별빛송',
                        'slug' => 'kid-animation-campfire-starlight',
                        'icon' => '🏕️',
                        'description' => '밤하늘과 캠핑 감성을 담은 포근한 모험송',
                        'prompt_template' => 'Write a cozy campfire kids song for "{{name}}" with soft acoustic strums and gentle humming. Build a warm star night chorus with short comforting lines. Keep tone adventurous but calm, safe, and suitable for bedtime story moments.',
                    ],
                    [
                        'name' => '굿나잇 자장 애니송',
                        'slug' => 'kid-animation-goodnight-lullaby',
                        'icon' => '🌙',
                        'description' => '하루를 마무리하는 따뜻한 엔딩 자장 OST',
                        'prompt_template' => 'Create a bedtime lullaby for "{{name}}" for ages 3-7 with very slow tempo, soft piano, and delicate bells. Use reassuring simple words and repeated goodnight refrain. Keep mood peaceful, secure, and free from heavy or mature emotion.',
                    ],
                    [
                        'name' => '달빛 꿈나라 산책',
                        'slug' => 'kid-animation-moonlight-dream',
                        'icon' => '🌙',
                        'description' => '달빛 아래 포근히 잠드는 몽환형 OST',
                        'prompt_template' => 'Write a moonlight bedtime kids song for "{{name}}" with soft lullaby rhythm, gentle humming moments, and short comforting lines. Keep melody calm, repetitive, and soothing for ages 3-8 with a peaceful sleepy ending.',
                    ],
                    [
                        'name' => '구름양 세기 자장가',
                        'slug' => 'kid-animation-cloud-sheep',
                        'icon' => '☁️',
                        'description' => '숫자 세기 놀이를 담은 안정형 자장 OST',
                        'prompt_template' => 'Create a count-the-cloud-sheep lullaby for "{{name}}" with very simple counting phrases, soft piano, and warm pad texture. Keep words minimal and reassuring so children can relax and fall asleep comfortably.',
                    ],
                ],
            ],
        ];

        $animationItemPromptMap = [];

        foreach ($subcategories as $subIndex => $sub) {
            $subPayload = [
                'name' => (string) ($sub['name'] ?? ''),
                'slug' => (string) ($sub['slug'] ?? ''),
                'icon' => (string) ($sub['icon'] ?? ''),
                'description' => (string) ($sub['description'] ?? ''),
                'prompt_template' => '',
                'level' => 'sub',
                'parent_id' => $animationTopId,
                'sort_order' => $subIndex + 1,
                'creation_kind' => 'theme',
            ];
            $subResult = upsertSeedCategoryNode($db, $subPayload, $hasKindColumn);
            $subId = (int) $subResult['id'];
            if ($subResult['created']) {
                $created++;
            } elseif ($subResult['updated']) {
                $updated++;
            }

            $items = is_array($sub['items'] ?? null) ? $sub['items'] : [];
            foreach ($items as $itemIndex => $item) {
                $itemSlug = trim((string) ($item['slug'] ?? ''));
                $itemPromptTemplate = (string) ($item['prompt_template'] ?? '');
                if ($itemSlug !== '' && $itemPromptTemplate !== '') {
                    $animationItemPromptMap[$itemSlug] = $itemPromptTemplate;
                }

                $itemPayload = [
                    'name' => (string) ($item['name'] ?? ''),
                    'slug' => $itemSlug,
                    'icon' => (string) ($item['icon'] ?? ''),
                    'description' => (string) ($item['description'] ?? ''),
                    'prompt_template' => $itemPromptTemplate,
                    'level' => 'item',
                    'parent_id' => $subId,
                    'sort_order' => $itemIndex + 1,
                    'creation_kind' => 'theme',
                ];
                $itemResult = upsertSeedCategoryNode($db, $itemPayload, $hasKindColumn);
                if ($itemResult['created']) {
                    $created++;
                } elseif ($itemResult['updated']) {
                    $updated++;
                }
            }
        }

        // Force prompt refresh for existing animation item categories as well.
        $promptRefreshed = overwriteCategoryPromptsBySlug(
            $db,
            $animationItemPromptMap,
            'item',
            'theme',
            $hasKindColumn
        );
        if ($promptRefreshed > 0) {
            $updated += $promptRefreshed;
        }

        if ($hasKindColumn) {
            $db->exec("UPDATE categories SET sort_order = 7 WHERE creation_kind = 'theme' AND level IN ('top','main','root','parent','1','level1','lv1') AND slug = 'brand'");
            $db->exec("UPDATE categories SET sort_order = 8 WHERE creation_kind = 'theme' AND level IN ('top','main','root','parent','1','level1','lv1') AND slug = 'bgm'");
            $db->exec("UPDATE categories SET sort_order = 9 WHERE creation_kind = 'theme' AND level IN ('top','main','root','parent','1','level1','lv1') AND slug = 'theme-animation-ost'");
            $db->exec("UPDATE categories SET is_active = 0 WHERE creation_kind = 'theme' AND level IN ('sub','middle','mid','child','2','level2','lv2') AND slug = 'kid-animation-ost'");
        } else {
            $db->exec("UPDATE categories SET sort_order = 7 WHERE level IN ('top','main','root','parent','1','level1','lv1') AND slug = 'brand'");
            $db->exec("UPDATE categories SET sort_order = 8 WHERE level IN ('top','main','root','parent','1','level1','lv1') AND slug = 'bgm'");
            $db->exec("UPDATE categories SET sort_order = 9 WHERE level IN ('top','main','root','parent','1','level1','lv1') AND slug = 'theme-animation-ost'");
            $db->exec("UPDATE categories SET is_active = 0 WHERE level IN ('sub','middle','mid','child','2','level2','lv2') AND slug = 'kid-animation-ost'");
        }

        $db->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Theme animation OST top hierarchy seeded',
            'created' => $created,
            'updated' => $updated,
            'prompt_refreshed' => $promptRefreshed,
        ]);
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to seed animation OST hierarchy: ' . $e->getMessage(),
        ]);
    }
}

function resolveThemeKidTopCategoryId(PDO $db, bool $hasKindColumn): ?int
{
    if ($hasKindColumn) {
        $stmt = $db->query("
            SELECT id
            FROM categories
            WHERE is_active = 1
              AND level IN ('top','main','root','parent','1','level1','lv1')
              AND creation_kind = 'theme'
              AND (
                    id = 1
                    OR slug = 'kid'
                    OR slug LIKE 'kid-%'
                    OR name = '아이'
                  )
            ORDER BY CASE WHEN slug = 'kid' THEN 0 WHEN name = '아이' THEN 1 WHEN id = 1 THEN 2 ELSE 3 END, id
            LIMIT 1
        ");
    } else {
        $stmt = $db->query("
            SELECT id
            FROM categories
            WHERE is_active = 1
              AND level IN ('top','main','root','parent','1','level1','lv1')
              AND (
                    id = 1
                    OR slug = 'kid'
                    OR slug LIKE 'kid-%'
                    OR name = '아이'
                  )
            ORDER BY CASE WHEN slug = 'kid' THEN 0 WHEN name = '아이' THEN 1 WHEN id = 1 THEN 2 ELSE 3 END, id
            LIMIT 1
        ");
    }

    $id = $stmt->fetchColumn();
    if (!$id) {
        return null;
    }
    return (int) $id;
}

function overwriteCategoryPromptsBySlug(
    PDO $db,
    array $slugToPrompt,
    string $level = 'item',
    string $creationKind = 'theme',
    bool $hasKindColumn = true
): int {
    if (empty($slugToPrompt)) {
        return 0;
    }

    $refreshed = 0;
    if ($hasKindColumn) {
        $stmt = $db->prepare(
            'UPDATE categories SET prompt_template = ?, is_active = 1 WHERE slug = ? AND level = ? AND creation_kind = ?'
        );
        foreach ($slugToPrompt as $slug => $promptTemplate) {
            $slug = trim((string) $slug);
            if ($slug === '') {
                continue;
            }
            $stmt->execute([(string) $promptTemplate, $slug, $level, $creationKind]);
            $refreshed += (int) $stmt->rowCount();
        }
        return $refreshed;
    }

    $stmt = $db->prepare(
        'UPDATE categories SET prompt_template = ?, is_active = 1 WHERE slug = ? AND level = ?'
    );
    foreach ($slugToPrompt as $slug => $promptTemplate) {
        $slug = trim((string) $slug);
        if ($slug === '') {
            continue;
        }
        $stmt->execute([(string) $promptTemplate, $slug, $level]);
        $refreshed += (int) $stmt->rowCount();
    }
    return $refreshed;
}

function upsertSeedCategoryNode(PDO $db, array $payload, bool $hasKindColumn): array
{
    $name = trim((string) ($payload['name'] ?? ''));
    $slug = trim((string) ($payload['slug'] ?? ''));
    $icon = trim((string) ($payload['icon'] ?? ''));
    $description = trim((string) ($payload['description'] ?? ''));
    $promptTemplate = trim((string) ($payload['prompt_template'] ?? ''));
    $level = normalizeCategoryLevel($payload['level'] ?? '') ?: 'item';
    $parentId = parseNullableInt($payload['parent_id'] ?? null);
    $sortOrder = (int) ($payload['sort_order'] ?? 0);
    $creationKind = normalizeCreationKind($payload['creation_kind'] ?? '') ?: 'genre';

    if ($name === '' || $slug === '') {
        throw new InvalidArgumentException('Seed node requires name and slug');
    }

    if ($level === 'top') {
        $parentId = null;
    }

    if ($hasKindColumn) {
        $stmt = $db->prepare('SELECT * FROM categories WHERE slug = ? AND level = ? AND creation_kind = ? ORDER BY id LIMIT 1');
        $stmt->execute([$slug, $level, $creationKind]);
    } else {
        $stmt = $db->prepare('SELECT * FROM categories WHERE slug = ? AND level = ? ORDER BY id LIMIT 1');
        $stmt->execute([$slug, $level]);
    }
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$existing) {
        if ($hasKindColumn) {
            $insert = $db->prepare(
                'INSERT INTO categories (name, slug, icon, description, prompt_template, level, parent_id, sort_order, is_active, creation_kind) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)'
            );
            $insert->execute([$name, $slug, $icon, $description, $promptTemplate, $level, $parentId, $sortOrder, $creationKind]);
        } else {
            $insert = $db->prepare(
                'INSERT INTO categories (name, slug, icon, description, prompt_template, level, parent_id, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)'
            );
            $insert->execute([$name, $slug, $icon, $description, $promptTemplate, $level, $parentId, $sortOrder]);
        }

        return ['id' => (int) $db->lastInsertId(), 'created' => true, 'updated' => false];
    }

    $id = (int) ($existing['id'] ?? 0);
    $nextName = trim((string) ($existing['name'] ?? '')) !== '' ? (string) $existing['name'] : $name;
    $nextIcon = trim((string) ($existing['icon'] ?? '')) !== '' ? (string) $existing['icon'] : $icon;
    $nextDescription = trim((string) ($existing['description'] ?? '')) !== '' ? (string) $existing['description'] : $description;
    $nextPrompt = trim((string) ($existing['prompt_template'] ?? '')) !== '' ? (string) $existing['prompt_template'] : $promptTemplate;

    if ($hasKindColumn) {
        $update = $db->prepare(
            'UPDATE categories SET name = ?, icon = ?, description = ?, prompt_template = ?, parent_id = ?, sort_order = ?, is_active = 1, creation_kind = ? WHERE id = ?'
        );
        $update->execute([$nextName, $nextIcon, $nextDescription, $nextPrompt, $parentId, $sortOrder, $creationKind, $id]);
    } else {
        $update = $db->prepare(
            'UPDATE categories SET name = ?, icon = ?, description = ?, prompt_template = ?, parent_id = ?, sort_order = ?, is_active = 1 WHERE id = ?'
        );
        $update->execute([$nextName, $nextIcon, $nextDescription, $nextPrompt, $parentId, $sortOrder, $id]);
    }

    return ['id' => $id, 'created' => false, 'updated' => true];
}

function getGenreDefaultCategorySeed(): array
{
    return [
        [
            'name' => '팝',
            'slug' => 'genre-pop',
            'icon' => '🎤',
            'description' => '메인스트림부터 감성 팝까지 폭넓은 팝 카테고리',
            'subcategories' => [
                [
                    'name' => '메인스트림 발라드',
                    'slug' => 'genre-pop-ballad-mainstream',
                    'icon' => '🎼',
                    'items' => [
                        ['name' => '감성 K-팝 발라드', 'slug' => 'genre-pop-ballad-emotional', 'icon' => '🎵', 'description' => '잔잔한 감정선의 고급 발라드', 'prompt_template' => 'Create a premium Korean pop ballad for "{{name}}" with cinematic structure, tasteful dynamic rises, refined harmonies, and poetic but clear storytelling.'],
                        ['name' => '로맨틱 발라드', 'slug' => 'genre-pop-romantic', 'icon' => '💫', 'description' => '관계의 감정선을 세밀하게 표현', 'prompt_template' => 'Generate an elegant romantic pop-ballad for "{{name}}" using warm acoustic textures, silky pads, and mature lyrical phrasing with emotional harmonic transitions.'],
                    ],
                ],
                [
                    'name' => '댄스 팝',
                    'slug' => 'genre-pop-dance',
                    'icon' => '🕺',
                    'items' => [
                        ['name' => '레트로 감각 댄스', 'slug' => 'genre-pop-dance-retro', 'icon' => '🪩', 'description' => '레트로와 현대 사운드의 균형', 'prompt_template' => 'Create a retro-fusion dance pop track for "{{name}}" with analog synth motifs, crisp kick-bass groove, and polished build-to-chorus transitions.'],
                        ['name' => '파워 코러스 팝', 'slug' => 'genre-pop-dance-power', 'icon' => '🚀', 'description' => '에너지 중심 코러스형 팝', 'prompt_template' => 'Compose a high-energy chorus-driven pop song for "{{name}}" with clean rhythmic accents, layered hooks, and premium radio-ready arrangement flow.'],
                    ],
                ],
                [
                    'name' => '시티 팝 / 코스모스 팝',
                    'slug' => 'genre-pop-city',
                    'icon' => '🌌',
                    'items' => [
                        ['name' => '올드웨이브 시티 팝', 'slug' => 'genre-pop-city-wave', 'icon' => '🏙️', 'description' => '80/90년대 감성 재해석', 'prompt_template' => 'Compose a premium city-pop track for "{{name}}" with warm electric piano, melodic guitar stabs, gentle groove, and glossy nostalgia-forward production.'],
                        ['name' => '네오 팝 스튜디오', 'slug' => 'genre-pop-city-studio', 'icon' => '🎹', 'description' => '세련된 스튜디오형 모던 팝', 'prompt_template' => 'Create an upscale neo-pop production for "{{name}}" with layered chords, clean vocal doubles, restrained transitions, and polished top-end clarity.'],
                    ],
                ],
                [
                    'name' => '어른을 위한 프리미엄 팝',
                    'slug' => 'genre-pop-adult',
                    'icon' => '🍷',
                    'items' => [
                        ['name' => '브런치 감성 팝', 'slug' => 'genre-pop-adult-brunch', 'icon' => '☀️', 'description' => '차분하고 세련된 데일리 팝', 'prompt_template' => 'Generate an elegant adult-pop track for "{{name}}" with acoustic warmth, subtle groove, and sophisticated chord movement for a refined emotional tone.'],
                        ['name' => '루프 기반 미니멀 팝', 'slug' => 'genre-pop-adult-loop', 'icon' => '🔁', 'description' => '반복 훅 기반의 미니멀 팝', 'prompt_template' => 'Create a minimal premium loop-pop song for "{{name}}" centered on one iconic motif and subtle harmonic evolution with clean modern dynamics.'],
                    ],
                ],
            ],
        ],
        [
            'name' => 'R&B & 소울',
            'slug' => 'genre-rnb',
            'icon' => '🎷',
            'description' => '세련된 코드와 감성 보컬 중심의 R&B/소울',
            'subcategories' => [
                [
                    'name' => '모던 R&B',
                    'slug' => 'genre-rnb-modern',
                    'icon' => '💿',
                    'items' => [
                        ['name' => '네오 R&B 그루브', 'slug' => 'genre-rnb-neo', 'icon' => '🎹', 'description' => '코드감 있는 네오 R&B', 'prompt_template' => 'Compose a sophisticated neo-R&B track for "{{name}}" with Rhodes layers, velvety vocal pocket, and polished groove architecture.'],
                        ['name' => '소울풀 발라드', 'slug' => 'genre-rnb-soul-ballad', 'icon' => '🎤', 'description' => '깊이 있는 소울 발라드', 'prompt_template' => 'Generate a soulful R&B ballad for "{{name}}" with restrained phrasing, rich harmony, and a tasteful emotional crescendo.'],
                    ],
                ],
                [
                    'name' => '하이브리드 R&B',
                    'slug' => 'genre-rnb-hybrid',
                    'icon' => '🌃',
                    'items' => [
                        ['name' => '알앤비 메트로', 'slug' => 'genre-rnb-hybrid-metro', 'icon' => '🚇', 'description' => '도시 감성 하이브리드', 'prompt_template' => 'Craft a premium hybrid R&B track for "{{name}}" with urban rhythmic detail, filtered chord motion, and clean vocal-forward section design.'],
                        ['name' => '소울풀 포크 R&B', 'slug' => 'genre-rnb-hybrid-folk', 'icon' => '🍂', 'description' => '포크 결합 소울', 'prompt_template' => 'Design a soulful folk-R&B song for "{{name}}" with warm acoustic textures, intimate vocals, and lyrical storytelling depth.'],
                    ],
                ],
                [
                    'name' => '럭셔리 소울',
                    'slug' => 'genre-rnb-luxury',
                    'icon' => '🏛️',
                    'items' => [
                        ['name' => '실내 콘서트풍 소울', 'slug' => 'genre-rnb-luxury-lounge', 'icon' => '🎙️', 'description' => '프리미엄 공연 감성', 'prompt_template' => 'Compose a luxury soul piece for "{{name}}" with elegant keys, layered harmonies, and refined dynamics suitable for intimate live-like staging.'],
                        ['name' => '심야 라운지 소울', 'slug' => 'genre-rnb-luxury-night', 'icon' => '🌙', 'description' => '심야 라운지 무드', 'prompt_template' => 'Create a premium late-night lounge soul track for "{{name}}" with dark warmth, restrained percussion, and smooth cinematic transitions.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '힙합',
            'slug' => 'genre-hiphop',
            'icon' => '🎤',
            'description' => '랩 플로우와 비트 텍스처 중심의 힙합',
            'subcategories' => [
                [
                    'name' => '클래식 힙합',
                    'slug' => 'genre-hiphop-classic',
                    'icon' => '🎧',
                    'items' => [
                        ['name' => '보컬 강조 힙합', 'slug' => 'genre-hiphop-vocal', 'icon' => '🎙️', 'description' => '랩+멜로디 밸런스', 'prompt_template' => 'Create a high-quality hip-hop track for "{{name}}" with expressive flow, punchy drums, and balanced vocal/instrument separation.'],
                        ['name' => '스트리트 라이트', 'slug' => 'genre-hiphop-street', 'icon' => '🌃', 'description' => '도시 텍스처 라이트 힙합', 'prompt_template' => 'Compose a modern street-style hip-hop beat for "{{name}}" with dark ambience, impactful percussion, and concise hook contrast.'],
                    ],
                ],
                [
                    'name' => '트랩 & 실험',
                    'slug' => 'genre-hiphop-trap',
                    'icon' => '🎛️',
                    'items' => [
                        ['name' => '메인스트림 트랩', 'slug' => 'genre-hiphop-trap-main', 'icon' => '🚦', 'description' => '최신 트랩 프로덕션', 'prompt_template' => 'Generate a premium trap-forward hip-hop track for "{{name}}" with layered hats, deep 808 control, and sharp modern transitions.'],
                        ['name' => '실험적 비트', 'slug' => 'genre-hiphop-experimental', 'icon' => '🧪', 'description' => '실험적 사운드 디자인', 'prompt_template' => 'Create an experimental hip-hop composition for "{{name}}" with unconventional rhythmic accents and cinematic tension while preserving musical coherence.'],
                    ],
                ],
                [
                    'name' => '보컬 하모니 힙합',
                    'slug' => 'genre-hiphop-harmony',
                    'icon' => '🎼',
                    'items' => [
                        ['name' => '솔로/하모니 믹스', 'slug' => 'genre-hiphop-harmony-mix', 'icon' => '🎤', 'description' => '랩과 하모니 결합', 'prompt_template' => 'Generate a vocal-harmony driven hip-hop song for "{{name}}" with alternating rap/sung sections and clean call-and-response transitions.'],
                        ['name' => '극적 하모니 랩', 'slug' => 'genre-hiphop-dramatic-harmony', 'icon' => '🎭', 'description' => '드라마틱 하모니 랩', 'prompt_template' => 'Create a dramatic harmony-infused hip-hop track for "{{name}}" with cinematic synth accents, strong chorus contour, and controlled emotional arc.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '록',
            'slug' => 'genre-rock',
            'icon' => '🎸',
            'description' => '밴드 중심의 다층적 록 사운드',
            'subcategories' => [
                [
                    'name' => '모던 록',
                    'slug' => 'genre-rock-modern',
                    'icon' => '🔥',
                    'items' => [
                        ['name' => '얼터너티브 록', 'slug' => 'genre-rock-alternative', 'icon' => '⚡', 'description' => '현대적 코드/리프 중심', 'prompt_template' => 'Create a dynamic alternative rock track for "{{name}}" with punchy drums, expressive distortion control, and a strong chorus release.'],
                        ['name' => '인디 록 발라드', 'slug' => 'genre-rock-indie-ballad', 'icon' => '🎚️', 'description' => '서정적 인디 록', 'prompt_template' => 'Compose an indie-rock ballad for "{{name}}" with clean-to-distorted guitar arcs, emotional vocal growth, and cinematic harmonic pacing.'],
                    ],
                ],
                [
                    'name' => '알터너티브·포스트 록',
                    'slug' => 'genre-rock-post',
                    'icon' => '🌫️',
                    'items' => [
                        ['name' => '확장형 인트로 록', 'slug' => 'genre-rock-post-intro', 'icon' => '🎚️', 'description' => '확장형 인트로 중심', 'prompt_template' => 'Create a post-rock influenced track for "{{name}}" with long-form intro, textured guitars, dynamic swells, and cinematic emotional payoff.'],
                        ['name' => '디스토션 미니멀리즘', 'slug' => 'genre-rock-distortion-minimal', 'icon' => '⚡', 'description' => '절제된 디스토션', 'prompt_template' => 'Generate a disciplined distortion-driven rock piece for "{{name}}" with tight riff economy, dynamic contrast, and clean final resolution.'],
                    ],
                ],
                [
                    'name' => '메탈/헤비 앰비언트',
                    'slug' => 'genre-rock-metal-ambient',
                    'icon' => '🔥',
                    'items' => [
                        ['name' => '헤비 앰비언트 메탈', 'slug' => 'genre-rock-heavy-ambient', 'icon' => '⚡', 'description' => '헤비+앰비언트 결합', 'prompt_template' => 'Create a heavy ambient metal track for "{{name}}" with controlled low-end distortion, tension/release dynamics, and spacious cinematic breakdowns.'],
                        ['name' => '프로그레시브 메탈', 'slug' => 'genre-rock-prog-metal', 'icon' => '🌋', 'description' => '정교한 진행형 메탈', 'prompt_template' => 'Compose a premium progressive metal track for "{{name}}" with odd-meter accents, layered guitar harmonies, and intentionally structured climactic progression.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '전자/댄스',
            'slug' => 'genre-electronic',
            'icon' => '🎛️',
            'description' => '클럽/스트리밍 친화형 일렉트로닉 사운드',
            'subcategories' => [
                [
                    'name' => '하우스 & 디스코',
                    'slug' => 'genre-electronic-house',
                    'icon' => '🪩',
                    'items' => [
                        ['name' => '하우스 그루브', 'slug' => 'genre-electronic-house-groove', 'icon' => '💎', 'description' => '정교한 하우스 리듬', 'prompt_template' => 'Compose a premium house track for "{{name}}" with clean four-on-the-floor pulse, evolving plucks, and polished modular arrangement sections.'],
                        ['name' => '디스코 플로우', 'slug' => 'genre-electronic-disco', 'icon' => '✨', 'description' => '모던 디스코 리해석', 'prompt_template' => 'Create a disco-influenced dance track for "{{name}}" with funky bass movement, rhythmic guitars, and bright arranged transitions.'],
                    ],
                ],
                [
                    'name' => '트랜스 & 프로그레시브',
                    'slug' => 'genre-electronic-trance',
                    'icon' => '🌀',
                    'items' => [
                        ['name' => '프로그레시브 트랜스', 'slug' => 'genre-electronic-trance-progressive', 'icon' => '🌠', 'description' => '서사형 트랜스', 'prompt_template' => 'Create an expressive progressive trance track for "{{name}}" with layered arpeggios, melodic breakdowns, and bright euphoric drop contour.'],
                        ['name' => '업스케일 업템포', 'slug' => 'genre-electronic-uplift', 'icon' => '🚄', 'description' => '고속 업리프트 전개', 'prompt_template' => 'Generate an uplifting trance-inspired track for "{{name}}" with polished risers, clear energy ramping, and emotionally precise climax design.'],
                    ],
                ],
                [
                    'name' => '퓨처 베이스',
                    'slug' => 'genre-electronic-future-bass',
                    'icon' => '🌐',
                    'items' => [
                        ['name' => '프리미엄 퓨처 베이스', 'slug' => 'genre-electronic-future-bass-premium', 'icon' => '🧊', 'description' => '시네마틱 퓨처 베이스', 'prompt_template' => 'Create a premium future bass track for "{{name}}" with emotional chord stacks, punchy drums, and clean sidechain-based depth.'],
                        ['name' => '감성 퓨처 팝 베이스', 'slug' => 'genre-electronic-future-bass-emotion', 'icon' => '🎇', 'description' => '감성 중심 퓨처 팝', 'prompt_template' => 'Compose a future-pop bass piece for "{{name}}" with heartfelt melody, warm bass contour, and clear refrain architecture with controlled emotional payoff.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '재즈',
            'slug' => 'genre-jazz',
            'icon' => '🎺',
            'description' => '스무스/스윙/보사노바까지 확장된 재즈',
            'subcategories' => [
                [
                    'name' => '스무스 재즈',
                    'slug' => 'genre-jazz-smooth',
                    'icon' => '🎷',
                    'items' => [
                        ['name' => '카페 재즈', 'slug' => 'genre-jazz-cafe', 'icon' => '☕', 'description' => '부드러운 라이브 감성', 'prompt_template' => 'Compose a smooth jazz track for "{{name}}" with warm piano voicings, brushed drums, and elegant sax phrasing for intimate listening.'],
                        ['name' => '모던 재즈 팝', 'slug' => 'genre-jazz-modern', 'icon' => '🎹', 'description' => '재즈+팝 하이브리드', 'prompt_template' => 'Generate a modern jazz-pop track for "{{name}}" blending harmonic sophistication, rhythmic groove, and polished vocal/melodic contour.'],
                    ],
                ],
                [
                    'name' => '빅밴드 / 스윙',
                    'slug' => 'genre-jazz-swing',
                    'icon' => '🎺',
                    'items' => [
                        ['name' => '오피스 스윙', 'slug' => 'genre-jazz-swing-office', 'icon' => '🕴️', 'description' => '정돈된 스윙 감성', 'prompt_template' => 'Compose a premium swing-jazz track for "{{name}}" with walking bass, brass accents, brushed groove, and balanced energetic elegance.'],
                        ['name' => '소울풀 빅밴드', 'slug' => 'genre-jazz-swing-bigband', 'icon' => '🎷', 'description' => '브라스 대편성', 'prompt_template' => 'Generate a luxurious big-band jazz track for "{{name}}" with full-section horn response, tight timing, and dynamic yet clean arrangement.'],
                    ],
                ],
                [
                    'name' => '보사노바 & 라틴 재즈',
                    'slug' => 'genre-jazz-bossa',
                    'icon' => '🌴',
                    'items' => [
                        ['name' => '센슈얼 보사노바', 'slug' => 'genre-jazz-bossa-sensual', 'icon' => '🍸', 'description' => '정교한 보사노바', 'prompt_template' => 'Create an elegant bossa-nova-inspired jazz track for "{{name}}" with nylon guitar rhythm, subtle percussion, and smooth advanced harmony.'],
                        ['name' => '라틴 재즈 밤', 'slug' => 'genre-jazz-bossa-late-night', 'icon' => '🌙', 'description' => '심야 라틴 재즈', 'prompt_template' => 'Compose a late-night Latin jazz piece for "{{name}}" with rich percussion layers, expressive keys, and cinematic emotional pacing.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '인디/포크',
            'slug' => 'genre-indie-folk',
            'icon' => '🌿',
            'description' => '어쿠스틱 질감과 서사형 멜로디 중심의 인디/포크',
            'subcategories' => [
                [
                    'name' => '어쿠스틱 포크',
                    'slug' => 'genre-indie-folk-acoustic',
                    'icon' => '🪕',
                    'items' => [
                        ['name' => '캠프파이어 포크', 'slug' => 'genre-indie-folk-acoustic-campfire', 'icon' => '🔥', 'description' => '따뜻한 합주형 포크', 'prompt_template' => 'Compose a warm acoustic folk song for "{{name}}" with fingerpicked guitar, light percussive pulse, and conversational storytelling. Keep arrangement organic and intimate, with a memorable refrain suitable for sing-along moments.'],
                        ['name' => '새벽 감성 포크', 'slug' => 'genre-indie-folk-acoustic-dawn', 'icon' => '🌅', 'description' => '고요한 아침 무드', 'prompt_template' => 'Create a dawn-inspired indie folk track for "{{name}}" with airy acoustic guitar voicings, soft humming textures, and restrained dynamics. Focus on poetic lyrics and subtle emotional lift into the chorus.'],
                    ],
                ],
                [
                    'name' => '인디 팝 포크',
                    'slug' => 'genre-indie-folk-pop',
                    'icon' => '🎧',
                    'items' => [
                        ['name' => '미니멀 인디 포크팝', 'slug' => 'genre-indie-folk-pop-minimal', 'icon' => '🕊️', 'description' => '절제된 미니멀 편성', 'prompt_template' => 'Generate a minimal indie folk-pop song for "{{name}}" with clean acoustic layers, subtle bass movement, and concise melodic hooks. Maintain a modern mix aesthetic while preserving handmade warmth.'],
                        ['name' => '여행 브이로그 포크팝', 'slug' => 'genre-indie-folk-pop-travel', 'icon' => '🧳', 'description' => '이동감 있는 밝은 포크팝', 'prompt_template' => 'Create an uplifting travel-themed indie folk-pop track for "{{name}}" using bright strums, claps, and lightweight percussion. Build a chorus that feels open-road cinematic with crisp, easy-to-follow lyrical phrasing.'],
                    ],
                ],
                [
                    'name' => '컨템포러리 싱어송라이터',
                    'slug' => 'genre-indie-folk-singer-songwriter',
                    'icon' => '✍️',
                    'items' => [
                        ['name' => '고백형 싱어송라이터', 'slug' => 'genre-indie-folk-singer-confessional', 'icon' => '💌', 'description' => '진솔한 1인칭 서사', 'prompt_template' => 'Compose a confessional singer-songwriter piece for "{{name}}" with intimate vocal focus, nuanced chord substitutions, and diary-like lyrical arc. Keep production clean and emotionally transparent with tasteful harmonic tension.'],
                        ['name' => '도시 밤 싱어송라이터', 'slug' => 'genre-indie-folk-singer-citynight', 'icon' => '🌃', 'description' => '도시 야경 감성', 'prompt_template' => 'Write a city-night singer-songwriter track for "{{name}}" blending acoustic guitar, soft keys, and understated ambient textures. Aim for reflective storytelling with elegant melodic contour and mature pacing.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '클래식/네오클래식',
            'slug' => 'genre-classical-neoclassical',
            'icon' => '🎻',
            'description' => '오케스트라/피아노 중심의 서사적 클래식 사운드',
            'subcategories' => [
                [
                    'name' => '네오클래식 피아노',
                    'slug' => 'genre-classical-neoclassical-piano',
                    'icon' => '🎹',
                    'items' => [
                        ['name' => '미니멀 피아노 스케이프', 'slug' => 'genre-classical-neoclassical-piano-minimal', 'icon' => '🫧', 'description' => '반복 모티프 중심', 'prompt_template' => 'Compose a neoclassical minimal piano piece for "{{name}}" with repeating motifs, gradual harmonic evolution, and pristine dynamic control. Keep emotional motion subtle but intentional, with cinematic closing cadence.'],
                        ['name' => '감성 서사 피아노', 'slug' => 'genre-classical-neoclassical-piano-lyrical', 'icon' => '🕯️', 'description' => '선율 중심 서사형', 'prompt_template' => 'Create a lyrical neoclassical piano composition for "{{name}}" featuring expressive melody, legato phrasing, and nuanced rubato-like flow. Maintain elegant structure from intimate intro to resonant thematic resolution.'],
                    ],
                ],
                [
                    'name' => '챔버 오케스트라',
                    'slug' => 'genre-classical-neoclassical-chamber',
                    'icon' => '🎼',
                    'items' => [
                        ['name' => '현악 앙상블 서정곡', 'slug' => 'genre-classical-neoclassical-chamber-strings', 'icon' => '🎻', 'description' => '스트링 중심의 품격 있는 전개', 'prompt_template' => 'Generate a chamber-string led neoclassical piece for "{{name}}" with expressive viola/cello voicings, controlled crescendos, and refined voice-leading. Aim for emotional sophistication and concert-hall clarity.'],
                        ['name' => '목관 감성 인터루드', 'slug' => 'genre-classical-neoclassical-chamber-woodwind', 'icon' => '🪈', 'description' => '목관 솔로 중심 인터루드', 'prompt_template' => 'Compose a woodwind-focused chamber interlude for "{{name}}" with graceful melodic exchanges, transparent harmonic bed, and subtle rhythmic breathing. Keep phrasing narrative and elegantly cinematic.'],
                    ],
                ],
                [
                    'name' => '시네마틱 클래식',
                    'slug' => 'genre-classical-neoclassical-cinematic',
                    'icon' => '🎬',
                    'items' => [
                        ['name' => '웅장한 오프닝 테마', 'slug' => 'genre-classical-neoclassical-cinematic-opening', 'icon' => '🏛️', 'description' => '대편성 오프닝', 'prompt_template' => 'Create a grand cinematic-classical opening theme for "{{name}}" with full orchestral layering, impactful timpani accents, and clearly staged thematic development. Preserve high-end polish with disciplined arrangement density.'],
                        ['name' => '감동 엔딩 크레딧', 'slug' => 'genre-classical-neoclassical-cinematic-ending', 'icon' => '🌠', 'description' => '정서적 여운 중심 엔딩', 'prompt_template' => 'Compose an emotional ending-credits neoclassical piece for "{{name}}" using piano-strings foundation, delayed harmonic release, and luminous final cadence. Prioritize elegant emotional payoff over excessive orchestration.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '월드뮤직',
            'slug' => 'genre-worldmusic',
            'icon' => '🌍',
            'description' => '지역 고유 리듬과 현대 프로덕션을 결합한 월드 사운드',
            'subcategories' => [
                [
                    'name' => '라틴/레게톤',
                    'slug' => 'genre-worldmusic-latin',
                    'icon' => '💃',
                    'items' => [
                        ['name' => '모던 레게톤 팝', 'slug' => 'genre-worldmusic-latin-reggaeton', 'icon' => '🪘', 'description' => '도시형 라틴 댄스', 'prompt_template' => 'Create a modern reggaeton-pop track for "{{name}}" with tight dembow rhythm, melodic synth toplines, and polished urban low-end. Keep transitions smooth and chorus highly danceable with international-pop accessibility.'],
                        ['name' => '트로피컬 라틴 무드', 'slug' => 'genre-worldmusic-latin-tropical', 'icon' => '🍍', 'description' => '여름감 트로피컬 라틴', 'prompt_template' => 'Compose a tropical Latin-inspired song for "{{name}}" using percussive guitar patterns, warm hand percussion, and sunny melodic phrasing. Balance groove-forward sections with elegant harmonic movement.'],
                    ],
                ],
                [
                    'name' => '아프로비트/아프로팝',
                    'slug' => 'genre-worldmusic-afro',
                    'icon' => '🥁',
                    'items' => [
                        ['name' => '프리미엄 아프로팝', 'slug' => 'genre-worldmusic-afro-pop', 'icon' => '✨', 'description' => '세련된 아프로팝 프로덕션', 'prompt_template' => 'Generate a premium afropop track for "{{name}}" with interlocking percussion patterns, melodic bass groove, and bright vocal call-response textures. Keep structure concise and club-ready while maintaining musical depth.'],
                        ['name' => '딥 아프로 퓨전', 'slug' => 'genre-worldmusic-afro-fusion', 'icon' => '🌅', 'description' => '딥그루브 퓨전형', 'prompt_template' => 'Compose an afro-fusion track for "{{name}}" blending organic percussive layers, atmospheric synth pads, and evolving rhythmic motifs. Prioritize groove continuity with cinematic section transitions.'],
                    ],
                ],
                [
                    'name' => '켈틱/에스닉 판타지',
                    'slug' => 'genre-worldmusic-celtic-ethnic',
                    'icon' => '🪄',
                    'items' => [
                        ['name' => '켈틱 모험 테마', 'slug' => 'genre-worldmusic-celtic-adventure', 'icon' => '🍀', 'description' => '휘슬·피들 중심 모험곡', 'prompt_template' => 'Create a Celtic adventure-inspired composition for "{{name}}" with whistle lead, fiddle textures, and driving frame-drum rhythm. Build a clear narrative arc suitable for fantasy travel scenes.'],
                        ['name' => '에스닉 명상 무드', 'slug' => 'genre-worldmusic-celtic-ethnic-meditative', 'icon' => '🕊️', 'description' => '전통 악기 기반 명상형', 'prompt_template' => 'Compose an ethnic-meditative worldmusic piece for "{{name}}" with airy flute timbres, drone-like harmonic bed, and restrained hand-percussion detail. Emphasize spaciousness and timeless atmosphere with subtle melodic ornamentation.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '트로트/성인가요',
            'slug' => 'genre-trot',
            'icon' => '🎙️',
            'description' => '정통 트로트부터 현대형 세미트로트까지 포괄',
            'subcategories' => [
                [
                    'name' => '정통 트로트',
                    'slug' => 'genre-trot-classic',
                    'icon' => '🪗',
                    'items' => [
                        ['name' => '한(恨) 서정 트로트', 'slug' => 'genre-trot-classic-ballad', 'icon' => '🌙', 'description' => '깊은 정서와 서정 멜로디', 'prompt_template' => 'Compose a refined classic trot song for "{{name}}" with expressive vocal contour, traditional melodic turns, and dignified accompaniment. Keep lyrical storytelling heartfelt and timeless with clear verse-to-chorus emotional escalation.'],
                        ['name' => '흥겨운 잔치 트로트', 'slug' => 'genre-trot-classic-party', 'icon' => '🎉', 'description' => '행사형 흥겨운 전개', 'prompt_template' => 'Create an upbeat celebration-style trot track for "{{name}}" with lively rhythm section, brass/accordion accents, and chant-friendly hook lines. Preserve authentic trot phrasing while maintaining polished modern mix clarity.'],
                    ],
                ],
                [
                    'name' => '세미트로트/댄스',
                    'slug' => 'genre-trot-semi-dance',
                    'icon' => '💃',
                    'items' => [
                        ['name' => '세미트로트 댄스팝', 'slug' => 'genre-trot-semi-dance-pop', 'icon' => '✨', 'description' => '댄서블 현대형 트로트', 'prompt_template' => 'Generate a semi-trot dance-pop song for "{{name}}" that blends trot vocal inflection with modern dance groove, bright synth hooks, and catchy repetitive chorus phrasing. Keep arrangement energetic but vocally comfortable.'],
                        ['name' => '클럽형 일렉트로트', 'slug' => 'genre-trot-semi-electro', 'icon' => '🪩', 'description' => '일렉트로닉 결합 트로트', 'prompt_template' => 'Create an electro-trot track for "{{name}}" with punchy kick-bass foundation, rhythmic synth stabs, and polished pre-chorus lift. Balance contemporary club energy with unmistakable trot melodic identity.'],
                    ],
                ],
                [
                    'name' => '감성 트로트 발라드',
                    'slug' => 'genre-trot-emotional',
                    'icon' => '💌',
                    'items' => [
                        ['name' => '그리움 발라드 트로트', 'slug' => 'genre-trot-emotional-longing', 'icon' => '🍂', 'description' => '그리움 중심 정서형', 'prompt_template' => 'Compose an emotional trot-ballad for "{{name}}" with elegant strings, restrained rhythmic pulse, and deeply expressive vocal space. Build a mature narrative arc centered on longing, memory, and gentle catharsis.'],
                        ['name' => '위로형 트로트 발라드', 'slug' => 'genre-trot-emotional-comfort', 'icon' => '🕯️', 'description' => '따뜻한 위로 중심', 'prompt_template' => 'Create a comforting trot-ballad song for "{{name}}" using warm harmonic movement, lyrical sincerity, and smooth dynamic development. Keep the melody memorable and supportive, suitable for broad audience singability.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '뉴에이지/앰비언트',
            'slug' => 'genre-newage-ambient',
            'icon' => '🌌',
            'description' => '휴식·몰입·공간감을 강조한 인스트루멘탈 중심 장르',
            'subcategories' => [
                [
                    'name' => '힐링 피아노',
                    'slug' => 'genre-newage-ambient-piano',
                    'icon' => '🎹',
                    'items' => [
                        ['name' => '아침 햇살 피아노', 'slug' => 'genre-newage-ambient-piano-morning', 'icon' => '☀️', 'description' => '맑고 따뜻한 피아노 무드', 'prompt_template' => 'Compose a healing new-age piano piece for "{{name}}" with luminous chord voicings, gentle arpeggiated motion, and breathing room between phrases. Keep emotional tone optimistic and calmly uplifting.'],
                        ['name' => '밤하늘 피아노 드림', 'slug' => 'genre-newage-ambient-piano-night', 'icon' => '🌙', 'description' => '잔잔한 야간 감성', 'prompt_template' => 'Create a night-themed ambient piano track for "{{name}}" with soft reverb tails, sparse melodic motifs, and delicate harmonic color shifts. Prioritize stillness and emotional clarity over complexity.'],
                    ],
                ],
                [
                    'name' => '앰비언트 스케이프',
                    'slug' => 'genre-newage-ambient-soundscape',
                    'icon' => '🫧',
                    'items' => [
                        ['name' => '딥 앰비언트 드론', 'slug' => 'genre-newage-ambient-soundscape-drone', 'icon' => '🌫️', 'description' => '저주파 공간형 사운드', 'prompt_template' => 'Generate a deep ambient soundscape for "{{name}}" with evolving drone layers, subtle tonal movement, and minimal transient events. Emphasize immersive spatial depth and slow emotional progression.'],
                        ['name' => '자연 결합 앰비언트', 'slug' => 'genre-newage-ambient-soundscape-nature', 'icon' => '🌿', 'description' => '자연 질감 결합형', 'prompt_template' => 'Compose a nature-infused ambient track for "{{name}}" with airy pads, distant textures, and softly integrated environmental cues. Keep the sonic profile clean, meditative, and non-intrusive.'],
                    ],
                ],
                [
                    'name' => '집중/스터디 무드',
                    'slug' => 'genre-newage-ambient-focus',
                    'icon' => '📚',
                    'items' => [
                        ['name' => '집중 루프 앰비언트', 'slug' => 'genre-newage-ambient-focus-loop', 'icon' => '🔁', 'description' => '지속 집중용 루프형', 'prompt_template' => 'Create a focus-oriented ambient piece for "{{name}}" using low-distraction rhythmic consistency, clean frequency separation, and subtle harmonic cycling. Optimize for long-duration concentration without abrupt shifts.'],
                        ['name' => '딥워크 피아노 앰비언트', 'slug' => 'genre-newage-ambient-focus-deepwork', 'icon' => '🧠', 'description' => '몰입 작업용 피아노', 'prompt_template' => 'Compose a deep-work piano ambient track for "{{name}}" with steady pulse hints, restrained melodic gestures, and gently evolving harmonic bed. Keep dynamics controlled and mentally grounding.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '국악 퓨전',
            'slug' => 'genre-korean-traditional-fusion',
            'icon' => '🪭',
            'description' => '한국 전통 요소와 현대 프로덕션의 융합 장르',
            'subcategories' => [
                [
                    'name' => '국악 발라드 퓨전',
                    'slug' => 'genre-korean-traditional-fusion-ballad',
                    'icon' => '🎻',
                    'items' => [
                        ['name' => '가야금 서정 발라드', 'slug' => 'genre-korean-traditional-fusion-ballad-gayageum', 'icon' => '🪕', 'description' => '가야금 중심 서정형', 'prompt_template' => 'Compose a Korean traditional-fusion ballad for "{{name}}" featuring gayageum-inspired melodic motifs, modern string pads, and emotional vocal contour. Blend heritage color with contemporary clarity and cinematic pacing.'],
                        ['name' => '해금 감성 서사', 'slug' => 'genre-korean-traditional-fusion-ballad-haegeum', 'icon' => '🎼', 'description' => '해금 톤 중심 서사', 'prompt_template' => 'Create an elegant fusion ballad for "{{name}}" centered on haegeum-like expressive lines, restrained rhythm section, and warm modern harmonies. Preserve Korean emotional nuance with refined arrangement balance.'],
                    ],
                ],
                [
                    'name' => '국악 비트 퓨전',
                    'slug' => 'genre-korean-traditional-fusion-beat',
                    'icon' => '🥁',
                    'items' => [
                        ['name' => '사물놀이 하이브리드', 'slug' => 'genre-korean-traditional-fusion-beat-samulnori', 'icon' => '⚡', 'description' => '타악 중심 하이브리드', 'prompt_template' => 'Generate a Korean percussion-fusion track for "{{name}}" with samulnori-inspired rhythmic patterns, modern bass groove, and high-impact sectional transitions. Keep rhythm architecture intricate yet danceable.'],
                        ['name' => '퓨전 국악 힙비트', 'slug' => 'genre-korean-traditional-fusion-beat-hip', 'icon' => '🎧', 'description' => '전통+힙합 비트 결합', 'prompt_template' => 'Create a modern Korean traditional-hip fusion beat for "{{name}}" combining janggu-inspired accents with contemporary drum programming and spacious melodic hooks. Maintain cultural identity while sounding current and premium.'],
                    ],
                ],
                [
                    'name' => '시네마틱 국악 퓨전',
                    'slug' => 'genre-korean-traditional-fusion-cinematic',
                    'icon' => '🎬',
                    'items' => [
                        ['name' => '사극 오프닝 테마', 'slug' => 'genre-korean-traditional-fusion-cinematic-opening', 'icon' => '🏯', 'description' => '웅장한 사극풍 오프닝', 'prompt_template' => 'Compose a cinematic Korean traditional-fusion opening theme for "{{name}}" with taepyeongso-like lead color, large percussion foundation, and epic orchestral layering. Build a strong historical grandeur arc with polished modern mix.'],
                        ['name' => '서사형 엔딩 퓨전', 'slug' => 'genre-korean-traditional-fusion-cinematic-ending', 'icon' => '🌠', 'description' => '여운 중심 엔딩곡', 'prompt_template' => 'Create a cinematic ending fusion piece for "{{name}}" blending Korean traditional timbres and orchestral textures, with gradual emotional expansion and graceful closing cadence. Emphasize depth, dignity, and narrative continuity.'],
                    ],
                ],
            ],
        ],
    ];
}

function getSituationDefaultCategorySeed(): array
{
    return [
        [
            'name' => '일상 루틴',
            'slug' => 'situation-daily-routine',
            'icon' => '🕰️',
            'description' => '하루의 시간대와 루틴에 맞춘 상황형 음악',
            'subcategories' => [
                [
                    'name' => '아침 시작',
                    'slug' => 'situation-daily-morning',
                    'icon' => '🌅',
                    'items' => [
                        ['name' => '상쾌한 기상', 'slug' => 'situation-daily-morning-refresh', 'icon' => '☀️', 'description' => '밝게 하루를 여는 무드', 'prompt_template' => 'Create a bright morning scene track for "{{name}}" with clean rhythm, warm keys, and optimistic melodic contour suitable for starting the day.'],
                        ['name' => '조용한 준비 시간', 'slug' => 'situation-daily-morning-calm', 'icon' => '🍞', 'description' => '차분한 준비 루틴', 'prompt_template' => 'Compose a calm early-morning soundtrack for "{{name}}" with soft instrumentation, gentle tempo, and understated emotional pacing for a peaceful preparation scene.'],
                    ],
                ],
                [
                    'name' => '출근/등교',
                    'slug' => 'situation-daily-commute',
                    'icon' => '🚇',
                    'items' => [
                        ['name' => '도시 템포 출근길', 'slug' => 'situation-daily-commute-city', 'icon' => '🏙️', 'description' => '도시 리듬 중심', 'prompt_template' => 'Generate a city-commute themed track for "{{name}}" with steady pulse, modern groove, and forward-driving arrangement that reflects busy urban movement.'],
                        ['name' => '가벼운 등굣길', 'slug' => 'situation-daily-commute-school', 'icon' => '🎒', 'description' => '경쾌한 이동 무드', 'prompt_template' => 'Compose a light and cheerful school-commute song for "{{name}}" with playful rhythm and easy melodic phrasing that feels youthful and energetic.'],
                    ],
                ],
                [
                    'name' => '밤/하루 마무리',
                    'slug' => 'situation-daily-night',
                    'icon' => '🌙',
                    'items' => [
                        ['name' => '잔잔한 야간 휴식', 'slug' => 'situation-daily-night-rest', 'icon' => '🛋️', 'description' => '하루 끝 휴식감', 'prompt_template' => 'Create a soft night-wind-down track for "{{name}}" with gentle harmonic flow, low-intensity dynamics, and warm timbral balance for after-hours relaxation.'],
                        ['name' => '감성 야경 산책', 'slug' => 'situation-daily-night-walk', 'icon' => '🚶', 'description' => '야경 산책 무드', 'prompt_template' => 'Compose an emotional night-walk scene piece for "{{name}}" with reflective melody, subtle beat texture, and cinematic ambience to convey quiet introspection.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '여행/이동',
            'slug' => 'situation-travel-mobility',
            'icon' => '🧳',
            'description' => '이동과 여행 장면을 위한 분위기 중심 음악',
            'subcategories' => [
                [
                    'name' => '로드트립',
                    'slug' => 'situation-travel-roadtrip',
                    'icon' => '🚗',
                    'items' => [
                        ['name' => '하이웨이 드라이브', 'slug' => 'situation-travel-roadtrip-highway', 'icon' => '🛣️', 'description' => '속도감 있는 이동 장면', 'prompt_template' => 'Create a road-trip driving track for "{{name}}" with open-road energy, rhythmic guitar/synth motion, and uplifting chorus-like development.'],
                        ['name' => '해안도로 선셋', 'slug' => 'situation-travel-roadtrip-coast', 'icon' => '🌊', 'description' => '해안선 감성 무드', 'prompt_template' => 'Compose a coastal sunset travel piece for "{{name}}" with warm harmonic colors, gentle groove, and expansive atmosphere suited for scenic driving sequences.'],
                    ],
                ],
                [
                    'name' => '비행/공항',
                    'slug' => 'situation-travel-airport',
                    'icon' => '✈️',
                    'items' => [
                        ['name' => '출국 설렘', 'slug' => 'situation-travel-airport-departure', 'icon' => '🛫', 'description' => '출발 직전 기대감', 'prompt_template' => 'Generate an airport departure soundtrack for "{{name}}" with anticipatory build, clean modern texture, and confident melodic lift that captures travel excitement.'],
                        ['name' => '도착의 안도감', 'slug' => 'situation-travel-airport-arrival', 'icon' => '🛬', 'description' => '도착 후 안정감', 'prompt_template' => 'Compose a landing-and-arrival scene track for "{{name}}" with warm resolution, balanced dynamics, and gentle emotional release after a long journey.'],
                    ],
                ],
                [
                    'name' => '도시 탐방',
                    'slug' => 'situation-travel-citywalk',
                    'icon' => '🗺️',
                    'items' => [
                        ['name' => '낯선 도시 걷기', 'slug' => 'situation-travel-citywalk-explore', 'icon' => '👟', 'description' => '탐험형 산책 무드', 'prompt_template' => 'Create a city-exploration track for "{{name}}" with curious rhythmic motifs, modern tonal palette, and dynamic transitions that support continuous walking visuals.'],
                        ['name' => '로컬 마켓 투어', 'slug' => 'situation-travel-citywalk-market', 'icon' => '🛍️', 'description' => '활기찬 로컬 현장감', 'prompt_template' => 'Compose a lively local-market scene song for "{{name}}" with bright percussive details, playful groove, and upbeat melodic accents suitable for travel vlog storytelling.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '작업/학습',
            'slug' => 'situation-work-study',
            'icon' => '💻',
            'description' => '집중, 몰입, 생산성을 위한 상황 맞춤 음악',
            'subcategories' => [
                [
                    'name' => '딥워크',
                    'slug' => 'situation-work-deepfocus',
                    'icon' => '🧠',
                    'items' => [
                        ['name' => '집중 유지 루프', 'slug' => 'situation-work-deepfocus-loop', 'icon' => '🔁', 'description' => '지속 집중형', 'prompt_template' => 'Generate a deep-focus work track for "{{name}}" with low-distraction arrangement, stable pulse, and subtle harmonic movement optimized for long concentration sessions.'],
                        ['name' => '창작 몰입 세션', 'slug' => 'situation-work-deepfocus-creative', 'icon' => '🎨', 'description' => '창작 몰입형 무드', 'prompt_template' => 'Compose a creative-flow soundtrack for "{{name}}" with refined textural layers, controlled rhythmic propulsion, and emotionally neutral-yet-inspiring progression.'],
                    ],
                ],
                [
                    'name' => '카페/코워킹',
                    'slug' => 'situation-work-cafe',
                    'icon' => '☕',
                    'items' => [
                        ['name' => '카페 집중 무드', 'slug' => 'situation-work-cafe-focus', 'icon' => '📒', 'description' => '카페형 배경 음악', 'prompt_template' => 'Create a cafe-working scene track for "{{name}}" with mellow groove, warm key textures, and unobtrusive melodic pacing suitable for productivity in social spaces.'],
                        ['name' => '코워킹 네트워크 데이', 'slug' => 'situation-work-cafe-network', 'icon' => '🤝', 'description' => '활기+집중 밸런스', 'prompt_template' => 'Compose a coworking-day soundtrack for "{{name}}" balancing friendly energy and focus, with clean beat architecture and polished contemporary timbre choices.'],
                    ],
                ],
                [
                    'name' => '발표/프레젠테이션',
                    'slug' => 'situation-work-presentation',
                    'icon' => '📊',
                    'items' => [
                        ['name' => '오프닝 임팩트', 'slug' => 'situation-work-presentation-opening', 'icon' => '🚀', 'description' => '시작 집중도 상승', 'prompt_template' => 'Generate a presentation-opening music cue for "{{name}}" with confident momentum, clean hits, and a premium modern tone that enhances first-impression impact.'],
                        ['name' => '클로징 성공 무드', 'slug' => 'situation-work-presentation-closing', 'icon' => '🏁', 'description' => '마무리 성취감', 'prompt_template' => 'Compose a successful-closing scene track for "{{name}}" with uplifting harmonic resolution, moderate intensity, and a polished finale suitable for conclusion moments.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '행사/이벤트',
            'slug' => 'situation-event-celebration',
            'icon' => '🎉',
            'description' => '축하, 기념, 현장 분위기를 살리는 이벤트 음악',
            'subcategories' => [
                [
                    'name' => '생일/파티',
                    'slug' => 'situation-event-birthday',
                    'icon' => '🎂',
                    'items' => [
                        ['name' => '생일 하이라이트', 'slug' => 'situation-event-birthday-highlight', 'icon' => '🎈', 'description' => '주인공 중심 축하무드', 'prompt_template' => 'Create a birthday highlight track for "{{name}}" with festive energy, catchy rhythmic accents, and joyful melodic phrasing suitable for celebration montage scenes.'],
                        ['name' => '하우스 파티 텐션업', 'slug' => 'situation-event-birthday-houseparty', 'icon' => '🪩', 'description' => '파티 에너지 상승', 'prompt_template' => 'Compose a house-party celebration song for "{{name}}" with energetic groove, bright synth elements, and high-engagement chorus energy tailored for social event footage.'],
                    ],
                ],
                [
                    'name' => '웨딩/기념식',
                    'slug' => 'situation-event-wedding',
                    'icon' => '💍',
                    'items' => [
                        ['name' => '입장/세리머니', 'slug' => 'situation-event-wedding-ceremony', 'icon' => '👰', 'description' => '격식+감동 중심', 'prompt_template' => 'Create an elegant wedding-ceremony track for "{{name}}" with graceful harmonic language, cinematic build, and emotional melodic lines suitable for key ceremonial moments.'],
                        ['name' => '피로연 축하 무드', 'slug' => 'situation-event-wedding-reception', 'icon' => '🥂', 'description' => '따뜻한 축하 분위기', 'prompt_template' => 'Compose a wedding-reception celebration track for "{{name}}" with warm groove, polished arrangement, and uplifting emotional tone balancing sophistication and joy.'],
                    ],
                ],
                [
                    'name' => '스포츠/응원',
                    'slug' => 'situation-event-sports',
                    'icon' => '🏟️',
                    'items' => [
                        ['name' => '출정식 응원 테마', 'slug' => 'situation-event-sports-cheer', 'icon' => '📣', 'description' => '팀 사기 고양형', 'prompt_template' => 'Generate a sports-cheer anthem for "{{name}}" with strong rhythmic drive, chant-friendly hook, and motivational build designed for crowd engagement moments.'],
                        ['name' => '승리 세리머니', 'slug' => 'situation-event-sports-victory', 'icon' => '🏆', 'description' => '승리 클라이맥스', 'prompt_template' => 'Compose a victory-ceremony track for "{{name}}" with triumphant harmonic contour, impactful percussion accents, and cinematic finale suitable for winning highlight edits.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '콘텐츠/촬영',
            'slug' => 'situation-content-production',
            'icon' => '🎥',
            'description' => '영상, 브이로그, 숏폼 제작에 특화된 장면형 음악',
            'subcategories' => [
                [
                    'name' => '브이로그',
                    'slug' => 'situation-content-vlog',
                    'icon' => '📹',
                    'items' => [
                        ['name' => '데일리 브이로그 오프닝', 'slug' => 'situation-content-vlog-opening', 'icon' => '✨', 'description' => '밝은 오프닝용', 'prompt_template' => 'Create a daily-vlog opening track for "{{name}}" with friendly groove, concise intro hook, and modern clean mix optimized for fast scene transitions.'],
                        ['name' => '감성 브이로그 엔딩', 'slug' => 'situation-content-vlog-ending', 'icon' => '🌆', 'description' => '여운형 엔딩용', 'prompt_template' => 'Compose a reflective vlog-ending track for "{{name}}" with gentle harmonic release, understated rhythm, and warm ambient tail for emotional closing shots.'],
                    ],
                ],
                [
                    'name' => '숏폼/릴스',
                    'slug' => 'situation-content-shortform',
                    'icon' => '📱',
                    'items' => [
                        ['name' => '15초 임팩트 훅', 'slug' => 'situation-content-shortform-hook', 'icon' => '⚡', 'description' => '짧고 강한 후킹', 'prompt_template' => 'Generate a short-form content hook track for "{{name}}" with immediate impact, rhythmic punch, and compact arrangement optimized for 10-20 second vertical clips.'],
                        ['name' => '트렌디 전환 컷', 'slug' => 'situation-content-shortform-transition', 'icon' => '🪄', 'description' => '컷 전환 강조', 'prompt_template' => 'Create a trendy transition-focused short-form track for "{{name}}" with crisp percussive accents, syncopated movement, and clean section changes suitable for edit points.'],
                    ],
                ],
                [
                    'name' => '다큐/인터뷰',
                    'slug' => 'situation-content-documentary',
                    'icon' => '🎙️',
                    'items' => [
                        ['name' => '휴먼 다큐 감성', 'slug' => 'situation-content-documentary-human', 'icon' => '🧩', 'description' => '공감형 다큐 무드', 'prompt_template' => 'Compose a human-documentary background track for "{{name}}" with emotional restraint, transparent harmonic support, and narrative-friendly pacing for voice-over clarity.'],
                        ['name' => '인터뷰 인사이트 무드', 'slug' => 'situation-content-documentary-interview', 'icon' => '💡', 'description' => '신뢰감 있는 인터뷰 배경', 'prompt_template' => 'Create an interview-support soundtrack for "{{name}}" with calm momentum, neutral-modern timbre, and subtle dynamic arcs that enhance credibility and focus.'],
                    ],
                ],
            ],
        ],
    ];
}

function getEmotionDefaultCategorySeed(): array
{
    return [
        [
            'name' => '설렘/행복',
            'slug' => 'emotion-joy-excitement',
            'icon' => '💖',
            'description' => '밝고 긍정적인 에너지의 감정 중심 카테고리',
            'subcategories' => [
                [
                    'name' => '새출발 설렘',
                    'slug' => 'emotion-joy-newstart',
                    'icon' => '✨',
                    'items' => [
                        ['name' => '첫걸음의 두근거림', 'slug' => 'emotion-joy-newstart-firststep', 'icon' => '🚀', 'description' => '새로운 시작의 고조감', 'prompt_template' => 'Create an uplifting emotion-driven track for "{{name}}" that captures the excitement of a new beginning with bright harmonic motion, clear rhythmic momentum, and optimistic melodic lift.'],
                        ['name' => '기대감 가득한 아침', 'slug' => 'emotion-joy-newstart-morning', 'icon' => '🌅', 'description' => '상쾌한 기대 무드', 'prompt_template' => 'Compose a hopeful morning emotion song for "{{name}}" with warm instrumentation, clean dynamic growth, and joyful phrasing that conveys anticipation and positive energy.'],
                    ],
                ],
                [
                    'name' => '사랑의 행복',
                    'slug' => 'emotion-joy-love',
                    'icon' => '💘',
                    'items' => [
                        ['name' => '달콤한 데이트 무드', 'slug' => 'emotion-joy-love-date', 'icon' => '🌸', 'description' => '로맨틱하고 밝은 결', 'prompt_template' => 'Generate a romantic-happy emotional track for "{{name}}" with tender melodic contour, soft rhythmic groove, and warm harmonic color that feels intimate yet vibrant.'],
                        ['name' => '서로를 향한 미소', 'slug' => 'emotion-joy-love-smile', 'icon' => '😊', 'description' => '포근한 행복감', 'prompt_template' => 'Create a gentle joy-centered song for "{{name}}" focused on loving smiles and connection, using elegant arrangement pacing and memorable feel-good refrain lines.'],
                    ],
                ],
                [
                    'name' => '성취의 기쁨',
                    'slug' => 'emotion-joy-achievement',
                    'icon' => '🏆',
                    'items' => [
                        ['name' => '목표 달성의 환희', 'slug' => 'emotion-joy-achievement-victory', 'icon' => '🥇', 'description' => '승리감과 자부심', 'prompt_template' => 'Compose a triumphant happiness track for "{{name}}" that reflects hard-earned achievement, with strong build-release structure, confident rhythm, and celebratory harmonic resolution.'],
                        ['name' => '벅찬 감사의 순간', 'slug' => 'emotion-joy-achievement-gratitude', 'icon' => '🙏', 'description' => '감동+행복의 결합', 'prompt_template' => 'Create an emotional gratitude-and-joy song for "{{name}}" with heartfelt progression, expressive melodic lines, and a warm cinematic climax that feels deeply rewarding.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '위로/치유',
            'slug' => 'emotion-comfort-healing',
            'icon' => '🫂',
            'description' => '지친 마음을 다독이고 회복시키는 감정 카테고리',
            'subcategories' => [
                [
                    'name' => '지친 마음 위로',
                    'slug' => 'emotion-comfort-tired',
                    'icon' => '🌙',
                    'items' => [
                        ['name' => '하루 끝의 포옹', 'slug' => 'emotion-comfort-tired-hug', 'icon' => '🤍', 'description' => '부드러운 안정감', 'prompt_template' => 'Create a comforting emotional track for "{{name}}" that soothes fatigue with gentle harmonic flow, soft textures, and reassuring melodic gestures.'],
                        ['name' => '조용한 한숨의 쉼표', 'slug' => 'emotion-comfort-tired-breath', 'icon' => '🍃', 'description' => '잔잔한 회복 무드', 'prompt_template' => 'Compose a calm healing song for "{{name}}" with minimal rhythmic pressure, delicate timbre balance, and subtle emotional release aimed at quiet recovery.'],
                    ],
                ],
                [
                    'name' => '불안에서 안정으로',
                    'slug' => 'emotion-comfort-anxiety',
                    'icon' => '🕊️',
                    'items' => [
                        ['name' => '불안 진정 무드', 'slug' => 'emotion-comfort-anxiety-calm', 'icon' => '🫧', 'description' => '안정화 중심 전개', 'prompt_template' => 'Generate an anxiety-to-calm emotional piece for "{{name}}" with controlled dynamics, stable harmonic center, and smooth textural transitions that gradually settle the listener.'],
                        ['name' => '마음의 균형 회복', 'slug' => 'emotion-comfort-anxiety-balance', 'icon' => '⚖️', 'description' => '균형감 있는 치유', 'prompt_template' => 'Create a balanced healing soundtrack for "{{name}}" that moves from tension to emotional steadiness using refined pacing and warm, grounded melodic movement.'],
                    ],
                ],
                [
                    'name' => '희망의 재점화',
                    'slug' => 'emotion-comfort-hope',
                    'icon' => '🕯️',
                    'items' => [
                        ['name' => '다시 일어설 용기', 'slug' => 'emotion-comfort-hope-courage', 'icon' => '🌤️', 'description' => '잔잔한 상승감', 'prompt_template' => 'Compose a hopeful healing track for "{{name}}" that starts quietly and grows with resilient warmth, using restrained but meaningful emotional acceleration.'],
                        ['name' => '작은 빛의 확장', 'slug' => 'emotion-comfort-hope-light', 'icon' => '✨', 'description' => '희망의 점진적 확장', 'prompt_template' => 'Create an emotional hope-building song for "{{name}}" with subtle rhythmic lift, luminous harmonic shifts, and a reassuring chorus that feels like emerging light.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '그리움/쓸쓸',
            'slug' => 'emotion-nostalgia-lonely',
            'icon' => '🍂',
            'description' => '추억, 여운, 고독의 정서를 섬세하게 표현',
            'subcategories' => [
                [
                    'name' => '추억 회상',
                    'slug' => 'emotion-nostalgia-memory',
                    'icon' => '📷',
                    'items' => [
                        ['name' => '사진 속 시간들', 'slug' => 'emotion-nostalgia-memory-photo', 'icon' => '🖼️', 'description' => '옛 추억 회상 무드', 'prompt_template' => 'Create a nostalgia-focused emotional track for "{{name}}" with reflective melodic phrasing, warm retro timbre hints, and gentle pacing that evokes cherished memories.'],
                        ['name' => '오래된 거리의 향기', 'slug' => 'emotion-nostalgia-memory-street', 'icon' => '🏙️', 'description' => '도시 추억 감성', 'prompt_template' => 'Compose a wistful memory song for "{{name}}" with understated groove, cinematic ambience, and nuanced harmonic color that captures old places and lingering emotions.'],
                    ],
                ],
                [
                    'name' => '이별의 여운',
                    'slug' => 'emotion-nostalgia-breakup',
                    'icon' => '💔',
                    'items' => [
                        ['name' => '끝나지 않은 문장', 'slug' => 'emotion-nostalgia-breakup-sentence', 'icon' => '📝', 'description' => '미완의 감정선', 'prompt_template' => 'Generate an emotional breakup-afterglow track for "{{name}}" with restrained intensity, expressive melodic descent, and deeply human lyrical pacing.'],
                        ['name' => '빈자리의 온도', 'slug' => 'emotion-nostalgia-breakup-empty', 'icon' => '🪑', 'description' => '쓸쓸한 공백감', 'prompt_template' => 'Compose a lonely emotional ballad for "{{name}}" emphasizing absence and quiet ache, with sparse instrumentation and elegant harmonic tension-release.'],
                    ],
                ],
                [
                    'name' => '고독한 밤',
                    'slug' => 'emotion-nostalgia-night',
                    'icon' => '🌃',
                    'items' => [
                        ['name' => '비 오는 창가', 'slug' => 'emotion-nostalgia-night-rain', 'icon' => '🌧️', 'description' => '심야 감성 고독', 'prompt_template' => 'Create a rainy-night loneliness track for "{{name}}" with ambient depth, soft piano or pad texture, and introspective melodic movement.'],
                        ['name' => '조용한 새벽 독백', 'slug' => 'emotion-nostalgia-night-monologue', 'icon' => '🕯️', 'description' => '독백형 내면 정서', 'prompt_template' => 'Compose a late-night introspective emotional song for "{{name}}" featuring minimal arrangement and lyrical intimacy that conveys solitude without melodramatic excess.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '강렬함/각성',
            'slug' => 'emotion-intense-awakening',
            'icon' => '⚡',
            'description' => '분노, 긴장, 결의, 각성의 에너지를 담은 카테고리',
            'subcategories' => [
                [
                    'name' => '분노의 에너지',
                    'slug' => 'emotion-intense-anger',
                    'icon' => '🔥',
                    'items' => [
                        ['name' => '폭발 직전의 긴장', 'slug' => 'emotion-intense-anger-edge', 'icon' => '💥', 'description' => '고조되는 격정', 'prompt_template' => 'Generate an intense emotional track for "{{name}}" with aggressive rhythmic drive, sharp dynamic contrasts, and controlled escalation toward a powerful release.'],
                        ['name' => '정면 돌파의 외침', 'slug' => 'emotion-intense-anger-breakthrough', 'icon' => '🛡️', 'description' => '저항과 돌파의 결의', 'prompt_template' => 'Compose a fierce determination song for "{{name}}" with strong percussive identity, assertive harmonic movement, and a commanding emotional arc.'],
                    ],
                ],
                [
                    'name' => '서스펜스 긴장',
                    'slug' => 'emotion-intense-suspense',
                    'icon' => '🕶️',
                    'items' => [
                        ['name' => '숨 막히는 추적감', 'slug' => 'emotion-intense-suspense-chase', 'icon' => '🏃', 'description' => '긴박한 추적 텐션', 'prompt_template' => 'Create a suspense-driven emotional composition for "{{name}}" with tight rhythmic motifs, evolving tension layers, and cinematic pacing suited for high-stakes scenes.'],
                        ['name' => '정적 속 위기감', 'slug' => 'emotion-intense-suspense-silence', 'icon' => '🫥', 'description' => '고요+불안 결합', 'prompt_template' => 'Compose a subtle-but-intense suspense track for "{{name}}" using sparse motifs, controlled dissonance, and gradual pressure buildup that sustains unease.'],
                    ],
                ],
                [
                    'name' => '각성과 결의',
                    'slug' => 'emotion-intense-awaken',
                    'icon' => '🌋',
                    'items' => [
                        ['name' => '한계 돌파 모드', 'slug' => 'emotion-intense-awaken-limitbreak', 'icon' => '🚨', 'description' => '각성형 클라이맥스', 'prompt_template' => 'Generate an awakening-themed emotional anthem for "{{name}}" with rising momentum, impactful climactic payoff, and a decisive motivational tone.'],
                        ['name' => '결전의 결의', 'slug' => 'emotion-intense-awaken-final', 'icon' => '⚔️', 'description' => '결전 직전 의지', 'prompt_template' => 'Compose a resolve-focused emotional track for "{{name}}" with epic structure, disciplined intensity control, and a final section that conveys unstoppable determination.'],
                    ],
                ],
            ],
        ],
    ];
}

function getPurposeDefaultCategorySeed(): array
{
    return [
        [
            'name' => '콘텐츠 제작',
            'slug' => 'purpose-content-production',
            'icon' => '🎬',
            'description' => '영상/숏폼/스트리밍 콘텐츠용 목적형 음악',
            'subcategories' => [
                [
                    'name' => '유튜브 오프닝/엔딩',
                    'slug' => 'purpose-content-youtube',
                    'icon' => '📺',
                    'items' => [
                        ['name' => '채널 오프닝 시그널', 'slug' => 'purpose-content-youtube-opening', 'icon' => '🚀', 'description' => '첫인상 강화용', 'prompt_template' => 'Create a YouTube channel opening track for "{{name}}" with immediate hook impact, polished transitions, and a memorable signature motif for brand recognition.'],
                        ['name' => '엔딩 클로징 무드', 'slug' => 'purpose-content-youtube-ending', 'icon' => '🌆', 'description' => '여운형 마무리', 'prompt_template' => 'Compose a closing soundtrack for "{{name}}" with warm emotional release, concise structure, and subtle uplift suitable for end-card and call-to-action sequences.'],
                    ],
                ],
                [
                    'name' => '숏폼/릴스',
                    'slug' => 'purpose-content-shortform',
                    'icon' => '📱',
                    'items' => [
                        ['name' => '초반 3초 후킹', 'slug' => 'purpose-content-shortform-hook', 'icon' => '⚡', 'description' => '짧은 임팩트형', 'prompt_template' => 'Generate a short-form purpose track for "{{name}}" optimized for instant engagement in the first seconds, with punchy rhythm and concise arrangement.'],
                        ['name' => '전환 컷 강조', 'slug' => 'purpose-content-shortform-transition', 'icon' => '🪄', 'description' => '편집 포인트 강화', 'prompt_template' => 'Create a transition-focused short-form track for "{{name}}" with clear beat punctuation, trendy texture, and smooth modular sections for rapid edits.'],
                    ],
                ],
                [
                    'name' => '스트리밍/방송',
                    'slug' => 'purpose-content-streaming',
                    'icon' => '🎮',
                    'items' => [
                        ['name' => '스트림 시작 화면', 'slug' => 'purpose-content-streaming-start', 'icon' => '🔴', 'description' => '라이브 오프닝용', 'prompt_template' => 'Compose a streaming intro-purpose track for "{{name}}" with energetic but non-distracting pulse, polished modern sound, and audience-warming momentum.'],
                        ['name' => '토크 구간 배경', 'slug' => 'purpose-content-streaming-talk', 'icon' => '🎙️', 'description' => '대화 친화형 BGM', 'prompt_template' => 'Create a talk-segment background track for "{{name}}" with low vocal interference, stable groove, and subtle harmonic motion that supports conversation clarity.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '브랜딩/마케팅',
            'slug' => 'purpose-brand-marketing',
            'icon' => '📣',
            'description' => '광고, 제품 홍보, 캠페인 목적에 최적화된 음악',
            'subcategories' => [
                [
                    'name' => '광고/CM',
                    'slug' => 'purpose-brand-cm',
                    'icon' => '🎤',
                    'items' => [
                        ['name' => '인지도 상승형 CM', 'slug' => 'purpose-brand-cm-awareness', 'icon' => '🔔', 'description' => '기억에 남는 훅 중심', 'prompt_template' => 'Create a commercial-purpose track for "{{name}}" with a catchy motif, concise structure, and strong memorability optimized for ad recall and brand association.'],
                        ['name' => '감성 브랜딩 CM', 'slug' => 'purpose-brand-cm-emotional', 'icon' => '💫', 'description' => '신뢰·호감 강화형', 'prompt_template' => 'Compose an emotional branding CM song for "{{name}}" with warm storytelling tone, elegant progression, and audience-friendly melodic phrasing.'],
                    ],
                ],
                [
                    'name' => '제품/서비스 소개',
                    'slug' => 'purpose-brand-product',
                    'icon' => '🛍️',
                    'items' => [
                        ['name' => '테크 제품 런칭', 'slug' => 'purpose-brand-product-tech', 'icon' => '🧠', 'description' => '혁신 이미지 강화', 'prompt_template' => 'Generate a product-launch purpose track for "{{name}}" with modern sonic design, confident rhythmic profile, and sleek cinematic polish suitable for tech-focused showcases.'],
                        ['name' => '라이프스타일 소개', 'slug' => 'purpose-brand-product-lifestyle', 'icon' => '🌿', 'description' => '친근한 브랜드 톤', 'prompt_template' => 'Create a lifestyle product-intro track for "{{name}}" with warm groove, approachable melody, and refined pop sensibility to support benefit-oriented storytelling.'],
                    ],
                ],
                [
                    'name' => '캠페인/이벤트 홍보',
                    'slug' => 'purpose-brand-campaign',
                    'icon' => '🎯',
                    'items' => [
                        ['name' => '참여 유도 캠페인', 'slug' => 'purpose-brand-campaign-engage', 'icon' => '🤝', 'description' => '행동 유도형 무드', 'prompt_template' => 'Compose a campaign-purpose track for "{{name}}" that encourages participation with energetic momentum, clear chorus message contour, and broad emotional accessibility.'],
                        ['name' => '공익/가치 캠페인', 'slug' => 'purpose-brand-campaign-value', 'icon' => '🌍', 'description' => '가치 전달 중심', 'prompt_template' => 'Create a value-driven campaign soundtrack for "{{name}}" with sincere emotional tone, cinematic pacing, and persuasive melodic progression supporting social impact messaging.'],
                    ],
                ],
                [
                    'name' => '홍보/프로모션',
                    'slug' => 'purpose-brand-promotion',
                    'icon' => '📢',
                    'items' => [
                        ['name' => '신제품 프로모션 티저', 'slug' => 'purpose-brand-promotion-teaser', 'icon' => '🆕', 'description' => '런칭 전 기대감 증폭', 'prompt_template' => 'Create a promotional teaser track for "{{name}}" with modern punch, fast hook delivery, and sleek section transitions designed to maximize curiosity and click-through intent.'],
                        ['name' => '할인/이벤트 홍보송', 'slug' => 'purpose-brand-promotion-sale', 'icon' => '🏷️', 'description' => '행동 유도형 상업 무드', 'prompt_template' => 'Compose a conversion-focused promo song for "{{name}}" with upbeat rhythmic drive, memorable slogan-friendly chorus contour, and clear energetic cadence optimized for campaign announcements.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '학습/집중',
            'slug' => 'purpose-study-focus',
            'icon' => '📚',
            'description' => '공부, 코딩, 독서 등 집중 목적의 기능형 음악',
            'subcategories' => [
                [
                    'name' => '스터디 집중',
                    'slug' => 'purpose-study-study',
                    'icon' => '📝',
                    'items' => [
                        ['name' => '시험 대비 몰입', 'slug' => 'purpose-study-study-exam', 'icon' => '🎓', 'description' => '집중 유지형', 'prompt_template' => 'Generate a study-focus track for "{{name}}" with consistent rhythm bed, low distraction arrangement, and calm harmonic repetition optimized for exam preparation.'],
                        ['name' => '장시간 독서 무드', 'slug' => 'purpose-study-study-reading', 'icon' => '📖', 'description' => '지속형 독서 배경', 'prompt_template' => 'Compose a reading-purpose concentration track for "{{name}}" with soft texture layers, stable pacing, and gentle tonal movement suitable for long sessions.'],
                    ],
                ],
                [
                    'name' => '코딩/업무 집중',
                    'slug' => 'purpose-study-work',
                    'icon' => '💻',
                    'items' => [
                        ['name' => '딥워크 코딩 세션', 'slug' => 'purpose-study-work-coding', 'icon' => '🧠', 'description' => '작업 몰입 강화', 'prompt_template' => 'Create a coding deep-work track for "{{name}}" with precise rhythmic stability, clean frequency management, and subtle progression that supports sustained cognitive flow.'],
                        ['name' => '기획/문서 작성 집중', 'slug' => 'purpose-study-work-writing', 'icon' => '📄', 'description' => '문서 작업 친화형', 'prompt_template' => 'Compose a productivity-purpose soundtrack for "{{name}}" with restrained dynamics, unobtrusive motifs, and balanced tonal warmth to improve focus during planning and writing.'],
                    ],
                ],
                [
                    'name' => '명상적 집중',
                    'slug' => 'purpose-study-meditative',
                    'icon' => '🕊️',
                    'items' => [
                        ['name' => '호흡 정렬 집중', 'slug' => 'purpose-study-meditative-breath', 'icon' => '🌬️', 'description' => '호흡 기반 안정', 'prompt_template' => 'Generate a meditative focus track for "{{name}}" with spacious ambience, minimal transient events, and smooth harmonic sustain to encourage calm concentration.'],
                        ['name' => '마음 정돈 루틴', 'slug' => 'purpose-study-meditative-balance', 'icon' => '🫧', 'description' => '정돈형 심리 안정', 'prompt_template' => 'Create a balancing concentration piece for "{{name}}" with gentle tonal flow and subtle textural evolution designed for mental reset and focused clarity.'],
                    ],
                ],
            ],
        ],
        [
            'name' => '행사/무대',
            'slug' => 'purpose-event-stage',
            'icon' => '🎪',
            'description' => '오프닝, 시상, 클로징 등 무대 목적 최적화',
            'subcategories' => [
                [
                    'name' => '입장/오프닝',
                    'slug' => 'purpose-event-opening',
                    'icon' => '🚩',
                    'items' => [
                        ['name' => '행사 오프닝 임팩트', 'slug' => 'purpose-event-opening-impact', 'icon' => '🎇', 'description' => '시작 주목도 강화', 'prompt_template' => 'Create an event-opening purpose track for "{{name}}" with strong introduction impact, authoritative rhythm, and polished buildup that commands audience attention.'],
                        ['name' => '격식 있는 입장 테마', 'slug' => 'purpose-event-opening-formal', 'icon' => '🏛️', 'description' => '공식 행사형', 'prompt_template' => 'Compose a formal entrance theme for "{{name}}" with elegant harmonic structure, measured dynamics, and ceremonial pacing suitable for official stage moments.'],
                    ],
                ],
                [
                    'name' => '시상/하이라이트',
                    'slug' => 'purpose-event-award',
                    'icon' => '🏆',
                    'items' => [
                        ['name' => '수상자 발표 모먼트', 'slug' => 'purpose-event-award-announcement', 'icon' => '✨', 'description' => '긴장+환희 전개', 'prompt_template' => 'Generate an award-announcement cue for "{{name}}" with suspenseful pre-rise, clean impact hit points, and celebratory release aligned with stage timing.'],
                        ['name' => '하이라이트 영상용', 'slug' => 'purpose-event-award-highlight', 'icon' => '🎞️', 'description' => '명장면 편집형', 'prompt_template' => 'Compose a highlight-reel purpose track for "{{name}}" featuring dynamic section contrast, cinematic momentum, and emotionally satisfying peak moments.'],
                    ],
                ],
                [
                    'name' => '축하/기념',
                    'slug' => 'purpose-event-celebration',
                    'icon' => '🎂',
                    'items' => [
                        ['name' => '생일 축하 테마송', 'slug' => 'purpose-event-celebration-birthday', 'icon' => '🎉', 'description' => '밝고 유쾌한 축하 무드', 'prompt_template' => 'Create a celebration-purpose birthday song for "{{name}}" with joyful groove, festive melodic hooks, and sing-along friendly refrain structure for party moments.'],
                        ['name' => '기념일 헌정 발라드', 'slug' => 'purpose-event-celebration-anniversary', 'icon' => '💐', 'description' => '따뜻한 기념 감성', 'prompt_template' => 'Compose an anniversary tribute track for "{{name}}" with elegant emotional pacing, warm harmonic color, and heartfelt lyrical flow that emphasizes gratitude and shared memories.'],
                    ],
                ],
                [
                    'name' => '응원/격려',
                    'slug' => 'purpose-event-support',
                    'icon' => '📣',
                    'items' => [
                        ['name' => '도전 응원 앤섬', 'slug' => 'purpose-event-support-challenge', 'icon' => '🔥', 'description' => '목표 달성 동기 강화', 'prompt_template' => 'Generate a motivational support anthem for "{{name}}" with strong rhythmic lift, bold chorus payoff, and forward-driving arrangement that energizes challenge-focused audiences.'],
                        ['name' => '회복과 격려의 메시지', 'slug' => 'purpose-event-support-encourage', 'icon' => '🤍', 'description' => '따뜻한 재도약 무드', 'prompt_template' => 'Create an encouragement-purpose song for "{{name}}" balancing gentle empathy and resilient uplift, with controlled dynamics and reassuring melodic resolution.'],
                    ],
                ],
                [
                    'name' => '클로징/피날레',
                    'slug' => 'purpose-event-closing',
                    'icon' => '🌠',
                    'items' => [
                        ['name' => '감동 클로징 피날레', 'slug' => 'purpose-event-closing-emotional', 'icon' => '💫', 'description' => '여운 중심 마무리', 'prompt_template' => 'Create a closing-finale purpose track for "{{name}}" with emotional resonance, elegant final build, and memorable outro cadence for lasting audience impact.'],
                        ['name' => '밝은 엔딩 세리머니', 'slug' => 'purpose-event-closing-bright', 'icon' => '🎉', 'description' => '축제형 종료 무드', 'prompt_template' => 'Compose a bright ceremony-ending song for "{{name}}" with uplifting groove, celebratory harmonic resolution, and polished final section for positive event closure.'],
                    ],
                ],
            ],
        ],
    ];
}

function readJsonRequestBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function ensureAdminChangeLogTable(PDO $db): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $db->exec(
        "CREATE TABLE IF NOT EXISTS admin_change_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            entity_type VARCHAR(80) NOT NULL,
            entity_id VARCHAR(120) NULL,
            action VARCHAR(40) NOT NULL,
            before_json LONGTEXT NULL,
            after_json LONGTEXT NULL,
            note VARCHAR(255) NULL,
            admin_user_id BIGINT UNSIGNED NULL,
            admin_email VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_entity_type_created (entity_type, created_at),
            KEY idx_entity_id (entity_id),
            KEY idx_admin_user (admin_user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $ready = true;
}

function encodeChangeLogJson($value): ?string
{
    if ($value === null) {
        return null;
    }
    $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $encoded === false ? null : $encoded;
}

function decodeChangeLogJson(?string $json)
{
    if ($json === null || trim($json) === '') {
        return null;
    }
    $decoded = json_decode($json, true);
    return is_array($decoded) ? $decoded : null;
}

function getAdminActorContext(): array
{
    $id = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null;
    if ($id !== null && $id <= 0) {
        $id = null;
    }
    $email = trim((string) ($_SESSION['admin_email'] ?? ''));
    return ['id' => $id, 'email' => $email];
}

function logAdminChange(PDO $db, string $entityType, string $entityId, string $action, $before, $after, string $note = ''): void
{
    try {
        ensureAdminChangeLogTable($db);
        $actor = getAdminActorContext();
        $stmt = $db->prepare(
            'INSERT INTO admin_change_logs (entity_type, entity_id, action, before_json, after_json, note, admin_user_id, admin_email)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $entityType,
            $entityId,
            $action,
            encodeChangeLogJson($before),
            encodeChangeLogJson($after),
            $note,
            $actor['id'],
            $actor['email'],
        ]);
    } catch (Throwable $e) {
        // Do not interrupt the main API flow when audit logging fails.
    }
}

function fetchCategorySnapshotById(PDO $db, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $row = fetchCategoryById($db, $id);
    if (!$row) {
        return null;
    }

    $decorated = prepareCategoryRowsForOutput($db, [$row], null);
    $normalized = $decorated[0] ?? $row;
    return buildCategorySnapshot($normalized);
}

function buildCategorySnapshot(?array $row): ?array
{
    if (!is_array($row) || empty($row)) {
        return null;
    }

    return [
        'id' => (int) ($row['id'] ?? 0),
        'name' => (string) ($row['name'] ?? ''),
        'slug' => (string) ($row['slug'] ?? ''),
        'icon' => (string) ($row['icon'] ?? ''),
        'description' => (string) ($row['description'] ?? ''),
        'prompt_template' => (string) ($row['prompt_template'] ?? ''),
        'level' => normalizeCategoryLevel($row['level'] ?? 'top') ?: 'top',
        'parent_id' => parseNullableInt($row['parent_id'] ?? null),
        'sort_order' => (int) ($row['sort_order'] ?? 0),
        'is_active' => isset($row['is_active']) ? (int) $row['is_active'] : 1,
        'creation_kind' => normalizeCreationKind($row['creation_kind'] ?? '') ?: 'theme',
    ];
}

function applyCategorySnapshot(PDO $db, array $snapshot): void
{
    $id = (int) ($snapshot['id'] ?? 0);
    if ($id <= 0) {
        return;
    }

    $name = (string) ($snapshot['name'] ?? '');
    if ($name === '') {
        return;
    }

    $slug = (string) ($snapshot['slug'] ?? '');
    if ($slug === '') {
        $slug = createSlug($name);
    }

    $icon = (string) ($snapshot['icon'] ?? '');
    $description = (string) ($snapshot['description'] ?? '');
    $promptTemplate = (string) ($snapshot['prompt_template'] ?? '');
    $level = normalizeCategoryLevel($snapshot['level'] ?? 'top') ?: 'top';
    $parentId = parseNullableInt($snapshot['parent_id'] ?? null);
    if ($level === 'top') {
        $parentId = null;
    }
    $sortOrder = (int) ($snapshot['sort_order'] ?? 0);
    $isActive = isset($snapshot['is_active']) ? (int) $snapshot['is_active'] : 1;
    $creationKind = normalizeCreationKind($snapshot['creation_kind'] ?? '') ?: 'theme';
    $hasKindColumn = categoriesHasColumn($db, 'creation_kind');

    if ($hasKindColumn) {
        $stmt = $db->prepare(
            'INSERT INTO categories (id, name, slug, icon, description, prompt_template, level, parent_id, sort_order, is_active, creation_kind)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                slug = VALUES(slug),
                icon = VALUES(icon),
                description = VALUES(description),
                prompt_template = VALUES(prompt_template),
                level = VALUES(level),
                parent_id = VALUES(parent_id),
                sort_order = VALUES(sort_order),
                is_active = VALUES(is_active),
                creation_kind = VALUES(creation_kind)'
        );
        $stmt->execute([$id, $name, $slug, $icon, $description, $promptTemplate, $level, $parentId, $sortOrder, $isActive, $creationKind]);
        return;
    }

    $stmt = $db->prepare(
        'INSERT INTO categories (id, name, slug, icon, description, prompt_template, level, parent_id, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            slug = VALUES(slug),
            icon = VALUES(icon),
            description = VALUES(description),
            prompt_template = VALUES(prompt_template),
            level = VALUES(level),
            parent_id = VALUES(parent_id),
            sort_order = VALUES(sort_order),
            is_active = VALUES(is_active)'
    );
    $stmt->execute([$id, $name, $slug, $icon, $description, $promptTemplate, $level, $parentId, $sortOrder, $isActive]);
}

function handleRollback(PDO $db, array $data): void
{
    $logId = (int) ($data['log_id'] ?? 0);
    if ($logId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'log_id is required']);
        return;
    }

    try {
        ensureAdminChangeLogTable($db);
        $stmt = $db->prepare('SELECT * FROM admin_change_logs WHERE id = ? LIMIT 1');
        $stmt->execute([$logId]);
        $log = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$log) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Change log not found']);
            return;
        }

        $entityType = (string) ($log['entity_type'] ?? '');
        $action = (string) ($log['action'] ?? '');
        $entityId = (string) ($log['entity_id'] ?? '');
        $before = decodeChangeLogJson($log['before_json'] ?? null);
        $after = decodeChangeLogJson($log['after_json'] ?? null);

        $db->beginTransaction();
        $changedCount = 0;

        if ($entityType === 'category') {
            if ($action === 'create') {
                $targetId = (int) (($after['id'] ?? 0) ?: $entityId);
                if ($targetId > 0) {
                    $disableStmt = $db->prepare('UPDATE categories SET is_active = 0 WHERE id = ?');
                    $disableStmt->execute([$targetId]);
                    $changedCount = $disableStmt->rowCount();
                }
            } elseif (is_array($before)) {
                applyCategorySnapshot($db, $before);
                $changedCount = 1;
            }
        } elseif ($entityType === 'category_reorder') {
            $restores = is_array($before) ? $before : [];
            foreach ($restores as $snapshot) {
                if (!is_array($snapshot)) {
                    continue;
                }
                applyCategorySnapshot($db, $snapshot);
                $changedCount++;
            }
        } else {
            throw new RuntimeException('Unsupported rollback entity type');
        }

        $db->commit();

        logAdminChange(
            $db,
            $entityType,
            $entityId,
            'rollback',
            $after,
            $before,
            'Rollback from log #' . $logId
        );

        echo json_encode([
            'success' => true,
            'message' => 'Rollback applied',
            'restored' => $changedCount,
        ]);
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Rollback failed: ' . $e->getMessage()]);
    }
}

function fetchAdminChangeLogs(PDO $db, string $entity, int $limit): array
{
    ensureAdminChangeLogTable($db);

    $entity = strtolower(trim($entity));
    if ($entity === '') {
        $entity = 'category';
    }

    if ($entity === 'category') {
        $stmt = $db->prepare(
            "SELECT id, entity_type, entity_id, action, note, admin_user_id, admin_email, created_at, before_json, after_json
             FROM admin_change_logs
             WHERE entity_type IN ('category', 'category_reorder')
             ORDER BY id DESC
             LIMIT {$limit}"
        );
        $stmt->execute();
    } else {
        $stmt = $db->prepare(
            "SELECT id, entity_type, entity_id, action, note, admin_user_id, admin_email, created_at, before_json, after_json
             FROM admin_change_logs
             WHERE entity_type = ?
             ORDER BY id DESC
             LIMIT {$limit}"
        );
        $stmt->execute([$entity]);
    }

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $result = [];
    foreach ($rows as $row) {
        $before = decodeChangeLogJson($row['before_json'] ?? null);
        $after = decodeChangeLogJson($row['after_json'] ?? null);

        $name = '';
        if (is_array($after) && isset($after['name'])) {
            $name = (string) $after['name'];
        } elseif (is_array($before) && isset($before['name'])) {
            $name = (string) $before['name'];
        }

        $result[] = [
            'id' => (int) ($row['id'] ?? 0),
            'entity_type' => (string) ($row['entity_type'] ?? ''),
            'entity_id' => (string) ($row['entity_id'] ?? ''),
            'action' => (string) ($row['action'] ?? ''),
            'note' => (string) ($row['note'] ?? ''),
            'admin_user_id' => isset($row['admin_user_id']) ? (int) $row['admin_user_id'] : null,
            'admin_email' => (string) ($row['admin_email'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'name' => $name,
        ];
    }

    return $result;
}

function fetchActiveCategories(PDO $db, bool $includeParentName, bool $activeOnly = true): array
{
    $where = $activeOnly ? 'WHERE c.is_active = 1' : '';

    if ($includeParentName) {
        $stmt = $db->query(
            'SELECT c.*, p.name AS parent_name FROM categories c LEFT JOIN categories p ON c.parent_id = p.id ' . $where . ' ORDER BY c.sort_order, c.id'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $stmt = $db->query('SELECT * FROM categories ' . ($activeOnly ? 'WHERE is_active = 1 ' : '') . 'ORDER BY sort_order, id');
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function fetchCategoryById(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $row : null;
}

function prepareCategoryRowsForOutput(PDO $db, array $rows, ?string $requestedKind): array
{
    if (empty($rows)) {
        return [];
    }

    $rows = decorateCategoryKinds($db, $rows);

    foreach ($rows as &$row) {
        $row['level'] = normalizeCategoryLevel($row['level'] ?? '') ?: (string) ($row['level'] ?? '');
        if (array_key_exists('parent_id', $row)) {
            $row['parent_id'] = parseNullableInt($row['parent_id']);
        }
    }
    unset($row);

    if ($requestedKind !== null && $requestedKind !== '') {
        $rows = array_values(array_filter($rows, static function (array $row) use ($requestedKind): bool {
            return normalizeCreationKind($row['creation_kind'] ?? '') === $requestedKind;
        }));
    }

    usort($rows, static function (array $a, array $b): int {
        $sa = (int) ($a['sort_order'] ?? 0);
        $sb = (int) ($b['sort_order'] ?? 0);
        if ($sa === $sb) {
            return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
        }
        return $sa <=> $sb;
    });

    return array_values($rows);
}

function decorateCategoryKinds(PDO $db, array $rows): array
{
    $hasKindColumn = categoriesHasColumn($db, 'creation_kind');

    $byId = [];
    foreach ($rows as $row) {
        $id = (int) ($row['id'] ?? 0);
        if ($id <= 0) {
            continue;
        }
        $byId[$id] = $row;
    }

    $cache = [];
    $visiting = [];

    foreach ($byId as $id => $row) {
        $kind = resolveCategoryKindById($id, $byId, $cache, $visiting, $hasKindColumn);
        $byId[$id]['creation_kind'] = $kind;
    }

    $result = [];
    foreach ($rows as $row) {
        $id = (int) ($row['id'] ?? 0);
        if ($id > 0 && isset($byId[$id]['creation_kind'])) {
            $row['creation_kind'] = $byId[$id]['creation_kind'];
        } elseif (!isset($row['creation_kind'])) {
            $row['creation_kind'] = 'theme';
        }
        $result[] = $row;
    }

    return $result;
}

function resolveCategoryKindById(int $id, array $byId, array &$cache, array &$visiting, bool $hasKindColumn): string
{
    if (isset($cache[$id])) {
        return $cache[$id];
    }

    if (isset($visiting[$id])) {
        return 'theme';
    }
    $visiting[$id] = true;

    $row = $byId[$id] ?? [];

    if ($hasKindColumn) {
        $direct = normalizeCreationKind($row['creation_kind'] ?? '');
        if ($direct !== '') {
            $cache[$id] = $direct;
            unset($visiting[$id]);
            return $direct;
        }
    }

    $inferred = inferCreationKindFromRow($row);
    if ($inferred !== '') {
        $cache[$id] = $inferred;
        unset($visiting[$id]);
        return $inferred;
    }

    $parentId = parseNullableInt($row['parent_id'] ?? null);
    if ($parentId !== null && isset($byId[$parentId])) {
        $parentKind = resolveCategoryKindById($parentId, $byId, $cache, $visiting, $hasKindColumn);
        $cache[$id] = $parentKind;
        unset($visiting[$id]);
        return $parentKind;
    }

    $cache[$id] = 'theme';
    unset($visiting[$id]);
    return 'theme';
}

function resolveCreationKindForWrite(PDO $db, string $requestedKind, ?int $parentId, string $slug, string $name, ?int $selfId): string
{
    if ($requestedKind !== '') {
        return $requestedKind;
    }

    $inferredSelf = inferCreationKindFromRow([
        'id' => $selfId,
        'slug' => $slug,
        'name' => $name,
    ]);
    if ($inferredSelf !== '') {
        return $inferredSelf;
    }

    if ($parentId !== null && $parentId > 0) {
        $parent = fetchCategoryById($db, $parentId);
        if ($parent) {
            $decorated = decorateCategoryKinds($db, [$parent]);
            $kind = normalizeCreationKind($decorated[0]['creation_kind'] ?? '');
            if ($kind !== '') {
                return $kind;
            }
        }
    }

    return 'theme';
}

function inferCreationKindFromRow(array $row): string
{
    $id = (int) ($row['id'] ?? 0);
    $slug = strtolower(trim((string) ($row['slug'] ?? '')));
    $name = strtolower(trim((string) ($row['name'] ?? '')));
    $text = $slug . ' ' . $name;

    if (
        stringStartsWith($slug, 'genre-') ||
        strpos($text, '장르') !== false ||
        strpos($text, 'genre') !== false ||
        ($id >= 1000 && $id <= 8999)
    ) {
        return 'genre';
    }

    if (
        stringStartsWith($slug, 'situation-') ||
        strpos($text, '상황') !== false ||
        strpos($text, 'situation') !== false ||
        ($id >= 9000 && $id <= 19999)
    ) {
        return 'situation';
    }

    if (
        stringStartsWith($slug, 'emotion-') ||
        strpos($text, '감정') !== false ||
        strpos($text, 'emotion') !== false ||
        ($id >= 20000 && $id <= 29999)
    ) {
        return 'emotion';
    }

    if (
        stringStartsWith($slug, 'purpose-') ||
        strpos($text, '목적') !== false ||
        strpos($text, 'purpose') !== false ||
        ($id >= 30000 && $id <= 39999)
    ) {
        return 'purpose';
    }

    return 'theme';
}

function getCategoryColumns(PDO $db): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }

    $columns = [];
    $stmt = $db->query('SHOW COLUMNS FROM categories');
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $column) {
        $field = strtolower((string) ($column['Field'] ?? ''));
        if ($field !== '') {
            $columns[$field] = true;
        }
    }

    $cache = $columns;
    return $cache;
}

function categoriesHasColumn(PDO $db, string $column): bool
{
    $columns = getCategoryColumns($db);
    return isset($columns[strtolower($column)]);
}

function parseNullableInt($value): ?int
{
    if ($value === null || $value === '') {
        return null;
    }

    if (is_string($value) && trim($value) === '') {
        return null;
    }

    if (!is_numeric($value)) {
        return null;
    }

    $int = (int) $value;
    return $int > 0 ? $int : null;
}

function normalizeCreationKind($kind): string
{
    $value = strtolower(trim((string) $kind));
    $allowed = ['theme', 'genre', 'situation', 'emotion', 'purpose'];
    return in_array($value, $allowed, true) ? $value : '';
}

function buildTree(array $items, $parentId = null): array
{
    $tree = [];
    foreach ($items as $item) {
        $itemParentId = parseNullableInt($item['parent_id'] ?? null);
        $normalizedParentId = parseNullableInt($parentId);

        if ($itemParentId === $normalizedParentId) {
            $children = buildTree($items, $item['id'] ?? null);
            if (!empty($children)) {
                $item['children'] = $children;
            }
            $tree[] = $item;
        }
    }
    return $tree;
}

function buildTreeForFrontend(array $items): array
{
    $byId = [];
    $childrenByParentId = [];

    foreach ($items as $item) {
        $id = (int) ($item['id'] ?? 0);
        if ($id <= 0) {
            continue;
        }

        $parentId = parseNullableInt($item['parent_id'] ?? null);
        $item['_id'] = $id;
        $item['_parent_id'] = $parentId;
        $item['_sort_order'] = (int) ($item['sort_order'] ?? 0);
        $item['_level'] = normalizeCategoryLevel($item['level'] ?? '');
        $byId[$id] = $item;

        if ($parentId !== null) {
            if (!isset($childrenByParentId[$parentId])) {
                $childrenByParentId[$parentId] = [];
            }
            $childrenByParentId[$parentId][] = $id;
        }
    }

    $topIds = [];
    foreach ($byId as $id => $item) {
        $parentId = $item['_parent_id'];
        if ($item['_level'] === 'top') {
            $topIds[] = $id;
            continue;
        }

        if ($parentId === null || !isset($byId[$parentId])) {
            $topIds[] = $id;
        }
    }

    $topIds = array_values(array_unique($topIds));

    usort($topIds, static function ($a, $b) use ($byId): int {
        $sa = (int) ($byId[$a]['_sort_order'] ?? 0);
        $sb = (int) ($byId[$b]['_sort_order'] ?? 0);
        if ($sa === $sb) {
            return $a <=> $b;
        }
        return $sa <=> $sb;
    });

    $topCategories = [];

    foreach ($topIds as $topId) {
        $top = $byId[$topId];
        $topNode = [
            'id' => (int) $top['id'],
            'name' => $top['name'] ?? '',
            'icon' => $top['icon'] ?? '🎵',
            'slug' => $top['slug'] ?? '',
            'creation_kind' => $top['creation_kind'] ?? 'theme',
            'subcategories' => [],
        ];

        $childIds = $childrenByParentId[$topId] ?? [];
        usort($childIds, static function ($a, $b) use ($byId): int {
            $sa = (int) ($byId[$a]['_sort_order'] ?? 0);
            $sb = (int) ($byId[$b]['_sort_order'] ?? 0);
            if ($sa === $sb) {
                return $a <=> $b;
            }
            return $sa <=> $sb;
        });

        $directItemIds = [];

        foreach ($childIds as $childId) {
            $child = $byId[$childId];
            $grandChildren = $childrenByParentId[$childId] ?? [];
            $childLevel = normalizeCategoryLevel($child['level'] ?? '');

            if ($childLevel === 'item' && empty($grandChildren)) {
                $directItemIds[] = $childId;
                continue;
            }

            $subNode = [
                'id' => (int) $child['id'],
                'name' => $child['name'] ?? '',
                'icon' => $child['icon'] ?? '📁',
                'slug' => $child['slug'] ?? '',
                'parent_id' => parseNullableInt($child['parent_id'] ?? null),
                'creation_kind' => $child['creation_kind'] ?? $topNode['creation_kind'],
                'items' => [],
            ];

            usort($grandChildren, static function ($a, $b) use ($byId): int {
                $sa = (int) ($byId[$a]['_sort_order'] ?? 0);
                $sb = (int) ($byId[$b]['_sort_order'] ?? 0);
                if ($sa === $sb) {
                    return $a <=> $b;
                }
                return $sa <=> $sb;
            });

            foreach ($grandChildren as $leafId) {
                $leaf = $byId[$leafId];
                $subNode['items'][] = [
                    'id' => (int) $leaf['id'],
                    'name' => $leaf['name'] ?? '',
                    'icon' => $leaf['icon'] ?? '🎤',
                    'slug' => $leaf['slug'] ?? '',
                    'description' => $leaf['description'] ?? '',
                    'prompt_template' => $leaf['prompt_template'] ?? '',
                    'creation_kind' => $leaf['creation_kind'] ?? $subNode['creation_kind'],
                ];
            }

            if (empty($subNode['items'])) {
                $subNode['items'][] = [
                    'id' => (int) $child['id'],
                    'name' => $child['name'] ?? '',
                    'icon' => $child['icon'] ?? '🎤',
                    'slug' => $child['slug'] ?? '',
                    'description' => $child['description'] ?? '',
                    'prompt_template' => $child['prompt_template'] ?? '',
                    'creation_kind' => $child['creation_kind'] ?? $topNode['creation_kind'],
                ];
            }

            $topNode['subcategories'][] = $subNode;
        }

        if (!empty($directItemIds)) {
            $directSubNode = [
                'id' => -((int) $topId * 1000 + 1),
                'name' => '기타',
                'icon' => '✨',
                'slug' => 'misc',
                'parent_id' => (int) $topId,
                'creation_kind' => $topNode['creation_kind'],
                'items' => [],
            ];

            foreach ($directItemIds as $itemId) {
                $leaf = $byId[$itemId];
                $directSubNode['items'][] = [
                    'id' => (int) $leaf['id'],
                    'name' => $leaf['name'] ?? '',
                    'icon' => $leaf['icon'] ?? '🎤',
                    'slug' => $leaf['slug'] ?? '',
                    'description' => $leaf['description'] ?? '',
                    'prompt_template' => $leaf['prompt_template'] ?? '',
                    'creation_kind' => $leaf['creation_kind'] ?? $topNode['creation_kind'],
                ];
            }

            $topNode['subcategories'][] = $directSubNode;
        }

        if (!empty($topNode['subcategories'])) {
            $topCategories[] = $topNode;
        }
    }

    return $topCategories;
}

function normalizeCategoryLevel($level): string
{
    $value = strtolower(trim((string) $level));
    if ($value === '') {
        return '';
    }

    if (in_array($value, ['top', 'main', 'root', 'parent', '1', 'level1', 'lv1'], true)) {
        return 'top';
    }

    if (in_array($value, ['sub', 'middle', 'mid', 'child', '2', 'level2', 'lv2'], true)) {
        return 'sub';
    }

    if (in_array($value, ['item', 'leaf', 'bottom', 'detail', '3', 'level3', 'lv3'], true)) {
        return 'item';
    }

    return $value;
}

function createSlug(string $text): string
{
    $text = preg_replace('/[^\p{Hangul}a-zA-Z0-9\s-]/u', '', $text);
    $text = preg_replace('/[\s-]+/', '-', (string) $text);
    return strtolower(trim((string) $text, '-'));
}

function stringStartsWith(string $value, string $prefix): bool
{
    return strpos($value, $prefix) === 0;
}
