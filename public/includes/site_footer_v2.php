<?php
if (!function_exists('site_footer_h')) {
    function site_footer_h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('site_footer_load_data')) {
    function site_footer_load_data(): array
    {
        $defaultTermsContent = <<<'HTML'
<div class="space-y-7 legal-doc">
    <section class="space-y-2">
        <h3>제1조 (목적)</h3>
        <p>본 약관은 OMU(이하 "회사")가 제공하는 AI 기반 음악 생성 및 관련 서비스(이하 "서비스")의 이용조건, 회사와 회원의 권리 및 의무, 책임사항 및 기타 필요한 사항을 규정함을 목적으로 합니다.</p>
    </section>

    <section class="space-y-2">
        <h3>제2조 (정의)</h3>
        <ul>
            <li>"회원"이란 본 약관에 동의하고 회사와 이용계약을 체결한 자를 말합니다.</li>
            <li>"서비스"란 회사가 제공하는 음악 생성, 재생, 저장, 다운로드, 공유 및 부가 기능 일체를 의미합니다.</li>
            <li>"크레딧"이란 서비스 내 유료 또는 이벤트 방식으로 제공되어 기능 이용에 사용되는 전자적 사용 단위를 말합니다.</li>
            <li>"콘텐츠"란 회원이 입력하거나 서비스 이용 과정에서 생성된 텍스트, 음원, 이미지, 메타데이터 등 일체의 정보를 의미합니다.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h3>제3조 (약관의 효력 및 변경)</h3>
        <p>본 약관은 서비스 화면에 게시하거나 기타 방법으로 회원에게 공지함으로써 효력이 발생합니다. 회사는 관련 법령을 위반하지 않는 범위에서 약관을 변경할 수 있으며, 중요한 변경사항은 시행일 7일 전(회원에게 불리한 변경은 30일 전)부터 공지합니다.</p>
    </section>

    <section class="space-y-2">
        <h3>제4조 (이용계약의 체결 및 계정관리)</h3>
        <ul>
            <li>회원가입은 이용자가 약관에 동의하고 회사가 이를 승낙함으로써 성립합니다.</li>
            <li>회원은 계정 정보를 최신 상태로 유지하고, 계정·비밀번호 관리 책임을 부담합니다.</li>
            <li>회원은 계정을 제3자에게 양도, 대여, 공유할 수 없으며, 무단사용이 의심되는 경우 즉시 회사에 통지해야 합니다.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h3>제5조 (서비스 제공 및 변경)</h3>
        <ul>
            <li>회사는 안정적 서비스 제공을 위해 기능 개선, 점검, 업데이트를 수행할 수 있습니다.</li>
            <li>시스템 점검, 외부 연동 장애, 불가항력적 사유가 있는 경우 서비스 일부 또는 전부가 일시 중단될 수 있습니다.</li>
            <li>회사는 운영상 또는 기술상 필요에 따라 서비스의 전부 또는 일부를 변경할 수 있습니다.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h3>제6조 (요금, 결제, 크레딧)</h3>
        <ul>
            <li>유료 서비스 이용요금, 결제수단, 제공 조건은 서비스 내 안내 또는 별도 정책에 따릅니다.</li>
            <li>크레딧은 회사 정책에 따라 사용, 소멸, 환불 제한이 적용될 수 있습니다.</li>
            <li>법령 또는 결제사 정책상 환불이 제한되는 경우 환불이 거절될 수 있으며, 회사는 관련 기준을 투명하게 안내합니다.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h3>제7조 (회원의 의무)</h3>
        <ul>
            <li>회원은 관련 법령, 본 약관, 운영정책 및 서비스 이용안내를 준수해야 합니다.</li>
            <li>회원은 타인의 권리를 침해하거나 불법·유해·차별·혐오·폭력적 내용을 생성, 업로드, 공유해서는 안 됩니다.</li>
            <li>회원은 서비스의 정상 운영을 방해하는 행위(비정상 트래픽 유발, 무단 자동화, 취약점 악용 등)를 해서는 안 됩니다.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h3>제8조 (지식재산권 및 콘텐츠 이용)</h3>
        <ul>
            <li>서비스 자체 및 관련 소프트웨어, 디자인, 상표에 관한 권리는 회사 또는 정당한 권리자에게 귀속됩니다.</li>
            <li>회원이 생성한 결과물의 이용은 관련 법령 및 제3자 권리를 침해하지 않는 범위에서 회원 책임 하에 이루어집니다.</li>
            <li>회사는 서비스 품질 개선 및 분쟁 대응 목적의 최소 범위에서 콘텐츠를 처리할 수 있습니다.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h3>제9조 (서비스 이용제한 및 계약해지)</h3>
        <p>회사는 회원이 약관 또는 법령을 위반하거나 서비스 운영을 현저히 저해하는 경우 사전 통지 후(긴급한 경우 사후 통지) 서비스 이용을 제한하거나 이용계약을 해지할 수 있습니다.</p>
    </section>

    <section class="space-y-2">
        <h3>제10조 (면책)</h3>
        <ul>
            <li>회사는 천재지변, 전쟁, 통신장애, 외부 서비스 장애 등 불가항력으로 인한 손해에 대해 책임을 지지 않습니다.</li>
            <li>AI 생성물의 완전성, 정확성, 특정 목적 적합성은 기술적 한계로 인해 보장되지 않을 수 있습니다.</li>
            <li>회원의 귀책사유로 발생한 손해에 대해서 회사는 책임을 부담하지 않습니다.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h3>제11조 (준거법 및 관할)</h3>
        <p>본 약관은 대한민국 법령을 준거법으로 하며, 서비스 이용과 관련하여 발생한 분쟁은 관련 법령에 따른 관할법원을 전속 관할로 합니다.</p>
    </section>

    <section class="space-y-2">
        <h3>부칙</h3>
        <p>본 약관은 2026년 2월 26일부터 시행합니다.</p>
    </section>
</div>
HTML;

        $defaultPrivacyContent = <<<'HTML'
<div class="space-y-7 legal-doc">
    <section class="space-y-2">
        <h3>1. 개인정보 처리 목적</h3>
        <p>회사는 회원가입, 서비스 제공, 고객문의 대응, 결제 처리, 부정이용 방지, 서비스 품질 개선을 위해 필요한 최소한의 개인정보를 처리합니다.</p>
    </section>

    <section class="space-y-2">
        <h3>2. 처리하는 개인정보 항목</h3>
        <ul>
            <li>필수 항목: 이메일, 로그인 식별자, 인증 정보, 서비스 이용기록</li>
            <li>선택 항목: 프로필 정보(닉네임, 이미지 등), 결제 관련 정보</li>
            <li>자동 수집 항목: IP 주소, 접속 로그, 브라우저/기기 정보, 쿠키, 오류 로그</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h3>3. 개인정보의 처리 및 보유기간</h3>
        <p>개인정보는 수집·이용 목적 달성 시 지체 없이 파기합니다. 다만 관계 법령에 따라 보존이 필요한 경우 해당 기간 동안 안전하게 보관합니다.</p>
        <ul>
            <li>계약 또는 청약철회 등에 관한 기록: 5년</li>
            <li>대금결제 및 재화 등의 공급에 관한 기록: 5년</li>
            <li>소비자 불만 또는 분쟁처리에 관한 기록: 3년</li>
            <li>접속에 관한 기록(통신비밀보호법): 3개월</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h3>4. 개인정보의 제3자 제공</h3>
        <p>회사는 원칙적으로 이용자의 개인정보를 외부에 제공하지 않습니다. 다만 이용자의 동의가 있거나 법령에 근거가 있는 경우에 한하여 제공합니다.</p>
    </section>

    <section class="space-y-2">
        <h3>5. 개인정보 처리위탁</h3>
        <p>회사는 서비스 운영을 위해 필요한 업무의 일부를 외부 전문업체에 위탁할 수 있으며, 위탁계약 체결 시 개인정보 보호 관련 법령을 준수하도록 관리·감독합니다.</p>
    </section>

    <section class="space-y-2">
        <h3>6. 개인정보의 국외 이전</h3>
        <p>클라우드 및 외부 API 연동 과정에서 개인정보가 국외 서버에서 처리될 수 있습니다. 회사는 관련 법령이 요구하는 보호조치를 이행합니다.</p>
    </section>

    <section class="space-y-2">
        <h3>7. 이용자 및 법정대리인의 권리</h3>
        <ul>
            <li>이용자는 자신의 개인정보에 대해 열람, 정정, 삭제, 처리정지 요청을 할 수 있습니다.</li>
            <li>권리 행사는 이메일 등 회사가 제공하는 공식 채널을 통해 요청할 수 있으며, 회사는 법정 기한 내 처리합니다.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h3>8. 개인정보의 파기 절차 및 방법</h3>
        <ul>
            <li>파기 사유가 발생한 개인정보는 지체 없이 파기합니다.</li>
            <li>전자적 파일은 복구 불가능한 방식으로 삭제하고, 종이 문서는 분쇄 또는 소각합니다.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h3>9. 개인정보의 안전성 확보조치</h3>
        <ul>
            <li>접근권한 최소화, 접근통제, 로그 모니터링 등 관리적 조치</li>
            <li>암호화, 보안 업데이트, 취약점 점검 등 기술적 조치</li>
            <li>출입통제, 장비 보관 통제 등 물리적 조치</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h3>10. 쿠키 사용</h3>
        <p>회사는 로그인 유지, 보안, 이용 통계 및 서비스 개선을 위해 쿠키를 사용할 수 있습니다. 이용자는 브라우저 설정에서 쿠키 저장을 거부할 수 있으나 일부 기능 이용이 제한될 수 있습니다.</p>
    </section>

    <section class="space-y-2">
        <h3>11. 개인정보 보호책임자(관리자) 및 문의처</h3>
        <p>개인정보 관련 문의, 열람청구, 불만처리 접수는 아래 담당자에게 연락해 주시기 바랍니다.</p>
        <ul>
            <li><strong>성명</strong>: 배원진</li>
            <li><strong>연락처</strong>: 010-5886-5558</li>
            <li><strong>이메일</strong>: sssmario@gmail.com</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h3>12. 권익침해 구제방법</h3>
        <p>이용자는 개인정보 침해에 대한 신고나 상담이 필요한 경우 개인정보침해신고센터, 개인정보분쟁조정위원회, 대검찰청, 경찰청 등 관계기관에 문의할 수 있습니다.</p>
    </section>

    <section class="space-y-2">
        <h3>13. 방침 변경</h3>
        <p>본 방침은 법령, 정책, 서비스 변경에 따라 개정될 수 있으며, 변경 시 서비스 내 공지사항을 통해 안내합니다.</p>
        <p>시행일: 2026년 2월 26일</p>
    </section>
</div>
HTML;

        $defaults = [
            'brand_title' => 'OMU',
            'tagline' => '당신의 아이디어를 음악으로 완성하세요.',
            'company_name' => 'OMU Corp.',
            'business_info' => '대표자: OMU Team | 사업자등록번호: 000-00-00000',
            'address' => '서울특별시 강남구 테헤란로 000',
            'phone' => '@omu_support',
            'kakao_chat_url' => '',
            'email' => 'hello@omu.co.kr',
            'copyright' => 'OMU. All rights reserved.',
            'link_1_label' => '이용약관',
            'link_1_url' => '/terms',
            'link_2_label' => '개인정보처리방침',
            'link_2_url' => '/privacy',
            'link_3_label' => '',
            'link_3_url' => '',
            'terms_content' => $defaultTermsContent,
            'privacy_content' => $defaultPrivacyContent,
        ];

        $settingsPath = __DIR__ . '/../../app/Core/Settings.php';
        if (file_exists($settingsPath)) {
            require_once $settingsPath;
            if (class_exists('Settings')) {
                $map = [
                    'FOOTER_BRAND_TITLE' => 'brand_title',
                    'FOOTER_TAGLINE' => 'tagline',
                    'FOOTER_COMPANY_NAME' => 'company_name',
                    'FOOTER_BUSINESS_INFO' => 'business_info',
                    'FOOTER_ADDRESS' => 'address',
                    'FOOTER_CONTACT_PHONE' => 'phone',
                    'STUDIO_OPENCHAT_URL' => 'kakao_chat_url',
                    'FOOTER_CONTACT_EMAIL' => 'email',
                    'FOOTER_COPYRIGHT' => 'copyright',
                    'FOOTER_LINK_1_LABEL' => 'link_1_label',
                    'FOOTER_LINK_1_URL' => 'link_1_url',
                    'FOOTER_LINK_2_LABEL' => 'link_2_label',
                    'FOOTER_LINK_2_URL' => 'link_2_url',
                    'FOOTER_LINK_3_LABEL' => 'link_3_label',
                    'FOOTER_LINK_3_URL' => 'link_3_url',
                    'TERMS_CONTENT' => 'terms_content',
                    'PRIVACY_CONTENT' => 'privacy_content',
                ];

                foreach ($map as $key => $field) {
                    $value = Settings::get($key, $defaults[$field] ?? '');
                    if ($value !== null && $value !== '') {
                        $defaults[$field] = (string) $value;
                    }
                }
            }
        }

        return $defaults;
    }
}

