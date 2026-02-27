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
        <h3 class="text-lg font-bold text-gray-800 mb-2">SEO 설정 및 관리</h3>
        <p class="text-sm text-gray-500 mb-6">
            공개 사이트 헤더에서 사용하는 전역 SEO 메타데이터를 설정합니다.
        </p>

        <form method="POST" action="/omu-admin/?page=seo_settings" class="space-y-6">
            <input type="hidden" name="action" value="save_seo_settings">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Canonical 사이트 URL</label>
                    <input type="text" name="seo_site_url"
                        value="<?php echo htmlspecialchars($seoSiteUrl ?? ''); ?>"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"
                        placeholder="https://omu.co.kr">
                    <p class="mt-1 text-xs text-gray-500">권장: 프로토콜을 포함한 전체 URL (예: https://omu.co.kr)</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">사이트 이름</label>
                    <input type="text" name="seo_site_name"
                        value="<?php echo htmlspecialchars($seoSiteName ?? ''); ?>"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">제목 접미사</label>
                    <input type="text" name="seo_title_suffix"
                        value="<?php echo htmlspecialchars($seoTitleSuffix ?? ''); ?>"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"
                        placeholder="OMU">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">기본 제목</label>
                    <input type="text" name="seo_default_title"
                        value="<?php echo htmlspecialchars($seoDefaultTitle ?? ''); ?>"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">기본 설명</label>
                    <textarea name="seo_default_description" rows="3"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"><?php echo htmlspecialchars($seoDefaultDescription ?? ''); ?></textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">기본 키워드</label>
                    <input type="text" name="seo_default_keywords"
                        value="<?php echo htmlspecialchars($seoDefaultKeywords ?? ''); ?>"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"
                        placeholder="omu, ai 음악, 음악 생성기">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">기본 OG 이미지 (URL 또는 /경로)</label>
                    <input type="text" name="seo_default_image"
                        value="<?php echo htmlspecialchars($seoDefaultImage ?? ''); ?>"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"
                        placeholder="/images/omu-logo.png">
                </div>
            </div>

            <div class="border-t pt-5">
                <h4 class="text-base font-semibold text-gray-800 mb-3">크롤러 및 소셜</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Robots 정책</label>
                        <input type="text" name="seo_robots"
                            value="<?php echo htmlspecialchars($seoRobots ?? 'index,follow'); ?>"
                            class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"
                            placeholder="index,follow">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">트위터 카드</label>
                        <select name="seo_twitter_card"
                            class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                            <?php $twitterCard = (string) ($seoTwitterCard ?? 'summary_large_image'); ?>
                            <option value="summary_large_image" <?php echo $twitterCard === 'summary_large_image' ? 'selected' : ''; ?>>summary_large_image</option>
                            <option value="summary" <?php echo $twitterCard === 'summary' ? 'selected' : ''; ?>>summary</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="border-t pt-5">
                <h4 class="text-base font-semibold text-gray-800 mb-3">사이트 소유권 인증</h4>
                <div class="grid grid-cols-1 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">구글 인증 토큰</label>
                        <input type="text" name="seo_google_verification"
                            value="<?php echo htmlspecialchars($seoGoogleVerification ?? ''); ?>"
                            class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"
                            placeholder="google-site-verification token">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">네이버 인증 토큰</label>
                        <input type="text" name="seo_naver_verification"
                            value="<?php echo htmlspecialchars($seoNaverVerification ?? ''); ?>"
                            class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"
                            placeholder="naver-site-verification token">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">빙 인증 토큰</label>
                        <input type="text" name="seo_bing_verification"
                            value="<?php echo htmlspecialchars($seoBingVerification ?? ''); ?>"
                            class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"
                            placeholder="msvalidate.01 token">
                    </div>
                </div>
            </div>

            <div class="border-t pt-5">
                <h4 class="text-base font-semibold text-gray-800 mb-3">추가 Head 태그</h4>
                <textarea name="seo_extra_head" rows="6"
                    class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none font-mono text-sm"
                    placeholder="<meta name=&quot;example&quot; content=&quot;value&quot;>"><?php echo htmlspecialchars($seoExtraHead ?? ''); ?></textarea>
                <p class="mt-2 text-xs text-gray-500">해당 내용은 공개 페이지의 <code>&lt;head&gt;</code>에 원본 HTML로 삽입됩니다.</p>
            </div>

            <div class="flex justify-end pt-3 border-t">
                <button type="submit" class="bg-gray-900 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-gray-800">
                    SEO 설정 저장
                </button>
            </div>
        </form>

        <div class="mt-6 pt-5 border-t">
            <h4 class="text-base font-semibold text-gray-800 mb-3">SEO 엔드포인트</h4>
            <div class="flex flex-wrap items-center gap-3 text-sm">
                <a href="/robots.txt" target="_blank" rel="noopener"
                    class="inline-flex items-center px-3 py-1.5 rounded-lg border border-gray-300 hover:border-gray-500 text-gray-700 hover:text-gray-900 transition">
                    robots.txt 열기
                </a>
                <a href="/sitemap.xml" target="_blank" rel="noopener"
                    class="inline-flex items-center px-3 py-1.5 rounded-lg border border-gray-300 hover:border-gray-500 text-gray-700 hover:text-gray-900 transition">
                    sitemap.xml 열기
                </a>
            </div>
        </div>
    </div>
</div>
