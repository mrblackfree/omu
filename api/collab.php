<?php
/**
 * Premium API - Collaboration Workspace
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/PremiumFeatureService.php';

function collabJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function collabBody(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function collabUserId(): int
{
    return intval($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
}

function collabNeedLogin(int $userId): void
{
    if ($userId <= 0) {
        collabJson([
            'success' => false,
            'error' => 'Login required',
            'requireLogin' => true,
        ], 401);
    }
}

function collabRequirePaid(PDO $db, int $userId): void
{
    if (PremiumFeatureService::isPaidUser($db, $userId)) {
        return;
    }
    $benefits = PremiumFeatureService::getUserBenefitsSafe($db, $userId);
    collabJson([
        'success' => false,
        'error' => 'Premium subscription required.',
        'requireUpgrade' => true,
        'plan_key' => (string) ($benefits['plan_key'] ?? 'free'),
    ], 403);
}

function collabLogActivity(PDO $db, int $workspaceId, ?int $actorUserId, string $actionType, array $payload = []): void
{
    if ($workspaceId <= 0 || trim($actionType) === '') {
        return;
    }
    try {
        $stmt = $db->prepare("
            INSERT INTO collab_activity_logs (workspace_id, actor_user_id, action_type, action_payload_json, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $workspaceId,
            $actorUserId && $actorUserId > 0 ? $actorUserId : null,
            mb_substr(trim($actionType), 0, 80),
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    } catch (Throwable $e) {
        // Keep user flow even if log write fails.
    }
}

function collabLoadWorkspace(PDO $db, int $workspaceId): ?array
{
    try {
        $stmt = $db->prepare("
            SELECT id, owner_user_id, name, description, created_at, updated_at
            FROM collab_workspaces
            WHERE id = ?
            LIMIT 1
        ");
        $stmt->execute([$workspaceId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    } catch (Throwable $e) {
        $stmt = $db->prepare("
            SELECT id, owner_user_id, name, created_at, updated_at
            FROM collab_workspaces
            WHERE id = ?
            LIMIT 1
        ");
        $stmt->execute([$workspaceId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $row['description'] = '';
        }
        return $row ?: null;
    }
}

function collabWorkspaceRole(PDO $db, int $workspaceId, int $userId): string
{
    if ($workspaceId <= 0 || $userId <= 0) {
        return 'none';
    }

    $workspace = collabLoadWorkspace($db, $workspaceId);
    if (!$workspace) {
        return 'none';
    }
    if ((int) ($workspace['owner_user_id'] ?? 0) === $userId) {
        return 'owner';
    }

    $stmt = $db->prepare("
        SELECT role
        FROM collab_members
        WHERE workspace_id = ?
          AND user_id = ?
          AND status = 'accepted'
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->execute([$workspaceId, $userId]);
    $role = strtolower(trim((string) $stmt->fetchColumn()));
    if (in_array($role, ['editor', 'viewer'], true)) {
        return $role;
    }
    return 'none';
}

function collabCanView(string $role): bool
{
    return in_array($role, ['owner', 'editor', 'viewer'], true);
}

function collabCanEdit(string $role): bool
{
    return in_array($role, ['owner', 'editor'], true);
}

function collabCanManageMembers(string $role): bool
{
    return $role === 'owner';
}

function collabFindOwnedSong(PDO $db, int $userId, int $songId): ?array
{
    $stmt = $db->prepare("
        SELECT id, user_id, title, audio_url, image_url, style, created_at
        FROM user_songs
        WHERE id = ? AND user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$songId, $userId]);
    $song = $stmt->fetch(PDO::FETCH_ASSOC);
    return $song ?: null;
}

function collabFindWorkspaceAccessibleSong(PDO $db, int $workspaceId, int $actorUserId, int $songId): ?array
{
    $workspace = collabLoadWorkspace($db, $workspaceId);
    if (!$workspace) {
        return null;
    }
    $ownerUserId = (int) ($workspace['owner_user_id'] ?? 0);
    $ids = array_values(array_unique(array_filter([$actorUserId, $ownerUserId], static function ($v) {
        return (int) $v > 0;
    })));
    if (empty($ids)) {
        return null;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "
        SELECT id, user_id, title, audio_url, image_url, style, created_at
        FROM user_songs
        WHERE id = ?
          AND user_id IN ({$placeholders})
        LIMIT 1
    ";
    $params = array_merge([$songId], $ids);
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $song = $stmt->fetch(PDO::FETCH_ASSOC);
    return $song ?: null;
}

function collabCurrentUserEmail(PDO $db, int $userId): string
{
    if ($userId <= 0) {
        return '';
    }
    $stmt = $db->prepare("SELECT email FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    return trim((string) $stmt->fetchColumn());
}

function collabWorkspaceDetail(PDO $db, int $workspaceId): array
{
    $workspace = collabLoadWorkspace($db, $workspaceId);
    if (!$workspace) {
        throw new Exception('Workspace not found.');
    }

    $membersStmt = $db->prepare("
        SELECT m.id, m.user_id, m.invite_email, m.role, m.status, m.invite_token, m.created_at, m.updated_at,
               u.name AS user_name, u.email AS user_email
        FROM collab_members m
        LEFT JOIN users u ON u.id = m.user_id
        WHERE m.workspace_id = ?
        ORDER BY m.id DESC
    ");
    $membersStmt->execute([$workspaceId]);
    $members = $membersStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $songsStmt = $db->prepare("
        SELECT l.id, l.song_id, l.permission, l.added_by_user_id, l.created_at, s.title, s.audio_url, s.image_url
        FROM collab_song_links l
        LEFT JOIN user_songs s ON s.id = l.song_id
        WHERE l.workspace_id = ?
        ORDER BY l.id DESC
    ");
    $songsStmt->execute([$workspaceId]);
    $songs = $songsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $summaryStmt = $db->prepare("
        SELECT
            (SELECT COUNT(*) FROM collab_members WHERE workspace_id = ?) AS member_count,
            (SELECT COUNT(*) FROM collab_song_links WHERE workspace_id = ?) AS song_count,
            (SELECT COUNT(*) FROM collab_comments WHERE workspace_id = ?) AS comment_count
    ");
    $summaryStmt->execute([$workspaceId, $workspaceId, $workspaceId]);
    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $activity = [];
    try {
        $activityStmt = $db->prepare("
            SELECT l.id, l.workspace_id, l.actor_user_id, l.action_type, l.action_payload_json, l.created_at, u.name AS actor_name
            FROM collab_activity_logs l
            LEFT JOIN users u ON u.id = l.actor_user_id
            WHERE l.workspace_id = ?
            ORDER BY l.id DESC
            LIMIT 20
        ");
        $activityStmt->execute([$workspaceId]);
        $activity = $activityStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($activity as &$item) {
            $decoded = json_decode((string) ($item['action_payload_json'] ?? '{}'), true);
            $item['payload'] = is_array($decoded) ? $decoded : [];
            unset($item['action_payload_json']);
        }
        unset($item);
    } catch (Throwable $e) {
        $activity = [];
    }

    return [
        'workspace' => $workspace,
        'members' => $members,
        'songs' => $songs,
        'summary' => [
            'member_count' => (int) ($summary['member_count'] ?? 0),
            'song_count' => (int) ($summary['song_count'] ?? 0),
            'comment_count' => (int) ($summary['comment_count'] ?? 0),
        ],
        'activity' => $activity,
    ];
}

$action = trim((string) ($_GET['action'] ?? $_POST['action'] ?? 'workspace_list'));
$body = collabBody();
if (isset($body['action']) && is_string($body['action']) && trim($body['action']) !== '') {
    $action = trim((string) $body['action']);
}

$publicActions = ['share_resolve'];

try {
    $userId = collabUserId();
    if (!in_array($action, $publicActions, true)) {
        collabNeedLogin($userId);
    }

    $db = Database::getInstance()->getConnection();
    PremiumFeatureService::bootstrap($db);

    if (!in_array($action, $publicActions, true)) {
        collabRequirePaid($db, $userId);
    }

    switch ($action) {
        case 'status': {
            $benefits = PremiumFeatureService::getUserBenefitsSafe($db, $userId);
            collabJson([
                'success' => true,
                'is_paid' => PremiumFeatureService::isPaidUser($db, $userId),
                'benefits' => [
                    'plan_key' => (string) ($benefits['plan_key'] ?? 'free'),
                    'plan_name' => (string) ($benefits['plan_name'] ?? 'Free'),
                ],
            ]);
            break;
        }

        case 'workspace_list': {
            $owned = [];
            $joined = [];
            try {
                $ownedStmt = $db->prepare("
                    SELECT w.id, w.owner_user_id, w.name, w.description, w.created_at, w.updated_at,
                           (SELECT COUNT(*) FROM collab_members cm WHERE cm.workspace_id = w.id) AS member_count,
                           (SELECT COUNT(*) FROM collab_song_links cs WHERE cs.workspace_id = w.id) AS song_count,
                           (SELECT COUNT(*) FROM collab_comments cc WHERE cc.workspace_id = w.id) AS comment_count
                    FROM collab_workspaces w
                    WHERE w.owner_user_id = ?
                    ORDER BY w.updated_at DESC, w.id DESC
                ");
                $ownedStmt->execute([$userId]);
                $owned = $ownedStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

                $joinedStmt = $db->prepare("
                    SELECT w.id, w.owner_user_id, w.name, w.description, w.created_at, w.updated_at, m.role,
                           (SELECT COUNT(*) FROM collab_members cm WHERE cm.workspace_id = w.id) AS member_count,
                           (SELECT COUNT(*) FROM collab_song_links cs WHERE cs.workspace_id = w.id) AS song_count,
                           (SELECT COUNT(*) FROM collab_comments cc WHERE cc.workspace_id = w.id) AS comment_count
                    FROM collab_workspaces w
                    INNER JOIN collab_members m ON m.workspace_id = w.id
                    WHERE m.user_id = ? AND m.status = 'accepted'
                    ORDER BY w.updated_at DESC
                ");
                $joinedStmt->execute([$userId]);
                $joined = $joinedStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (Throwable $e) {
                $ownedStmt = $db->prepare("
                    SELECT w.id, w.owner_user_id, w.name, w.created_at, w.updated_at,
                           (SELECT COUNT(*) FROM collab_members cm WHERE cm.workspace_id = w.id) AS member_count,
                           (SELECT COUNT(*) FROM collab_song_links cs WHERE cs.workspace_id = w.id) AS song_count,
                           (SELECT COUNT(*) FROM collab_comments cc WHERE cc.workspace_id = w.id) AS comment_count
                    FROM collab_workspaces w
                    WHERE w.owner_user_id = ?
                    ORDER BY w.updated_at DESC, w.id DESC
                ");
                $ownedStmt->execute([$userId]);
                $owned = $ownedStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                foreach ($owned as &$row) {
                    $row['description'] = '';
                }
                unset($row);

                $joinedStmt = $db->prepare("
                    SELECT w.id, w.owner_user_id, w.name, w.created_at, w.updated_at, m.role,
                           (SELECT COUNT(*) FROM collab_members cm WHERE cm.workspace_id = w.id) AS member_count,
                           (SELECT COUNT(*) FROM collab_song_links cs WHERE cs.workspace_id = w.id) AS song_count,
                           (SELECT COUNT(*) FROM collab_comments cc WHERE cc.workspace_id = w.id) AS comment_count
                    FROM collab_workspaces w
                    INNER JOIN collab_members m ON m.workspace_id = w.id
                    WHERE m.user_id = ? AND m.status = 'accepted'
                    ORDER BY w.updated_at DESC
                ");
                $joinedStmt->execute([$userId]);
                $joined = $joinedStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                foreach ($joined as &$row) {
                    $row['description'] = '';
                }
                unset($row);
            }

            collabJson([
                'success' => true,
                'owned' => $owned,
                'joined' => $joined,
            ]);
            break;
        }

        case 'workspace_create': {
            $name = trim((string) ($body['name'] ?? ''));
            $description = trim((string) ($body['description'] ?? ''));
            if ($name === '') {
                throw new Exception('Workspace name is required.');
            }
            if (mb_strlen($name) > 120) {
                $name = mb_substr($name, 0, 120);
            }
            if (mb_strlen($description) > 300) {
                $description = mb_substr($description, 0, 300);
            }

            try {
                $insert = $db->prepare("
                    INSERT INTO collab_workspaces (owner_user_id, name, description, created_at, updated_at)
                    VALUES (?, ?, ?, NOW(), NOW())
                ");
                $insert->execute([$userId, $name, $description]);
            } catch (Throwable $e) {
                $insert = $db->prepare("
                    INSERT INTO collab_workspaces (owner_user_id, name, created_at, updated_at)
                    VALUES (?, ?, NOW(), NOW())
                ");
                $insert->execute([$userId, $name]);
            }
            $workspaceId = (int) $db->lastInsertId();
            collabLogActivity($db, $workspaceId, $userId, 'workspace.create', [
                'name' => $name,
                'description' => $description,
            ]);

            $detail = collabWorkspaceDetail($db, $workspaceId);
            collabJson([
                'success' => true,
                'data' => $detail,
            ]);
            break;
        }

        case 'workspace_detail': {
            $workspaceId = (int) ($body['workspace_id'] ?? $_GET['workspace_id'] ?? 0);
            if ($workspaceId <= 0) {
                throw new Exception('workspace_id is required.');
            }
            $role = collabWorkspaceRole($db, $workspaceId, $userId);
            if (!collabCanView($role)) {
                throw new Exception('No permission to view workspace.');
            }
            $detail = collabWorkspaceDetail($db, $workspaceId);
            $detail['role'] = $role;

            collabJson([
                'success' => true,
                'data' => $detail,
            ]);
            break;
        }

        case 'workspace_update': {
            $workspaceId = (int) ($body['workspace_id'] ?? $_POST['workspace_id'] ?? $_GET['workspace_id'] ?? 0);
            $name = trim((string) ($body['name'] ?? $_POST['name'] ?? ''));
            $descriptionProvided = array_key_exists('description', $body) || isset($_POST['description']);
            $description = trim((string) ($body['description'] ?? $_POST['description'] ?? ''));
            if ($workspaceId <= 0) {
                throw new Exception('workspace_id is required.');
            }
            if ($name === '' && !$descriptionProvided) {
                throw new Exception('name or description is required.');
            }

            $role = collabWorkspaceRole($db, $workspaceId, $userId);
            if (!collabCanEdit($role)) {
                throw new Exception('No permission to edit workspace.');
            }

            $updates = [];
            $params = [];
            if ($name !== '') {
                if (mb_strlen($name) > 120) {
                    $name = mb_substr($name, 0, 120);
                }
                $updates[] = "name = ?";
                $params[] = $name;
            }
            if ($descriptionProvided) {
                if (mb_strlen($description) > 300) {
                    $description = mb_substr($description, 0, 300);
                }
                $updates[] = "description = ?";
                $params[] = $description;
            }
            if (empty($updates)) {
                throw new Exception('No fields to update.');
            }

            $params[] = $workspaceId;
            try {
                $stmt = $db->prepare("UPDATE collab_workspaces SET " . implode(', ', $updates) . ", updated_at = NOW() WHERE id = ?");
                $stmt->execute($params);
            } catch (Throwable $e) {
                // Backward compatibility for old schema without description column.
                if (!empty($name)) {
                    $stmt = $db->prepare("UPDATE collab_workspaces SET name = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$name, $workspaceId]);
                } else {
                    throw $e;
                }
            }
            collabLogActivity($db, $workspaceId, $userId, 'workspace.update', [
                'name' => $name,
                'description' => $descriptionProvided ? $description : null,
            ]);

            $detail = collabWorkspaceDetail($db, $workspaceId);
            $detail['role'] = $role;
            collabJson([
                'success' => true,
                'data' => $detail,
            ]);
            break;
        }

        case 'workspace_delete': {
            $workspaceId = (int) ($body['workspace_id'] ?? $_POST['workspace_id'] ?? $_GET['workspace_id'] ?? 0);
            if ($workspaceId <= 0) {
                throw new Exception('workspace_id is required.');
            }

            $role = collabWorkspaceRole($db, $workspaceId, $userId);
            if (!collabCanManageMembers($role)) {
                throw new Exception('Only owner can delete workspace.');
            }
            collabLogActivity($db, $workspaceId, $userId, 'workspace.delete', []);

            $db->beginTransaction();
            try {
                $db->prepare("DELETE FROM collab_comments WHERE workspace_id = ?")->execute([$workspaceId]);
                $db->prepare("DELETE FROM collab_song_links WHERE workspace_id = ?")->execute([$workspaceId]);
                $db->prepare("DELETE FROM collab_members WHERE workspace_id = ?")->execute([$workspaceId]);
                $db->prepare("DELETE FROM collab_workspaces WHERE id = ?")->execute([$workspaceId]);
                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $e;
            }

            collabJson([
                'success' => true,
                'deleted_workspace_id' => $workspaceId,
            ]);
            break;
        }

        case 'member_invite': {
            $workspaceId = (int) ($body['workspace_id'] ?? $_POST['workspace_id'] ?? 0);
            $inviteEmail = trim((string) ($body['invite_email'] ?? ''));
            $inviteUserId = (int) ($body['user_id'] ?? 0);
            $roleInput = strtolower(trim((string) ($body['role'] ?? 'viewer')));
            $roleToGrant = in_array($roleInput, ['editor', 'viewer'], true) ? $roleInput : 'viewer';

            if ($workspaceId <= 0) {
                throw new Exception('workspace_id is required.');
            }
            if ($inviteEmail === '' && $inviteUserId <= 0) {
                throw new Exception('invite_email or user_id is required.');
            }

            $workspaceRole = collabWorkspaceRole($db, $workspaceId, $userId);
            if (!collabCanManageMembers($workspaceRole)) {
                throw new Exception('Only owner can invite members.');
            }

            if ($inviteUserId > 0 && $inviteEmail === '') {
                $emailStmt = $db->prepare("SELECT email FROM users WHERE id = ? LIMIT 1");
                $emailStmt->execute([$inviteUserId]);
                $inviteEmail = trim((string) $emailStmt->fetchColumn());
            }

            if ($inviteEmail === '' || !filter_var($inviteEmail, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Valid invite email is required.');
            }

            $workspace = collabLoadWorkspace($db, $workspaceId);
            if (!$workspace) {
                throw new Exception('Workspace not found.');
            }
            $ownerId = (int) ($workspace['owner_user_id'] ?? 0);
            $ownerEmail = collabCurrentUserEmail($db, $ownerId);
            if ($ownerEmail !== '' && strtolower($inviteEmail) === strtolower($ownerEmail)) {
                throw new Exception('Owner cannot be invited.');
            }

            $dupCheck = $db->prepare("
                SELECT id, status
                FROM collab_members
                WHERE workspace_id = ?
                  AND invite_email = ?
                ORDER BY id DESC
                LIMIT 1
            ");
            $dupCheck->execute([$workspaceId, $inviteEmail]);
            $dup = $dupCheck->fetch(PDO::FETCH_ASSOC);
            if ($dup && in_array(strtolower(trim((string) ($dup['status'] ?? ''))), ['pending', 'accepted'], true)) {
                throw new Exception('This email is already invited.');
            }

            $token = PremiumFeatureService::createShareToken(20);
            $insert = $db->prepare("
                INSERT INTO collab_members
                    (workspace_id, user_id, invite_email, role, status, invite_token, created_at, updated_at)
                VALUES
                    (?, ?, ?, ?, 'pending', ?, NOW(), NOW())
            ");
            $insert->execute([
                $workspaceId,
                $inviteUserId > 0 ? $inviteUserId : null,
                $inviteEmail,
                $roleToGrant,
                $token,
            ]);
            collabLogActivity($db, $workspaceId, $userId, 'member.invite', [
                'invite_email' => $inviteEmail,
                'role' => $roleToGrant,
            ]);

            collabJson([
                'success' => true,
                'invite' => [
                    'workspace_id' => $workspaceId,
                    'invite_email' => $inviteEmail,
                    'role' => $roleToGrant,
                    'invite_token' => $token,
                ],
            ]);
            break;
        }

        case 'member_accept': {
            $token = trim((string) ($body['token'] ?? $_POST['token'] ?? $_GET['token'] ?? ''));
            if ($token === '') {
                throw new Exception('token is required.');
            }

            $myEmail = collabCurrentUserEmail($db, $userId);
            if ($myEmail === '') {
                throw new Exception('User email not found.');
            }

            $stmt = $db->prepare("
                SELECT id, workspace_id, invite_email, role, status
                FROM collab_members
                WHERE invite_token = ?
                LIMIT 1
            ");
            $stmt->execute([$token]);
            $invite = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$invite) {
                throw new Exception('Invite not found.');
            }
            if (strtolower(trim((string) ($invite['status'] ?? ''))) === 'accepted') {
                collabJson(['success' => true, 'message' => 'Invite already accepted.']);
            }

            $inviteEmail = strtolower(trim((string) ($invite['invite_email'] ?? '')));
            if ($inviteEmail !== '' && $inviteEmail !== strtolower($myEmail)) {
                throw new Exception('Invite email mismatch.');
            }

            $update = $db->prepare("
                UPDATE collab_members
                SET user_id = ?, status = 'accepted', updated_at = NOW()
                WHERE id = ?
            ");
            $update->execute([$userId, (int) $invite['id']]);
            collabLogActivity($db, (int) ($invite['workspace_id'] ?? 0), $userId, 'member.accept', [
                'role' => (string) ($invite['role'] ?? 'viewer'),
            ]);

            collabJson([
                'success' => true,
                'workspace_id' => (int) ($invite['workspace_id'] ?? 0),
                'role' => (string) ($invite['role'] ?? 'viewer'),
            ]);
            break;
        }

        case 'member_list': {
            $workspaceId = (int) ($body['workspace_id'] ?? $_GET['workspace_id'] ?? 0);
            if ($workspaceId <= 0) {
                throw new Exception('workspace_id is required.');
            }
            $role = collabWorkspaceRole($db, $workspaceId, $userId);
            if (!collabCanView($role)) {
                throw new Exception('No permission.');
            }

            $stmt = $db->prepare("
                SELECT m.id, m.workspace_id, m.user_id, m.invite_email, m.role, m.status, m.invite_token, m.created_at, m.updated_at,
                       u.name AS user_name, u.email AS user_email
                FROM collab_members m
                LEFT JOIN users u ON u.id = m.user_id
                WHERE m.workspace_id = ?
                ORDER BY m.id DESC
            ");
            $stmt->execute([$workspaceId]);

            collabJson([
                'success' => true,
                'role' => $role,
                'members' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            ]);
            break;
        }

        case 'member_update': {
            $workspaceId = (int) ($body['workspace_id'] ?? 0);
            $memberId = (int) ($body['member_id'] ?? 0);
            if ($workspaceId <= 0 || $memberId <= 0) {
                throw new Exception('workspace_id and member_id are required.');
            }

            $workspaceRole = collabWorkspaceRole($db, $workspaceId, $userId);
            if (!collabCanManageMembers($workspaceRole)) {
                throw new Exception('Only owner can update members.');
            }

            $updates = [];
            $params = [];
            if (array_key_exists('role', $body)) {
                $role = strtolower(trim((string) $body['role']));
                if (!in_array($role, ['editor', 'viewer'], true)) {
                    throw new Exception('Invalid role.');
                }
                $updates[] = "role = ?";
                $params[] = $role;
            }
            if (array_key_exists('status', $body)) {
                $status = strtolower(trim((string) $body['status']));
                if (!in_array($status, ['pending', 'accepted', 'revoked'], true)) {
                    throw new Exception('Invalid status.');
                }
                $updates[] = "status = ?";
                $params[] = $status;
            }
            if (empty($updates)) {
                throw new Exception('No fields to update.');
            }

            $updates[] = "updated_at = NOW()";
            $params[] = $workspaceId;
            $params[] = $memberId;

            $sql = "UPDATE collab_members SET " . implode(', ', $updates) . " WHERE workspace_id = ? AND id = ?";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            collabLogActivity($db, $workspaceId, $userId, 'member.update', [
                'member_id' => $memberId,
                'role' => $body['role'] ?? null,
                'status' => $body['status'] ?? null,
            ]);

            collabJson([
                'success' => true,
                'member_id' => $memberId,
            ]);
            break;
        }

        case 'member_remove': {
            $workspaceId = (int) ($body['workspace_id'] ?? $_POST['workspace_id'] ?? 0);
            $memberId = (int) ($body['member_id'] ?? $_POST['member_id'] ?? 0);
            if ($workspaceId <= 0 || $memberId <= 0) {
                throw new Exception('workspace_id and member_id are required.');
            }
            $workspaceRole = collabWorkspaceRole($db, $workspaceId, $userId);
            if (!collabCanManageMembers($workspaceRole)) {
                throw new Exception('Only owner can remove members.');
            }

            $stmt = $db->prepare("DELETE FROM collab_members WHERE workspace_id = ? AND id = ?");
            $stmt->execute([$workspaceId, $memberId]);
            collabLogActivity($db, $workspaceId, $userId, 'member.remove', [
                'member_id' => $memberId,
            ]);

            collabJson([
                'success' => true,
                'removed_member_id' => $memberId,
            ]);
            break;
        }

        case 'song_add': {
            $workspaceId = (int) ($body['workspace_id'] ?? $_POST['workspace_id'] ?? 0);
            $songId = (int) ($body['song_id'] ?? $_POST['song_id'] ?? 0);
            $permission = strtolower(trim((string) ($body['permission'] ?? 'comment')));
            if ($workspaceId <= 0 || $songId <= 0) {
                throw new Exception('workspace_id and song_id are required.');
            }
            if (!in_array($permission, ['view', 'comment', 'edit'], true)) {
                $permission = 'comment';
            }

            $workspaceRole = collabWorkspaceRole($db, $workspaceId, $userId);
            if (!collabCanEdit($workspaceRole)) {
                throw new Exception('No permission to add songs.');
            }

            $song = collabFindWorkspaceAccessibleSong($db, $workspaceId, $userId, $songId);
            if (!$song) {
                throw new Exception('Song is not accessible in this workspace.');
            }

            $stmt = $db->prepare("
                INSERT INTO collab_song_links (workspace_id, song_id, permission, added_by_user_id, created_at)
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE permission = VALUES(permission), added_by_user_id = VALUES(added_by_user_id)
            ");
            $stmt->execute([$workspaceId, $songId, $permission, $userId]);
            collabLogActivity($db, $workspaceId, $userId, 'song.add', [
                'song_id' => $songId,
                'permission' => $permission,
                'title' => (string) ($song['title'] ?? ''),
            ]);

            collabJson([
                'success' => true,
                'workspace_id' => $workspaceId,
                'song_id' => $songId,
                'permission' => $permission,
            ]);
            break;
        }

        case 'song_remove': {
            $workspaceId = (int) ($body['workspace_id'] ?? $_POST['workspace_id'] ?? 0);
            $songId = (int) ($body['song_id'] ?? $_POST['song_id'] ?? 0);
            if ($workspaceId <= 0 || $songId <= 0) {
                throw new Exception('workspace_id and song_id are required.');
            }

            $workspaceRole = collabWorkspaceRole($db, $workspaceId, $userId);
            if (!collabCanEdit($workspaceRole)) {
                throw new Exception('No permission to remove songs.');
            }

            $stmt = $db->prepare("DELETE FROM collab_song_links WHERE workspace_id = ? AND song_id = ?");
            $stmt->execute([$workspaceId, $songId]);
            collabLogActivity($db, $workspaceId, $userId, 'song.remove', [
                'song_id' => $songId,
            ]);

            collabJson([
                'success' => true,
                'workspace_id' => $workspaceId,
                'song_id' => $songId,
            ]);
            break;
        }

        case 'comments_list': {
            $workspaceId = (int) ($body['workspace_id'] ?? $_GET['workspace_id'] ?? 0);
            $songId = (int) ($body['song_id'] ?? $_GET['song_id'] ?? 0);
            if ($workspaceId <= 0 || $songId <= 0) {
                throw new Exception('workspace_id and song_id are required.');
            }

            $workspaceRole = collabWorkspaceRole($db, $workspaceId, $userId);
            if (!collabCanView($workspaceRole)) {
                throw new Exception('No permission.');
            }

            $stmt = $db->prepare("
                SELECT c.id, c.workspace_id, c.song_id, c.user_id, c.comment_text, c.created_at, c.updated_at,
                       u.name AS user_name, u.email AS user_email
                FROM collab_comments c
                LEFT JOIN users u ON u.id = c.user_id
                WHERE c.workspace_id = ? AND c.song_id = ?
                ORDER BY c.id ASC
            ");
            $stmt->execute([$workspaceId, $songId]);

            collabJson([
                'success' => true,
                'comments' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            ]);
            break;
        }

        case 'comment_add': {
            $workspaceId = (int) ($body['workspace_id'] ?? 0);
            $songId = (int) ($body['song_id'] ?? 0);
            $commentText = trim((string) ($body['comment_text'] ?? ''));
            if ($workspaceId <= 0 || $songId <= 0 || $commentText === '') {
                throw new Exception('workspace_id, song_id, comment_text are required.');
            }
            if (mb_strlen($commentText) > 2000) {
                $commentText = mb_substr($commentText, 0, 2000);
            }

            $workspaceRole = collabWorkspaceRole($db, $workspaceId, $userId);
            if (!collabCanView($workspaceRole)) {
                throw new Exception('No permission to comment.');
            }

            $checkSong = $db->prepare("SELECT id, permission FROM collab_song_links WHERE workspace_id = ? AND song_id = ? LIMIT 1");
            $checkSong->execute([$workspaceId, $songId]);
            $linkedSong = $checkSong->fetch(PDO::FETCH_ASSOC);
            if (!$linkedSong) {
                throw new Exception('Song is not linked to workspace.');
            }
            $songPermission = strtolower(trim((string) ($linkedSong['permission'] ?? 'comment')));
            if ($songPermission === 'view' && !in_array($workspaceRole, ['owner', 'editor'], true)) {
                throw new Exception('No comment permission for this song.');
            }

            $stmt = $db->prepare("
                INSERT INTO collab_comments (workspace_id, song_id, user_id, comment_text, created_at, updated_at)
                VALUES (?, ?, ?, ?, NOW(), NOW())
            ");
            $stmt->execute([$workspaceId, $songId, $userId, $commentText]);
            $commentId = (int) $db->lastInsertId();
            collabLogActivity($db, $workspaceId, $userId, 'comment.add', [
                'song_id' => $songId,
                'comment_id' => $commentId,
            ]);

            collabJson([
                'success' => true,
                'comment_id' => $commentId,
            ]);
            break;
        }

        case 'comment_delete': {
            $commentId = (int) ($body['comment_id'] ?? $_POST['comment_id'] ?? $_GET['comment_id'] ?? 0);
            if ($commentId <= 0) {
                throw new Exception('comment_id is required.');
            }

            $stmt = $db->prepare("SELECT id, workspace_id, user_id FROM collab_comments WHERE id = ? LIMIT 1");
            $stmt->execute([$commentId]);
            $comment = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$comment) {
                throw new Exception('Comment not found.');
            }

            $role = collabWorkspaceRole($db, (int) ($comment['workspace_id'] ?? 0), $userId);
            $isOwner = $role === 'owner';
            $isWriter = (int) ($comment['user_id'] ?? 0) === $userId;
            if (!$isOwner && !$isWriter) {
                throw new Exception('No permission to delete comment.');
            }

            $db->prepare("DELETE FROM collab_comments WHERE id = ?")->execute([$commentId]);
            collabLogActivity($db, (int) ($comment['workspace_id'] ?? 0), $userId, 'comment.delete', [
                'comment_id' => $commentId,
            ]);
            collabJson([
                'success' => true,
                'deleted_comment_id' => $commentId,
            ]);
            break;
        }

        case 'activity_list': {
            $workspaceId = (int) ($body['workspace_id'] ?? $_GET['workspace_id'] ?? 0);
            $limit = (int) ($body['limit'] ?? $_GET['limit'] ?? 50);
            if ($workspaceId <= 0) {
                throw new Exception('workspace_id is required.');
            }
            $role = collabWorkspaceRole($db, $workspaceId, $userId);
            if (!collabCanView($role)) {
                throw new Exception('No permission.');
            }
            $limit = max(1, min(200, $limit));

            $stmt = $db->prepare("
                SELECT l.id, l.workspace_id, l.actor_user_id, l.action_type, l.action_payload_json, l.created_at,
                       u.name AS actor_name, u.email AS actor_email
                FROM collab_activity_logs l
                LEFT JOIN users u ON u.id = l.actor_user_id
                WHERE l.workspace_id = ?
                ORDER BY l.id DESC
                LIMIT {$limit}
            ");
            $stmt->execute([$workspaceId]);
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($logs as &$log) {
                $decoded = json_decode((string) ($log['action_payload_json'] ?? '{}'), true);
                $log['payload'] = is_array($decoded) ? $decoded : [];
                unset($log['action_payload_json']);
            }
            unset($log);

            collabJson([
                'success' => true,
                'workspace_id' => $workspaceId,
                'logs' => $logs,
            ]);
            break;
        }

        case 'share_create': {
            $songId = (int) ($body['song_id'] ?? $_POST['song_id'] ?? 0);
            $workspaceId = (int) ($body['workspace_id'] ?? $_POST['workspace_id'] ?? 0);
            $permission = strtolower(trim((string) ($body['permission'] ?? 'view')));
            $expiresDays = (int) ($body['expires_days'] ?? 30);
            if ($songId <= 0) {
                throw new Exception('song_id is required.');
            }
            if (!in_array($permission, ['view', 'comment'], true)) {
                $permission = 'view';
            }

            $song = collabFindOwnedSong($db, $userId, $songId);
            if (!$song) {
                throw new Exception('Only your own songs can be shared.');
            }
            if ($workspaceId > 0) {
                $workspaceRole = collabWorkspaceRole($db, $workspaceId, $userId);
                if (!collabCanView($workspaceRole)) {
                    throw new Exception('No permission to share in this workspace.');
                }
            }

            $expiresDays = max(1, min(365, $expiresDays));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+' . $expiresDays . ' days'));
            $token = PremiumFeatureService::createShareToken(20);

            $stmt = $db->prepare("
                INSERT INTO collab_share_links (song_id, created_by_user_id, token, permission, expires_at, is_active, created_at)
                VALUES (?, ?, ?, ?, ?, 1, NOW())
            ");
            $stmt->execute([$songId, $userId, $token, $permission, $expiresAt]);
            $shareId = (int) $db->lastInsertId();
            if ($workspaceId > 0) {
                collabLogActivity($db, $workspaceId, $userId, 'share.create', [
                    'share_id' => $shareId,
                    'song_id' => $songId,
                    'permission' => $permission,
                ]);
            }

            collabJson([
                'success' => true,
                'share' => [
                    'id' => $shareId,
                    'song_id' => $songId,
                    'token' => $token,
                    'permission' => $permission,
                    'expires_at' => $expiresAt,
                ],
            ]);
            break;
        }

        case 'share_list': {
            $stmt = $db->prepare("
                SELECT l.id, l.song_id, l.token, l.permission, l.expires_at, l.is_active, l.created_at,
                       s.title AS song_title
                FROM collab_share_links l
                LEFT JOIN user_songs s ON s.id = l.song_id
                WHERE l.created_by_user_id = ?
                ORDER BY l.id DESC
            ");
            $stmt->execute([$userId]);

            collabJson([
                'success' => true,
                'shares' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            ]);
            break;
        }

        case 'share_revoke': {
            $shareId = (int) ($body['share_id'] ?? $_POST['share_id'] ?? $_GET['share_id'] ?? 0);
            $workspaceId = (int) ($body['workspace_id'] ?? $_POST['workspace_id'] ?? $_GET['workspace_id'] ?? 0);
            if ($shareId <= 0) {
                throw new Exception('share_id is required.');
            }

            $stmt = $db->prepare("
                UPDATE collab_share_links
                SET is_active = 0
                WHERE id = ? AND created_by_user_id = ?
            ");
            $stmt->execute([$shareId, $userId]);
            if ($workspaceId > 0) {
                collabLogActivity($db, $workspaceId, $userId, 'share.revoke', [
                    'share_id' => $shareId,
                ]);
            }

            collabJson([
                'success' => true,
                'share_id' => $shareId,
            ]);
            break;
        }

        case 'share_resolve': {
            $token = trim((string) ($body['token'] ?? $_GET['token'] ?? ''));
            if ($token === '') {
                throw new Exception('token is required.');
            }

            $stmt = $db->prepare("
                SELECT l.id, l.song_id, l.permission, l.expires_at, l.is_active, l.created_at,
                       s.title, s.audio_url, s.image_url, s.user_id
                FROM collab_share_links l
                LEFT JOIN user_songs s ON s.id = l.song_id
                WHERE l.token = ?
                LIMIT 1
            ");
            $stmt->execute([$token]);
            $share = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$share) {
                throw new Exception('Share link not found.');
            }

            if ((int) ($share['is_active'] ?? 0) !== 1) {
                throw new Exception('Share link is inactive.');
            }

            $expiresAt = trim((string) ($share['expires_at'] ?? ''));
            if ($expiresAt !== '' && strtotime($expiresAt) !== false && strtotime($expiresAt) < time()) {
                throw new Exception('Share link has expired.');
            }

            collabJson([
                'success' => true,
                'share' => [
                    'id' => (int) ($share['id'] ?? 0),
                    'song_id' => (int) ($share['song_id'] ?? 0),
                    'permission' => (string) ($share['permission'] ?? 'view'),
                    'expires_at' => $expiresAt !== '' ? $expiresAt : null,
                    'song' => [
                        'title' => (string) ($share['title'] ?? ''),
                        'audio_url' => (string) ($share['audio_url'] ?? ''),
                        'image_url' => (string) ($share['image_url'] ?? ''),
                    ],
                ],
            ]);
            break;
        }

        default:
            throw new Exception('Unsupported action.');
    }
} catch (Throwable $e) {
    collabJson([
        'success' => false,
        'error' => $e->getMessage(),
    ], 400);
}
