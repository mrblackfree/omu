<?php
/**
 * OMU Studio - Pricing Page
 * Credit packs and subscription payment page
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_logged_in'])) {
    header('Location: /omu-admin/?page=login&redirect=' . urlencode('/studio/pricing.php'));
    exit;
}

require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../public/includes/seo_meta.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Settings.php';
require_once __DIR__ . '/../app/Core/SubscriptionService.php';
require_once __DIR__ . '/includes/studio_layout.php';

if (!function_exists('pricing_h')) {
    function pricing_h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('pricing_payment_user_token_secret')) {
    function pricing_payment_user_token_secret(): string
    {
        $secret = trim((string) Settings::get('PAYMENT_USER_TOKEN_SECRET', ''));
        if ($secret !== '') {
            return $secret;
        }

        $secret = trim((string) (getenv('APP_KEY') ?: getenv('SESSION_SECRET') ?: ''));
        if ($secret !== '') {
            return $secret;
        }

        return 'omu-payment-user-token-fallback';
    }
}

if (!function_exists('pricing_payment_user_token')) {
    function pricing_payment_user_token(int $userId): string
    {
        if ($userId <= 0) {
            return '';
        }

        return hash_hmac('sha256', 'pay-user:' . $userId, pricing_payment_user_token_secret());
    }
}

$userId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
$userEmail = (string) ($_SESSION['user_email'] ?? $_SESSION['admin_user_email'] ?? $_SESSION['admin_email'] ?? '');
$userName = (string) ($_SESSION['user_name'] ?? $_SESSION['admin_user_name'] ?? $_SESSION['admin_name'] ?? '사용자');
$isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

$user = [];
$userCredits = 0;
$benefits = SubscriptionService::getDefaultBenefits();
$creditPlans = [];
$subscriptionPlans = [];

try {
    $db = Database::getInstance()->getConnection();

    if ($userId > 0) {
        $stmt = $db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    if (empty($user) && $userEmail !== '') {
        $stmt = $db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$userEmail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        if (!empty($user['id'])) {
            $userId = (int) $user['id'];
            $_SESSION['admin_user_id'] = $userId;
        }
    }

    if (!empty($user)) {
        $userName = (string) ($user['name'] ?? $userName);
        $userEmail = (string) ($user['email'] ?? $userEmail);
        $userCredits = (int) ($user['credits'] ?? 0);
    }

    if ($userId > 0) {
        $benefits = SubscriptionService::getUserBenefits($db, $userId, false);
    }

    $catalog = SubscriptionService::getPlanCatalog();
    foreach ($catalog as $plan) {
        if (empty($plan['is_active'])) {
            continue;
        }

        $type = strtolower(trim((string) ($plan['type'] ?? 'credit_pack')));
        if ($type === 'subscription') {
            $subscriptionPlans[] = $plan;
        } else {
            $creditPlans[] = $plan;
        }
    }

    usort($creditPlans, static function (array $a, array $b): int {
        return (int) ($a['amount'] ?? 0) <=> (int) ($b['amount'] ?? 0);
    });

    usort($subscriptionPlans, static function (array $a, array $b): int {
        return (int) ($a['amount'] ?? 0) <=> (int) ($b['amount'] ?? 0);
    });
} catch (Throwable $e) {
    // Keep page rendering even if DB/read fails.
}

$pgProvider = strtolower(trim((string) Settings::get('PG_PROVIDER', 'toss')));
if (!in_array($pgProvider, ['toss', 'nice'], true)) {
    $pgProvider = 'toss';
}

$tossClientKey = (string) Settings::get('TOSS_CLIENT_KEY', getenv('TOSS_CLIENT_KEY') ?: '');
$niceClientKey = (string) Settings::get('NICE_CLIENT_KEY', getenv('NICE_CLIENT_KEY') ?: '');

$paymentUserId = $userId > 0 ? $userId : 0;
$paymentUserToken = $paymentUserId > 0 ? pricing_payment_user_token($paymentUserId) : '';
$currentPlanKey = (string) ($benefits['plan_key'] ?? 'free');
$isSubscriptionActive = !empty($benefits['is_subscription_active']);

$success = isset($_GET['success']) && (string) $_GET['success'] === '1';
$successPlan = trim((string) ($_GET['plan'] ?? ''));
$successCredits = (int) ($_GET['credits'] ?? 0);
$errorMessage = trim((string) ($_GET['error'] ?? ''));

$initialTab = $isSubscriptionActive ? 'subscription' : 'credit';
if (isset($_GET['tab']) && $_GET['tab'] === 'subscription') {
    $initialTab = 'subscription';
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo omu_render_seo_meta(['title' => '크레딧 충전 - OMU Studio']); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php if ($pgProvider === 'toss'): ?>
    <script src="https://js.tosspayments.com/v1"></script>
    <?php endif; ?>
    <?php if ($pgProvider === 'nice'): ?>
    <script src="https://pay.nicepay.co.kr/v1/js/"></script>
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="/images/omu-logo.png">
    <style>
        * { font-family: 'Outfit', sans-serif; }
        body { background: #09090b; color: #fff; }

        .plan-card {
            transition: transform .22s ease, border-color .22s ease, box-shadow .22s ease;
        }
        .plan-card:hover {
            transform: translateY(-4px);
            border-color: rgba(192, 132, 252, .55);
        }
        .plan-card.active {
            border-color: rgba(168, 85, 247, .85) !important;
            box-shadow: 0 26px 70px rgba(139, 92, 246, .28), 0 0 0 1px rgba(192, 132, 252, .28) inset;
            transform: translateY(-2px) scale(1.01);
        }
        .plan-badge {
            box-shadow: 0 10px 24px rgba(0,0,0,.28);
        }

        .pricing-tab.active {
            background: rgba(24, 24, 27, 0.9);
            color: #fff;
            border-color: rgba(168, 85, 247, .5);
        }

        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #09090b; }
        ::-webkit-scrollbar-thumb { background: #27272a; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #3f3f46; }
    </style>
</head>
<body class="min-h-screen">
<?php
studio_render_desktop_sidebar([
    'active' => '',
    'userName' => $userName,
    'profileImage' => $user['profile_image'] ?? '',
    'userCredits' => $userCredits,
    'isAdmin' => $isAdmin,
    'showUser' => true,
    'logoutUrl' => '/api/auth/logout.php?redirect=/',
]);
studio_render_mobile_shell([
    'active' => '',
    'userName' => $userName,
    'profileImage' => $user['profile_image'] ?? '',
    'userCredits' => $userCredits,
    'isAdmin' => $isAdmin,
    'showUser' => true,
    'logoutUrl' => '/api/auth/logout.php?redirect=/',
]);
?>

<main class="lg:ml-64 min-h-screen pt-14 lg:pt-0">
    <div class="p-4 lg:p-8">
        <div class="max-w-7xl mx-auto">
            <div class="relative mb-8 overflow-hidden rounded-3xl border border-zinc-700/50 bg-[linear-gradient(120deg,rgba(254,205,211,0.2),rgba(15,23,42,0.92),rgba(191,219,254,0.24))]">
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_18%_20%,rgba(253,230,138,0.2),transparent_48%),radial-gradient(circle_at_82%_24%,rgba(196,181,253,0.24),transparent_52%)]"></div>
                <div class="relative px-6 lg:px-10 py-7 lg:py-10">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-rose-300 to-sky-300 flex items-center justify-center shadow-lg shadow-rose-300/30 ring-1 ring-white/20 flex-shrink-0">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a5 5 0 00-10 0v2M5 11h14l-1 9H6l-1-9zm4 4h.01M15 15h.01"/>
                                </svg>
                            </div>
                            <div>
                                <h1 class="text-2xl lg:text-3xl font-bold tracking-tight">크레딧 충전 · 정기 구독</h1>
                                <p class="mt-1 text-sm text-zinc-200/90">원하는 플랜을 바로 결제하고 즉시 크레딧을 반영하세요.</p>
                                <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                                    <span class="px-2.5 py-1 rounded-full bg-rose-200/30 text-rose-100 border border-rose-200/50">즉시 결제</span>
                                    <span class="px-2.5 py-1 rounded-full bg-sky-200/30 text-sky-100 border border-sky-200/50">정기 구독</span>
                                    <span class="px-2.5 py-1 rounded-full bg-amber-200/20 text-amber-100 border border-amber-200/40">안전한 승인 처리</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 lg:gap-4">
                            <button onclick="toggleNotificationBox()"
                                class="notif-trigger hidden lg:flex group relative items-center gap-3 px-4 py-2.5 rounded-2xl bg-zinc-900/70 border border-zinc-700/60 hover:bg-zinc-800/70 transition shadow-[0_8px_20px_rgba(0,0,0,0.35)]">
                                <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-white/5 border border-white/10">
                                    <svg class="w-5 h-5 text-zinc-300 group-hover:text-white transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                    </svg>
                                </span>
                                <div class="flex flex-col leading-tight">
                                    <span class="text-[10px] uppercase tracking-[0.2em] text-zinc-500">Inbox</span>
                                    <span class="text-sm font-semibold text-zinc-100 group-hover:text-white transition">메세지함</span>
                                </div>
                                <span id="notifBadgeDesktop" class="ml-auto text-[11px] font-semibold px-2.5 py-1 rounded-full bg-rose-500/20 text-rose-100 border border-rose-300/40 hidden">0</span>
                            </button>

                            <div class="rounded-2xl border border-zinc-700/70 bg-zinc-900/60 px-4 py-3 text-right min-w-[170px]">
                                <p class="text-[11px] uppercase tracking-[0.14em] text-zinc-500">현재 보유 크레딧</p>
                                <p class="text-xl font-bold text-white mt-0.5" id="pricingCreditsValue"><?php echo number_format($userCredits); ?></p>
                                <p class="text-[11px] text-zinc-400 mt-1">현재 플랜: <?php echo pricing_h($benefits['plan_name'] ?? 'Free'); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 inline-flex items-center gap-2 rounded-xl border border-zinc-700/70 bg-zinc-900/50 p-1">
                        <button type="button" class="pricing-tab px-4 py-2 rounded-lg border border-transparent text-sm font-semibold text-zinc-300 hover:text-white transition" data-pricing-tab="credit">크레딧 충전</button>
                        <button type="button" class="pricing-tab px-4 py-2 rounded-lg border border-transparent text-sm font-semibold text-zinc-300 hover:text-white transition" data-pricing-tab="subscription">정기 구독</button>
                    </div>
                </div>
            </div>

            <?php if ($success): ?>
            <div class="mb-5 rounded-2xl border border-emerald-300/40 bg-emerald-500/15 p-4 text-emerald-50">
                <p class="text-sm font-semibold">결제가 완료되었습니다.</p>
                <p class="text-xs mt-1 text-emerald-100/90">
                    플랜: <strong><?php echo pricing_h($successPlan !== '' ? $successPlan : '결제 완료'); ?></strong>
                    <?php if ($successCredits > 0): ?> · 지급 크레딧: <strong><?php echo number_format($successCredits); ?></strong><?php endif; ?>
                </p>
            </div>
            <?php endif; ?>

            <?php if ($errorMessage !== ''): ?>
            <div class="mb-5 rounded-2xl border border-rose-300/40 bg-rose-500/15 p-4 text-rose-100">
                <p class="text-sm font-semibold">결제 처리 중 오류가 발생했습니다.</p>
                <p class="text-xs mt-1 text-rose-100/90"><?php echo pricing_h($errorMessage); ?></p>
            </div>
            <?php endif; ?>

            <section data-plan-panel="credit" class="space-y-4">
                <?php if (empty($creditPlans)): ?>
                <div class="rounded-2xl border border-zinc-800 bg-zinc-900/50 p-8 text-center text-zinc-400">
                    현재 구매 가능한 크레딧 플랜이 없습니다.
                </div>
                <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 lg:gap-5">
                    <?php foreach ($creditPlans as $idx => $plan):
                        $slug = (string) ($plan['slug'] ?? '');
                        $planName = (string) ($plan['name'] ?? '크레딧 플랜');
                        $amount = (int) ($plan['amount'] ?? 0);
                        $credits = (int) ($plan['credits'] ?? 0);
                        $badge = trim((string) ($plan['badge'] ?? ''));
                        $subtitle = trim((string) ($plan['subtitle'] ?? ''));
                        $description = trim((string) ($plan['description'] ?? ''));
                        $features = is_array($plan['features'] ?? null) ? $plan['features'] : [];
                        $isPrimary = $idx === 1 || $badge === 'BEST';
                    ?>
                    <article class="plan-card rounded-3xl border <?php echo $isPrimary ? 'border-violet-400/45 bg-gradient-to-b from-violet-500/15 to-zinc-900/80' : 'border-zinc-800 bg-zinc-900/70'; ?> p-6" data-plan-card>
                        <div class="flex items-start justify-between gap-3 mb-4">
                            <div>
                                <h3 class="text-xl font-bold text-white"><?php echo pricing_h($planName); ?></h3>
                                <?php if ($subtitle !== ''): ?><p class="text-xs text-zinc-400 mt-1"><?php echo pricing_h($subtitle); ?></p><?php endif; ?>
                            </div>
                            <?php if ($badge !== ''): ?>
                            <span class="plan-badge px-2.5 py-1 rounded-full text-[11px] font-bold border border-amber-300/50 bg-amber-300/20 text-amber-100"><?php echo pricing_h($badge); ?></span>
                            <?php endif; ?>
                        </div>

                        <p class="text-3xl font-extrabold tracking-tight mb-1"><?php echo number_format($amount); ?><span class="text-base font-semibold text-zinc-300 ml-1">원</span></p>
                        <p class="text-sm text-zinc-300 mb-4">즉시 <strong class="text-white"><?php echo number_format($credits); ?> 크레딧</strong> 지급</p>

                        <?php if ($description !== ''): ?>
                        <p class="text-xs text-zinc-400 leading-relaxed mb-4"><?php echo pricing_h($description); ?></p>
                        <?php endif; ?>

                        <ul class="space-y-2 mb-6 text-sm text-zinc-200">
                            <li class="flex items-center gap-2"><span class="text-emerald-300">✓</span><span>즉시 충전</span></li>
                            <?php foreach ($features as $feature): ?>
                            <li class="flex items-center gap-2"><span class="text-emerald-300">✓</span><span><?php echo pricing_h($feature); ?></span></li>
                            <?php endforeach; ?>
                        </ul>

                        <button
                            type="button"
                            class="w-full py-3 rounded-xl font-semibold text-sm transition <?php echo $isPrimary ? 'bg-gradient-to-r from-violet-500 to-fuchsia-500 text-white hover:opacity-95 shadow-lg shadow-violet-500/30' : 'bg-zinc-800 text-white hover:bg-zinc-700'; ?>"
                            data-plan-pay
                            data-plan-slug="<?php echo pricing_h($slug); ?>"
                            data-plan-type="credit_pack"
                            data-plan-name="<?php echo pricing_h($planName); ?>"
                            data-plan-amount="<?php echo $amount; ?>"
                        >
                            결제하기
                        </button>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>

            <section data-plan-panel="subscription" class="space-y-4 hidden">
                <?php if (empty($subscriptionPlans)): ?>
                <div class="rounded-2xl border border-zinc-800 bg-zinc-900/50 p-8 text-center text-zinc-400">
                    현재 이용 가능한 정기 구독 플랜이 없습니다.
                </div>
                <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 lg:gap-5">
                    <?php foreach ($subscriptionPlans as $idx => $plan):
                        $slug = (string) ($plan['slug'] ?? '');
                        $planName = (string) ($plan['name'] ?? '정기 구독');
                        $amount = (int) ($plan['amount'] ?? 0);
                        $monthlyCredits = (int) ($plan['monthly_credits'] ?? $plan['credits'] ?? 0);
                        $badge = trim((string) ($plan['badge'] ?? ''));
                        $subtitle = trim((string) ($plan['subtitle'] ?? ''));
                        $description = trim((string) ($plan['description'] ?? ''));
                        $features = is_array($plan['features'] ?? null) ? $plan['features'] : [];
                        $isCurrent = ($isSubscriptionActive && $currentPlanKey === $slug);
                        $isPrimary = $isCurrent || $badge === 'PREMIUM' || ($idx === 1 && !$isCurrent);
                    ?>
                    <article class="plan-card rounded-3xl border <?php echo $isPrimary ? 'border-cyan-300/45 bg-gradient-to-b from-cyan-500/15 to-zinc-900/80' : 'border-zinc-800 bg-zinc-900/70'; ?> p-6" data-plan-card>
                        <div class="flex items-start justify-between gap-3 mb-4">
                            <div>
                                <h3 class="text-xl font-bold text-white"><?php echo pricing_h($planName); ?></h3>
                                <?php if ($subtitle !== ''): ?><p class="text-xs text-zinc-400 mt-1"><?php echo pricing_h($subtitle); ?></p><?php endif; ?>
                            </div>
                            <div class="flex items-center gap-2">
                                <?php if ($badge !== ''): ?>
                                <span class="plan-badge px-2.5 py-1 rounded-full text-[11px] font-bold border border-cyan-300/50 bg-cyan-300/20 text-cyan-100"><?php echo pricing_h($badge); ?></span>
                                <?php endif; ?>
                                <?php if ($isCurrent): ?>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border border-emerald-300/55 bg-emerald-300/20 text-emerald-100">이용중</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <p class="text-3xl font-extrabold tracking-tight mb-1"><?php echo number_format($amount); ?><span class="text-base font-semibold text-zinc-300 ml-1">원/월</span></p>
                        <p class="text-sm text-zinc-300 mb-4">매월 <strong class="text-white"><?php echo number_format($monthlyCredits); ?> 크레딧</strong> 자동 지급</p>

                        <?php if ($description !== ''): ?>
                        <p class="text-xs text-zinc-400 leading-relaxed mb-4"><?php echo pricing_h($description); ?></p>
                        <?php endif; ?>

                        <ul class="space-y-2 mb-6 text-sm text-zinc-200">
                            <li class="flex items-center gap-2"><span class="text-emerald-300">✓</span><span>매월 자동 충전</span></li>
                            <?php foreach ($features as $feature): ?>
                            <li class="flex items-center gap-2"><span class="text-emerald-300">✓</span><span><?php echo pricing_h($feature); ?></span></li>
                            <?php endforeach; ?>
                        </ul>

                        <button
                            type="button"
                            class="w-full py-3 rounded-xl font-semibold text-sm transition <?php echo $isPrimary ? 'bg-gradient-to-r from-cyan-500 to-blue-500 text-white hover:opacity-95 shadow-lg shadow-cyan-500/30' : 'bg-zinc-800 text-white hover:bg-zinc-700'; ?>"
                            data-plan-pay
                            data-plan-slug="<?php echo pricing_h($slug); ?>"
                            data-plan-type="subscription"
                            data-plan-name="<?php echo pricing_h($planName); ?>"
                            data-plan-amount="<?php echo $amount; ?>"
                        >
                            결제하기
                        </button>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</main>

<script>
(function () {
    const provider = <?php echo json_encode($pgProvider, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const tossClientKey = <?php echo json_encode($tossClientKey, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const niceClientKey = <?php echo json_encode($niceClientKey, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const paymentUserId = <?php echo (int) $paymentUserId; ?>;
    const paymentUserToken = <?php echo json_encode($paymentUserToken, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const initialTab = <?php echo json_encode($initialTab, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const userName = <?php echo json_encode($userName, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const userEmail = <?php echo json_encode($userEmail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

    function createOrderId(planKey) {
        const rand = Math.random().toString(36).slice(2, 10).toUpperCase();
        const time = Date.now().toString(36).toUpperCase();
        return `OMU-${planKey}-${time}-${rand}`.slice(0, 60);
    }

    function callbackUrl(action, planKey) {
        const query = new URLSearchParams({ action, plan: planKey });
        if (paymentUserId > 0 && paymentUserToken) {
            query.set('uid', String(paymentUserId));
            query.set('ut', String(paymentUserToken));
        }
        return `${window.location.origin}/api/payment.php?${query.toString()}`;
    }

    function setActiveCard(buttonEl) {
        document.querySelectorAll('[data-plan-card]').forEach((card) => card.classList.remove('active'));
        const card = buttonEl ? buttonEl.closest('[data-plan-card]') : null;
        if (card) card.classList.add('active');
    }

    function switchTab(tab) {
        document.querySelectorAll('[data-pricing-tab]').forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.pricingTab === tab);
        });
        document.querySelectorAll('[data-plan-panel]').forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.planPanel !== tab);
        });
    }

    function showPayError(message) {
        window.alert(message || '결제 준비 중 오류가 발생했습니다.');
    }

    async function payWithToss(plan) {
        if (!tossClientKey) {
            showPayError('Toss Client Key가 설정되지 않았습니다. 관리자에게 문의해 주세요.');
            return;
        }

        if (typeof window.TossPayments !== 'function') {
            showPayError('Toss 결제 모듈 로딩에 실패했습니다.');
            return;
        }

        const orderId = createOrderId(plan.slug);
        const toss = window.TossPayments(tossClientKey);

        try {
            await toss.requestPayment('카드', {
                amount: plan.amount,
                orderId,
                orderName: `${plan.name} 결제`,
                customerName: userName || 'OMU 회원',
                customerEmail: userEmail || undefined,
                successUrl: callbackUrl('success', plan.slug),
                failUrl: callbackUrl('fail', plan.slug),
            });
        } catch (err) {
            if (err && err.message) {
                showPayError(err.message);
            }
        }
    }

    function payWithNice(plan) {
        if (!niceClientKey) {
            showPayError('NICE Client Key가 설정되지 않았습니다. 관리자에게 문의해 주세요.');
            return;
        }

        if (!window.AUTHNICE || typeof window.AUTHNICE.requestPay !== 'function') {
            showPayError('NICE 결제 모듈 로딩에 실패했습니다.');
            return;
        }

        const orderId = createOrderId(plan.slug);

        window.AUTHNICE.requestPay({
            clientId: niceClientKey,
            method: 'card',
            orderId,
            amount: plan.amount,
            goodsName: `${plan.name} 결제`,
            returnUrl: callbackUrl('nice_return', plan.slug),
            fnError: function (result) {
                const msg = (result && (result.errorMsg || result.message)) || '결제창 실행 중 오류가 발생했습니다.';
                showPayError(msg);
            },
        });
    }

    function requestPaymentFromButton(button) {
        const amount = Number(button.dataset.planAmount || 0);
        const slug = String(button.dataset.planSlug || '');
        const name = String(button.dataset.planName || '플랜');
        if (!slug || !amount || amount < 0) {
            showPayError('플랜 정보가 올바르지 않습니다.');
            return;
        }

        const plan = { slug, name, amount };
        setActiveCard(button);

        if (provider === 'nice') {
            payWithNice(plan);
            return;
        }
        payWithToss(plan);
    }

    document.querySelectorAll('[data-pricing-tab]').forEach((btn) => {
        btn.addEventListener('click', function () {
            switchTab(btn.dataset.pricingTab || 'credit');
        });
    });

    document.querySelectorAll('[data-plan-pay]').forEach((btn) => {
        btn.addEventListener('click', function () {
            requestPaymentFromButton(btn);
        });
    });

    switchTab(initialTab === 'subscription' ? 'subscription' : 'credit');
})();
</script>

<?php include_once __DIR__ . '/../public/includes/site_footer.php'; ?>
<?php include_once __DIR__ . '/../public/includes/player.php'; ?>
<?php include_once __DIR__ . '/includes/notification_ui.php'; ?>
</body>
</html>
