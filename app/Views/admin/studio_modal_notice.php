<?php require_once __DIR__ . '/_guard.php'; ?>
<?php
$noticeSlides = [];
$maxSlides = max(1, (int) ($studioModalNoticeMaxSlides ?? 20));
if (isset($studioModalNoticeSlides) && is_array($studioModalNoticeSlides)) {
    foreach ($studioModalNoticeSlides as $slide) {
        if (!is_array($slide)) {
            continue;
        }
        $imageUrl = trim((string) ($slide['image_url'] ?? ''));
        $detail = trim((string) ($slide['detail'] ?? ''));
        if ($imageUrl === '' && $detail === '') {
            continue;
        }
        $noticeSlides[] = [
            'image_url' => $imageUrl,
            'detail' => $detail,
        ];
    }
}
if (empty($noticeSlides) && isset($studioModalNoticeImages) && is_array($studioModalNoticeImages)) {
    foreach ($studioModalNoticeImages as $img) {
        $img = trim((string) $img);
        if ($img === '') {
            continue;
        }
        $noticeSlides[] = [
            'image_url' => $img,
            'detail' => '',
        ];
    }
}
if (empty($noticeSlides) && !empty($studioModalNoticeImageUrl)) {
    $noticeSlides[] = [
        'image_url' => trim((string) $studioModalNoticeImageUrl),
        'detail' => '',
    ];
}
$noticeSlides = array_slice($noticeSlides, 0, $maxSlides);
if (empty($noticeSlides)) {
    $noticeSlides[] = ['image_url' => '', 'detail' => ''];
}
$slidesJson = json_encode($noticeSlides, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($slidesJson === false) {
    $slidesJson = '[]';
}
?>
<div class="space-y-6">
    <?php if (!empty($message)): ?>
        <div class="bg-green-50 text-green-700 border border-green-200 rounded-xl px-4 py-3 text-sm">
            <?php echo htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="bg-red-50 text-red-700 border border-red-200 rounded-xl px-4 py-3 text-sm">
            <?php echo htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-6">
            <div>
                <h3 class="text-lg font-bold text-gray-800">스튜디오 모달 공지</h3>
                <p class="text-sm text-gray-500 mt-1">공지 슬라이드를 최대 <?php echo (int) $maxSlides; ?>개까지 등록하고, 각 슬라이드별 이미지/상세내용을 개별 관리합니다.</p>
            </div>
            <div class="text-xs text-gray-500">
                현재 버전:
                <span class="font-mono text-gray-700"><?php echo htmlspecialchars((string) ($studioModalNoticeVersion ?? '-'), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        </div>

        <form method="POST" action="/omu-admin/?page=studio_modal_notice" enctype="multipart/form-data" class="space-y-6">
            <input type="hidden" name="action" value="save_studio_modal_notice">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="studio_modal_notice_enabled" value="1" <?php echo ((string) ($studioModalNoticeEnabled ?? '0') === '1') ? 'checked' : ''; ?>>
                    <span>怨듭? 紐⑤떖 ?쒖꽦??/span>
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="studio_modal_notice_show_once" value="1" <?php echo ((string) ($studioModalNoticeShowOnce ?? '0') === '1') ? 'checked' : ''; ?>>
                    <span>釉뚮씪?곗? 湲곗? 1?뚮쭔 ?몄텧</span>
                </label>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">諛곗? ?띿뒪??/label>
                    <input type="text" name="studio_modal_notice_badge"
                        value="<?php echo htmlspecialchars((string) ($studioModalNoticeBadge ?? 'NEW'), ENT_QUOTES, 'UTF-8'); ?>"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">?쒕ぉ</label>
                    <input type="text" name="studio_modal_notice_title"
                        value="<?php echo htmlspecialchars((string) ($studioModalNoticeTitle ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none" required>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">遺?쒕ぉ</label>
                    <input type="text" name="studio_modal_notice_subtitle"
                        value="<?php echo htmlspecialchars((string) ($studioModalNoticeSubtitle ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">湲곕낯 ?ㅻ챸 (?щ씪?대뱶 ?곸꽭?댁슜 誘몄엯?????ъ슜)</label>
                    <textarea name="studio_modal_notice_body" rows="3"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"
                        required><?php echo htmlspecialchars((string) ($studioModalNoticeBody ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>
            </div>

            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-semibold text-gray-800">공지 슬라이드 (최대 <?php echo (int) $maxSlides; ?>개)</h4>
                    <button type="button" id="addNoticeSlideBtn"
                        class="px-3 py-1.5 rounded-lg border border-indigo-300 bg-indigo-50 text-indigo-700 text-xs font-semibold hover:bg-indigo-100 transition">
                        슬라이드 추가
                    </button>
                </div>
                <p class="text-xs text-gray-500">각 슬라이드마다 이미지와 상세 내용을 개별로 설정할 수 있습니다.</p>

                <p class="text-xs text-indigo-600">현재 최대 등록 가능 수: <?php echo (int) $maxSlides; ?>개</p>
                <div id="noticeSlidesWrap" class="space-y-4"></div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">1李?踰꾪듉 ?대쫫</label>
                    <input type="text" name="studio_modal_notice_primary_label"
                        value="<?php echo htmlspecialchars((string) ($studioModalNoticePrimaryLabel ?? 'Explore now'), ENT_QUOTES, 'UTF-8'); ?>"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">1李?踰꾪듉 留곹겕</label>
                    <input type="text" name="studio_modal_notice_primary_url"
                        value="<?php echo htmlspecialchars((string) ($studioModalNoticePrimaryUrl ?? '/studio/'), ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="/studio/brand.php"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">2李?踰꾪듉 ?대쫫</label>
                    <input type="text" name="studio_modal_notice_secondary_label"
                        value="<?php echo htmlspecialchars((string) ($studioModalNoticeSecondaryLabel ?? 'Maybe later'), ENT_QUOTES, 'UTF-8'); ?>"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">2李?踰꾪듉 留곹겕 (?좏깮)</label>
                    <input type="text" name="studio_modal_notice_secondary_url"
                        value="<?php echo htmlspecialchars((string) ($studioModalNoticeSecondaryUrl ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="/studio/"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">?몄텧 ?쒖옉 (YYYY-MM-DD HH:MM:SS, ?좏깮)</label>
                    <input type="text" name="studio_modal_notice_start_at"
                        value="<?php echo htmlspecialchars((string) ($studioModalNoticeStartAt ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="2026-02-13 00:00:00"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">?몄텧 醫낅즺 (YYYY-MM-DD HH:MM:SS, ?좏깮)</label>
                    <input type="text" name="studio_modal_notice_end_at"
                        value="<?php echo htmlspecialchars((string) ($studioModalNoticeEndAt ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="2026-12-31 23:59:59"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
            </div>

            <div class="flex justify-end pt-3 border-t">
                <button type="submit" class="bg-gray-900 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-gray-800">
                    怨듭? ???                </button>
            </div>
        </form>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-gray-800">怨듭? 蹂寃??대젰 / 濡ㅻ갚</h3>
            <span class="text-xs text-gray-500">理쒓렐 20嫄?/span>
        </div>

        <?php $changeLogs = isset($studioModalNoticeChangeLogs) && is_array($studioModalNoticeChangeLogs) ? $studioModalNoticeChangeLogs : []; ?>
        <?php if (empty($changeLogs)): ?>
            <p class="text-sm text-gray-500">??λ맂 蹂寃??대젰???놁뒿?덈떎.</p>
        <?php else: ?>
            <div class="space-y-2">
                <?php foreach ($changeLogs as $log): ?>
                    <?php
                    $logId = (int) ($log['id'] ?? 0);
                    $action = (string) ($log['action'] ?? '');
                    $note = trim((string) ($log['note'] ?? ''));
                    $adminEmail = trim((string) ($log['admin_email'] ?? ''));
                    $createdAt = (string) ($log['created_at'] ?? '');
                    $actionLabel = $action === 'rollback' ? '濡ㅻ갚' : ($action === 'update' ? '?섏젙' : $action);
                    ?>
                    <div class="border border-gray-200 rounded-lg p-3 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded bg-gray-100 text-gray-700 text-[11px] font-semibold"><?php echo htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="text-sm text-gray-800 truncate"><?php echo htmlspecialchars($note !== '' ? $note : ('log #' . $logId), ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <p class="text-[11px] text-gray-500 mt-1">#<?php echo $logId; ?> 쨌 <?php echo htmlspecialchars($adminEmail !== '' ? $adminEmail : '-', ENT_QUOTES, 'UTF-8'); ?> 쨌 <?php echo htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <?php if ($action !== 'rollback'): ?>
                            <form method="POST" action="/omu-admin/?page=studio_modal_notice" onsubmit="return confirm('???대젰 ?쒖젏?쇰줈 怨듭?瑜?濡ㅻ갚?섏떆寃좎뒿?덇퉴?');">
                                <input type="hidden" name="action" value="rollback_studio_modal_notice">
                                <input type="hidden" name="rollback_log_id" value="<?php echo $logId; ?>">
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-amber-300 text-amber-700 bg-amber-50 text-xs font-semibold hover:bg-amber-100 transition">
                                    ???쒖젏?쇰줈 濡ㅻ갚
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<template id="noticeSlideTemplate">
    <div class="notice-slide-row rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-3">
        <div class="flex items-center justify-between">
            <div class="text-sm font-semibold text-gray-800">
                ?щ씪?대뱶 <span class="slide-order"></span>
            </div>
            <button type="button"
                class="remove-slide-btn px-2.5 py-1 rounded-lg border border-red-300 text-red-600 bg-white hover:bg-red-50 text-xs font-semibold transition">
                ??젣
            </button>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="space-y-2">
                <label class="block text-xs font-semibold text-gray-700">?대?吏 URL</label>
                <input type="text" name="studio_modal_notice_slide_image_urls[]"
                    class="slide-image-url w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"
                    placeholder="/uploads/admin/studio-notices/sample.jpg">
                <label class="block text-xs font-semibold text-gray-700">?대?吏 ?낅줈??(?좏깮)</label>
                <input type="file" name="studio_modal_notice_slide_uploads[]"
                    class="slide-image-upload w-full px-3 py-2 border rounded-lg bg-white"
                    accept=".jpg,.jpeg,.png,.webp,.gif,image/*">
                <p class="text-[11px] text-gray-500">?낅줈???뚯씪???덉쑝硫?URL蹂대떎 ?곗꽑 ?곸슜?⑸땲??</p>
            </div>
            <div class="space-y-2">
                <label class="block text-xs font-semibold text-gray-700">?곸꽭?댁슜</label>
                <textarea name="studio_modal_notice_slide_details[]" rows="5"
                    class="slide-detail w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none resize-y"
                    placeholder="???대?吏 ?щ씪?대뱶???쒖떆???곸꽭 ?ㅻ챸???낅젰?섏꽭??"></textarea>
            </div>
        </div>
        <div class="w-full h-36 rounded-lg border bg-white overflow-hidden flex items-center justify-center text-xs text-gray-400">
            <img class="slide-preview w-full h-full object-cover hidden" alt="?щ씪?대뱶 ?대?吏 誘몃━蹂닿린">
            <span class="slide-preview-empty">誘몃━蹂닿린 ?놁쓬</span>
        </div>
    </div>
</template>

<script>
    (function () {
        const maxSlides = <?php echo (int) $maxSlides; ?>;
        const initialSlides = <?php echo $slidesJson; ?>;
        const wrap = document.getElementById('noticeSlidesWrap');
        const addBtn = document.getElementById('addNoticeSlideBtn');
        const tpl = document.getElementById('noticeSlideTemplate');
        if (!wrap || !addBtn || !tpl) return;

        function updateOrder() {
            const rows = Array.from(wrap.querySelectorAll('.notice-slide-row'));
            rows.forEach((row, idx) => {
                const order = row.querySelector('.slide-order');
                if (order) order.textContent = String(idx + 1);
                const removeBtn = row.querySelector('.remove-slide-btn');
                if (removeBtn) removeBtn.disabled = rows.length <= 1;
            });
            addBtn.disabled = rows.length >= maxSlides;
        }

        function bindPreview(row) {
            const urlInput = row.querySelector('.slide-image-url');
            const uploadInput = row.querySelector('.slide-image-upload');
            const previewImg = row.querySelector('.slide-preview');
            const previewEmpty = row.querySelector('.slide-preview-empty');
            if (!urlInput || !uploadInput || !previewImg || !previewEmpty) return;

            const renderByUrl = function (url) {
                const safeUrl = String(url || '').trim();
                if (safeUrl !== '') {
                    previewImg.src = safeUrl;
                    previewImg.classList.remove('hidden');
                    previewEmpty.classList.add('hidden');
                } else {
                    previewImg.removeAttribute('src');
                    previewImg.classList.add('hidden');
                    previewEmpty.classList.remove('hidden');
                }
            };

            urlInput.addEventListener('input', function () {
                if (uploadInput.files && uploadInput.files.length > 0) return;
                renderByUrl(urlInput.value);
            });

            uploadInput.addEventListener('change', function () {
                const file = uploadInput.files && uploadInput.files[0] ? uploadInput.files[0] : null;
                if (!file) {
                    renderByUrl(urlInput.value);
                    return;
                }
                if (file.size > 8 * 1024 * 1024) {
                    alert('?대?吏 ?뚯씪? 8MB ?댄븯留??낅줈?쒗븷 ???덉뒿?덈떎.');
                    uploadInput.value = '';
                    renderByUrl(urlInput.value);
                    return;
                }
                const objectUrl = URL.createObjectURL(file);
                previewImg.src = objectUrl;
                previewImg.classList.remove('hidden');
                previewEmpty.classList.add('hidden');
            });

            renderByUrl(urlInput.value);
        }

        function addSlide(data) {
            const rows = wrap.querySelectorAll('.notice-slide-row');
            if (rows.length >= maxSlides) {
                alert('슬라이드는 최대 ' + maxSlides + '개까지 추가할 수 있습니다.');
                return;
            }
            const node = tpl.content.firstElementChild.cloneNode(true);
            const imageInput = node.querySelector('.slide-image-url');
            const detailInput = node.querySelector('.slide-detail');
            if (imageInput) imageInput.value = String((data && data.image_url) || '');
            if (detailInput) detailInput.value = String((data && data.detail) || '');

            const removeBtn = node.querySelector('.remove-slide-btn');
            if (removeBtn) {
                removeBtn.addEventListener('click', function () {
                    node.remove();
                    updateOrder();
                });
            }

            wrap.appendChild(node);
            bindPreview(node);
            updateOrder();
        }

        addBtn.addEventListener('click', function () {
            addSlide({ image_url: '', detail: '' });
        });

        const seedSlides = Array.isArray(initialSlides) && initialSlides.length > 0
            ? initialSlides.slice(0, maxSlides)
            : [{ image_url: '', detail: '' }];
        seedSlides.forEach(addSlide);
        updateOrder();
    })();
</script>
