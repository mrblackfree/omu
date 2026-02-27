<?php

require_once __DIR__ . '/SubscriptionService.php';

class PremiumFeatureService
{
    public static function bootstrap(PDO $db): void
    {
        self::ensureFeatureTables($db);
        self::ensureReleaseAnnouncements($db);
    }

    private static function tableExists(PDO $db, string $table): bool
    {
        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
            $stmt->execute([$table]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    private static function columnExists(PDO $db, string $table, string $column): bool
    {
        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
            $stmt->execute([$table, $column]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    private static function ensureColumn(PDO $db, string $table, string $column, string $definition): void
    {
        if (!self::tableExists($db, $table)) {
            return;
        }
        if (self::columnExists($db, $table, $column)) {
            return;
        }
        try {
            $db->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
        } catch (Throwable $e) {
            // Keep backward compatibility on restricted DB accounts.
        }
    }

    public static function ensureFeatureTables(PDO $db): void
    {
        $db->exec("
            CREATE TABLE IF NOT EXISTS user_style_presets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                name VARCHAR(120) NOT NULL,
                prompt_seed TEXT NOT NULL,
                style_tags VARCHAR(255) DEFAULT '',
                category_mode VARCHAR(40) DEFAULT 'music',
                usage_count INT NOT NULL DEFAULT 0,
                is_default TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_user_updated (user_id, updated_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS generated_content_packages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                song_id INT NOT NULL,
                package_name VARCHAR(120) NOT NULL,
                package_json LONGTEXT NOT NULL,
                status VARCHAR(20) DEFAULT 'ready',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_user_song (user_id, song_id),
                INDEX idx_user_updated (user_id, updated_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS collab_workspaces (
                id INT AUTO_INCREMENT PRIMARY KEY,
                owner_user_id INT NOT NULL,
                name VARCHAR(120) NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_owner_updated (owner_user_id, updated_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS collab_members (
                id INT AUTO_INCREMENT PRIMARY KEY,
                workspace_id INT NOT NULL,
                user_id INT DEFAULT NULL,
                invite_email VARCHAR(190) DEFAULT NULL,
                role VARCHAR(20) NOT NULL DEFAULT 'viewer',
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                invite_token VARCHAR(80) DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_workspace_status (workspace_id, status),
                INDEX idx_user_status (user_id, status),
                INDEX idx_invite_token (invite_token)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS collab_song_links (
                id INT AUTO_INCREMENT PRIMARY KEY,
                workspace_id INT NOT NULL,
                song_id INT NOT NULL,
                permission VARCHAR(20) NOT NULL DEFAULT 'comment',
                added_by_user_id INT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_workspace_song (workspace_id, song_id),
                INDEX idx_song_workspace (song_id, workspace_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS collab_comments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                workspace_id INT NOT NULL,
                song_id INT NOT NULL,
                user_id INT NOT NULL,
                comment_text TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_song_created (song_id, created_at),
                INDEX idx_workspace_created (workspace_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS collab_share_links (
                id INT AUTO_INCREMENT PRIMARY KEY,
                song_id INT NOT NULL,
                created_by_user_id INT NOT NULL,
                token VARCHAR(80) NOT NULL,
                permission VARCHAR(20) NOT NULL DEFAULT 'view',
                expires_at DATETIME DEFAULT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_token (token),
                INDEX idx_song_active (song_id, is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS monetization_metadata (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                song_id INT NOT NULL,
                platform VARCHAR(40) NOT NULL,
                title VARCHAR(200) NOT NULL,
                description TEXT NOT NULL,
                tags_json TEXT NOT NULL,
                hashtags_json TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_song_platform (song_id, platform),
                INDEX idx_user_updated (user_id, updated_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS user_webhooks (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                event_name VARCHAR(80) NOT NULL,
                endpoint_url VARCHAR(700) NOT NULL,
                secret_key VARCHAR(120) NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_user_event_active (user_id, event_name, is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS webhook_deliveries (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                webhook_id INT NOT NULL,
                user_id INT NOT NULL,
                event_name VARCHAR(80) NOT NULL,
                payload_json LONGTEXT NOT NULL,
                status_code INT DEFAULT NULL,
                response_body TEXT DEFAULT NULL,
                is_success TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_webhook_created (webhook_id, created_at),
                INDEX idx_user_created (user_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS priority_generation_requests (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                priority_tier INT NOT NULL DEFAULT 0,
                plan_key VARCHAR(50) NOT NULL DEFAULT 'free',
                request_payload_json LONGTEXT DEFAULT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'queued',
                task_id VARCHAR(120) DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_status_priority (status, priority_tier, created_at),
                INDEX idx_user_created (user_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS system_feature_updates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                update_slug VARCHAR(100) NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_update_slug (update_slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS collab_activity_logs (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                workspace_id INT NOT NULL,
                actor_user_id INT DEFAULT NULL,
                action_type VARCHAR(80) NOT NULL,
                action_payload_json LONGTEXT DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_workspace_created (workspace_id, created_at),
                INDEX idx_actor_created (actor_user_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        self::ensureColumn($db, 'generated_content_packages', 'schema_version', "VARCHAR(20) NOT NULL DEFAULT 'v2' AFTER status");
        self::ensureColumn($db, 'generated_content_packages', 'strategy_json', "LONGTEXT NULL AFTER package_json");

        self::ensureColumn($db, 'monetization_metadata', 'extra_json', "LONGTEXT NULL AFTER hashtags_json");
        self::ensureColumn($db, 'monetization_metadata', 'quality_score', "INT NOT NULL DEFAULT 0 AFTER extra_json");

        self::ensureColumn($db, 'collab_workspaces', 'description', "VARCHAR(300) NULL DEFAULT NULL AFTER name");
    }

    public static function getUserBenefitsSafe(PDO $db, int $userId): array
    {
        if ($userId <= 0) {
            return [
                'is_subscription_active' => false,
                'plan_key' => 'free',
                'plan_name' => 'Free',
                'priority_tier' => 0,
                'hq_download' => false,
                'stem_download' => false,
                'max_pending_tasks' => 1,
            ];
        }

        try {
            return SubscriptionService::getUserBenefits($db, $userId, true);
        } catch (Throwable $e) {
            return [
                'is_subscription_active' => false,
                'plan_key' => 'free',
                'plan_name' => 'Free',
                'priority_tier' => 0,
                'hq_download' => false,
                'stem_download' => false,
                'max_pending_tasks' => 1,
            ];
        }
    }

    public static function isPaidUser(PDO $db, int $userId): bool
    {
        $benefits = self::getUserBenefitsSafe($db, $userId);
        $planKey = strtolower(trim((string) ($benefits['plan_key'] ?? 'free')));
        if ($planKey !== '' && $planKey !== 'free') {
            return true;
        }
        return !empty($benefits['is_subscription_active']);
    }

    public static function ensureReleaseAnnouncements(PDO $db): void
    {
        self::ensureCommunityAnnouncementsTable($db);

        self::publishFeatureAnnouncement(
            $db,
            'premium-hq-download-and-stems',
            '[Premium] HQ Download and Stems',
            "Premium users can now use HQ download modes and stem requests.\nDownload permission checks are now strict by plan."
        );
        self::publishFeatureAnnouncement(
            $db,
            'premium-priority-queue',
            '[Premium] Priority Queue and Parallel Generation',
            "Concurrent generation limits now follow subscription benefits.\nHigher plans get larger pending task limits and priority queue logging."
        );
        self::publishFeatureAnnouncement(
            $db,
            'premium-style-presets',
            '[Premium] Style Presets',
            "You can now create reusable style presets and save brand-specific prompt seeds.\nPresets support create, edit, delete, and song-based learning."
        );
        self::publishFeatureAnnouncement(
            $db,
            'premium-content-package',
            '[Premium] Content Package Builder',
            "You can generate 15s/30s/60s clips plus intro/outro package from one song.\nThis package is saved and reusable for Shorts/Reels/TikTok."
        );
        self::publishFeatureAnnouncement(
            $db,
            'premium-collaboration',
            '[Premium] Collaboration Workspace',
            "Added workspace, member invite, song linking, comments, and share links.\nThis enables team review and production workflow."
        );
        self::publishFeatureAnnouncement(
            $db,
            'premium-metadata',
            '[Premium] Monetization Metadata',
            "Added platform metadata generation for YouTube/TikTok/Instagram/Spotify.\nTitle, description, tags, and hashtags can now be stored by song."
        );
        self::publishFeatureAnnouncement(
            $db,
            'premium-webhooks',
            '[Premium] API and Webhooks',
            "Added webhook registration, test delivery, and delivery logs.\nYou can receive events for song/video completion and metadata/package generation."
        );
        self::publishFeatureAnnouncement(
            $db,
            'premium-tools-dashboard-ui',
            '[Premium] Tools Dashboard UI',
            "A new Premium Tools dashboard page is now available in Studio.\nYou can manage presets, content packages, metadata, collaboration, and webhooks from one screen."
        );
        self::publishFeatureAnnouncement(
            $db,
            'premium-hq-ui-priority-sync',
            '[Premium] HQ Download UI and Priority Sync',
            "Library player modal now supports premium download options and stem request flow.\nPriority queue status now syncs reliably on status polling paths."
        );
        self::publishFeatureAnnouncement(
            $db,
            'premium-plan-aware-download-ui',
            '[Premium] Plan-aware Download UI',
            "Library premium download panel now reflects user plan badge and access state.\nFree and paid users now see clearer quality/stem availability messaging."
        );
        self::publishFeatureAnnouncement(
            $db,
            'premium-tools-v2-advanced-suite',
            '[Premium] Advanced Suite Upgrade',
            "Presets now support smarter suggestion and default management.\nContent packages now include campaign strategy, copy blocks, and publishing checklist.\nMetadata now includes platform SEO tuning and quality scoring.\nCollaboration now includes workspace summaries and activity logs."
        );
    }

    public static function publishFeatureAnnouncement(PDO $db, string $slug, string $title, string $content): void
    {
        $slug = trim($slug);
        if ($slug === '') {
            return;
        }

        $check = $db->prepare("SELECT id FROM system_feature_updates WHERE update_slug = ? LIMIT 1");
        $check->execute([$slug]);
        if ($check->fetchColumn()) {
            return;
        }

        $db->prepare("INSERT INTO system_feature_updates (update_slug) VALUES (?)")->execute([$slug]);
        $db->prepare("
            INSERT INTO community_announcements (title, content, is_pinned, is_active, author_id, created_at, updated_at)
            VALUES (?, ?, 0, 1, NULL, NOW(), NOW())
        ")->execute([$title, $content]);
    }

    public static function ensureCommunityAnnouncementsTable(PDO $db): void
    {
        $db->exec("
            CREATE TABLE IF NOT EXISTS community_announcements (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                content TEXT NOT NULL,
                is_pinned TINYINT(1) DEFAULT 0,
                is_active TINYINT(1) DEFAULT 1,
                author_id INT DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_active_pinned_created (is_active, is_pinned, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public static function createShareToken(int $length = 32): string
    {
        $bytes = max(16, min(64, $length));
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }

    private static function normalizeKeywordList($raw, int $maxItems = 12, int $maxLength = 40): array
    {
        $parts = [];
        if (is_array($raw)) {
            $parts = $raw;
        } else {
            $text = trim((string) $raw);
            if ($text !== '') {
                $parts = preg_split('/[,#\n\r\t]+/u', $text) ?: [];
            }
        }

        $clean = [];
        $seen = [];
        foreach ($parts as $item) {
            $value = trim((string) $item);
            if ($value === '') {
                continue;
            }
            $value = preg_replace('/\s+/u', ' ', $value);
            $value = mb_substr($value, 0, $maxLength);
            $key = mb_strtolower($value, 'UTF-8');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $clean[] = $value;
            if (count($clean) >= $maxItems) {
                break;
            }
        }
        return $clean;
    }

    private static function extractLyricHook(string $lyrics): string
    {
        if (trim($lyrics) === '') {
            return '';
        }
        $lines = preg_split('/\R/u', $lyrics) ?: [];
        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line !== '') {
                return mb_substr($line, 0, 120);
            }
        }
        return '';
    }

    private static function inferBpmRange(string $style): string
    {
        $style = mb_strtolower(trim($style), 'UTF-8');
        if ($style === '') {
            return '90-120';
        }
        if (preg_match('/(edm|house|dance|techno|trance|club)/u', $style)) {
            return '120-132';
        }
        if (preg_match('/(trap|hiphop|힙합|boom bap|drill)/u', $style)) {
            return '70-100';
        }
        if (preg_match('/(ballad|acoustic|ambient|piano|lofi|lo-fi|재즈|jazz)/u', $style)) {
            return '60-95';
        }
        if (preg_match('/(rock|metal|punk)/u', $style)) {
            return '100-150';
        }
        return '85-125';
    }

    private static function toHashtag(string $value): string
    {
        $plain = preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower(trim($value), 'UTF-8'));
        if ($plain === '') {
            return '';
        }
        return '#' . mb_substr($plain, 0, 24);
    }

    public static function generateMetadata(array $song, string $platform, array $options = []): array
    {
        $baseTitle = trim((string) ($song['title'] ?? ''));
        if ($baseTitle === '') {
            $baseTitle = 'Untitled Track';
        }

        $style = trim((string) ($song['style'] ?? ''));
        if ($style === '') {
            $style = 'Original';
        }
        $lyrics = trim((string) ($song['lyrics'] ?? ''));
        $hook = self::extractLyricHook($lyrics);
        $platform = strtolower(trim($platform));
        if ($platform === '') {
            $platform = 'youtube';
        }

        $platformMap = [
            'youtube' => ['title_suffix' => 'Official Audio', 'cta' => '채널 구독과 좋아요 부탁드립니다.', 'pillars' => ['검색', '설명란 체류', '연관 추천']],
            'tiktok' => ['title_suffix' => 'TikTok Cut', 'cta' => '영상에 이 사운드를 사용해보세요.', 'pillars' => ['짧은 임팩트', '반복 재생', '참여 유도']],
            'instagram' => ['title_suffix' => 'Reels Version', 'cta' => '릴스 저장하고 공유해 주세요.', 'pillars' => ['감성 전달', '저장률', '브랜드 톤']],
            'spotify' => ['title_suffix' => 'Streaming Release', 'cta' => '플레이리스트에 추가해 주세요.', 'pillars' => ['완청률', '반복 청취', '장르 맥락']],
            'applemusic' => ['title_suffix' => 'Apple Music Release', 'cta' => '보관함에 추가해 주세요.', 'pillars' => ['완청률', '저장', '큐레이션 적합성']],
            'soundcloud' => ['title_suffix' => 'SoundCloud Edit', 'cta' => '댓글로 감상을 남겨 주세요.', 'pillars' => ['커뮤니티', '태그 검색', '리포스트']],
        ];
        if (!isset($platformMap[$platform])) {
            $platform = 'youtube';
        }
        $platformPreset = $platformMap[$platform];

        $locale = trim((string) ($options['locale'] ?? 'ko-KR'));
        $tone = trim((string) ($options['tone'] ?? 'premium'));
        $targetAudience = trim((string) ($options['target_audience'] ?? '일반 리스너'));
        $callToAction = trim((string) ($options['call_to_action'] ?? $platformPreset['cta']));
        $keywords = self::normalizeKeywordList($options['keywords'] ?? [], 10, 32);

        $title = "{$baseTitle} | {$platformPreset['title_suffix']}";
        $title = mb_substr($title, 0, 95);

        $descriptionParts = [
            "트랙: {$baseTitle}",
            "스타일: {$style}",
            "톤: {$tone}",
            "타깃: {$targetAudience}",
            "플랫폼 전략: " . strtoupper($platform),
        ];
        if ($hook !== '') {
            $descriptionParts[] = "핵심 훅: {$hook}";
        }
        if (!empty($keywords)) {
            $descriptionParts[] = '키워드: ' . implode(', ', $keywords);
        }
        $descriptionParts[] = "권장 BPM: " . self::inferBpmRange($style);
        $descriptionParts[] = $callToAction;
        $descriptionParts[] = "Powered by OMU Studio ({$locale})";
        $description = implode("\n", $descriptionParts);

        $tagPool = array_merge(
            [$baseTitle, $style, strtoupper($platform), 'OMU', 'AI Music', $tone],
            $keywords
        );
        $tags = self::normalizeKeywordList($tagPool, 20, 35);

        $hashtags = [];
        foreach (array_merge(['omu', 'aimusic', $platform], $keywords, [$tone]) as $item) {
            $hash = self::toHashtag((string) $item);
            if ($hash !== '' && !in_array($hash, $hashtags, true)) {
                $hashtags[] = $hash;
            }
            if (count($hashtags) >= 20) {
                break;
            }
        }

        $qualityScore = 0;
        $titleLen = mb_strlen($title);
        $descLen = mb_strlen($description);
        $qualityScore += ($titleLen >= 24 && $titleLen <= 90) ? 25 : (($titleLen >= 12) ? 15 : 8);
        $qualityScore += ($descLen >= 140 && $descLen <= 900) ? 25 : (($descLen >= 80) ? 15 : 8);
        $qualityScore += min(25, count($tags) * 2);
        $qualityScore += min(25, count($hashtags) * 3);
        $qualityScore = max(0, min(100, $qualityScore));

        return [
            'platform' => $platform,
            'title' => $title,
            'description' => $description,
            'tags' => $tags,
            'hashtags' => $hashtags,
            'quality_score' => $qualityScore,
            'extra' => [
                'locale' => $locale,
                'tone' => $tone,
                'target_audience' => $targetAudience,
                'call_to_action' => $callToAction,
                'keywords' => $keywords,
                'bpm_range' => self::inferBpmRange($style),
                'hook_line' => $hook,
                'content_pillars' => $platformPreset['pillars'],
                'checklist' => [
                    '제목에 핵심 키워드 포함',
                    '설명란에 CTA 포함',
                    '태그/해시태그 중복 최소화',
                    '썸네일/커버 텍스트 톤 일치',
                ],
            ],
        ];
    }

    public static function buildContentPackage(array $song, array $options = []): array
    {
        $duration = intval($song['duration'] ?? 0);
        if ($duration <= 0) {
            $duration = 120;
        }

        $goal = trim((string) ($options['goal'] ?? 'engagement'));
        $tone = trim((string) ($options['tone'] ?? 'premium'));
        $audience = trim((string) ($options['audience'] ?? 'general'));
        $locale = trim((string) ($options['locale'] ?? 'ko-KR'));
        $brandName = trim((string) ($options['brand_name'] ?? 'OMU'));
        $keywords = self::normalizeKeywordList($options['keywords'] ?? [], 8, 28);

        $clip = static function (int $start, int $seconds, int $maxDuration): array {
            $safeStart = max(0, min($start, max(0, $maxDuration - 1)));
            $safeDuration = max(1, min($seconds, max(1, $maxDuration - $safeStart)));
            return ['start_sec' => $safeStart, 'duration_sec' => $safeDuration];
        };

        $hookA = max(0, min((int) floor($duration * 0.32), max(0, $duration - 16)));
        $hookB = max(0, min((int) floor($duration * 0.62), max(0, $duration - 16)));
        $hook = self::extractLyricHook((string) ($song['lyrics'] ?? ''));
        $sourceTitle = (string) ($song['title'] ?? 'Untitled');

        $variants = [
            'full' => $clip(0, $duration, $duration),
            'v60' => $clip($hookA, 60, $duration),
            'v45' => $clip($hookA, 45, $duration),
            'v30' => $clip($hookA, 30, $duration),
            'v20' => $clip($hookA, 20, $duration),
            'v15' => $clip($hookA, 15, $duration),
            'intro' => $clip(0, 8, $duration),
            'outro' => $clip(max(0, $duration - 10), 10, $duration),
            'hook_main' => $clip($hookA, 16, $duration),
            'hook_alt' => $clip($hookB, 16, $duration),
        ];

        $recommendedUse = [
            'youtube_shorts' => ['variant' => 'v30', 'caption_angle' => 'hook-first', 'target_watch_sec' => 12],
            'tiktok' => ['variant' => 'v15', 'caption_angle' => 'challenge', 'target_watch_sec' => 8],
            'instagram_reels' => ['variant' => 'v30', 'caption_angle' => 'aesthetic', 'target_watch_sec' => 10],
            'meta_ads' => ['variant' => 'v20', 'caption_angle' => 'cta', 'target_watch_sec' => 6],
        ];

        $keywordLine = !empty($keywords) ? implode(', ', $keywords) : $sourceTitle;
        $copyBlocks = [
            'hook_lines' => [
                "{$sourceTitle} 핵심 파트로 첫 2초 집중 유도",
                $hook !== '' ? $hook : "{$brandName} 감성을 강조한 한 줄 카피",
                "{$tone} 톤을 유지하며 {$audience} 타깃 메시지 연결",
            ],
            'cta_lines' => [
                "지금 저장하고 다음 콘텐츠에 바로 사용하세요.",
                "{$brandName} 사운드로 브랜드 무드를 통일하세요.",
                "{$goal} 목표 기준으로 A/B 테스트를 시작하세요.",
            ],
            'thumbnail_text_candidates' => [
                "{$sourceTitle} | 핵심 훅",
                "{$brandName} 프리미엄 사운드",
                "{$keywordLine} 하이라이트",
            ],
        ];

        return [
            'schema_version' => 'v2',
            'song_id' => intval($song['id'] ?? 0),
            'source_title' => $sourceTitle,
            'source_audio_url' => (string) ($song['audio_url'] ?? ''),
            'duration_sec' => $duration,
            'variants' => $variants,
            'recommended_use' => $recommendedUse,
            'strategy' => [
                'goal' => $goal,
                'tone' => $tone,
                'audience' => $audience,
                'locale' => $locale,
                'brand_name' => $brandName,
                'keywords' => $keywords,
                'bpm_range' => self::inferBpmRange((string) ($song['style'] ?? '')),
                'release_checklist' => [
                    '후킹 컷(15초) 먼저 업로드',
                    '썸네일 텍스트 5단어 이내 유지',
                    '설명란에 CTA와 해시태그 분리 기재',
                    '업로드 후 24시간 성과 체크',
                ],
            ],
            'copy_blocks' => $copyBlocks,
            'ad_scripts' => [
                'script_6s' => "{$sourceTitle} 핵심 훅 2초 + 브랜드 제안 2초 + CTA 2초",
                'script_15s' => "인트로 3초 → 훅 8초 → CTA 4초 구성으로 {$goal} 최적화",
            ],
            'created_at' => date('c'),
        ];
    }

    public static function logPriorityRequest(PDO $db, int $userId, array $benefits, array $payload = []): int
    {
        self::ensureFeatureTables($db);

        $stmt = $db->prepare("
            INSERT INTO priority_generation_requests
                (user_id, priority_tier, plan_key, request_payload_json, status, task_id, created_at, updated_at)
            VALUES
                (?, ?, ?, ?, 'queued', NULL, NOW(), NOW())
        ");
        $stmt->execute([
            $userId,
            max(0, (int) ($benefits['priority_tier'] ?? 0)),
            (string) ($benefits['plan_key'] ?? 'free'),
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        return (int) $db->lastInsertId();
    }

    public static function updatePriorityRequest(PDO $db, int $requestId, string $status, ?string $taskId = null): void
    {
        if ($requestId <= 0) {
            return;
        }

        $status = strtolower(trim($status));
        if ($status === '') {
            $status = 'pending';
        }

        $stmt = $db->prepare("
            UPDATE priority_generation_requests
            SET status = ?, task_id = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $status,
            $taskId !== null && trim($taskId) !== '' ? trim($taskId) : null,
            $requestId,
        ]);
    }

    public static function dispatchUserWebhooks(PDO $db, int $userId, string $eventName, array $payload): array
    {
        if ($userId <= 0) {
            return ['sent' => 0, 'matched' => 0];
        }
        self::ensureFeatureTables($db);

        $stmt = $db->prepare("
            SELECT id, endpoint_url, secret_key
            FROM user_webhooks
            WHERE user_id = ?
              AND is_active = 1
              AND (event_name = ? OR event_name = '*')
        ");
        $stmt->execute([$userId, $eventName]);
        $hooks = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $matched = count($hooks);
        $sent = 0;
        foreach ($hooks as $hook) {
            $hookId = intval($hook['id'] ?? 0);
            $url = trim((string) ($hook['endpoint_url'] ?? ''));
            $secret = (string) ($hook['secret_key'] ?? '');
            if ($hookId <= 0 || $url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }

            $bodyData = [
                'event' => $eventName,
                'timestamp' => date('c'),
                'data' => $payload,
            ];
            $body = json_encode($bodyData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (!is_string($body)) {
                $body = '{}';
            }
            $signature = hash_hmac('sha256', $body, $secret);

            $statusCode = null;
            $responseBody = '';
            $success = 0;

            try {
                if (function_exists('curl_init')) {
                    $ch = curl_init($url);
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                        'Content-Type: application/json',
                        'X-OMU-Event: ' . $eventName,
                        'X-OMU-Signature: sha256=' . $signature,
                    ]);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 12);
                    $resp = curl_exec($ch);
                    $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    if ($resp === false) {
                        $responseBody = (string) curl_error($ch);
                    } else {
                        $responseBody = (string) $resp;
                    }
                    curl_close($ch);
                } else {
                    $context = stream_context_create([
                        'http' => [
                            'method' => 'POST',
                            'header' => "Content-Type: application/json\r\n"
                                . "X-OMU-Event: {$eventName}\r\n"
                                . "X-OMU-Signature: sha256={$signature}\r\n",
                            'content' => $body,
                            'timeout' => 12,
                            'ignore_errors' => true,
                        ]
                    ]);
                    $resp = @file_get_contents($url, false, $context);
                    $responseBody = is_string($resp) ? $resp : '';
                    $statusCode = 0;
                    if (isset($http_response_header) && is_array($http_response_header)) {
                        foreach ($http_response_header as $line) {
                            if (preg_match('/\s(\d{3})\s/', $line, $m)) {
                                $statusCode = intval($m[1]);
                                break;
                            }
                        }
                    }
                }

                if ($statusCode >= 200 && $statusCode < 300) {
                    $success = 1;
                    $sent++;
                }
            } catch (Throwable $e) {
                $responseBody = $e->getMessage();
            }

            $insert = $db->prepare("
                INSERT INTO webhook_deliveries
                    (webhook_id, user_id, event_name, payload_json, status_code, response_body, is_success, created_at)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $insert->execute([
                $hookId,
                $userId,
                $eventName,
                $body,
                $statusCode,
                mb_substr($responseBody, 0, 4000),
                $success
            ]);
        }

        return ['sent' => $sent, 'matched' => $matched];
    }
}
