<?php require_once __DIR__ . '/_guard.php'; ?>
<?php
$users = is_array($users ?? null) ? $users : [];
$subscriptionPlans = is_array($subscriptionPlans ?? null) ? $subscriptionPlans : [];
$userPage = max(1, (int) ($userPage ?? 1));
$userPerPage = max(1, (int) ($userPerPage ?? 20));
$userTotalRows = max(0, (int) ($userTotalRows ?? count($users)));
$userTotalPages = max(1, (int) ($userTotalPages ?? 1));
$userStartIndex = $userTotalRows > 0 ? (($userPage - 1) * $userPerPage) + 1 : 0;
$userEndIndex = $userTotalRows > 0 ? min($userTotalRows, $userPage * $userPerPage) : 0;
?>
<div class="space-y-6">
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <h3 class="text-lg font-bold text-gray-800">회원 목록 (<?php echo number_format($userTotalRows); ?>명)</h3>

        <form method="GET" class="flex flex-wrap items-center gap-2 w-full md:w-auto">
            <input type="hidden" name="page" value="users">
            <input
                type="text"
                name="search"
                value="<?php echo htmlspecialchars((string) ($search ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                placeholder="이메일 또는 이름 검색"
                class="w-full sm:w-64 px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none text-sm font-medium">
            <button type="submit" class="bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-800 transition">검색</button>
            <?php if (!empty($search)): ?>
                <a href="/omu-admin/?page=users" class="text-gray-500 hover:text-gray-700 text-sm">초기화</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (!empty($message)): ?>
        <div class="p-4 rounded-lg bg-green-50 text-green-700 border border-green-200">
            <?php echo htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="p-4 rounded-lg bg-red-50 text-red-700 border border-red-200">
            <?php echo htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left min-w-[1700px]">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">회원 정보</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">가입 경로</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">권한</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">크레딧 관리</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">구독 관리</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">가입일</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-right">관리</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-500">검색 결과가 없습니다.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $row): ?>
                            <?php
                            $provider = (string) ($row['provider'] ?? '');
                            $subPlanKey = (string) ($row['subscription_plan_key'] ?? '');
                            $subStatus = (string) ($row['subscription_status'] ?? '');
                            $subEndAt = (string) ($row['subscription_end_at'] ?? '');
                            $isSubActive = ($subStatus === 'active');
                            ?>
                            <tr class="hover:bg-gray-50 transition align-top">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-gray-200 flex-shrink-0 overflow-hidden">
                                            <?php if (!empty($row['profile_image'])): ?>
                                                <img src="<?php echo htmlspecialchars((string) $row['profile_image'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full h-full object-cover" alt="">
                                            <?php else: ?>
                                                <div class="w-full h-full flex items-center justify-center text-gray-500 font-bold">
                                                    <?php echo htmlspecialchars(mb_substr((string) ($row['name'] ?? 'U'), 0, 1), ENT_QUOTES, 'UTF-8'); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800"><?php echo htmlspecialchars((string) ($row['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p class="text-xs text-gray-500"><?php echo htmlspecialchars((string) ($row['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <?php if ($provider === 'google'): ?>
                                        <span class="px-2 py-1 rounded-md bg-blue-50 text-blue-600 text-xs font-bold border border-blue-100">구글</span>
                                    <?php elseif ($provider === 'kakao'): ?>
                                        <span class="px-2 py-1 rounded-md bg-yellow-50 text-yellow-700 text-xs font-bold border border-yellow-100">카카오</span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 rounded-md bg-gray-50 text-gray-600 text-xs font-bold border border-gray-100">이메일</span>
                                    <?php endif; ?>
                                </td>

                                <td class="px-6 py-4">
                                    <form method="POST" class="flex items-center gap-2">
                                        <input type="hidden" name="action" value="change_role">
                                        <input type="hidden" name="user_id" value="<?php echo (int) $row['id']; ?>">
                                        <select
                                            name="role"
                                            onchange="this.form.submit()"
                                            class="bg-transparent text-sm font-medium border-none focus:ring-0 cursor-pointer <?php echo (($row['role'] ?? '') === 'admin') ? 'text-purple-600 font-bold' : 'text-gray-700'; ?>">
                                            <option value="user" <?php echo (($row['role'] ?? '') === 'user') ? 'selected' : ''; ?>>일반 회원</option>
                                            <option value="admin" <?php echo (($row['role'] ?? '') === 'admin') ? 'selected' : ''; ?>>관리자</option>
                                        </select>
                                    </form>
                                </td>

                                <td class="px-6 py-4 min-w-[300px]">
                                    <div class="text-sm font-bold text-gray-800 mb-2">현재: <?php echo number_format((int) ($row['credits'] ?? 0)); ?></div>
                                    <form method="POST" class="flex flex-wrap items-center gap-2">
                                        <input type="hidden" name="action" value="update_credits">
                                        <input type="hidden" name="user_id" value="<?php echo (int) $row['id']; ?>">
                                        <select name="credit_mode" class="text-xs border rounded-md px-2 py-1">
                                            <option value="set">설정</option>
                                            <option value="adjust">증감</option>
                                        </select>
                                        <input
                                            type="number"
                                            name="credits"
                                            class="w-24 text-xs border rounded-md px-2 py-1"
                                            value="<?php echo (int) ($row['credits'] ?? 0); ?>"
                                            required>
                                        <input
                                            type="text"
                                            name="description"
                                            class="w-32 text-xs border rounded-md px-2 py-1"
                                            value="관리자 업데이트">
                                        <button type="submit" class="text-xs bg-purple-600 text-white px-3 py-1 rounded-md hover:bg-purple-700 transition">
                                            적용
                                        </button>
                                    </form>
                                </td>

                                <td class="px-6 py-4 min-w-[380px]">
                                    <div class="mb-2 text-sm">
                                        <?php if ($subPlanKey !== ''): ?>
                                            <p class="font-semibold text-gray-800">
                                                현재: <?php echo htmlspecialchars($subPlanKey, ENT_QUOTES, 'UTF-8'); ?>
                                                <span class="ml-1 text-xs <?php echo $isSubActive ? 'text-emerald-600' : 'text-gray-500'; ?>">
                                                    (<?php echo htmlspecialchars($subStatus !== '' ? $subStatus : 'unknown', ENT_QUOTES, 'UTF-8'); ?>)
                                                </span>
                                            </p>
                                            <p class="text-xs text-gray-500">
                                                만료일: <?php echo htmlspecialchars($subEndAt !== '' ? $subEndAt : '-', ENT_QUOTES, 'UTF-8'); ?>
                                            </p>
                                        <?php else: ?>
                                            <p class="text-xs text-gray-500">활성 구독 없음</p>
                                        <?php endif; ?>
                                    </div>
                                    <form method="POST" class="flex flex-wrap items-center gap-2">
                                        <input type="hidden" name="action" value="update_subscription">
                                        <input type="hidden" name="user_id" value="<?php echo (int) $row['id']; ?>">
                                        <select name="subscription_action" class="text-xs border rounded-md px-2 py-1">
                                            <option value="none">변경 없음</option>
                                            <option value="activate">구독 적용/변경</option>
                                            <option value="cancel">구독 해지</option>
                                        </select>
                                        <select name="subscription_plan_key" class="text-xs border rounded-md px-2 py-1 min-w-[140px]">
                                            <?php if (empty($subscriptionPlans)): ?>
                                                <option value="">구독 플랜 없음</option>
                                            <?php else: ?>
                                                <?php foreach ($subscriptionPlans as $planKey => $plan): ?>
                                                    <option value="<?php echo htmlspecialchars((string) $planKey, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $subPlanKey === (string) $planKey ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars((string) ($plan['name'] ?? $planKey), ENT_QUOTES, 'UTF-8'); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                        <button type="submit" class="text-xs bg-indigo-600 text-white px-3 py-1 rounded-md hover:bg-indigo-700 transition">
                                            적용
                                        </button>
                                    </form>
                                </td>

                                <td class="px-6 py-4 text-sm text-gray-500">
                                    <?php
                                    $createdAtRaw = (string) ($row['created_at'] ?? '');
                                    $createdAtTs = $createdAtRaw !== '' ? strtotime($createdAtRaw) : false;
                                    $createdAtLabel = $createdAtTs ? date('Y.m.d', $createdAtTs) : '-';

                                    $lastLoginRaw = (string) ($row['last_login_at'] ?? $row['last_login'] ?? $row['logged_in_at'] ?? '');
                                    $lastLoginTs = $lastLoginRaw !== '' ? strtotime($lastLoginRaw) : false;
                                    $lastLoginLabel = $lastLoginTs ? date('Y.m.d H:i', $lastLoginTs) : '-';
                                    ?>
                                    <div class="space-y-1">
                                        <p><span class="text-gray-400">가입일</span> <?php echo htmlspecialchars($createdAtLabel, ENT_QUOTES, 'UTF-8'); ?></p>
                                        <p><span class="text-gray-400">최근 로그인</span> <?php echo htmlspecialchars($lastLoginLabel, ENT_QUOTES, 'UTF-8'); ?></p>
                                    </div>
                                </td>

                                <td class="px-6 py-4 text-right">
                                    <form method="POST" onsubmit="return confirm('정말 이 회원을 삭제하시겠습니까?');" class="inline">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?php echo (int) $row['id']; ?>">
                                        <button type="submit" class="text-red-500 hover:text-red-700 transition">삭제</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($userTotalPages > 1): ?>
            <?php
            $userBaseQuery = [
                'page' => 'users',
                'search' => (string) ($search ?? ''),
            ];
            $userPrevQuery = $userBaseQuery;
            $userPrevQuery['user_page'] = max(1, $userPage - 1);
            $userNextQuery = $userBaseQuery;
            $userNextQuery['user_page'] = min($userTotalPages, $userPage + 1);

            $userStartPage = max(1, $userPage - 2);
            $userEndPage = min($userTotalPages, $userPage + 2);
            ?>
            <div class="px-6 py-4 border-t border-gray-100 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <p class="text-xs text-gray-500">
                    Showing <?php echo number_format($userStartIndex); ?>-<?php echo number_format($userEndIndex); ?>
                    of <?php echo number_format($userTotalRows); ?> users
                    (Page <?php echo number_format($userPage); ?> / <?php echo number_format($userTotalPages); ?>)
                </p>
                <div class="flex items-center gap-1">
                    <a
                        href="/omu-admin/?<?php echo htmlspecialchars(http_build_query($userPrevQuery), ENT_QUOTES, 'UTF-8'); ?>"
                        class="px-3 py-1.5 rounded-lg border text-sm <?php echo $userPage <= 1 ? 'pointer-events-none opacity-40 border-gray-200 text-gray-400' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                        Prev
                    </a>
                    <?php for ($p = $userStartPage; $p <= $userEndPage; $p++): ?>
                        <?php
                        $userPageQuery = $userBaseQuery;
                        $userPageQuery['user_page'] = $p;
                        ?>
                        <a
                            href="/omu-admin/?<?php echo htmlspecialchars(http_build_query($userPageQuery), ENT_QUOTES, 'UTF-8'); ?>"
                            class="px-3 py-1.5 rounded-lg border text-sm <?php echo $p === $userPage ? 'bg-gray-900 text-white border-gray-900' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                            <?php echo (int) $p; ?>
                        </a>
                    <?php endfor; ?>
                    <a
                        href="/omu-admin/?<?php echo htmlspecialchars(http_build_query($userNextQuery), ENT_QUOTES, 'UTF-8'); ?>"
                        class="px-3 py-1.5 rounded-lg border text-sm <?php echo $userPage >= $userTotalPages ? 'pointer-events-none opacity-40 border-gray-200 text-gray-400' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                        Next
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

