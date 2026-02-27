<?php
/**
 * OMU - Unified Payment Handler
 * 
 * Toss Payments: Standard redirect flow
 * NICE Payments: JS SDK (AUTHNICE.requestPay) + Server Approval (Basic Auth)
 *   - ?롪퍒??節뤵럶??筌뤾쑴理???returnUrl??POST ??tid???獄???API ?筌뤾쑵??
 *   - Authorization: Basic Base64(clientKey:secretKey)
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Settings.php';
require_once __DIR__ . '/../app/Core/EmailService.php';
require_once __DIR__ . '/../app/Core/SubscriptionService.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'success':
        handleTossPaymentSuccess();
        break;
    case 'fail':
        handlePaymentFail();
        break;
    case 'confirm':
        handleTossPaymentSuccess();
        break;
    case 'webhook':
        handleWebhook();
        break;
    case 'nice_return':
        handleNiceReturn();
        break;
    default:
        jsonResponse(['success' => false, 'error' => 'Invalid action'], 400);
}

/* ???? Plans & Helpers ???? */

function getPlans(): array
{
    return SubscriptionService::getPlanCatalog();
}

function getCurrentUserId(): ?int
{
    $id = $_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? null;
    if ($id === null || $id === '') {
        return null;
    }
    return (int) $id;
}

function getPaymentUserTokenSecret(): string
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

function resolvePaymentUserId(): ?int
{
    $sessionUserId = getCurrentUserId();
    if ($sessionUserId !== null && $sessionUserId > 0) {
        return $sessionUserId;
    }

    $uidRaw = $_GET['uid'] ?? $_POST['uid'] ?? '';
    $token = trim((string) ($_GET['ut'] ?? $_POST['ut'] ?? ''));
    $uid = (int) $uidRaw;
    if ($uid <= 0 || $token === '') {
        return null;
    }

    $expected = hash_hmac('sha256', 'pay-user:' . $uid, getPaymentUserTokenSecret());
    if (!hash_equals($expected, $token)) {
        return null;
    }

    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT id, name, email, credits, profile_image FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$uid]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            // Rehydrate minimal user session when callback arrives without session cookie.
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = (string) ($user['name'] ?? '');
            $_SESSION['user_email'] = (string) ($user['email'] ?? '');
            $_SESSION['user_credits'] = (int) ($user['credits'] ?? 0);
            if (!empty($user['profile_image'])) {
                $_SESSION['user_profile_image'] = (string) $user['profile_image'];
            }
            return $uid;
        }
    } catch (Throwable $e) {
        return null;
    }

    return null;
}

function getPaymentSettings(): array
{
    $provider = strtolower((string) Settings::get('PG_PROVIDER', 'toss'));
    if (!in_array($provider, ['toss', 'nice'], true)) {
        $provider = 'toss';
    }

    return [
        'provider' => $provider,
        'toss_secret_key' => (string) Settings::get('TOSS_SECRET_KEY', getenv('TOSS_SECRET_KEY') ?: ''),
        'nice_client_key' => (string) Settings::get('NICE_CLIENT_KEY', getenv('NICE_CLIENT_KEY') ?: ''),
        'nice_secret_key' => (string) Settings::get('NICE_SECRET_KEY', getenv('NICE_SECRET_KEY') ?: ''),
    ];
}

/* ???? Toss Payments ???? */

