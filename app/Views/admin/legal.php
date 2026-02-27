<?php
$termsContent = (string) Settings::get('TERMS_CONTENT', '');
$privacyContent = (string) Settings::get('PRIVACY_CONTENT', '');

if (($termsContent === '' || $privacyContent === '') && !function_exists('site_footer_load_data')) {
    $footerPath = __DIR__ . '/../../../public/includes/site_footer.php';
    if (is_file($footerPath)) {
        ob_start();
        include $footerPath;
        ob_end_clean();
    }
}

if (function_exists('site_footer_load_data')) {
    $footerDefaults = site_footer_load_data();
    if ($termsContent === '') {
        $termsContent = (string) ($footerDefaults['terms_content'] ?? '');
    }
    if ($privacyContent === '') {
        $privacyContent = (string) ($footerDefaults['privacy_content'] ?? '');
    }
}
?>
<div class="space-y-6">
    <div class="rounded-2xl border border-gray-200 bg-white p-7 shadow-sm md:p-8">
        <div class="mb-7 space-y-2">
            <h3 class="text-xl font-semibold text-gray-800">이용약관 및 개인정보처리방침 관리</h3>
            <p class="text-sm text-gray-500">푸터 모달에 표시되는 문서를 수정합니다. 저장 시 즉시 반영됩니다.</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" class="space-y-8">
            <input type="hidden" name="action" value="save_legal">

            <section class="space-y-3">
                <label for="terms_content" class="block text-sm font-semibold text-gray-700">이용약관</label>
                <textarea id="terms_content" name="terms_content" rows="20"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50 p-4 font-mono text-sm leading-6 shadow-sm focus:border-cyan-500 focus:ring-cyan-500"><?php echo htmlspecialchars($termsContent); ?></textarea>
                <p class="text-xs text-gray-500">허용 태그: h3, p, ul, li, strong, em, a</p>
            </section>

            <section class="space-y-3 pt-1">
                <label for="privacy_content" class="block text-sm font-semibold text-gray-700">개인정보처리방침</label>
                <textarea id="privacy_content" name="privacy_content" rows="20"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50 p-4 font-mono text-sm leading-6 shadow-sm focus:border-cyan-500 focus:ring-cyan-500"><?php echo htmlspecialchars($privacyContent); ?></textarea>
                <p class="text-xs text-gray-500">허용 태그: h3, p, ul, li, strong, em, a</p>
            </section>

            <div class="flex justify-end pt-1">
                <button type="submit" class="rounded-lg bg-cyan-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-cyan-700">저장하기</button>
            </div>
        </form>
    </div>
</div>