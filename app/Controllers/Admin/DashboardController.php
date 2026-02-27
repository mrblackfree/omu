<?php
require_once __DIR__ . '/../../Core/Database.php';
require_once __DIR__ . '/../../Core/SongRetentionService.php';

class DashboardController
{
    private const STUDIO_MODAL_NOTICE_MAX_SLIDES = 20;
    private $db = null;

    public function __construct()
    {
        try {
            $this->db = Database::getInstance()->getConnection();
        } catch (Exception $e) {
            $this->db = null;
        }
    }

    private function checkAuth()
    {
        if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            http_response_code(403);
            header('Location: /?error=admin_only');
            exit;
        }

        if ($this->db instanceof PDO) {
            SongRetentionService::purgeExpiredSongs($this->db);
        }
    }

    public function login()
    {
        if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
            header('Location: /omu-admin/?page=dashboard');
            exit;
        }
        $view = 'login';
        require_once __DIR__ . '/../../Views/admin/login.php';
    }

    public function authenticate()
    {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (!$this->db) {
            $error = 'Database connection error';
            require_once __DIR__ . '/../../Views/admin/login.php';
            return;
        }

        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                try {
                    $userColumns = $this->getTableColumns('users');
                    $loginFields = [];
                    foreach (['last_login_at', 'last_login', 'logged_in_at'] as $field) {
                        if (isset($userColumns[$field])) {
                            $loginFields[] = $field;
                        }
                    }
                    if (!empty($loginFields)) {
                        $setParts = [];
                        foreach ($loginFields as $field) {
                            $setParts[] = '`' . $field . '` = ?';
                        }
                        $params = array_fill(0, count($setParts), date('Y-m-d H:i:s'));
                        $params[] = (int) ($user['id'] ?? 0);
                        $updateSql = "UPDATE users SET " . implode(', ', $setParts) . " WHERE id = ? LIMIT 1";
                        $this->db->prepare($updateSql)->execute($params);
                    }
                } catch (Throwable $e) {
                    // Ignore last-login update failure to avoid blocking admin login.
                }

                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_email'] = $user['email'];
                header('Location: /omu-admin/?page=dashboard');
                exit;
            }

            $error = 'Invalid email or password.';
            require_once __DIR__ . '/../../Views/admin/login.php';
        } catch (Exception $e) {
            $error = 'Authentication error: ' . $e->getMessage();
            require_once __DIR__ . '/../../Views/admin/login.php';
        }
    }

    public function logout()
    {
        session_destroy();
        header('Location: /');
        exit;
    }

    public function index()
    {
        $this->checkAuth();
        $engagementStats = $this->getSongEngagementStats();
        $generationStats = $this->getGenerationAnalyticsStats();
        $view = 'dashboard';
        require_once __DIR__ . '/../../Views/admin/layout.php';
    }

    public function categories()
    {
        $this->checkAuth();
        $view = 'categories';
        require_once __DIR__ . '/../../Views/admin/layout.php';
    }

    public function users()
    {
        $this->checkAuth();
        require_once __DIR__ . '/../../Core/SubscriptionService.php';

        $message = '';
        $error = '';
        $subscriptionPlans = [];
        $planCatalog = SubscriptionService::getPlanCatalog(true);
        foreach ($planCatalog as $planKey => $planDef) {
            if (($planDef['type'] ?? '') === 'subscription' && !empty($planDef['is_active'])) {
                $subscriptionPlans[$planKey] = $planDef;
            }
        }
        SubscriptionService::ensureSubscriptionTable($this->db);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $action = $_POST['action'] ?? '';
                $userId = (int) ($_POST['user_id'] ?? 0);

                if ($action === 'change_role' && $userId > 0) {
                    $newRole = $_POST['role'] ?? 'user';

                    if ($userId === (int) $_SESSION['admin_id'] && $newRole !== 'admin') {
                        throw new Exception('You cannot remove your own admin role.');
                    }

                    $stmt = $this->db->prepare("UPDATE users SET role = ? WHERE id = ?");
                    $stmt->execute([$newRole, $userId]);
                    $message = 'User role updated.';
                } elseif ($action === 'delete_user' && $userId > 0) {
                    if ($userId === (int) $_SESSION['admin_id']) {
                        throw new Exception('You cannot delete your own account.');
                    }

                    $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$userId]);
                    $message = 'User deleted.';
                } elseif ($action === 'update_credits' && $userId > 0) {
                    $mode = $_POST['credit_mode'] ?? 'set';
                    $creditInput = (int) ($_POST['credits'] ?? 0);
                    $description = trim($_POST['description'] ?? 'Admin credit update');

                    $this->db->beginTransaction();

                    $stmt = $this->db->prepare("SELECT id, credits FROM users WHERE id = ?");
                    $stmt->execute([$userId]);
                    $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$targetUser) {
                        throw new Exception('User not found.');
                    }

                    $currentCredits = (int) ($targetUser['credits'] ?? 0);
                    if ($mode === 'adjust') {
                        $newCredits = max(0, $currentCredits + $creditInput);
                    } else {
                        $newCredits = max(0, $creditInput);
                    }
                    $delta = $newCredits - $currentCredits;

                    $stmt = $this->db->prepare("UPDATE users SET credits = ? WHERE id = ?");
                    $stmt->execute([$newCredits, $userId]);

                    if ($delta !== 0 && $this->tableExists('credit_transactions')) {
                        $columns = $this->getTableColumns('credit_transactions');

                        if (isset($columns['transaction_type'])) {
                            $insert = $this->db->prepare(
                                "INSERT INTO credit_transactions (user_id, amount, transaction_type, description)
                                 VALUES (?, ?, 'bonus', ?)"
                            );
                            $insert->execute([$userId, $delta, $description]);
                        } elseif (isset($columns['credits']) && isset($columns['status'])) {
                            $insert = $this->db->prepare(
                                "INSERT INTO credit_transactions (user_id, amount, credits, plan, status)
                                 VALUES (?, 0, ?, 'admin', 'completed')"
                            );
                            $insert->execute([$userId, $delta]);
                        }
                    }

                    $this->db->commit();
                    $message = 'Credits updated.';
                } elseif ($action === 'update_subscription' && $userId > 0) {
                    $subscriptionAction = trim((string) ($_POST['subscription_action'] ?? 'none'));
                    $planKey = SubscriptionService::normalizePlanKey((string) ($_POST['subscription_plan_key'] ?? ''));

                    if ($subscriptionAction === 'activate') {
                        if ($planKey === '') {
                            throw new Exception('Select subscription plan.');
                        }

                        $result = SubscriptionService::activateSubscription(
                            $this->db,
                            $userId,
                            $planKey,
                            'admin',
                            'manual',
                            'ADMIN_' . date('YmdHis')
                        );
                        $message = 'Subscription updated: ' . (string) ($result['plan_name'] ?? $planKey);
                    } elseif ($subscriptionAction === 'cancel') {
                        $cancelStmt = $this->db->prepare(
                            "UPDATE user_subscriptions
                             SET status = 'canceled', updated_at = NOW()
                             WHERE user_id = ? AND status = 'active'"
                        );
                        $cancelStmt->execute([$userId]);
                        $message = 'Active subscription canceled.';
                    } else {
                        $message = 'No subscription change applied.';
                    }
                }
            } catch (Exception $e) {
                if ($this->db && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                $error = $e->getMessage();
            }
        }

        $search = trim($_GET['search'] ?? '');
        $where = "WHERE 1=1";
        $params = [];
        $userPerPage = 20;
        $userPage = max(1, (int) ($_GET['user_page'] ?? 1));
        $userTotalRows = 0;
        $userTotalPages = 1;

        if ($search !== '') {
            $where .= " AND (u.email LIKE ? OR u.name LIKE ?)";
            $searchLike = '%' . $search . '%';
            $params[] = $searchLike;
            $params[] = $searchLike;
        }

        $countStmt = $this->db->prepare(
            "SELECT COUNT(*)
               FROM users u
               {$where}"
        );
        $countStmt->execute($params);
        $userTotalRows = (int) ($countStmt->fetchColumn() ?: 0);
        $userTotalPages = max(1, (int) ceil($userTotalRows / $userPerPage));
        if ($userPage > $userTotalPages) {
            $userPage = $userTotalPages;
        }
        $userOffset = max(0, ($userPage - 1) * $userPerPage);

        $stmt = $this->db->prepare(
            "SELECT u.*,
                    us.plan_key AS subscription_plan_key,
                    us.status AS subscription_status,
                    us.current_period_start AS subscription_start_at,
                    us.current_period_end AS subscription_end_at,
                    us.monthly_credits AS subscription_monthly_credits
             FROM users u
             LEFT JOIN (
                 SELECT s1.*
                 FROM user_subscriptions s1
                 INNER JOIN (
                     SELECT user_id, MAX(id) AS max_id
                     FROM user_subscriptions
                     GROUP BY user_id
                 ) s2 ON s1.id = s2.max_id
             ) us ON us.user_id = u.id
             $where
             ORDER BY u.created_at DESC
             LIMIT {$userPerPage} OFFSET {$userOffset}"
        );
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $view = 'users';
        require_once __DIR__ . '/../../Views/admin/layout.php';
    }

    public function credits()
    {
        $this->checkAuth();

        require_once __DIR__ . '/../../Core/Settings.php';
        require_once __DIR__ . '/../../Core/InviteService.php';

        $message = '';
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $action = $_POST['action'] ?? '';
                if ($action === 'save_credit_policy') {
                    $creditCostPerSong = max(0, (int) ($_POST['credit_cost_per_song'] ?? 1));
                    $inviteRewardCredits = max(0, (int) ($_POST['invite_reward_credits'] ?? 2));
                    $signupWelcomeCredits = max(0, (int) ($_POST['signup_welcome_credits'] ?? 1));

                    Settings::set('CREDIT_COST_PER_SONG', $creditCostPerSong, 'Credits deducted per song generation');
                    Settings::set('INVITE_REWARD_CREDITS', $inviteRewardCredits, 'Credits rewarded per invite');
                    Settings::set('SIGNUP_WELCOME_CREDITS', $signupWelcomeCredits, 'Credits granted to new users on signup');

                    $message = 'Credit policy updated.';
                }
            } catch (Exception $e) {
                $error = 'Credit policy save failed: ' . $e->getMessage();
            }
        }

        $search = trim($_GET['search'] ?? '');
        $type = trim($_GET['type'] ?? '');
        $status = trim($_GET['status'] ?? '');

        $transactions = [];
        $summary = [
            'users_with_credits' => 0,
            'total_credits' => 0,
            'total_topup' => 0,
            'total_usage' => 0
        ];
        $columns = [];

        if ($this->tableExists('credit_transactions')) {
            $columns = $this->getTableColumns('credit_transactions');

            $where = "WHERE 1=1";
            $params = [];

            if ($search !== '') {
                $where .= " AND (u.email LIKE ? OR u.name LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }

            if ($type !== '') {
                if (isset($columns['transaction_type'])) {
                    $where .= " AND ct.transaction_type = ?";
                    $params[] = $type;
                } elseif (isset($columns['plan'])) {
                    $where .= " AND ct.plan = ?";
                    $params[] = $type;
                }
            }

            if ($status !== '' && isset($columns['status'])) {
                $where .= " AND ct.status = ?";
                $params[] = $status;
            }

            $stmt = $this->db->prepare(
                "SELECT ct.*, u.email, u.name
                 FROM credit_transactions ct
                 LEFT JOIN users u ON u.id = ct.user_id
                 $where
                 ORDER BY ct.created_at DESC
                 LIMIT 300"
            );
            $stmt->execute($params);
            $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (isset($columns['credits'])) {
                $sumStmt = $this->db->query(
                    "SELECT
                        COALESCE(SUM(CASE WHEN credits > 0 THEN credits ELSE 0 END), 0) AS topup,
                        COALESCE(SUM(CASE WHEN credits < 0 THEN credits ELSE 0 END), 0) AS usage_amount
                     FROM credit_transactions"
                );
                $sum = $sumStmt->fetch(PDO::FETCH_ASSOC);
                $summary['total_topup'] = (int) ($sum['topup'] ?? 0);
                $summary['total_usage'] = abs((int) ($sum['usage_amount'] ?? 0));
            } elseif (isset($columns['amount'])) {
                $sumStmt = $this->db->query(
                    "SELECT
                        COALESCE(SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END), 0) AS topup,
                        COALESCE(SUM(CASE WHEN amount < 0 THEN amount ELSE 0 END), 0) AS usage_amount
                     FROM credit_transactions"
                );
                $sum = $sumStmt->fetch(PDO::FETCH_ASSOC);
                $summary['total_topup'] = (int) ($sum['topup'] ?? 0);
                $summary['total_usage'] = abs((int) ($sum['usage_amount'] ?? 0));
            }
        }

        $stmt = $this->db->query(
            "SELECT COUNT(*) AS users_with_credits, COALESCE(SUM(credits), 0) AS total_credits
             FROM users
             WHERE credits > 0"
        );
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $summary['users_with_credits'] = (int) ($row['users_with_credits'] ?? 0);
        $summary['total_credits'] = (int) ($row['total_credits'] ?? 0);

        $creditCostPerSong = (int) Settings::get('CREDIT_COST_PER_SONG', 1);
        $inviteRewardCredits = (int) Settings::get('INVITE_REWARD_CREDITS', 2);
        $signupWelcomeCredits = (int) Settings::get('SIGNUP_WELCOME_CREDITS', 1);

        $inviteInsightsSummary = [
            'total_links' => 0,
            'total_clicks' => 0,
            'total_signups' => 0,
            'total_rewards' => 0,
            'total_reward_credits' => 0,
            'click_to_signup_rate' => 0.0,
            'signup_to_reward_rate' => 0.0
        ];
        $inviteTopInviters = [];
        $inviteRecentEvents = [];

        if ($this->db && class_exists('InviteService')) {
            try {
                InviteService::ensureSchema($this->db);

                $summaryStmt = $this->db->query("
                    SELECT
                        (SELECT COUNT(*) FROM invite_profiles) AS total_links,
                        (SELECT COUNT(*) FROM invite_events WHERE event_type = 'click') AS total_clicks,
                        (SELECT COUNT(*) FROM invite_attributions) AS total_signups,
                        (SELECT COUNT(*) FROM invite_rewards WHERE status = 'completed') AS total_rewards,
                        (SELECT COALESCE(SUM(credits), 0) FROM invite_rewards WHERE status = 'completed') AS total_reward_credits
                ");
                $summaryRow = $summaryStmt ? $summaryStmt->fetch(PDO::FETCH_ASSOC) : [];
                if (is_array($summaryRow)) {
                    $inviteInsightsSummary['total_links'] = (int) ($summaryRow['total_links'] ?? 0);
                    $inviteInsightsSummary['total_clicks'] = (int) ($summaryRow['total_clicks'] ?? 0);
                    $inviteInsightsSummary['total_signups'] = (int) ($summaryRow['total_signups'] ?? 0);
                    $inviteInsightsSummary['total_rewards'] = (int) ($summaryRow['total_rewards'] ?? 0);
                    $inviteInsightsSummary['total_reward_credits'] = (int) ($summaryRow['total_reward_credits'] ?? 0);
                }

                if ($inviteInsightsSummary['total_clicks'] > 0) {
                    $inviteInsightsSummary['click_to_signup_rate'] = round(
                        ($inviteInsightsSummary['total_signups'] / $inviteInsightsSummary['total_clicks']) * 100,
                        1
                    );
                }
                if ($inviteInsightsSummary['total_signups'] > 0) {
                    $inviteInsightsSummary['signup_to_reward_rate'] = round(
                        ($inviteInsightsSummary['total_rewards'] / $inviteInsightsSummary['total_signups']) * 100,
                        1
                    );
                }

                $topInvitersStmt = $this->db->query("
                    SELECT
                        ip.user_id,
                        ip.invite_code,
                        u.name,
                        u.email,
                        COALESCE(ec.click_count, 0) AS click_count,
                        COALESCE(sa.signup_count, 0) AS signup_count,
                        COALESCE(rw.reward_count, 0) AS reward_count,
                        COALESCE(rw.reward_credits, 0) AS reward_credits
                    FROM invite_profiles ip
                    LEFT JOIN users u ON u.id = ip.user_id
                    LEFT JOIN (
                        SELECT inviter_user_id, COUNT(*) AS click_count
                        FROM invite_events
                        WHERE event_type = 'click'
                        GROUP BY inviter_user_id
                    ) ec ON ec.inviter_user_id = ip.user_id
                    LEFT JOIN (
                        SELECT inviter_user_id, COUNT(*) AS signup_count
                        FROM invite_attributions
                        GROUP BY inviter_user_id
                    ) sa ON sa.inviter_user_id = ip.user_id
                    LEFT JOIN (
                        SELECT inviter_user_id, COUNT(*) AS reward_count, COALESCE(SUM(credits), 0) AS reward_credits
                        FROM invite_rewards
                        WHERE status = 'completed'
                        GROUP BY inviter_user_id
                    ) rw ON rw.inviter_user_id = ip.user_id
                    ORDER BY reward_credits DESC, signup_count DESC, click_count DESC, ip.user_id DESC
                    LIMIT 20
                ");
                $inviteTopInviters = $topInvitersStmt ? $topInvitersStmt->fetchAll(PDO::FETCH_ASSOC) : [];

                $recentEventsStmt = $this->db->query("
                    SELECT
                        ie.id,
                        ie.event_type,
                        ie.invite_code,
                        ie.created_at,
                        inviter.name AS inviter_name,
                        inviter.email AS inviter_email,
                        invitee.name AS invitee_name,
                        invitee.email AS invitee_email
                    FROM invite_events ie
                    LEFT JOIN users inviter ON inviter.id = ie.inviter_user_id
                    LEFT JOIN users invitee ON invitee.id = ie.invitee_user_id
                    ORDER BY ie.created_at DESC
                    LIMIT 40
                ");
                $inviteRecentEvents = $recentEventsStmt ? $recentEventsStmt->fetchAll(PDO::FETCH_ASSOC) : [];
            } catch (Exception $inviteException) {
                // Keep credits page available even if invite analytics query fails.
            }
        }

        $view = 'credits';
        require_once __DIR__ . '/../../Views/admin/layout.php';
    }

    public function settings()
    {
        $this->checkAuth();

        require_once __DIR__ . '/../../Core/Settings.php';
        require_once __DIR__ . '/../../Core/I18nService.php';
        require_once __DIR__ . '/../../Core/MainThemeService.php';

        $message = '';
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $action = trim((string) ($_POST['action'] ?? ''));

                if ($action === 'save_social') {
                    Settings::set('GOOGLE_CLIENT_ID', trim((string) ($_POST['google_client_id'] ?? '')), 'Google OAuth client id');
                    Settings::set('GOOGLE_CLIENT_SECRET', trim((string) ($_POST['google_client_secret'] ?? '')), 'Google OAuth client secret');
                    Settings::set('GOOGLE_REDIRECT_URI', trim((string) ($_POST['google_redirect_uri'] ?? '')), 'Google OAuth redirect URI');

                    Settings::set('KAKAO_CLIENT_ID', trim((string) ($_POST['kakao_client_id'] ?? '')), 'Kakao REST API key');
                    Settings::set('KAKAO_CLIENT_SECRET', trim((string) ($_POST['kakao_client_secret'] ?? '')), 'Kakao client secret');
                    Settings::set('KAKAO_REDIRECT_URI', trim((string) ($_POST['kakao_redirect_uri'] ?? '')), 'Kakao redirect URI');

                    $kakaoJsKey = trim((string) ($_POST['kakao_javascript_key'] ?? ''));
                    Settings::set('KAKAO_JAVASCRIPT_KEY', $kakaoJsKey, 'Kakao JavaScript key');
                    Settings::set('KAKAO_JS_KEY', $kakaoJsKey, 'Legacy Kakao JavaScript key');

                    Settings::set('NAVER_CLIENT_ID', trim((string) ($_POST['naver_client_id'] ?? '')), 'Naver client id');
                    Settings::set('NAVER_CLIENT_SECRET', trim((string) ($_POST['naver_client_secret'] ?? '')), 'Naver client secret');
                    Settings::set('NAVER_REDIRECT_URI', trim((string) ($_POST['naver_redirect_uri'] ?? '')), 'Naver redirect URI');

                    $message = 'Social login settings saved.';
                } elseif ($action === 'save_home_theme') {
                    $homeThemeInput = (string) ($_POST['home_theme'] ?? MainThemeService::DEFAULT_THEME);
                    $savedThemeSlug = MainThemeService::saveSelectedThemeSlug($homeThemeInput);
                    $message = '메인 테마가 저장되었습니다: ' . $savedThemeSlug;
                } elseif ($action === 'save_footer') {
                    Settings::set('FOOTER_BRAND_TITLE', trim((string) ($_POST['footer_brand_title'] ?? '')), 'Footer brand title');
                    Settings::set('FOOTER_TAGLINE', trim((string) ($_POST['footer_tagline'] ?? '')), 'Footer tagline');
                    Settings::set('FOOTER_COMPANY_NAME', trim((string) ($_POST['footer_company_name'] ?? '')), 'Footer company name');
                    Settings::set('FOOTER_BUSINESS_INFO', trim((string) ($_POST['footer_business_info'] ?? '')), 'Footer business info');
                    Settings::set('FOOTER_ADDRESS', trim((string) ($_POST['footer_address'] ?? '')), 'Footer address');
                    Settings::set('FOOTER_CONTACT_PHONE', trim((string) ($_POST['footer_contact_phone'] ?? '')), 'Footer contact phone');
                    Settings::set('FOOTER_CONTACT_EMAIL', trim((string) ($_POST['footer_contact_email'] ?? '')), 'Footer contact email');
                    Settings::set('FOOTER_COPYRIGHT', trim((string) ($_POST['footer_copyright'] ?? '')), 'Footer copyright line');
                    Settings::set('FOOTER_LINK_1_LABEL', trim((string) ($_POST['footer_link_1_label'] ?? '')), 'Footer link 1 label');
                    Settings::set('FOOTER_LINK_1_URL', trim((string) ($_POST['footer_link_1_url'] ?? '')), 'Footer link 1 URL');
                    Settings::set('FOOTER_LINK_2_LABEL', trim((string) ($_POST['footer_link_2_label'] ?? '')), 'Footer link 2 label');
                    Settings::set('FOOTER_LINK_2_URL', trim((string) ($_POST['footer_link_2_url'] ?? '')), 'Footer link 2 URL');
                    Settings::set('FOOTER_LINK_3_LABEL', trim((string) ($_POST['footer_link_3_label'] ?? '')), 'Footer link 3 label');
                    Settings::set('FOOTER_LINK_3_URL', trim((string) ($_POST['footer_link_3_url'] ?? '')), 'Footer link 3 URL');
                    Settings::set('STUDIO_OPENCHAT_URL', trim((string) ($_POST['studio_openchat_url'] ?? '')), 'Studio Kakao open chat URL');

                    $message = 'Footer settings saved.';
                } elseif ($action === 'save_i18n') {
                    $enabled = isset($_POST['i18n_enabled']) ? '1' : '0';
                    $defaultLang = I18nService::normalizeLanguageCode((string) ($_POST['i18n_default_lang'] ?? 'ko'));
                    if ($defaultLang === '') {
                        throw new Exception('Default language code is invalid.');
                    }

                    $languagesInput = (string) ($_POST['i18n_languages'] ?? '');
                    $languages = I18nService::parseLanguagesInput($languagesInput);

                    $hasDefault = false;
                    foreach ($languages as $lang) {
                        if ((string) ($lang['code'] ?? '') === $defaultLang) {
                            $hasDefault = true;
                            break;
                        }
                    }
                    if (!$hasDefault) {
                        array_unshift($languages, [
                            'code' => $defaultLang,
                            'label' => strtoupper($defaultLang),
                            'native_label' => strtoupper($defaultLang),
                        ]);
                    }

                    $autoTranslate = isset($_POST['i18n_auto_translate']) ? '1' : '0';
                    $provider = trim((string) ($_POST['i18n_provider'] ?? 'google_free'));
                    if ($provider === '') {
                        $provider = 'google_free';
                    }

                    $maxTextLength = (int) ($_POST['i18n_max_text_length'] ?? 1200);
                    if ($maxTextLength < 40) {
                        $maxTextLength = 40;
                    } elseif ($maxTextLength > 3000) {
                        $maxTextLength = 3000;
                    }

                    $batchSize = (int) ($_POST['i18n_batch_size'] ?? 30);
                    if ($batchSize < 5) {
                        $batchSize = 5;
                    } elseif ($batchSize > 100) {
                        $batchSize = 100;
                    }

                    Settings::set('I18N_ENABLED', $enabled, 'Enable multilingual translation');
                    Settings::set('I18N_DEFAULT_LANG', $defaultLang, 'Default language code');
                    Settings::set('I18N_LANGUAGES_JSON', json_encode($languages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'Supported languages JSON');
                    Settings::set('I18N_AUTO_TRANSLATE', $autoTranslate, 'Enable auto translation');
                    Settings::set('I18N_TRANSLATION_PROVIDER', $provider, 'Translation provider');
                    Settings::set('I18N_MAX_TEXT_LENGTH', (string) $maxTextLength, 'Max text length per translation');
                    Settings::set('I18N_BATCH_SIZE', (string) $batchSize, 'Batch size per translation request');

                    $message = 'I18N settings saved.';
                }
            } catch (Throwable $e) {
                $error = 'Settings save failed: ' . $e->getMessage();
            }
        }

        $googleClientId = Settings::get('GOOGLE_CLIENT_ID', '');
        $googleClientSecret = Settings::get('GOOGLE_CLIENT_SECRET', '');
        $googleRedirectUri = Settings::get('GOOGLE_REDIRECT_URI', '');

        $kakaoClientId = Settings::get('KAKAO_CLIENT_ID', '');
        $kakaoClientSecret = Settings::get('KAKAO_CLIENT_SECRET', '');
        $kakaoRedirectUri = Settings::get('KAKAO_REDIRECT_URI', '');
        $kakaoJavascriptKey = Settings::get('KAKAO_JAVASCRIPT_KEY', Settings::get('KAKAO_JS_KEY', ''));

        $naverClientId = Settings::get('NAVER_CLIENT_ID', '');
        $naverClientSecret = Settings::get('NAVER_CLIENT_SECRET', '');
        $naverRedirectUri = Settings::get('NAVER_REDIRECT_URI', '');

        $footerBrandTitle = Settings::get('FOOTER_BRAND_TITLE', 'OMU');
        $footerTagline = Settings::get('FOOTER_TAGLINE', 'Record your moments with music');
        $footerCompanyName = Settings::get('FOOTER_COMPANY_NAME', 'OMU Corp.');
        $footerBusinessInfo = Settings::get('FOOTER_BUSINESS_INFO', 'CEO: OMU Team | Business Registration No: 000-00-00000');
        $footerAddress = Settings::get('FOOTER_ADDRESS', 'Teheran-ro 000, Gangnam-gu, Seoul');
        $footerContactPhone = Settings::get('FOOTER_CONTACT_PHONE', '@omu_support');
        $footerContactEmail = Settings::get('FOOTER_CONTACT_EMAIL', 'info@omu.co.kr');
        $footerCopyright = Settings::get('FOOTER_COPYRIGHT', 'OMU. All rights reserved.');
        $footerLink1Label = Settings::get('FOOTER_LINK_1_LABEL', 'Terms');
        $footerLink1Url = Settings::get('FOOTER_LINK_1_URL', '/terms');
        $footerLink2Label = Settings::get('FOOTER_LINK_2_LABEL', 'Privacy');
        $footerLink2Url = Settings::get('FOOTER_LINK_2_URL', '/privacy');
        $footerLink3Label = Settings::get('FOOTER_LINK_3_LABEL', 'Support');
        $footerLink3Url = Settings::get('FOOTER_LINK_3_URL', '/studio/settings.php');
        $studioOpenChatUrl = Settings::get('STUDIO_OPENCHAT_URL', '');

        $homeTheme = MainThemeService::getSelectedThemeSlug();
        $homeThemeOptions = MainThemeService::getThemeOptionsForAdmin();

        $i18nConfig = I18nService::getConfig();
        $i18nEnabled = !empty($i18nConfig['enabled']) ? '1' : '0';
        $i18nDefaultLang = (string) ($i18nConfig['default_lang'] ?? 'ko');
        $i18nAutoTranslate = !empty($i18nConfig['auto_translate']) ? '1' : '0';
        $i18nProvider = (string) ($i18nConfig['provider'] ?? 'google_free');
        $i18nMaxTextLength = (int) ($i18nConfig['max_text_length'] ?? 220);
        $i18nBatchSize = (int) ($i18nConfig['batch_size'] ?? 30);
        $i18nLanguagesJson = json_encode(
            array_values((array) ($i18nConfig['languages'] ?? I18nService::getDefaultLanguages())),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
        );
        if (!is_string($i18nLanguagesJson) || $i18nLanguagesJson === '') {
            $i18nLanguagesJson = json_encode(
                I18nService::getDefaultLanguages(),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
            );
        }

        $view = 'settings';
        require_once __DIR__ . '/../../Views/admin/layout.php';
    }

    public function subscriptions()
    {
        $this->checkAuth();

        require_once __DIR__ . '/../../Core/Settings.php';
        require_once __DIR__ . '/../../Core/SubscriptionService.php';

        $message = '';
        $error = '';

        if ($this->db) {
            SubscriptionService::ensureSubscriptionTable($this->db);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $action = trim((string) ($_POST['action'] ?? ''));

                if ($action === 'save_subscription_plans') {
                    $plansJson = trim((string) ($_POST['plans_json'] ?? ''));
                    if ($plansJson === '') {
                        throw new Exception('Plan JSON is required.');
                    }

                    $decoded = json_decode($plansJson, true);
                    if (!is_array($decoded)) {
                        throw new Exception('Plan JSON format is invalid.');
                    }

                    $deletedSlugs = [];
                    $deletedRaw = trim((string) ($_POST['deleted_slugs_json'] ?? '[]'));
                    $deletedParsed = json_decode($deletedRaw, true);
                    if (is_array($deletedParsed)) {
                        foreach ($deletedParsed as $deletedSlug) {
                            $normalized = SubscriptionService::normalizePlanKey((string) $deletedSlug);
                            if ($normalized !== '') {
                                $deletedSlugs[$normalized] = true;
                            }
                        }
                    }

                    $planMap = [];
                    foreach ($decoded as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $slug = SubscriptionService::normalizePlanKey((string) ($row['slug'] ?? ''));
                        if ($slug === '') {
                            continue;
                        }
                        if (isset($planMap[$slug])) {
                            throw new Exception('Duplicate slug detected: ' . $slug);
                        }

                        $planMap[$slug] = [
                            'slug' => $slug,
                            'type' => (string) ($row['type'] ?? 'credit_pack'),
                            'name' => trim((string) ($row['name'] ?? $slug)),
                            'badge' => trim((string) ($row['badge'] ?? '')),
                            'subtitle' => trim((string) ($row['subtitle'] ?? '')),
                            'description' => trim((string) ($row['description'] ?? '')),
                            'features' => is_array($row['features'] ?? null) ? array_values($row['features']) : (string) ($row['features'] ?? ''),
                            'amount' => max(0, (int) ($row['amount'] ?? 0)),
                            'credits' => max(0, (int) ($row['credits'] ?? 0)),
                            'monthly_credits' => max(0, (int) ($row['monthly_credits'] ?? 0)),
                            'priority_tier' => max(0, (int) ($row['priority_tier'] ?? 0)),
                            'max_pending_tasks' => max(1, (int) ($row['max_pending_tasks'] ?? 1)),
                            'max_playlists' => max(0, (int) ($row['max_playlists'] ?? 0)),
                            'hq_download' => !empty($row['hq_download']) ? 1 : 0,
                            'stem_download' => !empty($row['stem_download']) ? 1 : 0,
                            'is_active' => !empty($row['is_active']) ? 1 : 0,
                        ];
                    }

                    $existingCatalog = SubscriptionService::getPlanCatalog(true);
                    foreach ($existingCatalog as $existingSlug => $existingPlan) {
                        $normalized = SubscriptionService::normalizePlanKey((string) ($existingPlan['slug'] ?? $existingSlug));
                        if ($normalized === '') {
                            continue;
                        }
                        if (!isset($planMap[$normalized])) {
                            $deletedSlugs[$normalized] = true;
                        }
                    }

                    foreach (array_keys($deletedSlugs) as $deletedSlug) {
                        if (!isset($planMap[$deletedSlug])) {
                            $planMap[$deletedSlug] = [
                                'slug' => $deletedSlug,
                                'deleted' => 1,
                            ];
                        }
                    }

                    if (empty($planMap)) {
                        throw new Exception('No plans to save.');
                    }

                    SubscriptionService::savePlanCatalogOverrides($planMap);
                    $message = 'Subscription plans updated.';
                }
            } catch (Throwable $e) {
                $error = 'Subscription save failed: ' . $e->getMessage();
            }
        }

        $planCatalog = SubscriptionService::getPlanCatalog(true);
        $activeSubscriptions = [];
        if ($this->tableExists('user_subscriptions')) {
            try {
                $stmt = $this->db->query(
                    "SELECT us.id, us.user_id, us.plan_key, us.status, us.monthly_credits, us.priority_tier, us.max_pending_tasks,
                            us.hq_download, us.stem_download, us.current_period_start, us.current_period_end, us.next_credit_at,
                            us.updated_at, u.email, u.name
                     FROM user_subscriptions us
                     LEFT JOIN users u ON u.id = us.user_id
                     ORDER BY us.updated_at DESC
                     LIMIT 200"
                );
                $activeSubscriptions = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            } catch (Throwable $e) {
                $activeSubscriptions = [];
            }
        }

        $view = 'subscriptions';
        require_once __DIR__ . '/../../Views/admin/layout.php';
    }

    public function seoSettings()
    {
        $this->checkAuth();

        require_once __DIR__ . '/../../Core/Settings.php';

        $message = '';
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $action = trim((string) ($_POST['action'] ?? ''));
                if ($action === 'save_seo_settings') {
                    Settings::set('SEO_SITE_URL', trim((string) ($_POST['seo_site_url'] ?? '')), 'SEO site URL');
                    Settings::set('SEO_SITE_NAME', trim((string) ($_POST['seo_site_name'] ?? 'OMU')), 'SEO site name');
                    Settings::set('SEO_TITLE_SUFFIX', trim((string) ($_POST['seo_title_suffix'] ?? 'OMU')), 'SEO title suffix');
                    Settings::set('SEO_DEFAULT_TITLE', trim((string) ($_POST['seo_default_title'] ?? '')), 'SEO default title');
                    Settings::set('SEO_DEFAULT_DESCRIPTION', trim((string) ($_POST['seo_default_description'] ?? '')), 'SEO default description');
                    Settings::set('SEO_DEFAULT_KEYWORDS', trim((string) ($_POST['seo_default_keywords'] ?? '')), 'SEO default keywords');
                    Settings::set('SEO_DEFAULT_IMAGE', trim((string) ($_POST['seo_default_image'] ?? '')), 'SEO default image');
                    Settings::set('SEO_ROBOTS', trim((string) ($_POST['seo_robots'] ?? 'index,follow')), 'SEO robots');
                    Settings::set('SEO_TWITTER_CARD', trim((string) ($_POST['seo_twitter_card'] ?? 'summary_large_image')), 'SEO twitter card');
                    Settings::set('SEO_GOOGLE_VERIFICATION', trim((string) ($_POST['seo_google_verification'] ?? '')), 'Google verification');
                    Settings::set('SEO_NAVER_VERIFICATION', trim((string) ($_POST['seo_naver_verification'] ?? '')), 'Naver verification');
                    Settings::set('SEO_BING_VERIFICATION', trim((string) ($_POST['seo_bing_verification'] ?? '')), 'Bing verification');
                    Settings::set('SEO_EXTRA_HEAD', (string) ($_POST['seo_extra_head'] ?? ''), 'Extra head HTML');
                    $message = 'SEO settings saved.';
                }
            } catch (Throwable $e) {
                $error = 'SEO settings save failed: ' . $e->getMessage();
            }
        }

        $seoSiteUrl = (string) Settings::get('SEO_SITE_URL', '');
        $seoSiteName = (string) Settings::get('SEO_SITE_NAME', 'OMU');
        $seoTitleSuffix = (string) Settings::get('SEO_TITLE_SUFFIX', 'OMU');
        $seoDefaultTitle = (string) Settings::get('SEO_DEFAULT_TITLE', 'OMU');
        $seoDefaultDescription = (string) Settings::get('SEO_DEFAULT_DESCRIPTION', '');
        $seoDefaultKeywords = (string) Settings::get('SEO_DEFAULT_KEYWORDS', '');
        $seoDefaultImage = (string) Settings::get('SEO_DEFAULT_IMAGE', '/images/omu-logo.png');
        $seoRobots = (string) Settings::get('SEO_ROBOTS', 'index,follow');
        $seoTwitterCard = (string) Settings::get('SEO_TWITTER_CARD', 'summary_large_image');
        $seoGoogleVerification = (string) Settings::get('SEO_GOOGLE_VERIFICATION', '');
        $seoNaverVerification = (string) Settings::get('SEO_NAVER_VERIFICATION', '');
        $seoBingVerification = (string) Settings::get('SEO_BING_VERIFICATION', '');
        $seoExtraHead = (string) Settings::get('SEO_EXTRA_HEAD', '');

        $view = 'seo_settings';
        require_once __DIR__ . '/../../Views/admin/layout.php';
    }

    public function paymentSettings()
    {
        $this->checkAuth();

        require_once __DIR__ . '/../../Core/Settings.php';

        $message = '';
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $action = trim((string) ($_POST['action'] ?? ''));
                if ($action === 'save_payment_settings') {
                    $pgProvider = trim((string) ($_POST['pg_provider'] ?? 'toss'));
                    if (!in_array($pgProvider, ['toss', 'nice'], true)) {
                        $pgProvider = 'toss';
                    }

                    Settings::set('PG_PROVIDER', $pgProvider, 'Payment gateway provider');
                    Settings::set('TOSS_CLIENT_KEY', trim((string) ($_POST['toss_client_key'] ?? '')), 'Toss client key');
                    Settings::set('TOSS_SECRET_KEY', trim((string) ($_POST['toss_secret_key'] ?? '')), 'Toss secret key');
                    Settings::set('NICE_CLIENT_KEY', trim((string) ($_POST['nice_client_key'] ?? '')), 'NICE client key');
                    Settings::set('NICE_SECRET_KEY', trim((string) ($_POST['nice_secret_key'] ?? '')), 'NICE secret key');

                    $message = 'Payment settings saved.';
                }
            } catch (Throwable $e) {
                $error = 'Payment settings save failed: ' . $e->getMessage();
            }
        }

        $pgProvider = (string) Settings::get('PG_PROVIDER', 'toss');
        if (!in_array($pgProvider, ['toss', 'nice'], true)) {
            $pgProvider = 'toss';
        }

        $tossClientKey = (string) Settings::get('TOSS_CLIENT_KEY', '');
        $tossSecretKey = (string) Settings::get('TOSS_SECRET_KEY', '');
        $niceClientKey = (string) Settings::get('NICE_CLIENT_KEY', '');
        $niceSecretKey = (string) Settings::get('NICE_SECRET_KEY', '');

        $paymentSearch = trim((string) ($_GET['payment_search'] ?? ''));
        $paymentStatus = trim((string) ($_GET['payment_status'] ?? ''));
        $paymentStatusOptions = ['pending', 'completed', 'failed', 'refunded'];
        $paymentPage = max(1, (int) ($_GET['payment_page'] ?? 1));
        $paymentPerPage = (int) ($_GET['payment_per_page'] ?? 20);
        if (!in_array($paymentPerPage, [20, 50, 100], true)) {
            $paymentPerPage = 20;
        }
        $paymentTotalRows = 0;
        $paymentTotalPages = 1;

        $paymentColumns = [];
        $paymentTransactions = [];
        $paymentSummary = [
            'total_count' => 0,
            'completed_count' => 0,
            'failed_count' => 0,
            'total_amount' => 0,
            'total_credits' => 0,
        ];
        $paymentHasMonetaryAmount = false;

        $subscriptionPayments = [];
        $subscriptionPlanCatalog = [];
        $subscriptionPage = max(1, (int) ($_GET['subscription_page'] ?? 1));
        $subscriptionPerPage = (int) ($_GET['subscription_per_page'] ?? 20);
        if (!in_array($subscriptionPerPage, [20, 50, 100], true)) {
            $subscriptionPerPage = 20;
        }
        $subscriptionTotalRows = 0;
        $subscriptionTotalPages = 1;

        if ($this->db instanceof PDO && $this->tableExists('credit_transactions')) {
            $paymentColumns = $this->getTableColumns('credit_transactions');

            $paymentOnlyConditions = [];
            if (isset($paymentColumns['payment_key'])) {
                $paymentOnlyConditions[] = "(ct.payment_key IS NOT NULL AND ct.payment_key <> '')";
            }
            if (isset($paymentColumns['order_id'])) {
                $paymentOnlyConditions[] = "(ct.order_id IS NOT NULL AND ct.order_id <> '')";
            }

            $paymentMatchSql = '1=1';
            if (!empty($paymentOnlyConditions)) {
                $paymentMatchSql = '(' . implode(' OR ', $paymentOnlyConditions) . ')';
            } elseif (isset($paymentColumns['transaction_type'])) {
                $paymentMatchSql = "ct.transaction_type = 'purchase'";
            }

            $paymentHasMonetaryAmount = isset($paymentColumns['credits']) && isset($paymentColumns['amount']);

            $summarySelect = [
                'COUNT(*) AS total_count',
                isset($paymentColumns['status'])
                    ? "COALESCE(SUM(CASE WHEN ct.status = 'completed' THEN 1 ELSE 0 END), 0) AS completed_count"
                    : '0 AS completed_count',
                isset($paymentColumns['status'])
                    ? "COALESCE(SUM(CASE WHEN ct.status = 'failed' THEN 1 ELSE 0 END), 0) AS failed_count"
                    : '0 AS failed_count',
                $paymentHasMonetaryAmount
                    ? 'COALESCE(SUM(CASE WHEN ct.amount > 0 THEN ct.amount ELSE 0 END), 0) AS total_amount'
                    : '0 AS total_amount',
                isset($paymentColumns['credits'])
                    ? 'COALESCE(SUM(CASE WHEN ct.credits > 0 THEN ct.credits ELSE 0 END), 0) AS total_credits'
                    : (isset($paymentColumns['amount'])
                        ? 'COALESCE(SUM(CASE WHEN ct.amount > 0 THEN ct.amount ELSE 0 END), 0) AS total_credits'
                        : '0 AS total_credits'),
            ];
            $summarySql = "SELECT " . implode(",\n                        ", $summarySelect) . "
                           FROM credit_transactions ct
                          WHERE {$paymentMatchSql}";
            $summaryStmt = $this->db->query($summarySql);
            $summaryRow = $summaryStmt ? $summaryStmt->fetch(PDO::FETCH_ASSOC) : [];
            if (is_array($summaryRow)) {
                $paymentSummary['total_count'] = (int) ($summaryRow['total_count'] ?? 0);
                $paymentSummary['completed_count'] = (int) ($summaryRow['completed_count'] ?? 0);
                $paymentSummary['failed_count'] = (int) ($summaryRow['failed_count'] ?? 0);
                $paymentSummary['total_amount'] = (int) ($summaryRow['total_amount'] ?? 0);
                $paymentSummary['total_credits'] = (int) ($summaryRow['total_credits'] ?? 0);
            }

            $where = "WHERE {$paymentMatchSql}";
            $params = [];

            if ($paymentSearch !== '') {
                $searchConditions = ['u.email LIKE ?', 'u.name LIKE ?'];
                $searchLike = '%' . $paymentSearch . '%';
                $params[] = $searchLike;
                $params[] = $searchLike;

                if (isset($paymentColumns['payment_key'])) {
                    $searchConditions[] = 'ct.payment_key LIKE ?';
                    $params[] = $searchLike;
                }
                if (isset($paymentColumns['order_id'])) {
                    $searchConditions[] = 'ct.order_id LIKE ?';
                    $params[] = $searchLike;
                }
                if (isset($paymentColumns['plan'])) {
                    $searchConditions[] = 'ct.plan LIKE ?';
                    $params[] = $searchLike;
                }

                $where .= " AND (" . implode(' OR ', $searchConditions) . ")";
            }

            if ($paymentStatus !== '' && isset($paymentColumns['status'])) {
                $where .= " AND ct.status = ?";
                $params[] = $paymentStatus;
            }

            $countStmt = $this->db->prepare(
                "SELECT COUNT(*)
                   FROM credit_transactions ct
                   LEFT JOIN users u ON u.id = ct.user_id
                   {$where}"
            );
            $countStmt->execute($params);
            $paymentTotalRows = (int) ($countStmt->fetchColumn() ?: 0);
            $paymentTotalPages = max(1, (int) ceil($paymentTotalRows / $paymentPerPage));
            if ($paymentPage > $paymentTotalPages) {
                $paymentPage = $paymentTotalPages;
            }
            $paymentOffset = max(0, ($paymentPage - 1) * $paymentPerPage);

            $txStmt = $this->db->prepare(
                "SELECT ct.*, u.email, u.name
                   FROM credit_transactions ct
                   LEFT JOIN users u ON u.id = ct.user_id
                   {$where}
                  ORDER BY ct.created_at DESC
                  LIMIT {$paymentPerPage} OFFSET {$paymentOffset}"
            );
            $txStmt->execute($params);
            $paymentTransactions = $txStmt->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($this->db instanceof PDO && $this->tableExists('user_subscriptions')) {
            $subscriptionColumns = $this->getTableColumns('user_subscriptions');
            $subscriptionKeyConditions = [];
            if (isset($subscriptionColumns['payment_key'])) {
                $subscriptionKeyConditions[] = "(us.payment_key IS NOT NULL AND us.payment_key <> '')";
            }
            if (isset($subscriptionColumns['order_id'])) {
                $subscriptionKeyConditions[] = "(us.order_id IS NOT NULL AND us.order_id <> '')";
            }

            if (!empty($subscriptionKeyConditions)) {
                require_once __DIR__ . '/../../Core/SubscriptionService.php';
                $subscriptionPlanCatalog = SubscriptionService::getPlanCatalog(true);
                $subscriptionWhere = "WHERE (" . implode(' OR ', $subscriptionKeyConditions) . ")";

                $subCountStmt = $this->db->prepare(
                    "SELECT COUNT(*)
                       FROM user_subscriptions us
                       LEFT JOIN users u ON u.id = us.user_id
                      {$subscriptionWhere}"
                );
                $subCountStmt->execute();
                $subscriptionTotalRows = (int) ($subCountStmt->fetchColumn() ?: 0);
                $subscriptionTotalPages = max(1, (int) ceil($subscriptionTotalRows / $subscriptionPerPage));
                if ($subscriptionPage > $subscriptionTotalPages) {
                    $subscriptionPage = $subscriptionTotalPages;
                }
                $subscriptionOffset = max(0, ($subscriptionPage - 1) * $subscriptionPerPage);

                $subStmt = $this->db->prepare(
                    "SELECT us.*, u.email, u.name
                       FROM user_subscriptions us
                       LEFT JOIN users u ON u.id = us.user_id
                      {$subscriptionWhere}
                      ORDER BY COALESCE(us.updated_at, us.created_at) DESC
                      LIMIT {$subscriptionPerPage} OFFSET {$subscriptionOffset}"
                );
                $subStmt->execute();
                $subscriptionPayments = $subStmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }

        $view = 'payment_settings';
        require_once __DIR__ . '/../../Views/admin/layout.php';
    }

    public function emailSettings()
    {
        $this->checkAuth();

        require_once __DIR__ . '/../../Core/Settings.php';
        require_once __DIR__ . '/../../Core/EmailService.php';

        $message = '';
        $error = '';

        try {
            EmailService::ensureSchema($this->db);
        } catch (Throwable $e) {
            $error = 'Email schema init failed: ' . $e->getMessage();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $action = trim((string) ($_POST['action'] ?? ''));

                if ($action === 'save_email_smtp') {
                    Settings::set('EMAIL_DELIVERY_ENABLED', isset($_POST['email_delivery_enabled']) ? '1' : '0', 'Email delivery enabled');
                    Settings::set('SMTP_HOST', trim((string) ($_POST['smtp_host'] ?? '')), 'SMTP host');
                    Settings::set('SMTP_PORT', (string) max(1, (int) ($_POST['smtp_port'] ?? 587)), 'SMTP port');
                    Settings::set('SMTP_SECURE', trim((string) ($_POST['smtp_secure'] ?? 'tls')), 'SMTP secure mode');
                    Settings::set('SMTP_TIMEOUT', (string) max(5, (int) ($_POST['smtp_timeout'] ?? 20)), 'SMTP timeout');
                    Settings::set('SMTP_USERNAME', trim((string) ($_POST['smtp_username'] ?? '')), 'SMTP username');
                    Settings::set('SMTP_PASSWORD', (string) ($_POST['smtp_password'] ?? ''), 'SMTP password');
                    Settings::set('SMTP_AUTH', isset($_POST['smtp_auth']) ? '1' : '0', 'SMTP auth enabled');
                    Settings::set('EMAIL_FROM_ADDRESS', trim((string) ($_POST['email_from_address'] ?? '')), 'Email from address');
                    Settings::set('EMAIL_FROM_NAME', trim((string) ($_POST['email_from_name'] ?? 'OMU')), 'Email from name');
                    $message = 'SMTP settings saved.';
                } elseif ($action === 'save_email_template') {
                    $templateCode = trim((string) ($_POST['template_code'] ?? ''));
                    if ($templateCode === '') {
                        throw new Exception('Template code is required.');
                    }

                    EmailService::saveTemplate($templateCode, [
                        'template_name' => trim((string) ($_POST['template_name'] ?? $templateCode)),
                        'subject' => (string) ($_POST['subject'] ?? ''),
                        'html_body' => (string) ($_POST['html_body'] ?? ''),
                        'text_body' => (string) ($_POST['text_body'] ?? ''),
                        'is_enabled' => isset($_POST['is_enabled']) ? 1 : 0,
                    ], $this->db);

                    $message = 'Email template saved.';
                } elseif ($action === 'send_test_email') {
                    $templateCode = trim((string) ($_POST['test_template_code'] ?? ''));
                    $toEmail = trim((string) ($_POST['test_email'] ?? ''));
                    if ($templateCode === '' || $toEmail === '') {
                        throw new Exception('Template and recipient are required.');
                    }

                    $ok = EmailService::sendTemplate(
                        $templateCode,
                        $toEmail,
                        [
                            'user_name' => 'OMU Admin',
                            'song_title' => 'Test Song',
                            'track_title' => 'Test Song',
                            'credits_added' => '10',
                            'plan_name' => 'Test Plan',
                            'payment_amount' => '1000',
                            'dashboard_url' => '/studio/',
                        ],
                        ['trigger' => 'admin_test']
                    );

                    if (!$ok) {
                        $lastError = EmailService::getLastError();
                        throw new Exception($lastError !== '' ? $lastError : 'Email send failed.');
                    }

                    $message = 'Test email sent.';
                }
            } catch (Throwable $e) {
                $error = 'Email settings action failed: ' . $e->getMessage();
            }
        }

        $emailDeliveryEnabled = (string) Settings::get('EMAIL_DELIVERY_ENABLED', '0');
        $smtpHost = (string) Settings::get('SMTP_HOST', '');
        $smtpPort = (string) Settings::get('SMTP_PORT', '587');
        $smtpSecure = (string) Settings::get('SMTP_SECURE', 'tls');
        $smtpTimeout = (string) Settings::get('SMTP_TIMEOUT', '20');
        $smtpUsername = (string) Settings::get('SMTP_USERNAME', '');
        $smtpPassword = (string) Settings::get('SMTP_PASSWORD', '');
        $smtpAuth = (string) Settings::get('SMTP_AUTH', '1');
        $emailFromAddress = (string) Settings::get('EMAIL_FROM_ADDRESS', '');
        $emailFromName = (string) Settings::get('EMAIL_FROM_NAME', 'OMU');

        try {
            $templates = EmailService::getTemplatesForAdmin($this->db);
        } catch (Throwable $e) {
            $templates = [];
            if ($error === '') {
                $error = 'Failed to load email templates: ' . $e->getMessage();
            }
        }

        $emailLogs = [];
        if ($this->tableExists('email_logs')) {
            try {
                $stmt = $this->db->query(
                    "SELECT template_code, recipient_email, subject, status, error_message, created_at
                     FROM email_logs
                     ORDER BY id DESC
                     LIMIT 100"
                );
                $emailLogs = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            } catch (Throwable $e) {
                $emailLogs = [];
            }
        }

        $view = 'email_settings';
        require_once __DIR__ . '/../../Views/admin/layout.php';
    }

    public function samples()
    {
        $this->checkAuth();

        $message = '';
        $error = '';

        try {
            $this->db->exec(
                "CREATE TABLE IF NOT EXISTS sample_songs (
                    id BIGINT AUTO_INCREMENT PRIMARY KEY,
                    title VARCHAR(255) NOT NULL,
                    description TEXT NULL,
                    audio_url TEXT NOT NULL,
                    image_url TEXT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    KEY idx_created_at (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        } catch (Throwable $e) {
            $error = 'Sample table init failed: ' . $e->getMessage();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $action = trim((string) ($_POST['action'] ?? ''));

                if ($action === 'upload') {
                    $title = trim((string) ($_POST['title'] ?? ''));
                    $description = trim((string) ($_POST['description'] ?? ''));
                    if ($title === '') {
                        throw new Exception('Title is required.');
                    }
                    if (!isset($_FILES['audio'])) {
                        throw new Exception('Audio file is required.');
                    }

                    $audioUrl = $this->moveUploadedAsset(
                        $_FILES['audio'],
                        '/uploads/samples/audio',
                        ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'flac'],
                        80 * 1024 * 1024
                    );
                    if ($audioUrl === '') {
                        throw new Exception('Audio upload failed.');
                    }

                    $imageUrl = '';
                    if (isset($_FILES['image']) && (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                        $imageUrl = $this->moveUploadedAsset(
                            $_FILES['image'],
                            '/uploads/samples/images',
                            ['jpg', 'jpeg', 'png', 'webp', 'gif'],
                            8 * 1024 * 1024
                        );
                    }

                    $stmt = $this->db->prepare(
                        'INSERT INTO sample_songs (title, description, audio_url, image_url, created_at, updated_at)
                         VALUES (?, ?, ?, ?, NOW(), NOW())'
                    );
                    $stmt->execute([$title, $description, $audioUrl, $imageUrl]);
                    $message = 'Sample uploaded.';
                } elseif ($action === 'delete') {
                    $id = (int) ($_POST['id'] ?? 0);
                    if ($id <= 0) {
                        throw new Exception('Sample id is invalid.');
                    }

                    $stmt = $this->db->prepare('DELETE FROM sample_songs WHERE id = ? LIMIT 1');
                    $stmt->execute([$id]);
                    $message = 'Sample deleted.';
                }
            } catch (Throwable $e) {
                $error = 'Sample action failed: ' . $e->getMessage();
            }
        }

        $samples = [];
        if ($this->tableExists('sample_songs')) {
            try {
                $stmt = $this->db->query('SELECT * FROM sample_songs ORDER BY created_at DESC LIMIT 300');
                $samples = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            } catch (Throwable $e) {
                $samples = [];
            }
        }

        $view = 'samples';
        require_once __DIR__ . '/../../Views/admin/layout.php';
    }

    public function songs()
    {
        $this->checkAuth();

        $message = '';
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $action = trim((string) ($_POST['action'] ?? ''));
                $songId = (int) ($_POST['song_id'] ?? 0);

                if ($action === 'set_visibility' && $songId > 0) {
                    $isPublic = (int) ($_POST['is_public'] ?? 0) === 1 ? 1 : 0;
                    $stmt = $this->db->prepare('UPDATE user_songs SET is_public = ? WHERE id = ? LIMIT 1');
                    $stmt->execute([$isPublic, $songId]);
                    $message = 'Song visibility updated.';
                } elseif ($action === 'delete_song' && $songId > 0) {
                    if ($this->tableExists('song_likes')) {
                        $stmt = $this->db->prepare('DELETE FROM song_likes WHERE song_id = ?');
                        $stmt->execute([$songId]);
                    }
                    if ($this->tableExists('song_reviews')) {
                        $stmt = $this->db->prepare('DELETE FROM song_reviews WHERE song_id = ?');
                        $stmt->execute([$songId]);
                    }
                    $stmt = $this->db->prepare('DELETE FROM user_songs WHERE id = ? LIMIT 1');
                    $stmt->execute([$songId]);
                    $message = 'Song deleted.';
                }
            } catch (Throwable $e) {
                $error = 'Song action failed: ' . $e->getMessage();
            }
        }

        $visibility = strtolower(trim((string) ($_GET['visibility'] ?? 'all')));
        if (!in_array($visibility, ['all', 'public', 'private'], true)) {
            $visibility = 'all';
        }
        $search = trim((string) ($_GET['search'] ?? ''));

        $summary = [
            'total' => 0,
            'public' => 0,
            'private' => 0,
        ];

        try {
            $row = $this->db->query(
                "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN is_public = 1 THEN 1 ELSE 0 END) AS public_count,
                    SUM(CASE WHEN is_public = 0 THEN 1 ELSE 0 END) AS private_count
                 FROM user_songs"
            )->fetch(PDO::FETCH_ASSOC);
            $summary['total'] = (int) ($row['total'] ?? 0);
            $summary['public'] = (int) ($row['public_count'] ?? 0);
            $summary['private'] = (int) ($row['private_count'] ?? 0);
        } catch (Throwable $e) {
            // Keep page available.
        }

        $where = ['1=1'];
        $params = [];
        if ($visibility === 'public') {
            $where[] = 's.is_public = 1';
        } elseif ($visibility === 'private') {
            $where[] = 's.is_public = 0';
        }
        if ($search !== '') {
            $where[] = '(s.title LIKE ? OR s.style LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
            $searchLike = '%' . $search . '%';
            $params[] = $searchLike;
            $params[] = $searchLike;
            $params[] = $searchLike;
            $params[] = $searchLike;
        }

        $songs = [];
        try {
            $sql =
                "SELECT s.*, u.name AS user_name, u.email AS user_email,
                        COALESCE(sl.like_count, 0) AS like_count,
                        COALESCE(sr.review_count, 0) AS review_count,
                        COALESCE(s.download_count, 0) AS download_count
                 FROM user_songs s
                 LEFT JOIN users u ON u.id = s.user_id
                 LEFT JOIN (
                     SELECT song_id, COUNT(*) AS like_count
                     FROM song_likes
                     GROUP BY song_id
                 ) sl ON sl.song_id = s.id
                 LEFT JOIN (
                     SELECT song_id, COUNT(*) AS review_count
                     FROM song_reviews
                     GROUP BY song_id
                 ) sr ON sr.song_id = s.id
                 WHERE " . implode(' AND ', $where) . "
                 ORDER BY s.created_at DESC
                 LIMIT 400";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $songs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $songs = [];
        }

        $view = 'songs';
        require_once __DIR__ . '/../../Views/admin/layout.php';
    }

    public function playlists()
    {
        $this->checkAuth();

        require_once __DIR__ . '/../../Core/PlaylistService.php';

        $message = '';
        $error = '';

        try {
            PlaylistService::ensureSchema($this->db);
        } catch (Throwable $e) {
            $error = 'Playlist schema init failed: ' . $e->getMessage();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $action = trim((string) ($_POST['action'] ?? ''));
                if ($action === 'delete_playlist') {
                    $playlistId = (int) ($_POST['playlist_id'] ?? 0);
                    if ($playlistId <= 0) {
                        throw new Exception('Playlist id is invalid.');
                    }
                    PlaylistService::deletePlaylist($this->db, $playlistId, null, true);
                    $message = 'Playlist deleted.';
                }
            } catch (Throwable $e) {
                $error = 'Playlist action failed: ' . $e->getMessage();
            }
        }

        $search = trim((string) ($_GET['search'] ?? ''));
        $where = '1=1';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (p.name LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
            $searchLike = '%' . $search . '%';
            $params[] = $searchLike;
            $params[] = $searchLike;
            $params[] = $searchLike;
        }

        $summary = [
            'total_playlists' => 0,
            'total_songs' => 0,
            'users' => 0,
        ];

        try {
            $row = $this->db->query(
                "SELECT
                    COUNT(*) AS total_playlists,
                    COALESCE((SELECT COUNT(*) FROM playlist_songs), 0) AS total_songs,
                    COALESCE((SELECT COUNT(DISTINCT user_id) FROM playlists), 0) AS total_users
                 FROM playlists"
            )->fetch(PDO::FETCH_ASSOC);
            $summary['total_playlists'] = (int) ($row['total_playlists'] ?? 0);
            $summary['total_songs'] = (int) ($row['total_songs'] ?? 0);
            $summary['users'] = (int) ($row['total_users'] ?? 0);
        } catch (Throwable $e) {
            // Keep defaults.
        }

        $playlists = [];
        $playlistSongsMap = [];

        if ($this->tableExists('playlists')) {
            try {
                $sql =
                    "SELECT
                        p.*, u.name AS user_name, u.email AS user_email,
                        COUNT(ps.song_id) AS song_count,
                        COALESCE(MAX(CASE WHEN us.image_url IS NOT NULL AND us.image_url <> '' THEN us.image_url ELSE NULL END), p.thumbnail_url) AS thumbnail_url
                     FROM playlists p
                     LEFT JOIN users u ON u.id = p.user_id
                     LEFT JOIN playlist_songs ps ON ps.playlist_id = p.id
                     LEFT JOIN user_songs us ON us.id = ps.song_id
                     WHERE {$where}
                     GROUP BY p.id
                     ORDER BY p.updated_at DESC
                     LIMIT 300";
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
                $playlists = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

                $playlistIds = [];
                foreach ($playlists as $playlist) {
                    $playlistIds[] = (int) ($playlist['id'] ?? 0);
                }

                if (!empty($playlistIds)) {
                    $placeholders = implode(',', array_fill(0, count($playlistIds), '?'));
                    $songStmt = $this->db->prepare(
                        "SELECT
                            ps.playlist_id,
                            ps.position,
                            us.title,
                            COALESCE(u.name, 'OMU Studio') AS artist
                         FROM playlist_songs ps
                         INNER JOIN user_songs us ON us.id = ps.song_id
                         LEFT JOIN users u ON u.id = us.user_id
                         WHERE ps.playlist_id IN ({$placeholders})
                         ORDER BY ps.playlist_id ASC, ps.position ASC, ps.id ASC"
                    );
                    $songStmt->execute($playlistIds);
                    $songRows = $songStmt ? $songStmt->fetchAll(PDO::FETCH_ASSOC) : [];
                    foreach ($songRows as $songRow) {
                        $pid = (int) ($songRow['playlist_id'] ?? 0);
                        if ($pid <= 0) {
                            continue;
                        }
                        if (!isset($playlistSongsMap[$pid])) {
                            $playlistSongsMap[$pid] = [];
                        }
                        $playlistSongsMap[$pid][] = [
                            'title' => (string) ($songRow['title'] ?? ''),
                            'artist' => (string) ($songRow['artist'] ?? 'OMU Studio'),
                        ];
                    }
                }
            } catch (Throwable $e) {
                $playlists = [];
                $playlistSongsMap = [];
                if ($error === '') {
                    $error = 'Playlist list query failed: ' . $e->getMessage();
                }
            }
        }

        $view = 'playlists';
        require_once __DIR__ . '/../../Views/admin/layout.php';
    }

    public function legal()
    {
        $this->checkAuth();

        require_once __DIR__ . '/../../Core/Settings.php';

        $message = '';
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $action = trim((string) ($_POST['action'] ?? ''));
                if ($action === 'save_legal') {
                    $termsContent = (string) ($_POST['terms_content'] ?? '');
                    $privacyContent = (string) ($_POST['privacy_content'] ?? '');
                    Settings::set('TERMS_CONTENT', $termsContent, 'Terms content html');
                    Settings::set('PRIVACY_CONTENT', $privacyContent, 'Privacy content html');
                    $message = 'Legal documents saved.';
                }
            } catch (Throwable $e) {
                $error = 'Legal save failed: ' . $e->getMessage();
            }
        }

        $view = 'legal';
        require_once __DIR__ . '/../../Views/admin/layout.php';
    }

    public function studioModalNotice()
    {
        $this->checkAuth();

        require_once __DIR__ . '/../../Core/Settings.php';

        $message = '';
        $error = '';
        $maxSlides = self::STUDIO_MODAL_NOTICE_MAX_SLIDES;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $action = trim((string) ($_POST['action'] ?? ''));

                if ($action === 'save_studio_modal_notice') {
                    $snapshot = $this->getStudioModalNoticeSnapshot();

                    $enabled = isset($_POST['studio_modal_notice_enabled']) ? '1' : '0';
                    $showOnce = isset($_POST['studio_modal_notice_show_once']) ? '1' : '0';
                    $badge = trim((string) ($_POST['studio_modal_notice_badge'] ?? 'NEW'));
                    $title = trim((string) ($_POST['studio_modal_notice_title'] ?? ''));
                    $subtitle = trim((string) ($_POST['studio_modal_notice_subtitle'] ?? ''));
                    $body = trim((string) ($_POST['studio_modal_notice_body'] ?? ''));
                    $primaryLabel = trim((string) ($_POST['studio_modal_notice_primary_label'] ?? 'Explore now'));
                    $primaryUrl = trim((string) ($_POST['studio_modal_notice_primary_url'] ?? '/studio/'));
                    $secondaryLabel = trim((string) ($_POST['studio_modal_notice_secondary_label'] ?? 'Maybe later'));
                    $secondaryUrl = trim((string) ($_POST['studio_modal_notice_secondary_url'] ?? ''));
                    $startAt = trim((string) ($_POST['studio_modal_notice_start_at'] ?? ''));
                    $endAt = trim((string) ($_POST['studio_modal_notice_end_at'] ?? ''));

                    if ($title === '' || $body === '') {
                        throw new Exception('Title and body are required.');
                    }

                    $urlRows = $_POST['studio_modal_notice_slide_image_urls'] ?? [];
                    $detailRows = $_POST['studio_modal_notice_slide_details'] ?? [];
                    if (!is_array($urlRows)) {
                        $urlRows = [];
                    }
                    if (!is_array($detailRows)) {
                        $detailRows = [];
                    }

                    $uploadRows = $_FILES['studio_modal_notice_slide_uploads'] ?? null;
                    $rowCount = max(count($urlRows), count($detailRows));
                    if (is_array($uploadRows) && isset($uploadRows['name']) && is_array($uploadRows['name'])) {
                        $rowCount = max($rowCount, count($uploadRows['name']));
                    }
                    $rowCount = min($rowCount, $maxSlides);

                    $slides = [];
                    for ($i = 0; $i < $rowCount; $i++) {
                        $imageUrl = trim((string) ($urlRows[$i] ?? ''));
                        $detail = trim((string) ($detailRows[$i] ?? ''));

                        if (is_array($uploadRows) && isset($uploadRows['error'][$i]) && (int) $uploadRows['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                            $upload = [
                                'name' => (string) ($uploadRows['name'][$i] ?? ''),
                                'type' => (string) ($uploadRows['type'][$i] ?? ''),
                                'tmp_name' => (string) ($uploadRows['tmp_name'][$i] ?? ''),
                                'error' => (int) ($uploadRows['error'][$i] ?? UPLOAD_ERR_NO_FILE),
                                'size' => (int) ($uploadRows['size'][$i] ?? 0),
                            ];
                            $uploadedUrl = $this->moveUploadedAsset(
                                $upload,
                                '/uploads/admin/studio-notices',
                                ['jpg', 'jpeg', 'png', 'webp', 'gif'],
                                8 * 1024 * 1024
                            );
                            if ($uploadedUrl !== '') {
                                $imageUrl = $uploadedUrl;
                            }
                        }

                        if ($imageUrl === '' && $detail === '') {
                            continue;
                        }

                        $slides[] = [
                            'image_url' => $imageUrl,
                            'detail' => $detail,
                        ];
                    }

                    $slides = array_slice($slides, 0, $maxSlides);
                    $images = [];
                    foreach ($slides as $slide) {
                        $url = trim((string) ($slide['image_url'] ?? ''));
                        if ($url !== '') {
                            $images[] = $url;
                        }
                    }

                    $version = date('YmdHis');

                    Settings::set('STUDIO_MODAL_NOTICE_ENABLED', $enabled, 'Enable studio modal notice');
                    Settings::set('STUDIO_MODAL_NOTICE_SHOW_ONCE', $showOnce, 'Show notice once per version');
                    Settings::set('STUDIO_MODAL_NOTICE_BADGE', $badge, 'Notice badge');
                    Settings::set('STUDIO_MODAL_NOTICE_TITLE', $title, 'Notice title');
                    Settings::set('STUDIO_MODAL_NOTICE_SUBTITLE', $subtitle, 'Notice subtitle');
                    Settings::set('STUDIO_MODAL_NOTICE_BODY', $body, 'Notice body');
                    Settings::set('STUDIO_MODAL_NOTICE_PRIMARY_LABEL', $primaryLabel, 'Notice primary label');
                    Settings::set('STUDIO_MODAL_NOTICE_PRIMARY_URL', $primaryUrl, 'Notice primary URL');
                    Settings::set('STUDIO_MODAL_NOTICE_SECONDARY_LABEL', $secondaryLabel, 'Notice secondary label');
                    Settings::set('STUDIO_MODAL_NOTICE_SECONDARY_URL', $secondaryUrl, 'Notice secondary URL');
                    Settings::set('STUDIO_MODAL_NOTICE_START_AT', $startAt, 'Notice start datetime');
                    Settings::set('STUDIO_MODAL_NOTICE_END_AT', $endAt, 'Notice end datetime');
                    Settings::set('STUDIO_MODAL_NOTICE_MAX_SLIDES', (string) $maxSlides, 'Notice max slide count');
                    Settings::set('STUDIO_MODAL_NOTICE_SLIDES', json_encode($slides, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'Notice slide payload');
                    Settings::set('STUDIO_MODAL_NOTICE_IMAGES', json_encode($images, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'Notice legacy image list');
                    Settings::set('STUDIO_MODAL_NOTICE_IMAGE_URL', isset($images[0]) ? $images[0] : '', 'Notice legacy image url');
                    Settings::set('STUDIO_MODAL_NOTICE_VERSION', $version, 'Notice version');

                    $this->appendStudioModalNoticeChangeLog('update', 'Notice settings updated', $snapshot);
                    $message = 'Studio modal notice saved.';
                } elseif ($action === 'rollback_studio_modal_notice') {
                    $rollbackId = (int) ($_POST['rollback_log_id'] ?? 0);
                    if ($rollbackId <= 0) {
                        throw new Exception('Rollback log id is required.');
                    }

                    $logs = $this->getStudioModalNoticeChangeLogs();
                    $target = null;
                    foreach ($logs as $log) {
                        if ((int) ($log['id'] ?? 0) === $rollbackId) {
                            $target = $log;
                            break;
                        }
                    }

                    if (!is_array($target)) {
                        throw new Exception('Rollback target not found.');
                    }

                    $snapshot = $target['snapshot'] ?? null;
                    if (!is_array($snapshot) || empty($snapshot)) {
                        throw new Exception('Rollback snapshot is missing.');
                    }

                    foreach ($snapshot as $key => $value) {
                        Settings::set((string) $key, (string) $value, 'Studio modal notice rollback');
                    }
                    Settings::set('STUDIO_MODAL_NOTICE_VERSION', date('YmdHis'), 'Notice version');

                    $currentSnapshot = $this->getStudioModalNoticeSnapshot();
                    $this->appendStudioModalNoticeChangeLog('rollback', 'Rollback to log #' . $rollbackId, $currentSnapshot);
                    $message = 'Studio modal notice rolled back.';
                }
            } catch (Throwable $e) {
                $error = 'Studio modal notice save failed: ' . $e->getMessage();
            }
        }

        $studioModalNoticeEnabled = (string) Settings::get('STUDIO_MODAL_NOTICE_ENABLED', '0');
        $studioModalNoticeShowOnce = (string) Settings::get('STUDIO_MODAL_NOTICE_SHOW_ONCE', '0');
        $studioModalNoticeBadge = (string) Settings::get('STUDIO_MODAL_NOTICE_BADGE', 'NEW');
        $studioModalNoticeTitle = (string) Settings::get('STUDIO_MODAL_NOTICE_TITLE', '');
        $studioModalNoticeSubtitle = (string) Settings::get('STUDIO_MODAL_NOTICE_SUBTITLE', '');
        $studioModalNoticeBody = (string) Settings::get('STUDIO_MODAL_NOTICE_BODY', '');
        $studioModalNoticePrimaryLabel = (string) Settings::get('STUDIO_MODAL_NOTICE_PRIMARY_LABEL', 'Explore now');
        $studioModalNoticePrimaryUrl = (string) Settings::get('STUDIO_MODAL_NOTICE_PRIMARY_URL', '/studio/');
        $studioModalNoticeSecondaryLabel = (string) Settings::get('STUDIO_MODAL_NOTICE_SECONDARY_LABEL', 'Maybe later');
        $studioModalNoticeSecondaryUrl = (string) Settings::get('STUDIO_MODAL_NOTICE_SECONDARY_URL', '');
        $studioModalNoticeStartAt = (string) Settings::get('STUDIO_MODAL_NOTICE_START_AT', '');
        $studioModalNoticeEndAt = (string) Settings::get('STUDIO_MODAL_NOTICE_END_AT', '');
        $studioModalNoticeVersion = (string) Settings::get('STUDIO_MODAL_NOTICE_VERSION', date('YmdHis'));

        $studioModalNoticeMaxSlides = max(1, (int) Settings::get('STUDIO_MODAL_NOTICE_MAX_SLIDES', self::STUDIO_MODAL_NOTICE_MAX_SLIDES));
        $studioModalNoticeSlides = json_decode((string) Settings::get('STUDIO_MODAL_NOTICE_SLIDES', '[]'), true);
        if (!is_array($studioModalNoticeSlides)) {
            $studioModalNoticeSlides = [];
        }
        $studioModalNoticeSlides = array_slice($studioModalNoticeSlides, 0, $studioModalNoticeMaxSlides);

        $studioModalNoticeImages = json_decode((string) Settings::get('STUDIO_MODAL_NOTICE_IMAGES', '[]'), true);
        if (!is_array($studioModalNoticeImages)) {
            $studioModalNoticeImages = [];
        }
        if (empty($studioModalNoticeImages)) {
            foreach ($studioModalNoticeSlides as $slide) {
                $img = trim((string) ($slide['image_url'] ?? ''));
                if ($img !== '') {
                    $studioModalNoticeImages[] = $img;
                }
            }
        }

        $studioModalNoticeImageUrl = (string) Settings::get('STUDIO_MODAL_NOTICE_IMAGE_URL', '');
        if ($studioModalNoticeImageUrl === '' && !empty($studioModalNoticeImages)) {
            $studioModalNoticeImageUrl = (string) $studioModalNoticeImages[0];
        }

        $studioModalNoticeChangeLogs = $this->getStudioModalNoticeChangeLogs();

        $view = 'studio_modal_notice';
        require_once __DIR__ . '/../../Views/admin/layout.php';
    }

    private function tableExists(string $tableName): bool
    {
        if (!$this->db || $tableName === '') {
            return false;
        }
        try {
            $stmt = $this->db->prepare('SHOW TABLES LIKE ?');
            $stmt->execute([$tableName]);
            return (bool) $stmt->fetchColumn();
        } catch (Throwable $e) {
            return false;
        }
    }

    private function getTableColumns(string $tableName): array
    {
        if (!$this->db || $tableName === '') {
            return [];
        }
        try {
            $stmt = $this->db->query('SHOW COLUMNS FROM `' . str_replace('`', '', $tableName) . '`');
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            $columns = [];
            foreach ($rows as $row) {
                $field = (string) ($row['Field'] ?? '');
                if ($field !== '') {
                    $columns[$field] = $row;
                }
            }
            return $columns;
        } catch (Throwable $e) {
            return [];
        }
    }

    private function getSongEngagementStats(): array
    {
        if (!$this->db) {
            return [
                'total_songs' => 0,
                'public_songs' => 0,
                'total_likes' => 0,
                'likes_today' => 0,
                'total_reviews' => 0,
                'reviews_today' => 0,
                'avg_rating' => 0,
                'top_liked_songs' => [],
                'top_reviewed_songs' => [],
                'recent_reviews' => [],
            ];
        }

        $stats = [
            'total_songs' => 0,
            'public_songs' => 0,
            'total_likes' => 0,
            'likes_today' => 0,
            'total_reviews' => 0,
            'reviews_today' => 0,
            'avg_rating' => 0,
            'top_liked_songs' => [],
            'top_reviewed_songs' => [],
            'recent_reviews' => [],
        ];

        try {
            $row = $this->db->query(
                "SELECT
                    COUNT(*) AS total_songs,
                    SUM(CASE WHEN is_public = 1 THEN 1 ELSE 0 END) AS public_songs
                 FROM user_songs"
            )->fetch(PDO::FETCH_ASSOC);
            $stats['total_songs'] = (int) ($row['total_songs'] ?? 0);
            $stats['public_songs'] = (int) ($row['public_songs'] ?? 0);
        } catch (Throwable $e) {
            // ignore
        }

        if ($this->tableExists('song_likes')) {
            try {
                $stats['total_likes'] = (int) $this->db->query('SELECT COUNT(*) FROM song_likes')->fetchColumn();
                $stats['likes_today'] = (int) $this->db->query('SELECT COUNT(*) FROM song_likes WHERE DATE(created_at) = CURDATE()')->fetchColumn();
                $stmt = $this->db->query(
                    "SELECT s.title, u.name AS user_name, COUNT(sl.id) AS like_count
                     FROM song_likes sl
                     INNER JOIN user_songs s ON s.id = sl.song_id
                     LEFT JOIN users u ON u.id = s.user_id
                     GROUP BY s.id, s.title, u.name
                     ORDER BY like_count DESC
                     LIMIT 10"
                );
                $stats['top_liked_songs'] = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            } catch (Throwable $e) {
                // ignore
            }
        }

        if ($this->tableExists('song_reviews')) {
            try {
                $stats['total_reviews'] = (int) $this->db->query('SELECT COUNT(*) FROM song_reviews')->fetchColumn();
                $stats['reviews_today'] = (int) $this->db->query('SELECT COUNT(*) FROM song_reviews WHERE DATE(created_at) = CURDATE()')->fetchColumn();
                $avg = $this->db->query('SELECT AVG(rating) FROM song_reviews')->fetchColumn();
                $stats['avg_rating'] = $avg !== false ? (float) $avg : 0;

                $stmt = $this->db->query(
                    "SELECT s.title, u.name AS user_name, COUNT(sr.id) AS review_count, ROUND(AVG(sr.rating), 2) AS avg_rating
                     FROM song_reviews sr
                     INNER JOIN user_songs s ON s.id = sr.song_id
                     LEFT JOIN users u ON u.id = s.user_id
                     GROUP BY s.id, s.title, u.name
                     ORDER BY review_count DESC, avg_rating DESC
                     LIMIT 10"
                );
                $stats['top_reviewed_songs'] = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

                $stmt = $this->db->query(
                    "SELECT sr.content, sr.rating, sr.created_at, s.title AS song_title, ru.name AS reviewer_name
                     FROM song_reviews sr
                     INNER JOIN user_songs s ON s.id = sr.song_id
                     LEFT JOIN users ru ON ru.id = sr.user_id
                     ORDER BY sr.created_at DESC
                     LIMIT 20"
                );
                $stats['recent_reviews'] = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            } catch (Throwable $e) {
                // ignore
            }
        }

        return $stats;
    }

    private function getGenerationAnalyticsStats(): array
    {
        $stats = [
            'total_requests_30d' => 0,
            'completed_30d' => 0,
            'failed_30d' => 0,
            'success_rate_30d' => 0,
            'avg_latency_seconds' => 0,
            'avg_song_count' => 0,
            'by_kind' => [],
            'top_categories' => [],
        ];

        if (!$this->db) {
            return $stats;
        }

        try {
            $row = $this->db->query(
                "SELECT COUNT(*) AS total
                 FROM user_songs
                 WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
            )->fetch(PDO::FETCH_ASSOC);
            $total = (int) ($row['total'] ?? 0);
            $stats['total_requests_30d'] = $total;
            $stats['completed_30d'] = $total;
            $stats['failed_30d'] = 0;
            $stats['success_rate_30d'] = $total > 0 ? 100.0 : 0.0;
            $stats['avg_song_count'] = $total > 0 ? 1.0 : 0.0;

            if ($total > 0) {
                $stats['by_kind'][] = [
                    'creation_kind' => 'theme',
                    'requests' => $total,
                    'success_rate' => 100.0,
                    'avg_latency' => 0.0,
                ];
            }
        } catch (Throwable $e) {
            // keep defaults
        }

        return $stats;
    }

    private function moveUploadedAsset(array $file, string $targetDirWebPath, array $allowedExtensions = [], int $maxBytes = 0): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new Exception('Upload failed with code ' . $error);
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $originalName = (string) ($file['name'] ?? '');
        $size = (int) ($file['size'] ?? 0);

        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new Exception('Uploaded file is invalid.');
        }
        if ($maxBytes > 0 && $size > $maxBytes) {
            throw new Exception('Uploaded file is too large.');
        }

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!empty($allowedExtensions) && !in_array($ext, $allowedExtensions, true)) {
            throw new Exception('File extension is not allowed.');
        }
        if ($ext === '') {
            $ext = 'bin';
        }

        $safeDirWeb = '/' . trim(str_replace('\\', '/', $targetDirWebPath), '/');
        $targetDirFs = realpath(__DIR__ . '/../../..');
        if ($targetDirFs === false) {
            throw new Exception('Server path resolution failed.');
        }

        $fullDir = $targetDirFs . str_replace('/', DIRECTORY_SEPARATOR, $safeDirWeb);
        if (!is_dir($fullDir) && !mkdir($fullDir, 0775, true) && !is_dir($fullDir)) {
            throw new Exception('Failed to create upload directory.');
        }

        $basename = date('YmdHis') . '_' . bin2hex(random_bytes(6));
        $filename = $basename . '.' . $ext;
        $dest = rtrim($fullDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($tmpName, $dest)) {
            throw new Exception('Failed to move uploaded file.');
        }

        return $safeDirWeb . '/' . $filename;
    }

    private function getStudioModalNoticeSnapshot(): array
    {
        require_once __DIR__ . '/../../Core/Settings.php';

        $keys = [
            'STUDIO_MODAL_NOTICE_ENABLED',
            'STUDIO_MODAL_NOTICE_SHOW_ONCE',
            'STUDIO_MODAL_NOTICE_BADGE',
            'STUDIO_MODAL_NOTICE_TITLE',
            'STUDIO_MODAL_NOTICE_SUBTITLE',
            'STUDIO_MODAL_NOTICE_BODY',
            'STUDIO_MODAL_NOTICE_PRIMARY_LABEL',
            'STUDIO_MODAL_NOTICE_PRIMARY_URL',
            'STUDIO_MODAL_NOTICE_SECONDARY_LABEL',
            'STUDIO_MODAL_NOTICE_SECONDARY_URL',
            'STUDIO_MODAL_NOTICE_START_AT',
            'STUDIO_MODAL_NOTICE_END_AT',
            'STUDIO_MODAL_NOTICE_MAX_SLIDES',
            'STUDIO_MODAL_NOTICE_SLIDES',
            'STUDIO_MODAL_NOTICE_IMAGES',
            'STUDIO_MODAL_NOTICE_IMAGE_URL',
            'STUDIO_MODAL_NOTICE_VERSION',
        ];

        $snapshot = [];
        foreach ($keys as $key) {
            $snapshot[$key] = (string) Settings::get($key, '');
        }

        return $snapshot;
    }

    private function getStudioModalNoticeChangeLogs(): array
    {
        require_once __DIR__ . '/../../Core/Settings.php';

        $raw = (string) Settings::get('STUDIO_MODAL_NOTICE_CHANGE_LOGS', '[]');
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $logs = [];
        foreach ($decoded as $row) {
            if (!is_array($row)) {
                continue;
            }
            $logs[] = [
                'id' => (int) ($row['id'] ?? 0),
                'action' => (string) ($row['action'] ?? ''),
                'note' => (string) ($row['note'] ?? ''),
                'admin_email' => (string) ($row['admin_email'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'snapshot' => is_array($row['snapshot'] ?? null) ? $row['snapshot'] : [],
            ];
        }

        usort($logs, static function (array $a, array $b): int {
            return (int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0);
        });

        return array_slice($logs, 0, 20);
    }

    private function appendStudioModalNoticeChangeLog(string $action, string $note, array $snapshot): void
    {
        require_once __DIR__ . '/../../Core/Settings.php';

        $logs = $this->getStudioModalNoticeChangeLogs();
        $maxId = 0;
        foreach ($logs as $log) {
            $maxId = max($maxId, (int) ($log['id'] ?? 0));
        }

        $logs[] = [
            'id' => $maxId + 1,
            'action' => $action,
            'note' => $note,
            'admin_email' => (string) ($_SESSION['admin_email'] ?? ''),
            'created_at' => date('Y-m-d H:i:s'),
            'snapshot' => $snapshot,
        ];

        usort($logs, static function (array $a, array $b): int {
            return (int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0);
        });

        $logs = array_slice($logs, 0, 20);
        Settings::set('STUDIO_MODAL_NOTICE_CHANGE_LOGS', json_encode($logs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'Studio modal notice change logs');
    }
}