function handleTossPaymentSuccess(): void
{
    $settings = getPaymentSettings();
    $tossSecretKey = $settings['toss_secret_key'];

    $paymentKey = trim((string) ($_GET['paymentKey'] ?? ''));
    $orderId = trim((string) ($_GET['orderId'] ?? ''));
    $amount = (int) ($_GET['amount'] ?? 0);
    $plan = trim((string) ($_GET['plan'] ?? ''));

    if ($paymentKey === '' || $orderId === '' || $amount <= 0) {
        redirectWithError('?롪퍒????筌먲퐢沅뽪뤆?쎛 ????紐?? ???용????덈펲.');
    }

    $plans = getPlans();
    if (!isset($plans[$plan]) || (int) $plans[$plan]['amount'] !== $amount) {
        redirectWithError('??븐슙????롪퍒????ル?녽뇡????ル쪇???? ???용????덈펲.');
    }

    $confirmResult = confirmTossPayment($tossSecretKey, $paymentKey, $orderId, $amount);
    if (!$confirmResult['success']) {
        redirectWithError($confirmResult['message'] ?? '?롪퍒????獄???????덉넮???곕????덈펲.');
    }

    $userId = resolvePaymentUserId();
    if (!$userId) {
        redirectWithError('?β돦裕??筌뤾쑴逾??熬곣뫗???紐껊퉵??');
    }

    try {
        $planResult = applyPlanAfterPayment(
            $userId,
            $amount,
            $paymentKey,
            $orderId,
            $plan,
            'toss'
        );
        if (empty($planResult['already_processed'])) {
            sendPaymentCompletedEmail(
                $userId,
                (string) ($planResult['plan_name'] ?? ($plans[$plan]['name'] ?? $plan)),
                $amount,
                (int) ($planResult['granted_credits'] ?? $plans[$plan]['credits'] ?? 0),
                'toss'
            );
        }
        header('Location: /studio/pricing.php?success=1&credits=' . (int) ($planResult['granted_credits'] ?? 0) . '&plan=' . rawurlencode($plan));
        exit;
    } catch (Exception $e) {
        error_log('Toss payment processing error: ' . $e->getMessage());
        redirectWithError('?롪퍒???????????꾩룇瑗??繞????댁쾼?띠럾? ?꾩룇裕뉑틦???곕????덈펲.');
    }
}

function confirmTossPayment(string $secretKey, string $paymentKey, string $orderId, int $amount): array
{
    if ($secretKey === '') {
        return ['success' => false, 'message' => 'Toss Secret Key?띠럾? ???깆젧??琉우꽑 ??? ???용????덈펲.'];
    }

    $url = 'https://api.tosspayments.com/v1/payments/confirm';
    $payload = json_encode([
        'paymentKey' => $paymentKey,
        'orderId' => $orderId,
        'amount' => $amount,
    ]);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => [
            'Authorization: Basic ' . base64_encode($secretKey . ':'),
            'Content-Type: application/json',
        ],
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return ['success' => false, 'message' => $curlError ?: 'Toss ?獄?????븐슙?????덉넮'];
    }

    $result = json_decode($response, true);
    if ($httpCode === 200 && isset($result['status']) && $result['status'] === 'DONE') {
        return ['success' => true, 'data' => $result];
    }

    return ['success' => false, 'message' => $result['message'] ?? '?롪퍒????獄??????덉넮'];
}

/* ???? NICE Payments (JS SDK + Server Approval) ???? */

/**
 * NICE ?롪퍒??節뤵럶?AUTHNICE.requestPay)??????筌뤾쑴理??熬곣뫁????returnUrl??POST ?熬곣뫖苑?
 * 
 * returnUrl???熬곣뫀堉??濡ル츎 POST ??⑥щ턄??
 *   authResultCode: '0000' (?筌뤾쑴理??繹먭퍓沅?
 *   authResultMsg: '?筌뤾쑴理??繹먭퍓沅?
 *   tid: 濾곌쑨????? *   clientId: ??????怨룹꽘???? *   orderId: ?낅슣?뽪룇 ID
 *   amount: ?ル?녽뇡?
 *   authToken: ?筌뤾쑴理???ルㅎ荑?
 *   signature: ??類ㅺ뎄
 *
 * ?筌뤾쑴理??繹먭퍓沅???tid????怨몃뮔???獄????롪퍒??? API ?筌뤾쑵??
 *   POST https://api.nicepay.co.kr/v1/payments/{tid}
 *   Header: Authorization: Basic Base64(clientKey:secretKey)
 *   Body: { "amount": ?ル?녽뇡?}
 */
