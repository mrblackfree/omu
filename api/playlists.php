<?php
/**
 * OMU - Playlists API
 */

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/PlaylistService.php';

$action = trim((string) ($_GET['action'] ?? $_POST['action'] ?? ''));
$userId = intval($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
$isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

if ($userId <= 0 && !$isAdmin) {
    echo json_encode([
        'success' => false,
        'error' => 'Login required',
        'requireLogin' => true
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function playlistApiReadJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

try {
    $db = Database::getInstance()->getConnection();
    PlaylistService::ensureTables($db);

    switch ($action) {
        case 'paid_status': {
            $quota = PlaylistService::getSaveQuota($db, $userId);
            echo json_encode([
                'success' => true,
                'can_save' => (bool) ($quota['can_save'] ?? false),
                'is_paid' => (bool) ($quota['is_paid'] ?? false),
                'quota' => $quota,
            ], JSON_UNESCAPED_UNICODE);
            break;
        }

        case 'list': {
            $playlists = PlaylistService::getUserPlaylists($db, $userId);
            $quota = PlaylistService::getSaveQuota($db, $userId);
            echo json_encode([
                'success' => true,
                'playlists' => $playlists,
                'can_save' => (bool) ($quota['can_save'] ?? false),
                'is_paid' => (bool) ($quota['is_paid'] ?? false),
                'quota' => $quota,
            ], JSON_UNESCAPED_UNICODE);
            break;
        }

        case 'detail': {
            $playlistId = intval($_GET['id'] ?? $_POST['id'] ?? 0);
            if ($playlistId <= 0) {
                throw new Exception('Invalid playlist id');
            }

            $playlist = PlaylistService::getPlaylistById($db, $playlistId, $userId, $isAdmin);
            if (!$playlist) {
                throw new Exception('Playlist not found');
            }

            echo json_encode([
                'success' => true,
                'playlist' => $playlist,
            ], JSON_UNESCAPED_UNICODE);
            break;
        }

        case 'create': {
            $payload = playlistApiReadJsonBody();
            $name = trim((string) ($payload['name'] ?? ''));
            $songs = $payload['songs'] ?? [];
            if (!is_array($songs)) {
                $songs = [];
            }

            $playlistId = PlaylistService::createPlaylist($db, $userId, $name, $songs);
            $playlist = PlaylistService::getPlaylistById($db, $playlistId, $userId, false);
            $quota = PlaylistService::getSaveQuota($db, $userId);

            echo json_encode([
                'success' => true,
                'playlist_id' => $playlistId,
                'playlist' => $playlist,
                'can_save' => (bool) ($quota['can_save'] ?? false),
                'is_paid' => (bool) ($quota['is_paid'] ?? false),
                'quota' => $quota,
                'message' => 'Playlist saved.',
            ], JSON_UNESCAPED_UNICODE);
            break;
        }

        case 'update': {
            $payload = playlistApiReadJsonBody();
            $playlistId = intval($_GET['id'] ?? $_POST['id'] ?? ($payload['id'] ?? 0));
            $name = trim((string) ($_GET['name'] ?? $_POST['name'] ?? ($payload['name'] ?? '')));
            $songs = $payload['songs'] ?? [];
            if (!is_array($songs)) {
                $songs = [];
            }

            if ($playlistId <= 0) {
                throw new Exception('Invalid playlist id');
            }
            if ($name === '') {
                throw new Exception('Playlist name is required');
            }

            $updated = PlaylistService::updatePlaylist($db, $playlistId, $name, $songs, $userId, $isAdmin);
            if (!$updated) {
                throw new Exception('Playlist not found or cannot update');
            }

            $playlist = PlaylistService::getPlaylistById($db, $playlistId, $userId, $isAdmin);
            $quota = PlaylistService::getSaveQuota($db, $userId);

            echo json_encode([
                'success' => true,
                'playlist' => $playlist,
                'can_save' => (bool) ($quota['can_save'] ?? false),
                'is_paid' => (bool) ($quota['is_paid'] ?? false),
                'quota' => $quota,
                'message' => 'Playlist updated.',
            ], JSON_UNESCAPED_UNICODE);
            break;
        }

        case 'rename': {
            $payload = playlistApiReadJsonBody();
            $playlistId = intval($_GET['id'] ?? $_POST['id'] ?? ($payload['id'] ?? 0));
            $name = trim((string) ($_GET['name'] ?? $_POST['name'] ?? ($payload['name'] ?? '')));

            if ($playlistId <= 0) {
                throw new Exception('Invalid playlist id');
            }
            if ($name === '') {
                throw new Exception('Playlist name is required');
            }

            $renamed = PlaylistService::renamePlaylist($db, $playlistId, $name, $userId, $isAdmin);
            if (!$renamed) {
                throw new Exception('Playlist not found or cannot rename');
            }

            $playlist = PlaylistService::getPlaylistById($db, $playlistId, $userId, $isAdmin);

            echo json_encode([
                'success' => true,
                'playlist' => $playlist,
                'message' => 'Playlist renamed.',
            ], JSON_UNESCAPED_UNICODE);
            break;
        }

        case 'delete': {
            $playlistId = intval($_GET['id'] ?? $_POST['id'] ?? 0);
            if ($playlistId <= 0) {
                throw new Exception('Invalid playlist id');
            }

            $deleted = PlaylistService::deletePlaylist($db, $playlistId, $userId, $isAdmin);
            if (!$deleted) {
                throw new Exception('Playlist not found or cannot delete');
            }

            echo json_encode([
                'success' => true,
                'message' => 'Playlist deleted.',
            ], JSON_UNESCAPED_UNICODE);
            break;
        }

        default:
            echo json_encode([
                'success' => false,
                'error' => 'Invalid action',
            ], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
