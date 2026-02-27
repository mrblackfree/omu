<?php require_once __DIR__ . '/_guard.php'; ?>
<div class="space-y-6">
    <?php if (!empty($message)): ?>
        <div class="bg-green-50 text-green-700 border border-green-200 rounded-xl px-4 py-3 text-sm">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="bg-red-50 text-red-700 border border-red-200 rounded-xl px-4 py-3 text-sm">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h3 class="text-lg font-bold text-gray-800 mb-2">결제 설정 (PG)</h3>
        <p class="text-sm text-gray-500 mb-6">사이트 결제 게이트웨이와 키를 설정합니다. 저장 후 `충전 페이지`에 바로 반영됩니다.</p>

        <form method="POST" action="/omu-admin/?page=payment_settings" class="space-y-6">
            <input type="hidden" name="action" value="save_payment_settings">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-3">활성 PG</label>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <label
                        class="flex items-center gap-3 rounded-xl border px-4 py-3 cursor-pointer <?php echo ($pgProvider ?? 'toss') === 'toss' ? 'border-blue-300 bg-blue-50' : 'border-gray-200 hover:bg-gray-50'; ?>">
                        <input type="radio" name="pg_provider" value="toss" class="w-4 h-4" <?php echo ($pgProvider ?? 'toss') === 'toss' ? 'checked' : ''; ?>>
                        <div>
                            <p class="font-semibold text-gray-900">Toss Payments</p>
                            <p class="text-xs text-gray-500">기존 충전 플로우와 호환됩니다.</p>
                        </div>
                    </label>
                    <label
                        class="flex items-center gap-3 rounded-xl border px-4 py-3 cursor-pointer <?php echo ($pgProvider ?? 'toss') === 'nice' ? 'border-emerald-300 bg-emerald-50' : 'border-gray-200 hover:bg-gray-50'; ?>">
                        <input type="radio" name="pg_provider" value="nice" class="w-4 h-4" <?php echo ($pgProvider ?? 'toss') === 'nice' ? 'checked' : ''; ?>>
                        <div>
                            <p class="font-semibold text-gray-900">NICE Payments</p>
                            <p class="text-xs text-gray-500">나이스페이 JS SDK 결제창 (Server 승인) 방식을 사용합니다.</p>
                        </div>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <div class="rounded-xl border border-gray-200 p-5">
                    <h4 class="text-sm font-bold text-gray-900 mb-4">Toss API Keys</h4>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Client Key</label>
                            <input type="text" name="toss_client_key"
                                value="<?php echo htmlspecialchars($tossClientKey ?? ''); ?>"
                                class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none font-mono text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Secret Key</label>
                            <input type="password" name="toss_secret_key"
                                value="<?php echo htmlspecialchars($tossSecretKey ?? ''); ?>"
                                class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none font-mono text-sm">
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-gray-200 p-5">
                    <h4 class="text-sm font-bold text-gray-900 mb-4">NICE Payments Keys</h4>
                    <p class="text-xs text-gray-500 mb-4">나이스페이 가맹점 관리자에서 발급받은 <strong>Client Key</strong>와
                        <strong>Secret Key</strong>를 입력합니다.<br>JS SDK 결제창 + Server 승인(Basic 인증) 방식에 사용됩니다.
                    </p>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Client Key</label>
                            <input type="text" name="nice_client_key"
                                value="<?php echo htmlspecialchars($niceClientKey ?? ''); ?>"
                                class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none font-mono text-sm"
                                placeholder="S2_xxxxxxxxxxxxxxxxxxxx">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Secret Key</label>
                            <input type="password" name="nice_secret_key"
                                value="<?php echo htmlspecialchars($niceSecretKey ?? ''); ?>"
                                class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none font-mono text-sm"
                                placeholder="secret key">
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-xl bg-gray-50 border border-gray-200 px-4 py-3 text-xs text-gray-600 space-y-1">
                <p>✅ <strong>결제 흐름</strong>: JS SDK (<code>AUTHNICE.requestPay</code>) → 인증 →
                    <code>returnUrl</code>(서버)에서 승인 API 호출 (<code>Basic Auth: Base64(clientKey:secretKey)</code>)
                </p>
                <p>✅ 운영계 승인 API: <code>https://api.nicepay.co.kr/v1/payments/{tid}</code></p>
                <p>✅ 샌드박스 승인 API: <code>https://sandbox-api.nicepay.co.kr/v1/payments/{tid}</code></p>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                    class="bg-gray-900 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-gray-800">
                    결제 설정 저장
                </button>
            </div>
        </form>
    </div>

    <?php
    $paymentTransactions = is_array($paymentTransactions ?? null) ? $paymentTransactions : [];
    $paymentSummary = is_array($paymentSummary ?? null) ? $paymentSummary : [];
    $paymentColumns = is_array($paymentColumns ?? null) ? $paymentColumns : [];
    $paymentStatusOptions = is_array($paymentStatusOptions ?? null) ? $paymentStatusOptions : [];
    $paymentSearch = (string) ($paymentSearch ?? '');
    $paymentStatus = (string) ($paymentStatus ?? '');
    $paymentPage = max(1, (int) ($paymentPage ?? 1));
    $paymentPerPage = (int) ($paymentPerPage ?? 20);
    if (!in_array($paymentPerPage, [20, 50, 100], true)) {
        $paymentPerPage = 20;
    }
    $paymentTotalRows = max(0, (int) ($paymentTotalRows ?? count($paymentTransactions)));
    $paymentTotalPages = max(1, (int) ($paymentTotalPages ?? 1));
    $paymentHasMonetaryAmount = !empty($paymentHasMonetaryAmount);

    $subscriptionPayments = is_array($subscriptionPayments ?? null) ? $subscriptionPayments : [];
    $subscriptionPlanCatalog = is_array($subscriptionPlanCatalog ?? null) ? $subscriptionPlanCatalog : [];
    $subscriptionPage = max(1, (int) ($subscriptionPage ?? 1));
    $subscriptionPerPage = (int) ($subscriptionPerPage ?? 20);
    if (!in_array($subscriptionPerPage, [20, 50, 100], true)) {
        $subscriptionPerPage = 20;
    }
    $subscriptionTotalRows = max(0, (int) ($subscriptionTotalRows ?? count($subscriptionPayments)));
    $subscriptionTotalPages = max(1, (int) ($subscriptionTotalPages ?? 1));
    ?>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
            <p class="text-xs text-gray-500">결제 건수</p>
            <p class="text-2xl font-bold text-gray-800 mt-1"><?php echo number_format((int) ($paymentSummary['total_count'] ?? 0)); ?></p>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
            <p class="text-xs text-gray-500">완료 결제</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1"><?php echo number_format((int) ($paymentSummary['completed_count'] ?? 0)); ?></p>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
            <p class="text-xs text-gray-500">실패 결제</p>
            <p class="text-2xl font-bold text-rose-600 mt-1"><?php echo number_format((int) ($paymentSummary['failed_count'] ?? 0)); ?></p>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
            <p class="text-xs text-gray-500"><?php echo $paymentHasMonetaryAmount ? '누적 결제 금액' : '누적 지급 크레딧'; ?></p>
            <p class="text-2xl font-bold text-gray-800 mt-1">
                <?php
                if ($paymentHasMonetaryAmount) {
                    echo number_format((int) ($paymentSummary['total_amount'] ?? 0)) . '원';
                } else {
                    echo number_format((int) ($paymentSummary['total_credits'] ?? 0));
                }
                ?>
            </p>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex items-center justify-between gap-3 mb-4">
            <h3 class="text-lg font-bold text-gray-800">결제 내역</h3>
            <span class="text-xs text-gray-500">총 <?php echo number_format($paymentTotalRows); ?>건</span>
        </div>

        <form method="GET" class="flex flex-wrap items-center gap-2 mb-4">
            <input type="hidden" name="page" value="payment_settings">
            <input type="hidden" name="payment_page" value="1">
            <input type="hidden" name="subscription_page" value="<?php echo (int) $subscriptionPage; ?>">
            <input type="hidden" name="subscription_per_page" value="<?php echo (int) $subscriptionPerPage; ?>">
            <input
                type="text"
                name="payment_search"
                value="<?php echo htmlspecialchars($paymentSearch); ?>"
                placeholder="이메일, 이름, 주문번호, 결제키 검색"
                class="w-full md:w-72 px-3 py-2 border rounded-lg text-sm">
            <select name="payment_per_page" class="px-3 py-2 border rounded-lg text-sm">
                <option value="20" <?php echo $paymentPerPage === 20 ? 'selected' : ''; ?>>20 / page</option>
                <option value="50" <?php echo $paymentPerPage === 50 ? 'selected' : ''; ?>>50 / page</option>
                <option value="100" <?php echo $paymentPerPage === 100 ? 'selected' : ''; ?>>100 / page</option>
            </select>

            <?php if (isset($paymentColumns['status']) && !empty($paymentStatusOptions)): ?>
                <select name="payment_status" class="px-3 py-2 border rounded-lg text-sm">
                    <option value="">전체 상태</option>
                    <?php foreach ($paymentStatusOptions as $option): ?>
                        <option value="<?php echo htmlspecialchars($option); ?>" <?php echo $paymentStatus === $option ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($option); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <button type="submit" class="bg-gray-900 text-white px-4 py-2 rounded-lg text-sm hover:bg-gray-800">필터</button>
            <a href="/omu-admin/?page=payment_settings" class="text-sm text-gray-500 hover:text-gray-800">초기화</a>
        </form>

        <div class="overflow-x-auto border border-gray-100 rounded-xl">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">일시</th>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">회원</th>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">유형</th>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">결제금액</th>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">크레딧</th>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">주문번호</th>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">결제키</th>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">상태</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($paymentTransactions)): ?>
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-gray-500">결제 내역이 없습니다.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($paymentTransactions as $tx): ?>
                            <?php
                            $typeText = (string) ($tx['transaction_type'] ?? ($tx['plan'] ?? 'payment'));
                            $statusText = (string) ($tx['status'] ?? '-');

                            $creditDelta = 0;
                            if (array_key_exists('credits', $tx)) {
                                $creditDelta = (int) ($tx['credits'] ?? 0);
                            } elseif (array_key_exists('amount', $tx) && !$paymentHasMonetaryAmount) {
                                $creditDelta = (int) ($tx['amount'] ?? 0);
                            }

                            $amountText = '-';
                            if ($paymentHasMonetaryAmount) {
                                $amountText = number_format((int) ($tx['amount'] ?? 0)) . '원';
                            }

                            $orderIdText = trim((string) ($tx['order_id'] ?? ''));
                            if ($orderIdText === '') {
                                $orderIdText = '-';
                            }

                            $paymentKeyRaw = trim((string) ($tx['payment_key'] ?? ''));
                            if ($paymentKeyRaw === '') {
                                $paymentKeyText = '-';
                            } elseif (strlen($paymentKeyRaw) > 20) {
                                $paymentKeyText = substr($paymentKeyRaw, 0, 20) . '...';
                            } else {
                                $paymentKeyText = $paymentKeyRaw;
                            }
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-gray-600 whitespace-nowrap"><?php echo htmlspecialchars((string) ($tx['created_at'] ?? '-')); ?></td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars((string) ($tx['name'] ?? '-')); ?></p>
                                    <p class="text-xs text-gray-500"><?php echo htmlspecialchars((string) ($tx['email'] ?? '-')); ?></p>
                                </td>
                                <td class="px-4 py-3 text-gray-700"><?php echo htmlspecialchars($typeText); ?></td>
                                <td class="px-4 py-3 text-gray-700 whitespace-nowrap"><?php echo htmlspecialchars($amountText); ?></td>
                                <td class="px-4 py-3 <?php echo $creditDelta >= 0 ? 'text-emerald-600' : 'text-rose-600'; ?>">
                                    <?php echo ($creditDelta >= 0 ? '+' : '') . number_format($creditDelta); ?>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-gray-600"><?php echo htmlspecialchars($orderIdText); ?></td>
                                <td class="px-4 py-3 font-mono text-xs text-gray-600"><?php echo htmlspecialchars($paymentKeyText); ?></td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold <?php echo $statusText === 'completed' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($statusText === 'failed' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-gray-50 text-gray-700 border border-gray-200'); ?>">
                                        <?php echo htmlspecialchars($statusText); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($paymentTotalPages > 1): ?>
            <?php
            $paymentBaseQuery = [
                'page' => 'payment_settings',
                'payment_search' => $paymentSearch,
                'payment_per_page' => $paymentPerPage,
                'subscription_page' => $subscriptionPage,
                'subscription_per_page' => $subscriptionPerPage,
            ];
            if ($paymentStatus !== '') {
                $paymentBaseQuery['payment_status'] = $paymentStatus;
            }
            $paymentPrevQuery = $paymentBaseQuery;
            $paymentPrevQuery['payment_page'] = max(1, $paymentPage - 1);
            $paymentNextQuery = $paymentBaseQuery;
            $paymentNextQuery['payment_page'] = min($paymentTotalPages, $paymentPage + 1);

            $paymentStartPage = max(1, $paymentPage - 2);
            $paymentEndPage = min($paymentTotalPages, $paymentPage + 2);
            ?>
            <div class="mt-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <p class="text-xs text-gray-500">
                    Page <?php echo number_format($paymentPage); ?> / <?php echo number_format($paymentTotalPages); ?>
                </p>
                <div class="flex items-center gap-1">
                    <a
                        href="/omu-admin/?<?php echo htmlspecialchars(http_build_query($paymentPrevQuery)); ?>"
                        class="px-3 py-1.5 rounded-lg border text-sm <?php echo $paymentPage <= 1 ? 'pointer-events-none opacity-40 border-gray-200 text-gray-400' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                        Prev
                    </a>
                    <?php for ($p = $paymentStartPage; $p <= $paymentEndPage; $p++): ?>
                        <?php
                        $paymentPageQuery = $paymentBaseQuery;
                        $paymentPageQuery['payment_page'] = $p;
                        ?>
                        <a
                            href="/omu-admin/?<?php echo htmlspecialchars(http_build_query($paymentPageQuery)); ?>"
                            class="px-3 py-1.5 rounded-lg border text-sm <?php echo $p === $paymentPage ? 'bg-gray-900 text-white border-gray-900' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                            <?php echo (int) $p; ?>
                        </a>
                    <?php endfor; ?>
                    <a
                        href="/omu-admin/?<?php echo htmlspecialchars(http_build_query($paymentNextQuery)); ?>"
                        class="px-3 py-1.5 rounded-lg border text-sm <?php echo $paymentPage >= $paymentTotalPages ? 'pointer-events-none opacity-40 border-gray-200 text-gray-400' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                        Next
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex items-center justify-between gap-3 mb-4">
            <h3 class="text-lg font-bold text-gray-800">구독 결제 내역</h3>
            <span class="text-xs text-gray-500">총 <?php echo number_format($subscriptionTotalRows); ?>건</span>
        </div>

        <form method="GET" class="flex items-center gap-2 mb-4">
            <input type="hidden" name="page" value="payment_settings">
            <input type="hidden" name="payment_search" value="<?php echo htmlspecialchars($paymentSearch); ?>">
            <input type="hidden" name="payment_status" value="<?php echo htmlspecialchars($paymentStatus); ?>">
            <input type="hidden" name="payment_page" value="<?php echo (int) $paymentPage; ?>">
            <input type="hidden" name="payment_per_page" value="<?php echo (int) $paymentPerPage; ?>">
            <input type="hidden" name="subscription_page" value="1">
            <select name="subscription_per_page" class="px-3 py-2 border rounded-lg text-sm">
                <option value="20" <?php echo $subscriptionPerPage === 20 ? 'selected' : ''; ?>>20 / page</option>
                <option value="50" <?php echo $subscriptionPerPage === 50 ? 'selected' : ''; ?>>50 / page</option>
                <option value="100" <?php echo $subscriptionPerPage === 100 ? 'selected' : ''; ?>>100 / page</option>
            </select>
            <button type="submit" class="px-3 py-2 rounded-lg border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">적용</button>
        </form>

        <div class="overflow-x-auto border border-gray-100 rounded-xl">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">갱신일</th>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">회원</th>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">플랜</th>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">결제금액</th>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">PG</th>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">주문번호</th>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">결제키</th>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">상태</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($subscriptionPayments)): ?>
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-gray-500">구독 결제 데이터가 없습니다.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($subscriptionPayments as $row): ?>
                            <?php
                            $planKey = (string) ($row['plan_key'] ?? '');
                            $planDef = is_array($subscriptionPlanCatalog[$planKey] ?? null) ? $subscriptionPlanCatalog[$planKey] : [];
                            $planName = (string) ($planDef['name'] ?? $planKey ?: '-');
                            $planAmount = (int) ($planDef['amount'] ?? 0);

                            $subPaymentKeyRaw = trim((string) ($row['payment_key'] ?? ''));
                            if ($subPaymentKeyRaw === '') {
                                $subPaymentKeyText = '-';
                            } elseif (strlen($subPaymentKeyRaw) > 20) {
                                $subPaymentKeyText = substr($subPaymentKeyRaw, 0, 20) . '...';
                            } else {
                                $subPaymentKeyText = $subPaymentKeyRaw;
                            }

                            $subOrderId = trim((string) ($row['order_id'] ?? ''));
                            if ($subOrderId === '') {
                                $subOrderId = '-';
                            }
                            $subStatus = (string) ($row['status'] ?? '-');
                            $subProvider = trim((string) ($row['payment_provider'] ?? ''));
                            if ($subProvider === '') {
                                $subProvider = '-';
                            }
                            $updatedAt = (string) ($row['updated_at'] ?? ($row['created_at'] ?? '-'));
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-gray-600 whitespace-nowrap"><?php echo htmlspecialchars($updatedAt); ?></td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars((string) ($row['name'] ?? '-')); ?></p>
                                    <p class="text-xs text-gray-500"><?php echo htmlspecialchars((string) ($row['email'] ?? '-')); ?></p>
                                </td>
                                <td class="px-4 py-3 text-gray-700">
                                    <p class="font-medium"><?php echo htmlspecialchars($planName); ?></p>
                                    <p class="text-xs text-gray-500"><?php echo htmlspecialchars($planKey ?: '-'); ?></p>
                                </td>
                                <td class="px-4 py-3 text-gray-700 whitespace-nowrap"><?php echo $planAmount > 0 ? number_format($planAmount) . '원' : '-'; ?></td>
                                <td class="px-4 py-3 text-gray-700"><?php echo htmlspecialchars($subProvider); ?></td>
                                <td class="px-4 py-3 font-mono text-xs text-gray-600"><?php echo htmlspecialchars($subOrderId); ?></td>
                                <td class="px-4 py-3 font-mono text-xs text-gray-600"><?php echo htmlspecialchars($subPaymentKeyText); ?></td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold <?php echo $subStatus === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($subStatus === 'canceled' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-gray-50 text-gray-700 border border-gray-200'); ?>">
                                        <?php echo htmlspecialchars($subStatus); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($subscriptionTotalPages > 1): ?>
            <?php
            $subscriptionBaseQuery = [
                'page' => 'payment_settings',
                'payment_search' => $paymentSearch,
                'payment_status' => $paymentStatus,
                'payment_page' => $paymentPage,
                'payment_per_page' => $paymentPerPage,
                'subscription_per_page' => $subscriptionPerPage,
            ];
            $subscriptionPrevQuery = $subscriptionBaseQuery;
            $subscriptionPrevQuery['subscription_page'] = max(1, $subscriptionPage - 1);
            $subscriptionNextQuery = $subscriptionBaseQuery;
            $subscriptionNextQuery['subscription_page'] = min($subscriptionTotalPages, $subscriptionPage + 1);

            $subscriptionStartPage = max(1, $subscriptionPage - 2);
            $subscriptionEndPage = min($subscriptionTotalPages, $subscriptionPage + 2);
            ?>
            <div class="mt-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <p class="text-xs text-gray-500">
                    Page <?php echo number_format($subscriptionPage); ?> / <?php echo number_format($subscriptionTotalPages); ?>
                </p>
                <div class="flex items-center gap-1">
                    <a
                        href="/omu-admin/?<?php echo htmlspecialchars(http_build_query($subscriptionPrevQuery)); ?>"
                        class="px-3 py-1.5 rounded-lg border text-sm <?php echo $subscriptionPage <= 1 ? 'pointer-events-none opacity-40 border-gray-200 text-gray-400' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                        Prev
                    </a>
                    <?php for ($p = $subscriptionStartPage; $p <= $subscriptionEndPage; $p++): ?>
                        <?php
                        $subscriptionPageQuery = $subscriptionBaseQuery;
                        $subscriptionPageQuery['subscription_page'] = $p;
                        ?>
                        <a
                            href="/omu-admin/?<?php echo htmlspecialchars(http_build_query($subscriptionPageQuery)); ?>"
                            class="px-3 py-1.5 rounded-lg border text-sm <?php echo $p === $subscriptionPage ? 'bg-gray-900 text-white border-gray-900' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                            <?php echo (int) $p; ?>
                        </a>
                    <?php endfor; ?>
                    <a
                        href="/omu-admin/?<?php echo htmlspecialchars(http_build_query($subscriptionNextQuery)); ?>"
                        class="px-3 py-1.5 rounded-lg border text-sm <?php echo $subscriptionPage >= $subscriptionTotalPages ? 'pointer-events-none opacity-40 border-gray-200 text-gray-400' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                        Next
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