function handleNiceReturn(): void
{
    $settings = getPaymentSettings();
    $clientKey = trim($settings['nice_client_key']);
    $secretKey = trim($settings['nice_secret_key']);

    if ($clientKey === '' || $secretKey === '') {
        redirectWithError('NICE ?롪퍒?????? ???깆젧??? ???용┃???鍮??');
    }

    // ?롪퍒??節뤵럶??筌뤾쑴理???얜Ŧ堉?(POST)
    $authResultCode = trim((string) ($_POST['authResultCode'] ?? ''));
    $authResultMsg = trim((string) ($_POST['authResultMsg'] ?? ''));
    $tid = trim((string) ($_POST['tid'] ?? ''));
    $returnClientId = trim((string) ($_POST['clientId'] ?? ''));
    $orderId = trim((string) ($_POST['orderId'] ?? ($_GET['orderId'] ?? '')));
    $amount = (int) ($_POST['amount'] ?? 0);
    $authToken = trim((string) ($_POST['authToken'] ?? ''));
    $signature = trim((string) ($_POST['signature'] ?? ''));

    // ?筌뤾쑴理????덉넮 嶺뚳퐢?얍칰?
    if ($authResultCode !== '0000') {
        $errorMsg = $authResultMsg !== '' ? $authResultMsg : 'NICE ?롪퍒????筌뤾쑴理?????쳛???琉?濾곌쑨?→뤃????덉넮???곕????덈펲.';
        redirectWithError($errorMsg);
    }

    // ?熬곣뫖????⑥щ턄??嶺뚳퐢?얍칰?
    if ($tid === '' || $amount <= 0) {
        redirectWithError('NICE ?筌뤾쑴理???⑥щ턄??? ?熬곣뫁逾??琉????鍮??');
    }

    // Validate plan key from return URL.
    $plan = strtolower(trim((string) ($_GET['plan'] ?? '')));
    $plans = getPlans();

    if (!isset($plans[$plan])) {
        redirectWithError('?롪퍒?????????롪틵?嶺뚯빘鍮섋굢????덉넮???곕????덈펲.');
    }

    if ($amount !== (int) $plans[$plan]['amount']) {
        redirectWithError('?롪퍒????ル?녽뇡??롪틵?嶺뚯빘鍮섋굢????덉넮???곕????덈펲. (??븐슙?? ' . $amount . ', ?リ옇??: ' . $plans[$plan]['amount'] . ')');
    }

    // ???? ?獄????롪퍒??? API ?筌뤾쑵??????
    // POST https://api.nicepay.co.kr/v1/payments/{tid}
    // Authorization: Basic Base64(clientKey:secretKey)
    $approveResult = callNiceApprovalApi($tid, $amount, $clientKey, $secretKey);

    if (!$approveResult['success']) {
        redirectWithError($approveResult['message'] ?? 'NICE ?롪퍒????獄???????덉넮???곕????덈펲.');
    }

    $approvedData = $approveResult['data'];
    $approvedStatus = (string) ($approvedData['status'] ?? '');

    // status?띠럾? 'paid'???롪퍔????롪퍒????繹먭퍓沅?
    if ($approvedStatus !== 'paid') {
        $resultMsg = (string) ($approvedData['resultMsg'] ?? 'NICE ?롪퍒????獄??????덉넮');
        redirectWithError($resultMsg);
    }

    // Validate approved amount.
    $approvedAmount = (int) ($approvedData['amount'] ?? 0);
    if ($approvedAmount !== $amount) {
        redirectWithError('NICE ?獄????ル?녽뇡????源딅뭵??? ???용????덈펲.');
    }

    $userId = resolvePaymentUserId();
    if (!$userId) {
        redirectWithError('?β돦裕??筌뤾쑴逾?嶺뚮씭??쭩??琉????鍮?? ???곕뻣 ??類ｌ┣??怨삵룖?筌뤾쑴??');
    }

    try {
        $approvedTid = (string) ($approvedData['tid'] ?? $tid);
        $planResult = applyPlanAfterPayment(
            $userId,
            $amount,
            $approvedTid,
            $orderId,
            $plan,
            'nice'
        );
        if (empty($planResult['already_processed'])) {
            sendPaymentCompletedEmail(
                $userId,
                (string) ($planResult['plan_name'] ?? ($plans[$plan]['name'] ?? $plan)),
                $amount,
                (int) ($planResult['granted_credits'] ?? $plans[$plan]['credits'] ?? 0),
                'nice'
            );
        }

        header('Location: /studio/pricing.php?success=1&credits=' . (int) ($planResult['granted_credits'] ?? 0) . '&plan=' . rawurlencode($plan));
        exit;
    } catch (Exception $e) {
        error_log('NICE payment processing error: ' . $e->getMessage());
        redirectWithError('?롪퍒????熬곣뫁??????????꾩룇瑗??繞????댁쾼?띠럾? ?꾩룇裕뉑틦???곕????덈펲.');
    }
}

