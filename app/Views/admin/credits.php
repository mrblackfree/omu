<?php require_once __DIR__ . '/_guard.php'; ?>
<div class="space-y-6">
    <?php if (!empty($message)): ?>
        <div class="bg-green-50 text-green-700 px-5 py-3 rounded-xl border border-green-100 text-sm"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="bg-red-50 text-red-700 px-5 py-3 rounded-xl border border-red-100 text-sm"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
            <p class="text-sm text-gray-500">크레딧 보유 회원</p>
            <p class="text-2xl font-bold text-gray-800 mt-1"><?php echo number_format((int)$summary['users_with_credits']); ?></p>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
            <p class="text-sm text-gray-500">전체 보유 크레딧</p>
            <p class="text-2xl font-bold text-gray-800 mt-1"><?php echo number_format((int)$summary['total_credits']); ?></p>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
            <p class="text-sm text-gray-500">누적 충전 크레딧</p>
            <p class="text-2xl font-bold text-green-600 mt-1"><?php echo number_format((int)$summary['total_topup']); ?></p>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
            <p class="text-sm text-gray-500">누적 사용 크레딧</p>
            <p class="text-2xl font-bold text-red-600 mt-1"><?php echo number_format((int)$summary['total_usage']); ?></p>
        </div>
    </div>

    <?php
    $inviteInsightsSummary = is_array($inviteInsightsSummary ?? null) ? $inviteInsightsSummary : [];
    $inviteTopInviters = is_array($inviteTopInviters ?? null) ? $inviteTopInviters : [];
    $inviteRecentEvents = is_array($inviteRecentEvents ?? null) ? $inviteRecentEvents : [];
    ?>
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-800">초대 리워드 인사이트</h3>
            <span class="text-xs text-gray-400">단축 링크 `/i/{code}` 기준</span>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3">
                <p class="text-xs text-gray-500">발급 링크 수</p>
                <p class="text-lg font-semibold text-gray-900 mt-1"><?php echo number_format((int) ($inviteInsightsSummary['total_links'] ?? 0)); ?></p>
            </div>
            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3">
                <p class="text-xs text-gray-500">유입 클릭</p>
                <p class="text-lg font-semibold text-gray-900 mt-1"><?php echo number_format((int) ($inviteInsightsSummary['total_clicks'] ?? 0)); ?></p>
            </div>
            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3">
                <p class="text-xs text-gray-500">가입 귀속</p>
                <p class="text-lg font-semibold text-gray-900 mt-1"><?php echo number_format((int) ($inviteInsightsSummary['total_signups'] ?? 0)); ?></p>
            </div>
            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3">
                <p class="text-xs text-gray-500">보상 지급 건수</p>
                <p class="text-lg font-semibold text-gray-900 mt-1"><?php echo number_format((int) ($inviteInsightsSummary['total_rewards'] ?? 0)); ?></p>
            </div>
            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3">
                <p class="text-xs text-gray-500">총 지급 크레딧</p>
                <p class="text-lg font-semibold text-amber-600 mt-1"><?php echo number_format((int) ($inviteInsightsSummary['total_reward_credits'] ?? 0)); ?></p>
            </div>
        </div>
        <div class="mt-3 text-xs text-gray-500 flex flex-wrap gap-4">
            <span>클릭→가입 전환율: <?php echo number_format((float) ($inviteInsightsSummary['click_to_signup_rate'] ?? 0), 1); ?>%</span>
            <span>가입→보상 전환율: <?php echo number_format((float) ($inviteInsightsSummary['signup_to_reward_rate'] ?? 0), 1); ?>%</span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100">
                <h4 class="text-sm font-semibold text-gray-800">상위 초대 사용자</h4>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">사용자</th>
                            <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">코드</th>
                            <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">클릭</th>
                            <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">가입</th>
                            <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">보상</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($inviteTopInviters)): ?>
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-gray-500">데이터가 없습니다.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($inviteTopInviters as $row): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-gray-800"><?php echo htmlspecialchars($row['name'] ?? '-'); ?></p>
                                        <p class="text-xs text-gray-500"><?php echo htmlspecialchars($row['email'] ?? '-'); ?></p>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-700"><?php echo htmlspecialchars($row['invite_code'] ?? '-'); ?></td>
                                    <td class="px-4 py-3 text-gray-700"><?php echo number_format((int) ($row['click_count'] ?? 0)); ?></td>
                                    <td class="px-4 py-3 text-gray-700"><?php echo number_format((int) ($row['signup_count'] ?? 0)); ?></td>
                                    <td class="px-4 py-3 text-amber-600 font-semibold">+<?php echo number_format((int) ($row['reward_credits'] ?? 0)); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100">
                <h4 class="text-sm font-semibold text-gray-800">최근 초대 이벤트</h4>
            </div>
            <div class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                <?php if (empty($inviteRecentEvents)): ?>
                    <p class="px-5 py-8 text-sm text-gray-500 text-center">이벤트 데이터가 없습니다.</p>
                <?php else: ?>
                    <?php foreach ($inviteRecentEvents as $event): ?>
                        <div class="px-5 py-3">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-sm font-medium text-gray-800">
                                    <?php
                                    $eventType = (string) ($event['event_type'] ?? '');
                                    if ($eventType === 'click') {
                                        echo '링크 클릭';
                                    } elseif ($eventType === 'signup') {
                                        echo '가입 귀속';
                                    } elseif ($eventType === 'rewarded') {
                                        echo '보상 지급';
                                    } else {
                                        echo htmlspecialchars($eventType ?: '-');
                                    }
                                    ?>
                                </p>
                                <span class="text-xs text-gray-500"><?php echo htmlspecialchars($event['created_at'] ?? '-'); ?></span>
                            </div>
                            <p class="text-xs text-gray-600 mt-1">
                                코드: <span class="font-mono"><?php echo htmlspecialchars($event['invite_code'] ?? '-'); ?></span>
                                · 초대한 사용자: <?php echo htmlspecialchars($event['inviter_name'] ?? $event['inviter_email'] ?? '-'); ?>
                                <?php if (!empty($event['invitee_name']) || !empty($event['invitee_email'])): ?>
                                    · 초대받은 사용자: <?php echo htmlspecialchars($event['invitee_name'] ?? $event['invitee_email']); ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">크레딧 정책</h3>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <input type="hidden" name="action" value="save_credit_policy">
            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">음악 생성 사용량</label>
                <input type="number" name="credit_cost_per_song" min="0" value="<?php echo (int) ($creditCostPerSong ?? 1); ?>"
                    class="w-full px-3 py-2 border rounded-lg text-sm" required>
                <p class="text-xs text-gray-400 mt-1">노래 1회 생성 시 차감되는 크레딧</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">초대 보상 크레딧</label>
                <input type="number" name="invite_reward_credits" min="0" value="<?php echo (int) ($inviteRewardCredits ?? 2); ?>"
                    class="w-full px-3 py-2 border rounded-lg text-sm" required>
                <p class="text-xs text-gray-400 mt-1">초대 조건 충족 시 지급되는 크레딧</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">가입 즉시 지급 크레딧</label>
                <input type="number" name="signup_welcome_credits" min="0" value="<?php echo (int) ($signupWelcomeCredits ?? 1); ?>"
                    class="w-full px-3 py-2 border rounded-lg text-sm" required>
                <p class="text-xs text-gray-400 mt-1">신규 가입 시 기본으로 지급되는 크레딧</p>
            </div>
            <div class="flex items-center gap-3">
                <button type="submit" class="bg-gray-900 text-white px-4 py-2 rounded-lg text-sm hover:bg-gray-800 transition">저장</button>
                <span class="text-xs text-gray-400">변경 즉시 적용됩니다.</span>
            </div>
        </form>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="page" value="credits">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search ?? ''); ?>" placeholder="이메일/이름 검색" class="w-56 px-3 py-2 border rounded-lg text-sm">

            <?php if (isset($columns['transaction_type'])): ?>
                <select name="type" class="px-3 py-2 border rounded-lg text-sm">
                    <option value="">전체 유형</option>
                    <option value="purchase" <?php echo ($type ?? '') === 'purchase' ? 'selected' : ''; ?>>purchase</option>
                    <option value="usage" <?php echo ($type ?? '') === 'usage' ? 'selected' : ''; ?>>usage</option>
                    <option value="bonus" <?php echo ($type ?? '') === 'bonus' ? 'selected' : ''; ?>>bonus</option>
                    <option value="refund" <?php echo ($type ?? '') === 'refund' ? 'selected' : ''; ?>>refund</option>
                </select>
            <?php elseif (isset($columns['plan'])): ?>
                <input type="text" name="type" value="<?php echo htmlspecialchars($type ?? ''); ?>" placeholder="plan(admin/starter...)" class="w-44 px-3 py-2 border rounded-lg text-sm">
            <?php endif; ?>

            <?php if (isset($columns['status'])): ?>
                <select name="status" class="px-3 py-2 border rounded-lg text-sm">
                    <option value="">전체 상태</option>
                    <option value="pending" <?php echo ($status ?? '') === 'pending' ? 'selected' : ''; ?>>pending</option>
                    <option value="completed" <?php echo ($status ?? '') === 'completed' ? 'selected' : ''; ?>>completed</option>
                    <option value="failed" <?php echo ($status ?? '') === 'failed' ? 'selected' : ''; ?>>failed</option>
                    <option value="refunded" <?php echo ($status ?? '') === 'refunded' ? 'selected' : ''; ?>>refunded</option>
                </select>
            <?php endif; ?>

            <button type="submit" class="bg-gray-900 text-white px-4 py-2 rounded-lg text-sm hover:bg-gray-800 transition">필터</button>
            <a href="/omu-admin/?page=credits" class="text-sm text-gray-500 hover:text-gray-800">초기화</a>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">일시</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">회원</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">유형</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">변동</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">상세</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">상태</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">크레딧 내역이 없습니다.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <?php
                        $delta = 0;
                        if (isset($tx['credits'])) {
                            $delta = (int)$tx['credits'];
                        } elseif (isset($tx['amount'])) {
                            $delta = (int)$tx['amount'];
                        }
                        ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-gray-500"><?php echo htmlspecialchars($tx['created_at'] ?? '-'); ?></td>
                            <td class="px-6 py-4">
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($tx['name'] ?? '-'); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($tx['email'] ?? '-'); ?></p>
                            </td>
                            <td class="px-6 py-4 text-gray-700">
                                <?php
                                if (isset($tx['transaction_type'])) {
                                    echo htmlspecialchars($tx['transaction_type']);
                                } elseif (isset($tx['plan'])) {
                                    echo htmlspecialchars($tx['plan']);
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td class="px-6 py-4 <?php echo $delta >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                                <?php echo ($delta >= 0 ? '+' : '') . number_format($delta); ?>
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                <?php
                                if (!empty($tx['description'])) {
                                    echo htmlspecialchars($tx['description']);
                                } elseif (!empty($tx['order_id'])) {
                                    echo 'order: ' . htmlspecialchars($tx['order_id']);
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td class="px-6 py-4 text-gray-600"><?php echo htmlspecialchars($tx['status'] ?? '-'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
