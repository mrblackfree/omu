<?php
/**
 * Invite tracking and reward service.
 */
class InviteService
{
    private static $schemaEnsured = false;
    private const CODE_MIN_LENGTH = 6;
    private const CODE_MAX_LENGTH = 24;

    public static function isValidCode($code): bool
    {
        $code = trim((string) $code);
        if ($code === '') {
            return false;
        }

        $len = strlen($code);
        if ($len < self::CODE_MIN_LENGTH || $len > self::CODE_MAX_LENGTH) {
            return false;
        }

        return (bool) preg_match('/^[A-Za-z0-9]+$/', $code);
    }

    public static function ensureSchema(PDO $db): void
    {
        if (self::$schemaEnsured) {
            return;
        }

        $db->exec("
            CREATE TABLE IF NOT EXISTS invite_profiles (
                user_id BIGINT UNSIGNED NOT NULL,
                invite_code VARCHAR(24) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (user_id),
                UNIQUE KEY uniq_invite_profiles_code (invite_code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS invite_attributions (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                inviter_user_id BIGINT UNSIGNED NOT NULL,
                invitee_user_id BIGINT UNSIGNED NOT NULL,
                invite_code VARCHAR(24) NOT NULL,
                status ENUM('pending','rewarded') NOT NULL DEFAULT 'pending',
                reward_credits INT NOT NULL DEFAULT 0,
                attributed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                rewarded_at DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_invite_attributions_invitee (invitee_user_id),
                KEY idx_invite_attributions_inviter (inviter_user_id),
                KEY idx_invite_attributions_code (invite_code),
                KEY idx_invite_attributions_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS invite_events (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                inviter_user_id BIGINT UNSIGNED NULL,
                invitee_user_id BIGINT UNSIGNED NULL,
                invite_code VARCHAR(24) NOT NULL,
                event_type ENUM('click','signup','rewarded') NOT NULL,
                session_id VARCHAR(64) NULL,
                ip_address VARCHAR(45) NULL,
                user_agent VARCHAR(255) NULL,
                meta_json TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_invite_events_code (invite_code),
                KEY idx_invite_events_type_created (event_type, created_at),
                KEY idx_invite_events_inviter (inviter_user_id),
                KEY idx_invite_events_invitee (invitee_user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS invite_rewards (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                inviter_user_id BIGINT UNSIGNED NOT NULL,
                invitee_user_id BIGINT UNSIGNED NOT NULL,
                invite_code VARCHAR(24) NOT NULL,
                credits INT NOT NULL DEFAULT 0,
                status ENUM('completed','cancelled') NOT NULL DEFAULT 'completed',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_invite_rewards_invitee (invitee_user_id),
                KEY idx_invite_rewards_inviter (inviter_user_id),
                KEY idx_invite_rewards_code (invite_code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        self::ensureIndexIntegrity($db);
        self::$schemaEnsured = true;
    }

    public static function getOrCreateInviteCode(PDO $db, int $userId): string
    {
        if ($userId <= 0) {
            return '';
        }

        self::ensureSchema($db);

        $stmt = $db->prepare("SELECT invite_code FROM invite_profiles WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $existing = trim((string) ($stmt->fetchColumn() ?: ''));
        if (self::isValidCode($existing)) {
            return $existing;
        }

        $hasProfileRow = $existing !== '';
        for ($attempt = 0; $attempt < 8; $attempt++) {
            $code = self::generateCode(8);
            if ($hasProfileRow) {
                try {
                    $update = $db->prepare("
                        UPDATE invite_profiles
                        SET invite_code = ?, updated_at = NOW()
                        WHERE user_id = ?
                    ");
                    $update->execute([$code, $userId]);
                    return $code;
                } catch (Throwable $e) {
                    // Retry on duplicate invite_code collision.
                }
                continue;
            }

            try {
                $insert = $db->prepare("
                    INSERT INTO invite_profiles (user_id, invite_code, created_at, updated_at)
                    VALUES (?, ?, NOW(), NOW())
                ");
                $insert->execute([$userId, $code]);
                return $code;
            } catch (Throwable $e) {
                // User row may already exist or code collision may occur.
                $hasProfileRow = true;
            }
        }

        return '';
    }

    public static function resolveInviterByCode(PDO $db, $code): int
    {
        $code = trim((string) $code);
        if ($code === '') {
            return 0;
        }

        self::ensureSchema($db);

        if (self::isValidCode($code)) {
            $stmt = $db->prepare("SELECT user_id FROM invite_profiles WHERE invite_code = ? LIMIT 1");
            $stmt->execute([$code]);
            $inviterId = (int) ($stmt->fetchColumn() ?: 0);
            if ($inviterId > 0) {
                return $inviterId;
            }
        }

        // Backward compatibility: old links may contain numeric user ids.
        if (ctype_digit($code)) {
            $userId = (int) $code;
            if ($userId > 0) {
                $stmt = $db->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
                $stmt->execute([$userId]);
                if ((int) ($stmt->fetchColumn() ?: 0) === $userId) {
                    return $userId;
                }
            }
        }

        return 0;
    }

    public static function recordClickByCode(PDO $db, $code, array $context = []): void
    {
        $code = trim((string) $code);
        if ($code === '') {
            return;
        }

        self::ensureSchema($db);

        $inviterId = self::resolveInviterByCode($db, $code);
        self::insertInviteEvent($db, [
            'inviter_user_id' => $inviterId > 0 ? $inviterId : null,
            'invitee_user_id' => null,
            'invite_code' => $code,
            'event_type' => 'click',
            'session_id' => (string) ($context['session_id'] ?? ''),
            'ip_address' => (string) ($context['ip_address'] ?? ''),
            'user_agent' => (string) ($context['user_agent'] ?? ''),
            'meta_json' => $context['meta_json'] ?? null,
        ]);
    }

    public static function attributeSignupByCode(PDO $db, int $inviteeUserId, $code, array $context = []): int
    {
        if ($inviteeUserId <= 0) {
            return 0;
        }

        $code = trim((string) $code);
        if ($code === '') {
            return 0;
        }

        self::ensureSchema($db);

        $inviterUserId = self::resolveInviterByCode($db, $code);
        if ($inviterUserId <= 0 || $inviterUserId === $inviteeUserId) {
            return 0;
        }

        $existingStmt = $db->prepare("SELECT inviter_user_id FROM invite_attributions WHERE invitee_user_id = ? LIMIT 1");
        $existingStmt->execute([$inviteeUserId]);
        $existingInviter = (int) ($existingStmt->fetchColumn() ?: 0);
        if ($existingInviter > 0) {
            return $existingInviter;
        }

        try {
            $insert = $db->prepare("
                INSERT INTO invite_attributions (
                    inviter_user_id, invitee_user_id, invite_code, status, reward_credits, attributed_at
                ) VALUES (?, ?, ?, 'pending', 0, NOW())
            ");
            $insert->execute([$inviterUserId, $inviteeUserId, $code]);
        } catch (Throwable $e) {
            $existingStmt->execute([$inviteeUserId]);
            return (int) ($existingStmt->fetchColumn() ?: 0);
        }

        self::insertInviteEvent($db, [
            'inviter_user_id' => $inviterUserId,
            'invitee_user_id' => $inviteeUserId,
            'invite_code' => $code,
            'event_type' => 'signup',
            'session_id' => (string) ($context['session_id'] ?? ''),
            'ip_address' => (string) ($context['ip_address'] ?? ''),
            'user_agent' => (string) ($context['user_agent'] ?? ''),
            'meta_json' => $context['meta_json'] ?? null,
        ]);

        return $inviterUserId;
    }

    public static function rewardInviterForFirstSong(PDO $db, int $inviteeUserId, int $rewardCredits, array $context = []): ?array
    {
        if ($inviteeUserId <= 0 || $rewardCredits <= 0) {
            return null;
        }

        self::ensureSchema($db);

        $attribLookup = $db->prepare("
            SELECT inviter_user_id, invite_code, status
            FROM invite_attributions
            WHERE invitee_user_id = ?
            LIMIT 1
        ");
        $attribLookup->execute([$inviteeUserId]);
        $preAttrib = $attribLookup->fetch(PDO::FETCH_ASSOC);
        if (!$preAttrib || ($preAttrib['status'] ?? '') === 'rewarded') {
            return null;
        }

        $inviterUserId = (int) ($preAttrib['inviter_user_id'] ?? 0);
        if ($inviterUserId <= 0 || $inviterUserId === $inviteeUserId) {
            return null;
        }

        $inviteCode = (string) ($preAttrib['invite_code'] ?? '');

        try {
            $db->beginTransaction();

            $attribStmt = $db->prepare("
                SELECT id, inviter_user_id, invite_code, status
                FROM invite_attributions
                WHERE invitee_user_id = ?
                LIMIT 1
                FOR UPDATE
            ");
            $attribStmt->execute([$inviteeUserId]);
            $attrib = $attribStmt->fetch(PDO::FETCH_ASSOC);
            if (!$attrib || ($attrib['status'] ?? '') === 'rewarded') {
                $db->rollBack();
                return null;
            }

            $inviterUserId = (int) ($attrib['inviter_user_id'] ?? 0);
            $inviteCode = (string) ($attrib['invite_code'] ?? '');
            if ($inviterUserId <= 0 || $inviterUserId === $inviteeUserId) {
                $db->rollBack();
                return null;
            }

            $db->prepare("UPDATE users SET credits = GREATEST(0, credits + ?) WHERE id = ?")
                ->execute([$rewardCredits, $inviterUserId]);

            $db->prepare("
                UPDATE invite_attributions
                SET status = 'rewarded', reward_credits = ?, rewarded_at = NOW()
                WHERE invitee_user_id = ?
            ")->execute([$rewardCredits, $inviteeUserId]);

            $db->prepare("
                INSERT INTO invite_rewards (inviter_user_id, invitee_user_id, invite_code, credits, status, created_at)
                VALUES (?, ?, ?, ?, 'completed', NOW())
                ON DUPLICATE KEY UPDATE
                    inviter_user_id = VALUES(inviter_user_id),
                    invite_code = VALUES(invite_code),
                    credits = VALUES(credits),
                    status = 'completed'
            ")->execute([$inviterUserId, $inviteeUserId, $inviteCode, $rewardCredits]);

            self::insertCreditTransactionIfPossible(
                $db,
                $inviterUserId,
                $rewardCredits,
                'Invite reward: user #' . $inviteeUserId . ' first song'
            );

            self::insertInviteEvent($db, [
                'inviter_user_id' => $inviterUserId,
                'invitee_user_id' => $inviteeUserId,
                'invite_code' => $inviteCode,
                'event_type' => 'rewarded',
                'session_id' => (string) ($context['session_id'] ?? ''),
                'ip_address' => (string) ($context['ip_address'] ?? ''),
                'user_agent' => (string) ($context['user_agent'] ?? ''),
                'meta_json' => $context['meta_json'] ?? null,
            ]);

            $db->commit();

            return [
                'inviter_user_id' => $inviterUserId,
                'invitee_user_id' => $inviteeUserId,
                'invite_code' => $inviteCode,
                'reward_credits' => $rewardCredits,
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return null;
        }
    }

    private static function insertInviteEvent(PDO $db, array $data): void
    {
        $stmt = $db->prepare("
            INSERT INTO invite_events (
                inviter_user_id,
                invitee_user_id,
                invite_code,
                event_type,
                session_id,
                ip_address,
                user_agent,
                meta_json,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        $metaJson = $data['meta_json'] ?? null;
        if (is_array($metaJson)) {
            $metaJson = json_encode($metaJson, JSON_UNESCAPED_UNICODE);
        } elseif (!is_string($metaJson)) {
            $metaJson = null;
        }

        $stmt->execute([
            isset($data['inviter_user_id']) && (int) $data['inviter_user_id'] > 0 ? (int) $data['inviter_user_id'] : null,
            isset($data['invitee_user_id']) && (int) $data['invitee_user_id'] > 0 ? (int) $data['invitee_user_id'] : null,
            (string) ($data['invite_code'] ?? ''),
            (string) ($data['event_type'] ?? 'click'),
            self::sanitizeLength((string) ($data['session_id'] ?? ''), 64),
            self::sanitizeLength((string) ($data['ip_address'] ?? ''), 45),
            self::sanitizeLength((string) ($data['user_agent'] ?? ''), 255),
            $metaJson,
        ]);
    }

    private static function insertCreditTransactionIfPossible(PDO $db, int $userId, int $amount, string $description): void
    {
        if ($userId <= 0 || $amount === 0) {
            return;
        }

        $existsStmt = $db->prepare("
            SELECT COUNT(*)
            FROM information_schema.tables
            WHERE table_schema = DATABASE() AND table_name = 'credit_transactions'
        ");
        $existsStmt->execute();
        if ((int) $existsStmt->fetchColumn() <= 0) {
            return;
        }

        $columnStmt = $db->query("SHOW COLUMNS FROM credit_transactions");
        $columns = [];
        foreach ($columnStmt->fetchAll(PDO::FETCH_ASSOC) as $column) {
            $columns[(string) ($column['Field'] ?? '')] = true;
        }

        if (isset($columns['transaction_type'])) {
            $stmt = $db->prepare("
                INSERT INTO credit_transactions (user_id, amount, transaction_type, description)
                VALUES (?, ?, 'bonus', ?)
            ");
            $stmt->execute([$userId, $amount, $description]);
            return;
        }

        if (isset($columns['credits']) && isset($columns['status'])) {
            $stmt = $db->prepare("
                INSERT INTO credit_transactions (user_id, amount, credits, plan, status)
                VALUES (?, 0, ?, 'invite', 'completed')
            ");
            $stmt->execute([$userId, $amount]);
        }
    }

    private static function generateCode(int $length): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $maxIndex = strlen($alphabet) - 1;
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $maxIndex)];
        }
        return $out;
    }

    private static function sanitizeLength(string $value, int $maxLength): string
    {
        if ($maxLength <= 0) {
            return '';
        }
        if (strlen($value) <= $maxLength) {
            return $value;
        }
        return substr($value, 0, $maxLength);
    }

    private static function ensureIndexIntegrity(PDO $db): void
    {
        self::normalizeInviteeUniqueKey($db, 'invite_attributions', 'uniq_invite_attributions_invitee');
        self::normalizeInviteeUniqueKey($db, 'invite_rewards', 'uniq_invite_rewards_invitee');
    }

    private static function normalizeInviteeUniqueKey(PDO $db, string $table, string $expectedKey): void
    {
        try {
            $idxStmt = $db->query("SHOW INDEX FROM `{$table}`");
            if (!$idxStmt) {
                return;
            }
            $indexes = $idxStmt->fetchAll(PDO::FETCH_ASSOC);
            if (!is_array($indexes) || empty($indexes)) {
                return;
            }

            $hasExpectedInviteeUnique = false;
            foreach ($indexes as $index) {
                $keyName = (string) ($index['Key_name'] ?? '');
                $columnName = (string) ($index['Column_name'] ?? '');
                $isUnique = (int) ($index['Non_unique'] ?? 1) === 0;
                $seqInIndex = (int) ($index['Seq_in_index'] ?? 0);

                if ($isUnique && $keyName === $expectedKey && $columnName === 'invitee_user_id' && $seqInIndex === 1) {
                    $hasExpectedInviteeUnique = true;
                    continue;
                }

                // Remove legacy/incorrect unique constraints that can cap rewards to 1.
                if (!$isUnique || $keyName === 'PRIMARY' || $keyName === $expectedKey || $seqInIndex !== 1) {
                    continue;
                }
                if (!in_array($columnName, ['inviter_user_id', 'invite_code'], true)) {
                    continue;
                }
                $db->exec("ALTER TABLE `{$table}` DROP INDEX `{$keyName}`");
            }

            if ($hasExpectedInviteeUnique) {
                return;
            }

            // De-duplicate by invitee before adding unique key.
            $db->exec("
                DELETE t1 FROM `{$table}` t1
                INNER JOIN `{$table}` t2
                    ON t1.invitee_user_id = t2.invitee_user_id
                   AND t1.id < t2.id
            ");
            $db->exec("ALTER TABLE `{$table}` ADD UNIQUE KEY `{$expectedKey}` (`invitee_user_id`)");
        } catch (Throwable $e) {
            // Keep user flow stable even if index normalization fails.
        }
    }
}