if (!function_exists('site_footer_resolve_telegram')) {
    function site_footer_resolve_telegram(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return ['href' => '', 'label' => ''];
        }

        if (preg_match('/^https?:\/\//i', $raw) || preg_match('/^[a-z][a-z0-9+.-]*:/i', $raw)) {
            $label = preg_replace('/^https?:\/\/(www\.)?/i', '', $raw);
            return [
                'href' => $raw,
                'label' => $label !== '' ? $label : 'KakaoTalk',
            ];
        }

        if (preg_match('/^(?:www\.)?open\.kakao\.com\/.+/i', $raw)) {
            return [
                'href' => 'https://' . ltrim($raw, '/'),
                'label' => 'open.kakao.com',
            ];
        }

        return ['href' => '', 'label' => ''];
    }
}

if (!function_exists('site_footer_render')) {
    function site_footer_render(array $options = []): void
    {
        $data = site_footer_load_data();
        $theme = strtolower((string) ($options['theme'] ?? 'dark'));
        $isLight = $theme === 'light';

        $outerClass = $isLight
            ? 'border-slate-200 bg-gradient-to-b from-white to-slate-50 text-slate-800'
            : 'border-white/10 bg-gradient-to-b from-slate-900/35 to-black/10 text-slate-100';
        $panelClass = $isLight ? 'border-slate-200 bg-white' : 'border-white/10 bg-slate-950/35';
        $mutedClass = $isLight ? 'text-slate-600' : 'text-slate-300';
        $labelClass = $isLight ? 'text-slate-500' : 'text-slate-400';
        $linkClass = $isLight ? 'text-slate-700 hover:text-slate-900' : 'text-slate-200 hover:text-white';

        $year = (int) date('Y');
        $copyright = str_replace('{year}', (string) $year, (string) $data['copyright']);
        $chatRaw = (string) (($data['kakao_chat_url'] ?? '') !== '' ? $data['kakao_chat_url'] : ($data['phone'] ?? ''));
        $telegram = site_footer_resolve_telegram($chatRaw);

        $links = [
            ['label' => (string) $data['link_1_label'], 'url' => (string) $data['link_1_url']],
            ['label' => (string) $data['link_2_label'], 'url' => (string) $data['link_2_url']],
        ];

        $termsContent = (string) ($data['terms_content'] ?? '');
        $privacyContent = (string) ($data['privacy_content'] ?? '');
        ?>
<footer class="relative mt-16 border-t <?php echo site_footer_h($outerClass); ?>">
    <div class="absolute inset-x-0 -top-px h-px bg-gradient-to-r from-transparent via-cyan-400/35 to-transparent"></div>
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="rounded-3xl border <?php echo site_footer_h($panelClass); ?>">
            <div class="grid grid-cols-1 gap-8 p-6 md:p-8 lg:grid-cols-3">
                <div class="space-y-3">
                    <p class="inline-flex items-center rounded-full border border-cyan-400/35 bg-gradient-to-r from-cyan-500/15 to-blue-500/15 px-3 py-1 text-xs font-semibold tracking-[0.16em]">
                        <?php echo site_footer_h($data['brand_title']); ?>
                    </p>
                    <p class="text-lg font-semibold leading-snug"><?php echo site_footer_h($data['tagline']); ?></p>
                    <p class="text-sm <?php echo site_footer_h($mutedClass); ?>"><?php echo site_footer_h($data['company_name']); ?></p>
                </div>

                <div class="space-y-2 text-sm">
                    <p class="font-semibold">회사 정보</p>
                    <p class="<?php echo site_footer_h($mutedClass); ?>"><?php echo site_footer_h($data['business_info']); ?></p>
                    <p class="<?php echo site_footer_h($mutedClass); ?>"><?php echo site_footer_h($data['address']); ?></p>
                    <div class="flex flex-wrap items-center gap-2 <?php echo site_footer_h($mutedClass); ?>">
                        <?php if ($telegram['href'] !== ''): ?>
                            <a href="<?php echo site_footer_h($telegram['href']); ?>" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition <?php echo site_footer_h($panelClass); ?> <?php echo site_footer_h($linkClass); ?>">카카오톡 상담</a>
                        <?php else: ?>
                            <span>카카오톡 상담 링크를 설정해주세요.</span>
                        <?php endif; ?>
                        <span>&middot; E.</span>
                        <a href="mailto:<?php echo site_footer_h($data['email']); ?>" class="transition <?php echo site_footer_h($linkClass); ?>"><?php echo site_footer_h($data['email']); ?></a>
                    </div>
                </div>

                <div class="space-y-3">
                    <p class="font-semibold">바로가기</p>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($links as $link): ?>
                            <?php
                            if (trim((string) $link['label']) === '') {
                                continue;
                            }
                            $isTerms = strpos((string) $link['url'], '/terms') !== false;
                            $isPrivacy = strpos((string) $link['url'], '/privacy') !== false;
                            $onclick = '';
                            if ($isTerms) {
                                $onclick = "event.preventDefault(); openFooterModal('termsModal');";
                            }
                            if ($isPrivacy) {
                                $onclick = "event.preventDefault(); openFooterModal('privacyModal');";
                            }
                            ?>
                            <a href="<?php echo site_footer_h((string) ($link['url'] ?: '#')); ?>" onclick="<?php echo $onclick; ?>"
                                class="rounded-full border px-3 py-1.5 text-sm transition <?php echo site_footer_h($panelClass); ?> <?php echo site_footer_h($linkClass); ?>"><?php echo site_footer_h($link['label']); ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-2 border-t px-6 py-4 text-xs <?php echo site_footer_h($labelClass); ?> md:flex-row md:items-center md:justify-between <?php echo site_footer_h($isLight ? 'border-slate-200' : 'border-white/10'); ?>">
                <p>&copy; <?php echo site_footer_h($year . ' ' . $copyright); ?></p>
                <p>제휴 문의는 <a href="mailto:info@omu.co.kr" class="underline hover:no-underline">info@omu.co.kr</a>로 보내주세요.</p>
            </div>
        </div>
    </div>
</footer>

<div id="termsModal" class="fixed inset-0 z-50 hidden" aria-labelledby="footer-terms-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-black/70 backdrop-blur-sm" onclick="closeFooterModal('termsModal')"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-6">
            <div class="relative w-full transform overflow-hidden rounded-2xl border border-white/10 bg-slate-900 text-left shadow-xl transition-all sm:max-w-3xl">
                <div class="px-5 pb-4 pt-5 sm:px-7 sm:pt-7">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-2xl font-semibold text-white" id="footer-terms-title">이용약관</h3>
                        <button type="button" class="text-slate-400 transition hover:text-white" onclick="closeFooterModal('termsModal')" aria-label="닫기">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    <div class="prose prose-sm md:prose-base prose-invert prose-headings:mb-2 prose-headings:mt-6 prose-li:text-slate-300 prose-p:text-slate-300 max-h-[68vh] max-w-none overflow-y-auto pr-1 leading-relaxed">
                        <?php echo $termsContent !== '' ? $termsContent : '<p class="py-8 text-center text-slate-400">등록된 이용약관이 없습니다.</p>'; ?>
                    </div>
                </div>
                <div class="bg-slate-800/55 px-5 py-3 sm:px-7">
                    <button type="button" class="inline-flex w-full justify-center rounded-md bg-white/10 px-4 py-2 text-sm font-semibold text-white ring-1 ring-inset ring-white/10 transition hover:bg-white/20 sm:w-auto" onclick="closeFooterModal('termsModal')">확인</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="privacyModal" class="fixed inset-0 z-50 hidden" aria-labelledby="footer-privacy-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-black/70 backdrop-blur-sm" onclick="closeFooterModal('privacyModal')"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-6">
            <div class="relative w-full transform overflow-hidden rounded-2xl border border-white/10 bg-slate-900 text-left shadow-xl transition-all sm:max-w-3xl">
                <div class="px-5 pb-4 pt-5 sm:px-7 sm:pt-7">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-2xl font-semibold text-white" id="footer-privacy-title">개인정보처리방침</h3>
                        <button type="button" class="text-slate-400 transition hover:text-white" onclick="closeFooterModal('privacyModal')" aria-label="닫기">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    <div class="prose prose-sm md:prose-base prose-invert prose-headings:mb-2 prose-headings:mt-6 prose-li:text-slate-300 prose-p:text-slate-300 max-h-[68vh] max-w-none overflow-y-auto pr-1 leading-relaxed">
                        <?php echo $privacyContent !== '' ? $privacyContent : '<p class="py-8 text-center text-slate-400">등록된 개인정보처리방침이 없습니다.</p>'; ?>
                    </div>
                </div>
                <div class="bg-slate-800/55 px-5 py-3 sm:px-7">
                    <button type="button" class="inline-flex w-full justify-center rounded-md bg-white/10 px-4 py-2 text-sm font-semibold text-white ring-1 ring-inset ring-white/10 transition hover:bg-white/20 sm:w-auto" onclick="closeFooterModal('privacyModal')">확인</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function openFooterModal(id) {
        const modal = document.getElementById(id);
        if (!modal) {
            return;
        }
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeFooterModal(id) {
        const modal = document.getElementById(id);
        if (!modal) {
            return;
        }
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeFooterModal('termsModal');
            closeFooterModal('privacyModal');
        }
    });
</script>
<?php
    }
}

$siteFooterOptions = $siteFooterOptions ?? [];
site_footer_render(is_array($siteFooterOptions) ? $siteFooterOptions : []);
unset($siteFooterOptions);