/**
 * NICE ?獄????롪퍒??? API ?筌뤾쑵??
 * 
 * POST https://api.nicepay.co.kr/v1/payments/{tid}
 * Authorization: Basic Base64(clientKey:secretKey)
 * Content-Type: application/json
 * Body: { "amount": ?ル?녽뇡?}
 * 
 * ???援←뛾?낅깹?? https://sandbox-api.nicepay.co.kr/v1/payments/{tid}
 */
function callNiceApprovalApi(string $tid, int $amount, string $clientKey, string $secretKey): array
{
    // ??怨멸껀??URL (???援←뛾?낅깹?????裕????sandbox-api.nicepay.co.kr ????
    $useSandbox = (bool) Settings::get('NICE_SANDBOX', false);
    $apiHost = $useSandbox ? 'sandbox-api.nicepay.co.kr' : 'api.nicepay.co.kr';
    $url = 'https://' . $apiHost . '/v1/payments/' . urlencode($tid);

    // Authorization: Basic Base64(clientKey:secretKey)
    $credentials = base64_encode($clientKey . ':' . $secretKey);

    $payload = json_encode([
        'amount' => $amount,
    ]);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Basic ' . $credentials,
        ],
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        error_log('NICE approval API curl error: ' . $curlError);
        return ['success' => false, 'message' => $curlError ?: 'NICE ?獄???API ???덈콦??怨뚯씩 ???댁쾼'];
    }

    error_log('NICE approval API response (HTTP ' . $httpCode . '): ' . $response);

    $result = json_decode($response, true);
    if (!is_array($result)) {
        return ['success' => false, 'message' => 'NICE ?獄?????얜Ŧ堉????堉????덉넮'];
    }

    $resultCode = (string) ($result['resultCode'] ?? '');

    // resultCode '0000' or status 'paid' = ?繹먭퍓沅?
    if ($resultCode === '0000' || ($result['status'] ?? '') === 'paid') {
        return ['success' => true, 'data' => $result];
    }

    $resultMsg = (string) ($result['resultMsg'] ?? 'NICE ?獄??????덉넮 (code: ' . $resultCode . ')');
    return ['success' => false, 'message' => $resultMsg, 'data' => $result];
}

/* ???? Common Functions ???? */

function applyPlanAfterPayment(int $userId, int $amount, string $paymentKey, string $orderId, string $plan, string $provider): array
{
    $planKey = SubscriptionService::normalizePlanKey($plan);
    $plans = getPlans();
    $planDef = $plans[$planKey] ?? null;
    if (!$planDef) {
        throw new InvalidArgumentException('??ル쪇???? ??? ???????낅퉵??');
    }

    $planType = (string) ($planDef['type'] ?? 'credit_pack');
    $db = Database::getInstance()->getConnection();

    if (isPaymentAlreadyProcessed($db, $userId, $paymentKey, $orderId, $planType)) {
        return [
            'plan_name' => (string) ($planDef['name'] ?? $planKey),
            'granted_credits' => (int) ($planDef['credits'] ?? 0),
            'type' => $planType,
            'already_processed' => true,
        ];
    }

    if ($planType === 'subscription') {
        $result = SubscriptionService::activateSubscription(
            $db,
            $userId,
            $planKey,
            $provider,
            $paymentKey,
            $orderId
        );
        return [
            'plan_name' => (string) ($result['plan_name'] ?? ($planDef['name'] ?? $planKey)),
            'granted_credits' => (int) ($result['granted_credits'] ?? 0),
            'type' => 'subscription',
            'already_processed' => false,
        ];
    }

    addCreditsAfterPayment(
        $userId,
        $amount,
        (int) ($planDef['credits'] ?? 0),
        $paymentKey,
        $orderId,
        $planKey,
        $provider
    );
    return [
        'plan_name' => (string) ($planDef['name'] ?? $planKey),
        'granted_credits' => (int) ($planDef['credits'] ?? 0),
        'type' => 'credit_pack',
        'already_processed' => false,
    ];
}

