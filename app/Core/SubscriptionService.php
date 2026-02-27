<?php
require_once __DIR__ . '/Settings.php';

class SubscriptionService
{
    private static $creditTxColumnsCache = null;

    public static function getPlanCatalog(bool $includeInactive = false): array
    {
        $catalog = self::getDefaultPlanCatalog();
        $overrides = self::readPlanOverrides();

        foreach ($overrides as $slug => $overridePlan) {
            $planKey = self::normalizePlanKey((string) $slug);
            if ($planKey === '') {
                continue;
            }
            if (!empty($overridePlan['deleted'])) {
                unset($catalog[$planKey]);
                continue;
            }
            $base = $catalog[$planKey] ?? ['slug' => $planKey];
            $catalog[$planKey] = self::sanitizePlanDefinition($planKey, is_array($overridePlan) ? $overridePlan : [], $base);
        }

        if ($includeInactive) {
            return $catalog;
        }

        $activeCatalog = [];
        foreach ($catalog as $slug => $plan) {
            if (!empty($plan['is_active'])) {
                $activeCatalog[$slug] = $plan;
            }
        }

        return $activeCatalog;
    }

    public static function savePlanCatalogOverrides(array $plans): void
    {
        $normalized = [];
        foreach ($plans as $rawSlug => $plan) {
            $slug = self::normalizePlanKey((string) ($plan['slug'] ?? $rawSlug));
            if ($slug === '') {
                continue;
            }
            if (!empty($plan['deleted'])) {
                $normalized[$slug] = [
                    'slug' => $slug,
                    'deleted' => 1,
                ];
                continue;
            }
            $normalized[$slug] = self::sanitizePlanDefinition($slug, is_array($plan) ? $plan : [], []);
        }

        // Keep previous deleted tombstones unless the same slug is explicitly re-defined now.
        $existingOverrides = self::readPlanOverrides();
        foreach ($existingOverrides as $existingSlug => $existingPlan) {
            if (empty($existingPlan['deleted'])) {
                continue;
            }
            if (!isset($normalized[$existingSlug])) {
                $normalized[$existingSlug] = [
                    'slug' => $existingSlug,
                    'deleted' => 1,
                ];
            }
        }

        Settings::set(
            'SUBSCRIPTION_PLAN_OVERRIDES',
            json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Subscription and credit-pack plan overrides (JSON)'
        );
        Settings::clearCache();

        // Verify write/read integrity to detect truncated setting_value columns.
        $storedRaw = (string) Settings::get('SUBSCRIPTION_PLAN_OVERRIDES', '');
        $storedDecoded = json_decode($storedRaw, true);
        if (!is_array($storedDecoded)) {
            throw new RuntimeException('구독 플랜 설정 저장값을 다시 읽지 못했습니다. site_settings.setting_value 컬럼 길이를 확인해 주세요.');
        }

        $expected = $normalized;
        ksort($expected);
        ksort($storedDecoded);
        if (json_encode($expected, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !== json_encode($storedDecoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) {
            throw new RuntimeException('구독 플랜 설정이 일부만 저장되었습니다. DB 컬럼 길이 또는 문자셋 설정을 확인해 주세요.');
        }
    }

    public static function getDefaultBenefits(): array
    {
        return [
            'plan_key' => 'free',
            'plan_name' => 'Free',
            'is_subscription_active' => false,
            'priority_tier' => 0,
            'max_pending_tasks' => 1,
            'max_playlists' => 1,
            'hq_download' => false,
            'stem_download' => false,
            'subscription_expires_at' => null,
            'granted_credits' => 0,
        ];
    }

    public static function normalizePlanKey(string $planKey): string
    {
        $planKey = strtolower(trim($planKey));
        return preg_replace('/[^a-z0-9_\-]/', '', $planKey) ?: '';
    }

    public static function ensureSubscriptionTable(PDO $db): void
    {
        $db->exec(
            "CREATE TABLE IF NOT EXISTS user_subscriptions (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                plan_key VARCHAR(50) NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'active',
                monthly_credits INT NOT NULL DEFAULT 0,
                priority_tier TINYINT NOT NULL DEFAULT 0,
                max_pending_tasks INT NOT NULL DEFAULT 1,
                hq_download TINYINT(1) NOT NULL DEFAULT 0,
                stem_download TINYINT(1) NOT NULL DEFAULT 0,
                started_at DATETIME NOT NULL,
                current_period_start DATETIME NOT NULL,
                current_period_end DATETIME NOT NULL,
                next_credit_at DATETIME NULL,
                payment_provider VARCHAR(20) NULL,
                payment_key VARCHAR(190) NULL,
                order_id VARCHAR(190) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_user_status (user_id, status),
                KEY idx_period_end (current_period_end),
                KEY idx_plan_key (plan_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    public static function getUserBenefits(PDO $db, int $userId, bool $applyMonthlyCredits = true): array
    {
        if ($userId <= 0) {
            return self::getDefaultBenefits();
        }

        self::ensureSubscriptionTable($db);

        $db->prepare("UPDATE user_subscriptions SET status = 'expired' WHERE status = 'active' AND current_period_end < NOW()")
            ->execute();

        $stmt = $db->prepare(
            "SELECT *
             FROM user_subscriptions
             WHERE user_id = ? AND status = 'active' AND current_period_end >= NOW()
             ORDER BY id DESC
             LIMIT 1"
        );
        $stmt->execute([$userId]);
        $sub = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$sub) {
            return self::getDefaultBenefits();
        }

        $grantedCredits = 0;
        if ($applyMonthlyCredits) {
            $grantedCredits = self::applyPendingMonthlyCredits($db, $sub);
        }

        $catalog = self::getPlanCatalog(true);
        $planKey = self::normalizePlanKey((string) ($sub['plan_key'] ?? ''));
        $planMeta = $catalog[$planKey] ?? [];

        $planName = (string) ($planMeta['name'] ?? '');
        if ($planName === '') {
            $planName = $planKey !== '' ? $planKey : 'Free';
        }

        return [
            'plan_key' => $planKey !== '' ? $planKey : 'free',
            'plan_name' => $planName,
            'is_subscription_active' => true,
            'priority_tier' => max(0, (int) ($sub['priority_tier'] ?? $planMeta['priority_tier'] ?? 0)),
            'max_pending_tasks' => max(1, (int) ($sub['max_pending_tasks'] ?? $planMeta['max_pending_tasks'] ?? 1)),
            'max_playlists' => max(0, (int) ($planMeta['max_playlists'] ?? 0)),
            'hq_download' => ((int) ($sub['hq_download'] ?? $planMeta['hq_download'] ?? 0)) === 1,
            'stem_download' => ((int) ($sub['stem_download'] ?? $planMeta['stem_download'] ?? 0)) === 1,
            'subscription_expires_at' => (string) ($sub['current_period_end'] ?? ''),
            'granted_credits' => $grantedCredits,
        ];
    }

    public static function activateSubscription(
        PDO $db,
        int $userId,
        string $planKey,
        string $paymentProvider = '',
        string $paymentKey = '',
        string $orderId = ''
    ): array {
        if ($userId <= 0) {
            throw new InvalidArgumentException('Invalid user id');
        }

        $planKey = self::normalizePlanKey($planKey);
        $catalog = self::getPlanCatalog();
        $plan = $catalog[$planKey] ?? null;
        if (!$plan || ($plan['type'] ?? '') !== 'subscription') {
            throw new InvalidArgumentException('Invalid subscription plan');
        }

        self::ensureSubscriptionTable($db);

        $monthlyCredits = max(0, (int) ($plan['monthly_credits'] ?? 0));
        $priorityTier = max(0, (int) ($plan['priority_tier'] ?? 0));
        $pendingLimit = max(1, (int) ($plan['max_pending_tasks'] ?? 1));
        $hqDownload = !empty($plan['hq_download']) ? 1 : 0;
        $stemDownload = !empty($plan['stem_download']) ? 1 : 0;

        $db->beginTransaction();
        try {
            $now = new DateTimeImmutable('now');
            $nowSql = $now->format('Y-m-d H:i:s');
            $periodEnd = $now->modify('+1 month')->format('Y-m-d H:i:s');
            $nextCreditAt = $now->modify('+1 month')->format('Y-m-d H:i:s');

            $activeStmt = $db->prepare(
                "SELECT *
                 FROM user_subscriptions
                 WHERE user_id = ? AND status = 'active'
                 ORDER BY id DESC
                 LIMIT 1"
            );
            $activeStmt->execute([$userId]);
            $active = $activeStmt->fetch(PDO::FETCH_ASSOC);

            if (
                $active
                && self::normalizePlanKey((string) ($active['plan_key'] ?? '')) === $planKey
                && !empty($active['current_period_end'])
                && strtotime((string) $active['current_period_end']) > time()
            ) {
                $baseEnd = new DateTimeImmutable((string) $active['current_period_end']);
                $periodEnd = $baseEnd->modify('+1 month')->format('Y-m-d H:i:s');
                $existingNext = trim((string) ($active['next_credit_at'] ?? ''));
                if ($existingNext !== '') {
                    $nextTs = strtotime($existingNext);
                    if ($nextTs !== false && $nextTs > time()) {
                        $nextCreditAt = date('Y-m-d H:i:s', $nextTs);
                    }
                }

                $update = $db->prepare(
                    "UPDATE user_subscriptions
                     SET monthly_credits = ?,
                         priority_tier = ?,
                         max_pending_tasks = ?,
                         hq_download = ?,
                         stem_download = ?,
                         current_period_end = ?,
                         next_credit_at = ?,
                         payment_provider = ?,
                         payment_key = ?,
                         order_id = ?,
                         updated_at = NOW()
                     WHERE id = ?"
                );
                $update->execute([
                    $monthlyCredits,
                    $priorityTier,
                    $pendingLimit,
                    $hqDownload,
                    $stemDownload,
                    $periodEnd,
                    $nextCreditAt,
                    $paymentProvider,
                    $paymentKey,
                    $orderId,
                    (int) $active['id'],
                ]);
            } else {
                $db->prepare("UPDATE user_subscriptions SET status = 'canceled', updated_at = NOW() WHERE user_id = ? AND status = 'active'")
                    ->execute([$userId]);

                $insert = $db->prepare(
                    "INSERT INTO user_subscriptions
                        (user_id, plan_key, status, monthly_credits, priority_tier, max_pending_tasks, hq_download, stem_download, started_at, current_period_start, current_period_end, next_credit_at, payment_provider, payment_key, order_id, created_at, updated_at)
                     VALUES
                        (?, ?, 'active', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
                );
                $insert->execute([
                    $userId,
                    $planKey,
                    $monthlyCredits,
                    $priorityTier,
                    $pendingLimit,
                    $hqDownload,
                    $stemDownload,
                    $nowSql,
                    $nowSql,
                    $periodEnd,
                    $nextCreditAt,
                    $paymentProvider,
                    $paymentKey,
                    $orderId,
                ]);
            }

            if ($monthlyCredits > 0) {
                $db->prepare("UPDATE users SET credits = credits + ? WHERE id = ?")
                    ->execute([$monthlyCredits, $userId]);
                self::appendCreditTransaction(
                    $db,
                    $userId,
                    $monthlyCredits,
                    'subscription',
                    ($plan['name'] ?? $planKey) . ' 월간 크레딧 지급',
                    $paymentProvider . ':' . $planKey
                );
            }

            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }

        return [
            'granted_credits' => $monthlyCredits,
            'plan_key' => $planKey,
            'plan_name' => (string) ($plan['name'] ?? $planKey),
        ];
    }

    private static function applyPendingMonthlyCredits(PDO $db, array &$sub): int
    {
        $nextCreditAtRaw = trim((string) ($sub['next_credit_at'] ?? ''));
        $periodEndRaw = trim((string) ($sub['current_period_end'] ?? ''));
        $monthlyCredits = max(0, (int) ($sub['monthly_credits'] ?? 0));
        $userId = (int) ($sub['user_id'] ?? 0);

        if ($nextCreditAtRaw === '' || $periodEndRaw === '' || $monthlyCredits <= 0 || $userId <= 0) {
            return 0;
        }

        $nextCreditAtTs = strtotime($nextCreditAtRaw);
        $periodEndTs = strtotime($periodEndRaw);
        if ($nextCreditAtTs === false || $periodEndTs === false) {
            return 0;
        }

        $nowTs = time();
        if ($nextCreditAtTs > $nowTs || $nextCreditAtTs >= $periodEndTs) {
            return 0;
        }

        $grantedTotal = 0;
        while ($nextCreditAtTs <= $nowTs && $nextCreditAtTs < $periodEndTs) {
            $grantedTotal += $monthlyCredits;
            $nextCreditAtTs = strtotime('+1 month', $nextCreditAtTs);
            if ($nextCreditAtTs === false) {
                break;
            }
        }

        if ($grantedTotal <= 0) {
            return 0;
        }

        $db->beginTransaction();
        try {
            $db->prepare("UPDATE users SET credits = credits + ? WHERE id = ?")
                ->execute([$grantedTotal, $userId]);

            self::appendCreditTransaction(
                $db,
                $userId,
                $grantedTotal,
                'subscription',
                '구독 주기 크레딧 자동 지급',
                'subscription:cycle'
            );

            $update = $db->prepare("UPDATE user_subscriptions SET next_credit_at = ?, updated_at = NOW() WHERE id = ?");
            $update->execute([
                date('Y-m-d H:i:s', $nextCreditAtTs),
                (int) ($sub['id'] ?? 0),
            ]);

            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return 0;
        }

        $sub['next_credit_at'] = date('Y-m-d H:i:s', $nextCreditAtTs);
        return $grantedTotal;
    }

    public static function appendCreditTransaction(
        PDO $db,
        int $userId,
        int $deltaCredits,
        string $transactionType,
        string $description,
        string $planLabel = ''
    ): void {
        if ($deltaCredits === 0 || $userId <= 0) {
            return;
        }

        $columns = self::getCreditTransactionColumns($db);
        if (empty($columns)) {
            return;
        }

        try {
            if (isset($columns['transaction_type'])) {
                $sql = "INSERT INTO credit_transactions (user_id, amount, transaction_type, description";
                $vals = " VALUES (?, ?, ?, ?";
                $params = [$userId, $deltaCredits, $transactionType, $description];
                if (isset($columns['status'])) {
                    $sql .= ", status";
                    $vals .= ", ?";
                    $params[] = 'completed';
                }
                if ($planLabel !== '' && isset($columns['plan'])) {
                    $sql .= ", plan";
                    $vals .= ", ?";
                    $params[] = $planLabel;
                }
                $sql .= ")" . $vals . ")";
                $db->prepare($sql)->execute($params);
                return;
            }

            if (isset($columns['credits'])) {
                $sql = "INSERT INTO credit_transactions (user_id, amount, credits";
                $vals = " VALUES (?, ?, ?";
                $params = [$userId, 0, $deltaCredits];
                if ($planLabel !== '' && isset($columns['plan'])) {
                    $sql .= ", plan";
                    $vals .= ", ?";
                    $params[] = $planLabel;
                }
                if (isset($columns['status'])) {
                    $sql .= ", status";
                    $vals .= ", ?";
                    $params[] = 'completed';
                }
                $sql .= ")" . $vals . ")";
                $db->prepare($sql)->execute($params);
            }
        } catch (Throwable $e) {
            // Keep main flow even if tx logging fails.
        }
    }

    private static function getCreditTransactionColumns(PDO $db): array
    {
        if (is_array(self::$creditTxColumnsCache)) {
            return self::$creditTxColumnsCache;
        }

        $existsStmt = $db->query("SHOW TABLES LIKE 'credit_transactions'");
        if (!$existsStmt || !$existsStmt->fetchColumn()) {
            self::$creditTxColumnsCache = [];
            return self::$creditTxColumnsCache;
        }

        $columns = [];
        $stmt = $db->query("SHOW COLUMNS FROM credit_transactions");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $column) {
                $field = (string) ($column['Field'] ?? '');
                if ($field !== '') {
                    $columns[$field] = true;
                }
            }
        }
        self::$creditTxColumnsCache = $columns;
        return self::$creditTxColumnsCache;
    }

    private static function getDefaultPlanCatalog(): array
    {
        return [
            'starter' => [
                'slug' => 'starter',
                'type' => 'credit_pack',
                'amount' => 9900,
                'credits' => 10,
                'name' => 'Starter 플랜',
                'subtitle' => '입문형',
                'description' => '가볍게 시작하는 1회성 크레딧 플랜',
                'features' => ['10 크레딧', '즉시 지급', '1회 결제'],
                'is_active' => 1,
            ],
            'popular' => [
                'slug' => 'popular',
                'type' => 'credit_pack',
                'amount' => 24900,
                'credits' => 30,
                'name' => 'Popular 플랜',
                'badge' => 'BEST',
                'subtitle' => '가성비 추천',
                'description' => '가장 많이 선택하는 1회성 크레딧 플랜',
                'features' => ['30 크레딧', '즉시 지급', '1회 결제'],
                'is_active' => 1,
            ],
            'pro' => [
                'slug' => 'pro',
                'type' => 'credit_pack',
                'amount' => 49900,
                'credits' => 70,
                'name' => 'Pro 플랜',
                'subtitle' => '대용량',
                'description' => '자주 제작하는 사용자를 위한 고용량 크레딧 플랜',
                'features' => ['70 크레딧', '즉시 지급', '1회 결제'],
                'is_active' => 1,
            ],
            'pro_monthly' => [
                'slug' => 'pro_monthly',
                'type' => 'subscription',
                'amount' => 29900,
                'credits' => 120,
                'monthly_credits' => 120,
                'name' => 'Pro Monthly',
                'badge' => 'SUB',
                'subtitle' => '정기 구독 기본형',
                'description' => '매월 크레딧이 자동 지급되는 구독 플랜',
                'features' => ['매월 120 크레딧', '우선 생성', 'HQ 다운로드', '스템 다운로드'],
                'priority_tier' => 1,
                'max_pending_tasks' => 2,
                'max_playlists' => 10,
                'hq_download' => 1,
                'stem_download' => 1,
                'is_active' => 1,
            ],
            'studio_monthly' => [
                'slug' => 'studio_monthly',
                'type' => 'subscription',
                'amount' => 59900,
                'credits' => 320,
                'monthly_credits' => 320,
                'name' => 'Studio Monthly',
                'badge' => 'PREMIUM',
                'subtitle' => '스튜디오 고급형',
                'description' => '대량 제작과 빠른 대기열 처리를 위한 플랜',
                'features' => ['매월 320 크레딧', '상위 우선순위', 'HQ 다운로드', '스템 다운로드'],
                'priority_tier' => 2,
                'max_pending_tasks' => 4,
                'max_playlists' => 50,
                'hq_download' => 1,
                'stem_download' => 1,
                'is_active' => 1,
            ],
        ];
    }

    private static function readPlanOverrides(): array
    {
        $raw = (string) Settings::get('SUBSCRIPTION_PLAN_OVERRIDES', '');
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $result = [];
        foreach ($decoded as $slug => $plan) {
            if (!is_array($plan)) {
                continue;
            }
            $key = self::normalizePlanKey((string) ($plan['slug'] ?? $slug));
            if ($key === '') {
                continue;
            }
            $result[$key] = $plan;
        }

        return $result;
    }

    private static function sanitizePlanDefinition(string $slug, array $input, array $base): array
    {
        $type = strtolower(trim((string) ($input['type'] ?? $base['type'] ?? 'credit_pack')));
        if (!in_array($type, ['credit_pack', 'subscription'], true)) {
            $type = 'credit_pack';
        }

        $name = trim((string) ($input['name'] ?? $base['name'] ?? $slug));
        if ($name === '') {
            $name = $slug;
        }

        $amount = max(0, (int) ($input['amount'] ?? $base['amount'] ?? 0));
        $credits = max(0, (int) ($input['credits'] ?? $base['credits'] ?? 0));
        $monthlyCredits = max(0, (int) ($input['monthly_credits'] ?? $base['monthly_credits'] ?? $credits));
        $priorityTier = max(0, (int) ($input['priority_tier'] ?? $base['priority_tier'] ?? 0));
        $maxPending = max(1, (int) ($input['max_pending_tasks'] ?? $base['max_pending_tasks'] ?? 1));
        $maxPlaylists = max(0, (int) ($input['max_playlists'] ?? $base['max_playlists'] ?? 0));

        $hqDownload = array_key_exists('hq_download', $input)
            ? (!empty($input['hq_download']) ? 1 : 0)
            : (!empty($base['hq_download']) ? 1 : 0);
        $stemDownload = array_key_exists('stem_download', $input)
            ? (!empty($input['stem_download']) ? 1 : 0)
            : (!empty($base['stem_download']) ? 1 : 0);
        $isActive = array_key_exists('is_active', $input)
            ? (!empty($input['is_active']) ? 1 : 0)
            : (!empty($base['is_active']) ? 1 : 0);

        $badge = trim((string) ($input['badge'] ?? $base['badge'] ?? ''));
        if ($badge !== '') {
            $badge = mb_substr($badge, 0, 20);
        }

        $subtitle = trim((string) ($input['subtitle'] ?? $base['subtitle'] ?? ''));
        if ($subtitle !== '') {
            $subtitle = mb_substr($subtitle, 0, 80);
        }

        $description = trim((string) ($input['description'] ?? $base['description'] ?? ''));
        if ($description !== '') {
            $description = mb_substr($description, 0, 220);
        }

        $featuresInput = $input['features'] ?? ($base['features'] ?? []);
        if (is_string($featuresInput)) {
            $featuresInput = preg_split('/\r\n|\r|\n/', $featuresInput) ?: [];
        }

        $features = [];
        if (is_array($featuresInput)) {
            foreach ($featuresInput as $item) {
                $line = trim((string) $item);
                if ($line === '') {
                    continue;
                }
                $features[] = mb_substr($line, 0, 90);
                if (count($features) >= 8) {
                    break;
                }
            }
        }

        $plan = [
            'slug' => $slug,
            'type' => $type,
            'name' => $name,
            'amount' => $amount,
            'credits' => $credits,
            'badge' => $badge,
            'subtitle' => $subtitle,
            'description' => $description,
            'features' => $features,
            'is_active' => $isActive,
        ];

        if ($type === 'subscription') {
            $plan['monthly_credits'] = $monthlyCredits > 0 ? $monthlyCredits : $credits;
            $plan['priority_tier'] = $priorityTier;
            $plan['max_pending_tasks'] = $maxPending;
            $plan['max_playlists'] = $maxPlaylists;
            $plan['hq_download'] = $hqDownload;
            $plan['stem_download'] = $stemDownload;
        }

        return $plan;
    }
}
