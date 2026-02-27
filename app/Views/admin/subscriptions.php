<?php require_once __DIR__ . '/_guard.php'; ?>
<?php
$planCatalog = is_array($planCatalog ?? null) ? $planCatalog : [];
$activeSubscriptions = is_array($activeSubscriptions ?? null) ? $activeSubscriptions : [];
$lockedSlugs = ['starter', 'popular', 'pro', 'pro_monthly', 'studio_monthly'];
?>
<div class="space-y-6">
    <?php if (!empty($message)): ?>
        <div class="bg-green-50 text-green-700 px-5 py-3 rounded-xl border border-green-100 text-sm"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="bg-red-50 text-red-700 px-5 py-3 rounded-xl border border-red-100 text-sm"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex items-center justify-between gap-3 mb-4">
            <div>
                <h3 class="text-lg font-semibold text-gray-800">구독/크레딧 플랜 관리</h3>
                <p class="text-sm text-gray-500 mt-1">가격, 혜택, 카드 설명 문구를 직접 수정할 수 있습니다.</p>
            </div>
            <button type="button" id="addPlanRowBtn" class="px-4 py-2 rounded-lg bg-gray-900 text-white text-sm hover:bg-gray-800 transition">플랜 추가</button>
        </div>

        <form method="POST" id="planEditorForm">
            <input type="hidden" name="action" value="save_subscription_plans">
            <input type="hidden" name="plans_json" id="plansJsonInput" value="">
            <input type="hidden" name="deleted_slugs_json" id="deletedSlugsJsonInput" value="[]">

            <div class="overflow-x-auto border border-gray-100 rounded-xl">
                <table class="w-full text-left text-sm min-w-[2050px]">
                    <thead class="bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="px-3 py-3">Slug</th>
                            <th class="px-3 py-3">플랜명</th>
                            <th class="px-3 py-3">유형</th>
                            <th class="px-3 py-3">배지</th>
                            <th class="px-3 py-3">서브타이틀</th>
                            <th class="px-3 py-3">설명</th>
                            <th class="px-3 py-3">상세 항목 (줄바꿈)</th>
                            <th class="px-3 py-3">가격</th>
                            <th class="px-3 py-3">크레딧</th>
                            <th class="px-3 py-3">월 지급</th>
                            <th class="px-3 py-3">우선순위</th>
                            <th class="px-3 py-3">동시 대기</th>
                            <th class="px-3 py-3">Playlist</th>
                            <th class="px-3 py-3">HQ</th>
                            <th class="px-3 py-3">스템</th>
                            <th class="px-3 py-3">활성</th>
                            <th class="px-3 py-3">삭제</th>
                        </tr>
                    </thead>
                    <tbody id="planEditorBody" class="divide-y divide-gray-100">
                        <?php foreach ($planCatalog as $slug => $plan): ?>
                            <?php
                            $type = (string) ($plan['type'] ?? 'credit_pack');
                            $isSubscription = $type === 'subscription';
                            $featuresText = '';
                            if (is_array($plan['features'] ?? null)) {
                                $featuresText = implode("\n", array_map('strval', $plan['features']));
                            } elseif (is_string($plan['features'] ?? null)) {
                                $featuresText = (string) $plan['features'];
                            }
                            ?>
                            <tr data-row="1" class="hover:bg-gray-50 align-top">
                                <td class="px-3 py-2">
                                    <input data-field="slug" type="text" value="<?php echo htmlspecialchars((string) ($plan['slug'] ?? $slug), ENT_QUOTES, 'UTF-8'); ?>" class="w-36 px-2 py-1 border rounded-md text-sm" <?php echo in_array($slug, $lockedSlugs, true) ? 'readonly' : ''; ?>>
                                </td>
                                <td class="px-3 py-2">
                                    <input data-field="name" type="text" value="<?php echo htmlspecialchars((string) ($plan['name'] ?? $slug), ENT_QUOTES, 'UTF-8'); ?>" class="w-44 px-2 py-1 border rounded-md text-sm">
                                </td>
                                <td class="px-3 py-2">
                                    <select data-field="type" class="w-36 px-2 py-1 border rounded-md text-sm plan-type-select">
                                        <option value="credit_pack" <?php echo $type === 'credit_pack' ? 'selected' : ''; ?>>credit_pack</option>
                                        <option value="subscription" <?php echo $type === 'subscription' ? 'selected' : ''; ?>>subscription</option>
                                    </select>
                                </td>
                                <td class="px-3 py-2">
                                    <input data-field="badge" type="text" value="<?php echo htmlspecialchars((string) ($plan['badge'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="w-24 px-2 py-1 border rounded-md text-sm" placeholder="BEST">
                                </td>
                                <td class="px-3 py-2">
                                    <input data-field="subtitle" type="text" value="<?php echo htmlspecialchars((string) ($plan['subtitle'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="w-52 px-2 py-1 border rounded-md text-sm" placeholder="짧은 한 줄">
                                </td>
                                <td class="px-3 py-2">
                                    <textarea data-field="description" rows="2" class="w-72 px-2 py-1 border rounded-md text-sm" placeholder="카드 설명"><?php echo htmlspecialchars((string) ($plan['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                                </td>
                                <td class="px-3 py-2">
                                    <textarea data-field="features" rows="4" class="w-72 px-2 py-1 border rounded-md text-xs" placeholder="한 줄에 하나씩 입력"><?php echo htmlspecialchars($featuresText, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                </td>
                                <td class="px-3 py-2">
                                    <input data-field="amount" type="number" min="0" value="<?php echo (int) ($plan['amount'] ?? 0); ?>" class="w-28 px-2 py-1 border rounded-md text-sm">
                                </td>
                                <td class="px-3 py-2">
                                    <input data-field="credits" type="number" min="0" value="<?php echo (int) ($plan['credits'] ?? 0); ?>" class="w-24 px-2 py-1 border rounded-md text-sm">
                                </td>
                                <td class="px-3 py-2">
                                    <input data-field="monthly_credits" type="number" min="0" value="<?php echo (int) ($plan['monthly_credits'] ?? 0); ?>" class="w-28 px-2 py-1 border rounded-md text-sm subscription-only <?php echo $isSubscription ? '' : 'bg-gray-100'; ?>" <?php echo $isSubscription ? '' : 'disabled'; ?>>
                                </td>
                                <td class="px-3 py-2">
                                    <input data-field="priority_tier" type="number" min="0" value="<?php echo (int) ($plan['priority_tier'] ?? 0); ?>" class="w-20 px-2 py-1 border rounded-md text-sm subscription-only <?php echo $isSubscription ? '' : 'bg-gray-100'; ?>" <?php echo $isSubscription ? '' : 'disabled'; ?>>
                                </td>
                                <td class="px-3 py-2">
                                    <input data-field="max_pending_tasks" type="number" min="1" value="<?php echo (int) ($plan['max_pending_tasks'] ?? 1); ?>" class="w-20 px-2 py-1 border rounded-md text-sm subscription-only <?php echo $isSubscription ? '' : 'bg-gray-100'; ?>" <?php echo $isSubscription ? '' : 'disabled'; ?>>
                                </td>
                                <td class="px-3 py-2">
                                    <input data-field="max_playlists" type="number" min="0" value="<?php echo (int) ($plan['max_playlists'] ?? 0); ?>" class="w-24 px-2 py-1 border rounded-md text-sm subscription-only <?php echo $isSubscription ? '' : 'bg-gray-100'; ?>" <?php echo $isSubscription ? '' : 'disabled'; ?>>
                                </td>
                                <td class="px-3 py-2 text-center">
                                    <input data-field="hq_download" type="checkbox" class="subscription-only" <?php echo !empty($plan['hq_download']) ? 'checked' : ''; ?> <?php echo $isSubscription ? '' : 'disabled'; ?>>
                                </td>
                                <td class="px-3 py-2 text-center">
                                    <input data-field="stem_download" type="checkbox" class="subscription-only" <?php echo !empty($plan['stem_download']) ? 'checked' : ''; ?> <?php echo $isSubscription ? '' : 'disabled'; ?>>
                                </td>
                                <td class="px-3 py-2 text-center">
                                    <input data-field="is_active" type="checkbox" <?php echo !empty($plan['is_active']) ? 'checked' : ''; ?>>
                                </td>
                                <td class="px-3 py-2 text-center">
                                    <button type="button" class="text-red-500 hover:text-red-700 remove-plan-row">삭제</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex items-center justify-between">
                <p class="text-xs text-gray-500">행 삭제 후 저장하면 실제 플랜에서 제거됩니다.</p>
                <button type="submit" class="px-5 py-2 rounded-lg bg-purple-600 text-white text-sm hover:bg-purple-500 transition">저장</button>
            </div>
        </form>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">최근 구독 상태</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm min-w-[900px]">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-4 py-3">업데이트</th>
                        <th class="px-4 py-3">사용자</th>
                        <th class="px-4 py-3">플랜</th>
                        <th class="px-4 py-3">상태</th>
                        <th class="px-4 py-3">월 크레딧</th>
                        <th class="px-4 py-3">우선순위</th>
                        <th class="px-4 py-3">대기 한도</th>
                        <th class="px-4 py-3">구독 기간</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($activeSubscriptions)): ?>
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-gray-500">구독 데이터가 없습니다.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($activeSubscriptions as $row): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-gray-500"><?php echo htmlspecialchars((string) ($row['updated_at'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars((string) ($row['name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="text-xs text-gray-500"><?php echo htmlspecialchars((string) ($row['email'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></p>
                                </td>
                                <td class="px-4 py-3 text-gray-700"><?php echo htmlspecialchars((string) ($row['plan_key'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3 text-gray-700"><?php echo htmlspecialchars((string) ($row['status'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3 text-gray-700"><?php echo number_format((int) ($row['monthly_credits'] ?? 0)); ?></td>
                                <td class="px-4 py-3 text-gray-700"><?php echo (int) ($row['priority_tier'] ?? 0); ?></td>
                                <td class="px-4 py-3 text-gray-700"><?php echo (int) ($row['max_pending_tasks'] ?? 1); ?></td>
                                <td class="px-4 py-3 text-gray-500">
                                    <?php echo htmlspecialchars((string) ($row['current_period_start'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>
                                    <span class="text-gray-400">~</span>
                                    <?php echo htmlspecialchars((string) ($row['current_period_end'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    (function () {
        var body = document.getElementById('planEditorBody');
        var addBtn = document.getElementById('addPlanRowBtn');
        var form = document.getElementById('planEditorForm');
        var jsonInput = document.getElementById('plansJsonInput');
        var deletedInput = document.getElementById('deletedSlugsJsonInput');
        var deletedSlugs = {};

        function getValue(el) {
            return el ? String(el.value || '') : '';
        }

        function getFeatures(el) {
            return getValue(el)
                .split(/\r\n|\r|\n/)
                .map(function (line) { return line.trim(); })
                .filter(function (line) { return line !== ''; });
        }

        function refreshRowByType(row) {
            var typeEl = row.querySelector('[data-field="type"]');
            var isSub = !!(typeEl && typeEl.value === 'subscription');
            row.querySelectorAll('.subscription-only').forEach(function (el) {
                el.disabled = !isSub;
                if (isSub) {
                    el.classList.remove('bg-gray-100');
                } else {
                    el.classList.add('bg-gray-100');
                }
            });
        }

        function bindRow(row) {
            var typeEl = row.querySelector('[data-field="type"]');
            if (typeEl) {
                typeEl.addEventListener('change', function () {
                    refreshRowByType(row);
                });
            }

            var removeBtn = row.querySelector('.remove-plan-row');
            if (removeBtn) {
                removeBtn.addEventListener('click', function () {
                    var slug = getValue(row.querySelector('[data-field="slug"]')).trim().toLowerCase();
                    if (slug !== '') {
                        deletedSlugs[slug] = true;
                    }
                    row.remove();
                });
            }
        }

        function buildRowHtml() {
            var uid = Math.random().toString(36).slice(2, 8);
            return '' +
                '<tr data-row="1" class="hover:bg-gray-50 align-top">' +
                    '<td class="px-3 py-2"><input data-field="slug" type="text" value="custom_' + uid + '" class="w-36 px-2 py-1 border rounded-md text-sm"></td>' +
                    '<td class="px-3 py-2"><input data-field="name" type="text" value="Custom Plan" class="w-44 px-2 py-1 border rounded-md text-sm"></td>' +
                    '<td class="px-3 py-2">' +
                        '<select data-field="type" class="w-36 px-2 py-1 border rounded-md text-sm plan-type-select">' +
                            '<option value="credit_pack">credit_pack</option>' +
                            '<option value="subscription">subscription</option>' +
                        '</select>' +
                    '</td>' +
                    '<td class="px-3 py-2"><input data-field="badge" type="text" value="" class="w-24 px-2 py-1 border rounded-md text-sm" placeholder="BEST"></td>' +
                    '<td class="px-3 py-2"><input data-field="subtitle" type="text" value="" class="w-52 px-2 py-1 border rounded-md text-sm" placeholder="짧은 한 줄"></td>' +
                    '<td class="px-3 py-2"><textarea data-field="description" rows="2" class="w-72 px-2 py-1 border rounded-md text-sm" placeholder="카드 설명"></textarea></td>' +
                    '<td class="px-3 py-2"><textarea data-field="features" rows="4" class="w-72 px-2 py-1 border rounded-md text-xs" placeholder="한 줄에 하나씩 입력"></textarea></td>' +
                    '<td class="px-3 py-2"><input data-field="amount" type="number" min="0" value="0" class="w-28 px-2 py-1 border rounded-md text-sm"></td>' +
                    '<td class="px-3 py-2"><input data-field="credits" type="number" min="0" value="0" class="w-24 px-2 py-1 border rounded-md text-sm"></td>' +
                    '<td class="px-3 py-2"><input data-field="monthly_credits" type="number" min="0" value="0" class="w-28 px-2 py-1 border rounded-md text-sm subscription-only bg-gray-100" disabled></td>' +
                    '<td class="px-3 py-2"><input data-field="priority_tier" type="number" min="0" value="0" class="w-20 px-2 py-1 border rounded-md text-sm subscription-only bg-gray-100" disabled></td>' +
                    '<td class="px-3 py-2"><input data-field="max_pending_tasks" type="number" min="1" value="1" class="w-20 px-2 py-1 border rounded-md text-sm subscription-only bg-gray-100" disabled></td>' +
                    '<td class="px-3 py-2"><input data-field="max_playlists" type="number" min="0" value="0" class="w-24 px-2 py-1 border rounded-md text-sm subscription-only bg-gray-100" disabled></td>' +
                    '<td class="px-3 py-2 text-center"><input data-field="hq_download" type="checkbox" class="subscription-only" disabled></td>' +
                    '<td class="px-3 py-2 text-center"><input data-field="stem_download" type="checkbox" class="subscription-only" disabled></td>' +
                    '<td class="px-3 py-2 text-center"><input data-field="is_active" type="checkbox" checked></td>' +
                    '<td class="px-3 py-2 text-center"><button type="button" class="text-red-500 hover:text-red-700 remove-plan-row">삭제</button></td>' +
                '</tr>';
        }

        function collectPlans() {
            var rows = Array.from(body.querySelectorAll('tr[data-row="1"]'));
            return rows.map(function (row) {
                var get = function (field) { return row.querySelector('[data-field="' + field + '"]'); };
                var type = getValue(get('type')).trim() || 'credit_pack';
                var isSub = type === 'subscription';
                return {
                    slug: getValue(get('slug')).trim(),
                    name: getValue(get('name')).trim(),
                    type: type,
                    badge: getValue(get('badge')).trim(),
                    subtitle: getValue(get('subtitle')).trim(),
                    description: getValue(get('description')).trim(),
                    features: getFeatures(get('features')),
                    amount: Number(getValue(get('amount')) || 0),
                    credits: Number(getValue(get('credits')) || 0),
                    monthly_credits: isSub ? Number(getValue(get('monthly_credits')) || 0) : 0,
                    priority_tier: isSub ? Number(getValue(get('priority_tier')) || 0) : 0,
                    max_pending_tasks: isSub ? Number(getValue(get('max_pending_tasks')) || 1) : 1,
                    max_playlists: isSub ? Math.max(0, Number(getValue(get('max_playlists')) || 0)) : 0,
                    hq_download: isSub ? !!(get('hq_download') && get('hq_download').checked) : false,
                    stem_download: isSub ? !!(get('stem_download') && get('stem_download').checked) : false,
                    is_active: !!(get('is_active') && get('is_active').checked)
                };
            }).filter(function (plan) {
                return plan.slug !== '';
            });
        }

        Array.from(body.querySelectorAll('tr[data-row="1"]')).forEach(function (row) {
            bindRow(row);
            refreshRowByType(row);
        });

        if (addBtn) {
            addBtn.addEventListener('click', function () {
                body.insertAdjacentHTML('beforeend', buildRowHtml());
                var row = body.querySelector('tr[data-row="1"]:last-child');
                if (row) {
                    bindRow(row);
                    refreshRowByType(row);
                }
            });
        }

        if (form) {
            form.addEventListener('submit', function (e) {
                var plans = collectPlans();
                if (!plans.length) {
                    e.preventDefault();
                    alert('최소 1개 이상의 플랜이 필요합니다.');
                    return;
                }

                var currentSlugs = {};
                plans.forEach(function (plan) {
                    currentSlugs[String(plan.slug || '').trim().toLowerCase()] = true;
                });

                var deleted = Object.keys(deletedSlugs).filter(function (slug) {
                    return !currentSlugs[slug];
                });

                jsonInput.value = JSON.stringify(plans);
                if (deletedInput) {
                    deletedInput.value = JSON.stringify(deleted);
                }
            });
        }
    })();
</script>