function addCreditsAfterPayment(int $userId, int $amount, int $credits, string $paymentKey, string $orderId, string $plan, string $provider): void
{
    if ($userId <= 0 || $credits <= 0) {
        return;
    }

    $db = Database::getInstance()->getConnection();
    $db->beginTransaction();
    try {
        // Lock user row so duplicate callbacks cannot race credit updates.
        $lockStmt = $db->prepare("SELECT id FROM users WHERE id = ? FOR UPDATE");
        $lockStmt->execute([$userId]);

        if (isCreditPaymentRecorded($db, $userId, $paymentKey, $orderId)) {
            $db->commit();
            return;
        }

        $stmt = $db->prepare("UPDATE users SET credits = credits + ? WHERE id = ?");
        $stmt->execute([$credits, $userId]);

        $planLabel = $provider . ':' . $plan;
        logCreditPaymentTransaction($db, $userId, $amount, $credits, $paymentKey, $orderId, $planLabel);

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

function isPaymentAlreadyProcessed(PDO $db, int $userId, string $paymentKey, string $orderId, string $planType): bool
{
    if (isCreditPaymentRecorded($db, $userId, $paymentKey, $orderId)) {
        return true;
    }

    if ($planType === 'subscription' && isSubscriptionPaymentRecorded($db, $userId, $paymentKey, $orderId)) {
        return true;
    }

    return false;
}

function isCreditPaymentRecorded(PDO $db, int $userId, string $paymentKey, string $orderId): bool
{
    if ($userId <= 0 || ($paymentKey === '' && $orderId === '')) {
        return false;
    }

    $columns = getTableColumnsSafe($db, 'credit_transactions');
    if (empty($columns)) {
        return false;
    }

    $params = [$userId];
    $conditions = [];
    if ($paymentKey !== '' && isset($columns['payment_key'])) {
        $conditions[] = "payment_key = ?";
        $params[] = $paymentKey;
    }
    if ($orderId !== '' && isset($columns['order_id'])) {
        $conditions[] = "order_id = ?";
        $params[] = $orderId;
    }

    if (empty($conditions)) {
        return false;
    }

    $sql = "SELECT 1 FROM credit_transactions WHERE user_id = ? AND (" . implode(' OR ', $conditions) . ") LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return (bool) $stmt->fetchColumn();
}

function isSubscriptionPaymentRecorded(PDO $db, int $userId, string $paymentKey, string $orderId): bool
{
    if ($userId <= 0 || ($paymentKey === '' && $orderId === '')) {
        return false;
    }

    $columns = getTableColumnsSafe($db, 'user_subscriptions');
    if (empty($columns)) {
        return false;
    }

    $params = [$userId];
    $conditions = [];
    if ($paymentKey !== '' && isset($columns['payment_key'])) {
        $conditions[] = "payment_key = ?";
        $params[] = $paymentKey;
    }
    if ($orderId !== '' && isset($columns['order_id'])) {
        $conditions[] = "order_id = ?";
        $params[] = $orderId;
    }

    if (empty($conditions)) {
        return false;
    }

    $sql = "SELECT 1 FROM user_subscriptions WHERE user_id = ? AND (" . implode(' OR ', $conditions) . ") LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return (bool) $stmt->fetchColumn();
}

function logCreditPaymentTransaction(PDO $db, int $userId, int $amount, int $credits, string $paymentKey, string $orderId, string $planLabel): void
{
    $columns = getTableColumnsSafe($db, 'credit_transactions');
    if (empty($columns)) {
        return;
    }

    try {
        if (isset($columns['credits'])) {
            $insertColumns = ['user_id', 'amount', 'credits'];
            $params = [$userId, $amount, $credits];

            if ($planLabel !== '' && isset($columns['plan'])) {
                $insertColumns[] = 'plan';
                $params[] = $planLabel;
            }
            if ($paymentKey !== '' && isset($columns['payment_key'])) {
                $insertColumns[] = 'payment_key';
                $params[] = $paymentKey;
            }
            if ($orderId !== '' && isset($columns['order_id'])) {
                $insertColumns[] = 'order_id';
                $params[] = $orderId;
            }
            if (isset($columns['status'])) {
                $insertColumns[] = 'status';
                $params[] = 'completed';
            }

            $sql = 'INSERT INTO credit_transactions (`' . implode('`, `', $insertColumns) . '`) VALUES (' . implode(', ', array_fill(0, count($insertColumns), '?')) . ')';
            $db->prepare($sql)->execute($params);
            return;
        }

        if (isset($columns['transaction_type'])) {
            $insertColumns = ['user_id', 'amount', 'transaction_type'];
            $params = [$userId, $credits, 'purchase'];

            if (isset($columns['description'])) {
                $insertColumns[] = 'description';
                $params[] = 'Payment credit top-up';
            }
            if ($planLabel !== '' && isset($columns['plan'])) {
                $insertColumns[] = 'plan';
                $params[] = $planLabel;
            }
            if ($paymentKey !== '' && isset($columns['payment_key'])) {
                $insertColumns[] = 'payment_key';
                $params[] = $paymentKey;
            }
            if ($orderId !== '' && isset($columns['order_id'])) {
                $insertColumns[] = 'order_id';
                $params[] = $orderId;
            }
            if (isset($columns['status'])) {
                $insertColumns[] = 'status';
                $params[] = 'completed';
            }

            $sql = 'INSERT INTO credit_transactions (`' . implode('`, `', $insertColumns) . '`) VALUES (' . implode(', ', array_fill(0, count($insertColumns), '?')) . ')';
            $db->prepare($sql)->execute($params);
            return;
        }
    } catch (Throwable $e) {
        // Fallback below keeps credit update flow from failing.
    }

    SubscriptionService::appendCreditTransaction(
        $db,
        $userId,
        $credits,
        'purchase',
        'Payment credit top-up',
        $planLabel
    );
}

function getTableColumnsSafe(PDO $db, string $tableName): array
{
    static $cache = [];

    if (isset($cache[$tableName])) {
        return $cache[$tableName];
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tableName)) {
        $cache[$tableName] = [];
        return $cache[$tableName];
    }

    try {
        $existsStmt = $db->prepare("SHOW TABLES LIKE ?");
        $existsStmt->execute([$tableName]);
        if (!$existsStmt->fetchColumn()) {
            $cache[$tableName] = [];
            return $cache[$tableName];
        }

        $columns = [];
        $stmt = $db->query("SHOW COLUMNS FROM `" . $tableName . "`");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $column) {
                $field = (string) ($column['Field'] ?? '');
                if ($field !== '') {
                    $columns[$field] = true;
                }
            }
        }

        $cache[$tableName] = $columns;
    } catch (Throwable $e) {
        $cache[$tableName] = [];
    }

    return $cache[$tableName];
}

function sendPaymentCompletedEmail(int $userId, string $planName, int $amount, int $credits, string $provider): void
{
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT email, name, credits FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            return;
        }

        $email = trim((string) ($user['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        EmailService::sendTemplate('payment_completed', $email, [
            'user_name' => (string) ($user['name'] ?? 'Member'),
            'plan_name' => $planName,
            'amount' => (string) $amount,
            'credits' => (string) $credits,
            'balance_credits' => (string) ((int) ($user['credits'] ?? 0)),
            'provider' => strtoupper($provider),
        ], [
            'source' => 'payment',
            'user_id' => $userId,
            'provider' => $provider,
        ]);
    } catch (Throwable $e) {
        // Ignore email errors to avoid blocking payment completion.
    }
}

function handlePaymentFail(): void
{
    $message = trim((string) ($_GET['message'] ?? '?롪퍒??節낆쾸? ???쳛???琉????鍮??'));
    redirectWithError($message);
}

function handleWebhook(): void
{
    header('Content-Type: application/json; charset=UTF-8');
    jsonResponse(['success' => true]);
}

function jsonResponse(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function redirectWithError(string $message): void
{
    header('Location: /studio/pricing.php?error=' . urlencode($message));
    exit;
}
