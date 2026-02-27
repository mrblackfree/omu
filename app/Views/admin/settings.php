<?php require_once __DIR__ . '/_guard.php'; ?>
<div class="space-y-6">
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h3 class="text-lg font-bold text-gray-800 mb-2">사이트 기본 설정</h3>
        <p class="text-sm text-gray-500">결제(PG) 설정은 좌측 메뉴의 <strong>결제 설정</strong> 페이지에서 관리합니다.</p>
    </div>

    <?php if (!empty($message)): ?>
    <div class="p-4 rounded-lg bg-green-50 text-green-700 border border-green-200">
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
    <div class="p-4 rounded-lg bg-red-50 text-red-700 border border-red-200">
        <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h3 class="text-lg font-bold text-gray-800 mb-2">메인 홈페이지 테마</h3>
        <p class="text-sm text-gray-500 mb-6">기본 메인과 모듈형 테마 메인 사이를 전환합니다.</p>

        <form method="POST" class="space-y-5">
            <input type="hidden" name="action" value="save_home_theme">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">테마</label>
                    <select name="home_theme" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none text-sm">
                        <?php foreach ((array) ($homeThemeOptions ?? []) as $theme): ?>
                            <?php
                            $slug = (string) ($theme['slug'] ?? 'default');
                            $label = (string) ($theme['label'] ?? $slug);
                            $isAvailable = !empty($theme['is_available']);
                            $isSelected = ((string) ($homeTheme ?? 'default') === $slug);
                            ?>
                            <option value="<?php echo htmlspecialchars($slug); ?>" <?php echo $isSelected ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($label . ($isAvailable ? '' : ' (파일 없음)')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-xs text-gray-600">
                    <p class="font-semibold text-gray-700 mb-1">모듈 정리 절차</p>
                    <p>1) <strong>기본 메인 테마</strong> 선택</p>
                    <p>2) <code>/public/themes/</code> 내 모듈 파일 삭제</p>
                    <p>3) 카드 목록 파일: <code>/public/themes/kids_cards_theme.cards.json</code></p>
                    <p>4) 파일이 없으면 자동으로 기본 메인으로 복귀</p>
                </div>
            </div>

            <div class="flex justify-end pt-2 border-t">
                <button type="submit" class="bg-indigo-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-indigo-700">메인 테마 저장</button>
            </div>
        </form>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h3 class="text-lg font-bold text-gray-800 mb-6 border-b pb-4">소셜 로그인 설정 (Google / Kakao / Naver)</h3>

        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="save_social">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-4">
                    <h4 class="font-bold text-gray-700">Google 로그인</h4>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Client ID</label>
                        <input type="text" name="google_client_id" value="<?php echo htmlspecialchars($googleClientId ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none font-mono text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Client Secret</label>
                        <input type="password" name="google_client_secret" value="<?php echo htmlspecialchars($googleClientSecret ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none font-mono text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Redirect URI</label>
                        <input type="text" name="google_redirect_uri" value="<?php echo htmlspecialchars($googleRedirectUri ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none font-mono text-sm text-gray-500">
                    </div>
                </div>

                <div class="space-y-4">
                    <h4 class="font-bold text-gray-700">Kakao 로그인</h4>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">REST API Key</label>
                        <input type="text" name="kakao_client_id" value="<?php echo htmlspecialchars($kakaoClientId ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-yellow-500 outline-none font-mono text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">JavaScript Key (공유용)</label>
                        <input type="text" name="kakao_javascript_key" value="<?php echo htmlspecialchars($kakaoJavascriptKey ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-yellow-500 outline-none font-mono text-sm">
                        <p class="mt-1 text-xs text-gray-500">카카오톡 공유하기는 JavaScript Key를 사용합니다.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Client Secret</label>
                        <input type="password" name="kakao_client_secret" value="<?php echo htmlspecialchars($kakaoClientSecret ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-yellow-500 outline-none font-mono text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Redirect URI</label>
                        <input type="text" name="kakao_redirect_uri" value="<?php echo htmlspecialchars($kakaoRedirectUri ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-yellow-500 outline-none font-mono text-sm text-gray-500">
                    </div>
                </div>

                <div class="space-y-4 md:col-span-2">
                    <h4 class="font-bold text-gray-700">Naver 로그인</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Client ID</label>
                            <input type="text" name="naver_client_id" value="<?php echo htmlspecialchars($naverClientId ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 outline-none font-mono text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Client Secret</label>
                            <input type="password" name="naver_client_secret" value="<?php echo htmlspecialchars($naverClientSecret ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 outline-none font-mono text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Redirect URI</label>
                            <input type="text" name="naver_redirect_uri" value="<?php echo htmlspecialchars($naverRedirectUri ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 outline-none font-mono text-sm text-gray-500">
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-4 border-t">
                <button type="submit" class="bg-purple-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-purple-700">소셜 설정 저장</button>
            </div>
        </form>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h3 class="text-lg font-bold text-gray-800 mb-2">고급 푸터 설정</h3>
        <p class="text-sm text-gray-500 mb-6">여기서 저장한 내용은 메인/스튜디오/관리자 페이지 하단 푸터에 공통 반영됩니다.</p>

        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="save_footer">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">브랜드명</label>
                    <input type="text" name="footer_brand_title" value="<?php echo htmlspecialchars($footerBrandTitle ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">회사명</label>
                    <input type="text" name="footer_company_name" value="<?php echo htmlspecialchars($footerCompanyName ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">슬로건</label>
                    <input type="text" name="footer_tagline" value="<?php echo htmlspecialchars($footerTagline ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">사업자 정보</label>
                    <input type="text" name="footer_business_info" value="<?php echo htmlspecialchars($footerBusinessInfo ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">주소</label>
                    <input type="text" name="footer_address" value="<?php echo htmlspecialchars($footerAddress ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">전화번호</label>
                    <input type="text" name="footer_contact_phone" value="<?php echo htmlspecialchars($footerContactPhone ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">이메일</label>
                    <input type="text" name="footer_contact_email" value="<?php echo htmlspecialchars($footerContactEmail ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Studio 카카오 오픈채팅 URL</label>
                    <input type="text" name="studio_openchat_url" value="<?php echo htmlspecialchars($studioOpenChatUrl ?? ''); ?>" placeholder="https://open.kakao.com/o/..." class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                    <p class="mt-1 text-xs text-gray-500">스튜디오 우측 패널 버튼에 사용됩니다. 오픈채팅 입장 시 +5 크레딧 안내가 표시됩니다.</p>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">저작권 문구</label>
                    <input type="text" name="footer_copyright" value="<?php echo htmlspecialchars($footerCopyright ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                    <p class="mt-1 text-xs text-gray-500">{year}를 입력하면 현재 연도로 자동 치환됩니다.</p>
                </div>
            </div>

            <div class="border-t pt-5">
                <h4 class="font-semibold text-gray-800 mb-3">링크 버튼</h4>
                <div class="space-y-3">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <input type="text" name="footer_link_1_label" value="<?php echo htmlspecialchars($footerLink1Label ?? ''); ?>" placeholder="링크1 라벨" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                        <input type="text" name="footer_link_1_url" value="<?php echo htmlspecialchars($footerLink1Url ?? ''); ?>" placeholder="링크1 URL" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <input type="text" name="footer_link_2_label" value="<?php echo htmlspecialchars($footerLink2Label ?? ''); ?>" placeholder="링크2 라벨" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                        <input type="text" name="footer_link_2_url" value="<?php echo htmlspecialchars($footerLink2Url ?? ''); ?>" placeholder="링크2 URL" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <input type="text" name="footer_link_3_label" value="<?php echo htmlspecialchars($footerLink3Label ?? ''); ?>" placeholder="링크3 라벨" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                        <input type="text" name="footer_link_3_url" value="<?php echo htmlspecialchars($footerLink3Url ?? ''); ?>" placeholder="링크3 URL" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-4 border-t">
                <button type="submit" class="bg-gray-900 text-white px-6 py-2 rounded-lg font-medium hover:bg-black">푸터 설정 저장</button>
            </div>
        </form>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h3 class="text-lg font-bold text-gray-800 mb-2">I18N / Auto Translation</h3>
        <p class="text-sm text-gray-500 mb-6">
            Add language codes for global UI translation. English (`en`) is already enabled by default.
        </p>

        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="save_i18n">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700">
                    <input type="checkbox" name="i18n_enabled" value="1" <?php echo ($i18nEnabled ?? '1') === '1' ? 'checked' : ''; ?>>
                    Enable language switch and translation
                </label>

                <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700">
                    <input type="checkbox" name="i18n_auto_translate" value="1" <?php echo ($i18nAutoTranslate ?? '1') === '1' ? 'checked' : ''; ?>>
                    Enable automatic translation for unknown strings
                </label>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Default language code</label>
                    <input type="text" name="i18n_default_lang" value="<?php echo htmlspecialchars($i18nDefaultLang ?? 'ko'); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none font-mono text-sm" placeholder="ko">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Translation provider</label>
                    <select name="i18n_provider" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none text-sm">
                        <option value="google_free" <?php echo ($i18nProvider ?? 'google_free') === 'google_free' ? 'selected' : ''; ?>>google_free</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Max text length per item</label>
                    <input type="number" min="40" max="3000" name="i18n_max_text_length" value="<?php echo (int) ($i18nMaxTextLength ?? 1200); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Batch size</label>
                    <input type="number" min="5" max="100" name="i18n_batch_size" value="<?php echo (int) ($i18nBatchSize ?? 30); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none text-sm">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Supported languages JSON</label>
                    <textarea name="i18n_languages" rows="10" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none font-mono text-xs"><?php echo htmlspecialchars($i18nLanguagesJson ?? ''); ?></textarea>
                    <p class="mt-2 text-xs text-gray-500">
                        Format: `[{"code":"ko","label":"Korean","native_label":"한국어"},{"code":"en","label":"English","native_label":"English"}]`
                    </p>
                </div>
            </div>

            <div class="flex justify-end pt-4 border-t">
                <button type="submit" class="bg-indigo-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-indigo-700">Save I18N Settings</button>
            </div>
        </form>
    </div>
</div>
