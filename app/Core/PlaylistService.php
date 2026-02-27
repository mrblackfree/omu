<?php

class PlaylistService
{
    private const FREE_PLAYLIST_LIMIT = 1;

    private static function ensureSubscriptionServiceLoaded(): bool
    {
        if (class_exists('SubscriptionService')) {
            return true;
        }

        $servicePath = __DIR__ . '/SubscriptionService.php';
        if (!is_file($servicePath)) {
            return false;
        }

        require_once $servicePath;
        return class_exists('SubscriptionService');
    }

    private static function normalizePaidPlaylistLimit($rawLimit): ?int
    {
        if ($rawLimit === null) {
            return null;
        }

        if (is_string($rawLimit)) {
            $rawLimit = trim($rawLimit);
            if ($rawLimit === '' || !is_numeric($rawLimit)) {
                return null;
            }
        }

        if (!is_numeric($rawLimit)) {
            return null;
        }

        $normalized = intval($rawLimit);
        if ($normalized <= 0) {
            return null;
        }

        return max(1, $normalized);
    }

    private static function hasLegacyPaidAccess(PDO $db, int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        // 1) Legacy users table fields (if columns exist)
        try {
            $stmt = $db->prepare("SELECT subscription_type, subscription_expires_at FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) {
                $subscriptionType = strtolower(trim((string) ($user['subscription_type'] ?? '')));
                $expiresAt = trim((string) ($user['subscription_expires_at'] ?? ''));
                if ($subscriptionType !== '' && $subscriptionType !== 'free') {
                    if ($expiresAt === '') {
                        return true;
                    }
                    $expireTs = strtotime($expiresAt);
                    if ($expireTs !== false && $expireTs >= time()) {
                        return true;
                    }
                }
            }
        } catch (Throwable $e) {
            // Ignore and fallback.
        }

        // 2) Payment history fallback
        try {
            $stmt = $db->prepare("
                SELECT COUNT(*)
                FROM credit_transactions
                WHERE user_id = ?
                  AND COALESCE(status, '') IN ('completed', 'DONE', 'paid')
                  AND COALESCE(amount, 0) > 0
            ");
            $stmt->execute([$userId]);
            return intval($stmt->fetchColumn()) > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    private static function resolvePlaylistPolicy(PDO $db, int $userId): array
    {
        if ($userId <= 0) {
            return [
                'is_paid' => false,
                'playlist_limit' => self::FREE_PLAYLIST_LIMIT,
                'source' => 'guest',
            ];
        }

        if (self::ensureSubscriptionServiceLoaded()) {
            try {
                $benefits = SubscriptionService::getUserBenefits($db, $userId, false);
                if (!empty($benefits['is_subscription_active'])) {
                    $planKey = SubscriptionService::normalizePlanKey((string) ($benefits['plan_key'] ?? ''));
                    $planLimitRaw = $benefits['max_playlists'] ?? null;

                    if ($planLimitRaw === null && $planKey !== '') {
                        $catalog = SubscriptionService::getPlanCatalog(true);
                        if (isset($catalog[$planKey]) && is_array($catalog[$planKey])) {
                            $planLimitRaw = $catalog[$planKey]['max_playlists'] ?? null;
                        }
                    }

                    return [
                        'is_paid' => true,
                        'playlist_limit' => self::normalizePaidPlaylistLimit($planLimitRaw),
                        'source' => 'subscription',
                    ];
                }
            } catch (Throwable $e) {
                // Keep legacy fallback for compatibility.
            }
        }

        if (self::hasLegacyPaidAccess($db, $userId)) {
            return [
                'is_paid' => true,
                'playlist_limit' => null,
                'source' => 'legacy',
            ];
        }

        return [
            'is_paid' => false,
            'playlist_limit' => self::FREE_PLAYLIST_LIMIT,
            'source' => 'free',
        ];
    }

    public static function ensureTables(PDO $db): void
    {
        $db->exec("
            CREATE TABLE IF NOT EXISTS playlists (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                name VARCHAR(120) NOT NULL,
                thumbnail_url VARCHAR(1024) DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_user_updated (user_id, updated_at),
                INDEX idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS playlist_songs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                playlist_id INT NOT NULL,
                song_id INT NULL,
                title VARCHAR(255) NOT NULL,
                artist VARCHAR(255) DEFAULT NULL,
                audio_url TEXT NOT NULL,
                image_url VARCHAR(1024) DEFAULT NULL,
                video_url TEXT DEFAULT NULL,
                lyrics MEDIUMTEXT DEFAULT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_playlist_sort (playlist_id, sort_order),
                INDEX idx_song_id (song_id),
                CONSTRAINT fk_playlist_songs_playlist
                    FOREIGN KEY (playlist_id) REFERENCES playlists(id)
                    ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public static function hasPaidAccess(PDO $db, int $userId): bool
    {
        $policy = self::resolvePlaylistPolicy($db, $userId);
        return !empty($policy['is_paid']);
    }

    public static function countUserPlaylists(PDO $db, int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        self::ensureTables($db);
        $stmt = $db->prepare("SELECT COUNT(*) FROM playlists WHERE user_id = ?");
        $stmt->execute([$userId]);
        return intval($stmt->fetchColumn());
    }

    public static function canSavePlaylist(PDO $db, int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $policy = self::resolvePlaylistPolicy($db, $userId);
        $used = self::countUserPlaylists($db, $userId);
        $limit = $policy['playlist_limit'] ?? self::FREE_PLAYLIST_LIMIT;

        if (!empty($policy['is_paid']) && $limit === null) {
            return true;
        }

        return $used < max(1, intval($limit));
    }

    public static function getSaveQuota(PDO $db, int $userId): array
    {
        if ($userId <= 0) {
            return [
                'is_paid' => false,
                'free_limit' => self::FREE_PLAYLIST_LIMIT,
                'playlist_limit' => self::FREE_PLAYLIST_LIMIT,
                'is_unlimited' => false,
                'used' => 0,
                'remaining' => 0,
                'can_save' => false,
                'policy_source' => 'guest',
            ];
        }

        $policy = self::resolvePlaylistPolicy($db, $userId);
        $isPaid = !empty($policy['is_paid']);
        $used = self::countUserPlaylists($db, $userId);
        $freeLimit = self::FREE_PLAYLIST_LIMIT;
        $playlistLimit = $isPaid ? ($policy['playlist_limit'] ?? null) : $freeLimit;
        $isUnlimited = $isPaid && $playlistLimit === null;
        $remaining = $isUnlimited ? -1 : max(0, max(1, intval($playlistLimit)) - $used);

        return [
            'is_paid' => $isPaid,
            'free_limit' => $freeLimit,
            'playlist_limit' => $playlistLimit,
            'is_unlimited' => $isUnlimited,
            'used' => $used,
            'remaining' => $remaining,
            'can_save' => $isUnlimited || $remaining > 0,
            'policy_source' => (string) ($policy['source'] ?? ''),
        ];
    }

    public static function createPlaylist(PDO $db, int $userId, string $name, array $songs): int
    {
        $quota = self::getSaveQuota($db, $userId);
        if (empty($quota['can_save'])) {
            if (!empty($quota['is_paid'])) {
                $playlistLimit = intval($quota['playlist_limit'] ?? 0);
                if ($playlistLimit > 0) {
                    throw new Exception('Your current plan allows up to ' . $playlistLimit . ' playlists.');
                }
                throw new Exception('Playlist saving is currently unavailable for your account.');
            }

            throw new Exception('Free users can save only 1 playlist. Upgrade for more.');
        }

        self::ensureTables($db);

        $normalizedSongs = self::normalizeSongs($songs);
        if (count($normalizedSongs) === 0) {
            throw new Exception('No songs to save.');
        }

        $trimmedName = trim($name);
        if ($trimmedName === '') {
            $trimmedName = 'My Playlist';
        }
        if (mb_strlen($trimmedName) > 120) {
            $trimmedName = mb_substr($trimmedName, 0, 120);
        }

        $thumbnail = $normalizedSongs[0]['image_url'] ?? null;
        if (!is_string($thumbnail) || trim($thumbnail) === '') {
            $thumbnail = null;
        }

        $db->beginTransaction();
        try {
            $insertPlaylist = $db->prepare("
                INSERT INTO playlists (user_id, name, thumbnail_url)
                VALUES (?, ?, ?)
            ");
            $insertPlaylist->execute([$userId, $trimmedName, $thumbnail]);
            $playlistId = intval($db->lastInsertId());

            $insertSong = $db->prepare("
                INSERT INTO playlist_songs
                    (playlist_id, song_id, title, artist, audio_url, image_url, video_url, lyrics, sort_order)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($normalizedSongs as $index => $song) {
                $insertSong->execute([
                    $playlistId,
                    $song['song_id'],
                    $song['title'],
                    $song['artist'],
                    $song['audio_url'],
                    $song['image_url'],
                    $song['video_url'],
                    $song['lyrics'],
                    $index
                ]);
            }

            $db->commit();
            return $playlistId;
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function getUserPlaylists(PDO $db, int $userId): array
    {
        self::ensureTables($db);

        $stmt = $db->prepare("
            SELECT
                p.id,
                p.user_id,
                p.name,
                p.thumbnail_url,
                p.created_at,
                p.updated_at,
                COUNT(ps.id) AS song_count
            FROM playlists p
            LEFT JOIN playlist_songs ps ON ps.playlist_id = p.id
            WHERE p.user_id = ?
            GROUP BY p.id, p.user_id, p.name, p.thumbnail_url, p.created_at, p.updated_at
            ORDER BY p.updated_at DESC, p.id DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getPlaylistById(PDO $db, int $playlistId, ?int $userId = null, bool $allowAdmin = false): ?array
    {
        self::ensureTables($db);

        $sql = "
            SELECT id, user_id, name, thumbnail_url, created_at, updated_at
            FROM playlists
            WHERE id = ?
        ";
        $params = [$playlistId];
        if (!$allowAdmin) {
            $sql .= " AND user_id = ?";
            $params[] = intval($userId);
        }
        $sql .= " LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $playlist = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$playlist) {
            return null;
        }

        $songStmt = $db->prepare("
            SELECT
                id,
                song_id,
                title,
                artist,
                audio_url,
                image_url,
                video_url,
                lyrics,
                sort_order
            FROM playlist_songs
            WHERE playlist_id = ?
            ORDER BY sort_order ASC, id ASC
        ");
        $songStmt->execute([$playlistId]);
        $playlist['songs'] = $songStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return $playlist;
    }

    public static function deletePlaylist(PDO $db, int $playlistId, ?int $userId = null, bool $allowAdmin = false): bool
    {
        self::ensureTables($db);

        $sql = "DELETE FROM playlists WHERE id = ?";
        $params = [$playlistId];
        if (!$allowAdmin) {
            $sql .= " AND user_id = ?";
            $params[] = intval($userId);
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    public static function renamePlaylist(PDO $db, int $playlistId, string $name, ?int $userId = null, bool $allowAdmin = false): bool
    {
        self::ensureTables($db);

        $trimmedName = trim($name);
        if ($trimmedName === '') {
            throw new Exception('Playlist name is required.');
        }
        if (mb_strlen($trimmedName) > 120) {
            $trimmedName = mb_substr($trimmedName, 0, 120);
        }

        $sql = "UPDATE playlists SET name = ?, updated_at = NOW() WHERE id = ?";
        $params = [$trimmedName, $playlistId];
        if (!$allowAdmin) {
            $sql .= " AND user_id = ?";
            $params[] = intval($userId);
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    public static function updatePlaylist(PDO $db, int $playlistId, string $name, array $songs, ?int $userId = null, bool $allowAdmin = false): bool
    {
        self::ensureTables($db);

        $playlist = self::getPlaylistById($db, $playlistId, $userId, $allowAdmin);
        if (!$playlist) {
            return false;
        }

        $trimmedName = trim($name);
        if ($trimmedName === '') {
            throw new Exception('Playlist name is required.');
        }
        if (mb_strlen($trimmedName) > 120) {
            $trimmedName = mb_substr($trimmedName, 0, 120);
        }

        $normalizedSongs = self::normalizeSongs($songs);
        if (count($normalizedSongs) === 0) {
            throw new Exception('No songs to save.');
        }

        $thumbnail = $normalizedSongs[0]['image_url'] ?? null;
        if (!is_string($thumbnail) || trim($thumbnail) === '') {
            $thumbnail = null;
        }

        $db->beginTransaction();
        try {
            $updateStmt = $db->prepare("UPDATE playlists SET name = ?, thumbnail_url = ?, updated_at = NOW() WHERE id = ?");
            $updateStmt->execute([$trimmedName, $thumbnail, $playlistId]);

            $deleteSongsStmt = $db->prepare("DELETE FROM playlist_songs WHERE playlist_id = ?");
            $deleteSongsStmt->execute([$playlistId]);

            $insertSongStmt = $db->prepare("
                INSERT INTO playlist_songs
                    (playlist_id, song_id, title, artist, audio_url, image_url, video_url, lyrics, sort_order)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($normalizedSongs as $index => $song) {
                $insertSongStmt->execute([
                    $playlistId,
                    $song['song_id'],
                    $song['title'],
                    $song['artist'],
                    $song['audio_url'],
                    $song['image_url'],
                    $song['video_url'],
                    $song['lyrics'],
                    $index
                ]);
            }

            $db->commit();
            return true;
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    private static function normalizeSongs(array $songs): array
    {
        $normalized = [];
        foreach ($songs as $song) {
            if (!is_array($song)) {
                continue;
            }

            $audioUrl = trim((string) ($song['audio_url'] ?? $song['stream_url'] ?? $song['stream_audio_url'] ?? ''));
            if ($audioUrl === '') {
                continue;
            }

            $songIdRaw = $song['song_id'] ?? $song['id'] ?? null;
            $songId = null;
            if ($songIdRaw !== null && $songIdRaw !== '' && is_numeric($songIdRaw)) {
                $songId = intval($songIdRaw);
            }

            $normalized[] = [
                'song_id' => $songId,
                'title' => trim((string) ($song['title'] ?? 'Untitled')) ?: 'Untitled',
                'artist' => trim((string) ($song['artist'] ?? $song['user_name'] ?? 'OMU Studio')) ?: 'OMU Studio',
                'audio_url' => $audioUrl,
                'image_url' => trim((string) ($song['image_url'] ?? '/images/omu-logo.png')),
                'video_url' => trim((string) ($song['video_url'] ?? '')),
                'lyrics' => (string) ($song['lyrics'] ?? ''),
            ];
        }

        return $normalized;
    }
}
