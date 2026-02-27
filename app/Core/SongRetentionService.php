<?php

class SongRetentionService
{
    private const DEFAULT_RETENTION_DAYS = 15;
    private const MAX_BATCH_SIZE = 500;

    /**
     * Reads retention days from env when available.
     */
    public static function getRetentionDays(): int
    {
        $raw = getenv('SONG_RETENTION_DAYS');
        if ($raw === false || $raw === null || trim((string) $raw) === '') {
            return self::DEFAULT_RETENTION_DAYS;
        }

        $days = (int) $raw;
        if ($days < 1) {
            return self::DEFAULT_RETENTION_DAYS;
        }

        return min($days, 365);
    }

    /**
     * Purges expired songs and related rows.
     * Returns deleted song count.
     */
    public static function purgeExpiredSongs(PDO $db, ?int $retentionDays = null): int
    {
        static $purgedInRequest = false;
        if ($purgedInRequest) {
            return 0;
        }
        $purgedInRequest = true;

        $days = $retentionDays ?? self::getRetentionDays();
        if ($days < 1) {
            return 0;
        }

        $cutoff = (new DateTimeImmutable('now'))->modify('-' . $days . ' days')->format('Y-m-d H:i:s');
        $ids = [];

        try {
            $stmt = $db->prepare("SELECT id FROM user_songs WHERE created_at < ? LIMIT 5000");
            $stmt->execute([$cutoff]);
            $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
            foreach ($rows as $value) {
                $id = (int) $value;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        } catch (Throwable $e) {
            return 0;
        }

        if (empty($ids)) {
            return 0;
        }

        $tablesBySongId = [
            'song_likes',
            'song_reviews',
            'playlist_songs',
            'generated_metadata',
            'generated_content_packages',
            'collab_song_links',
            'collab_comments',
            'collab_share_links',
            'youtube_upload_tasks',
            'song_generation_logs',
        ];

        $deletedSongs = 0;

        try {
            if (!$db->inTransaction()) {
                $db->beginTransaction();
            }

            foreach (array_chunk($ids, self::MAX_BATCH_SIZE) as $chunk) {
                foreach ($tablesBySongId as $table) {
                    self::deleteBySongIds($db, $table, $chunk);
                }
                $deletedSongs += self::deleteSongs($db, $chunk);
            }

            if ($db->inTransaction()) {
                $db->commit();
            }
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return 0;
        }

        return $deletedSongs;
    }

    private static function tableExists(PDO $db, string $table): bool
    {
        static $cache = [];
        if (array_key_exists($table, $cache)) {
            return $cache[$table];
        }

        try {
            $stmt = $db->prepare("SHOW TABLES LIKE ?");
            $stmt->execute([$table]);
            $cache[$table] = (bool) $stmt->fetchColumn();
        } catch (Throwable $e) {
            $cache[$table] = false;
        }

        return $cache[$table];
    }

    private static function deleteBySongIds(PDO $db, string $table, array $songIds): void
    {
        if (empty($songIds) || !self::tableExists($db, $table)) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($songIds), '?'));
        $sql = "DELETE FROM `{$table}` WHERE song_id IN ({$placeholders})";
        $stmt = $db->prepare($sql);
        $stmt->execute(array_map('intval', $songIds));
    }

    private static function deleteSongs(PDO $db, array $songIds): int
    {
        if (empty($songIds)) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($songIds), '?'));
        $sql = "DELETE FROM user_songs WHERE id IN ({$placeholders})";
        $stmt = $db->prepare($sql);
        $stmt->execute(array_map('intval', $songIds));
        return (int) $stmt->rowCount();
    }
}

