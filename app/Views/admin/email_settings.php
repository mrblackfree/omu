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
        <h3 class="text-lg font-bold text-gray-800 mb-2">SMTP 발송 설정</h3>
        <p class="text-sm text-gray-500 mb-6">음악/뮤직비디오 완료, 회원가입, 결제완료 알림 메일 발송을 위한 SMTP 설정입니다.</p>

        <form method="POST" action="/omu-admin/?page=email_settings" class="space-y-5">
            <input type="hidden" name="action" value="save_email_smtp">

            <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700">
                <input type="checkbox" name="email_delivery_enabled" class="w-4 h-4"
                    <?php echo ((string) ($emailDeliveryEnabled ?? '0')) === '1' ? 'checked' : ''; ?>>
                이메일 발송 사용
            </label>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">SMTP Host</label>
                    <input type="text" name="smtp_host" value="<?php echo htmlspecialchars($smtpHost ?? ''); ?>"
                        class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"
                        placeholder="smtp.example.com">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">SMTP Port</label>
                    <input type="number" name="smtp_port" value="<?php echo htmlspecialchars($smtpPort ?? '587'); ?>"
                        class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">암호화</label>
                    <select name="smtp_secure" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                        <option value="tls" <?php echo ($smtpSecure ?? 'tls') === 'tls' ? 'selected' : ''; ?>>TLS (권장)</option>
                        <option value="ssl" <?php echo ($smtpSecure ?? '') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                        <option value="none" <?php echo ($smtpSecure ?? '') === 'none' ? 'selected' : ''; ?>>사용 안함</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Timeout (초)</label>
                    <input type="number" name="smtp_timeout" value="<?php echo htmlspecialchars($smtpTimeout ?? '20'); ?>"
                        class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">SMTP Username</label>
                    <input type="text" name="smtp_username" value="<?php echo htmlspecialchars($smtpUsername ?? ''); ?>"
                        class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">SMTP Password</label>
                    <input type="password" name="smtp_password" value="<?php echo htmlspecialchars($smtpPassword ?? ''); ?>"
                        class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                </div>
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="smtp_auth" class="w-4 h-4"
                    <?php echo ((string) ($smtpAuth ?? '1')) === '1' ? 'checked' : ''; ?>>
                SMTP 인증 사용 (AUTH LOGIN)
            </label>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">보내는 주소 (From)</label>
                    <input type="email" name="email_from_address" value="<?php echo htmlspecialchars($emailFromAddress ?? ''); ?>"
                        class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"
                        placeholder="no-reply@omu.co.kr">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">보내는 이름</label>
                    <input type="text" name="email_from_name" value="<?php echo htmlspecialchars($emailFromName ?? 'OMU'); ?>"
                        class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"
                        placeholder="OMU">
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="bg-gray-900 text-white px-5 py-2.5 rounded-lg font-medium hover:bg-gray-800">
                    SMTP 설정 저장
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h3 class="text-lg font-bold text-gray-800 mb-2">테스트 메일 발송</h3>
        <p class="text-sm text-gray-500 mb-4">현재 템플릿으로 테스트 메일을 발송해 연결 상태를 점검합니다.</p>

        <form method="POST" action="/omu-admin/?page=email_settings" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
            <input type="hidden" name="action" value="send_test_email">
            <div class="md:col-span-1">
                <label class="block text-xs font-medium text-gray-600 mb-1">템플릿</label>
                <select name="test_template_code" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                    <?php foreach (($templates ?? []) as $template): ?>
                        <option value="<?php echo htmlspecialchars($template['template_code']); ?>">
                            <?php echo htmlspecialchars($template['template_name']); ?> (<?php echo htmlspecialchars($template['template_code']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="md:col-span-1">
                <label class="block text-xs font-medium text-gray-600 mb-1">수신 이메일</label>
                <input type="email" name="test_email" required
                    value="<?php echo htmlspecialchars($_SESSION['admin_email'] ?? ''); ?>"
                    class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none"
                    placeholder="tester@example.com">
            </div>
            <div class="md:col-span-1">
                <button type="submit" class="w-full bg-purple-600 text-white px-4 py-2.5 rounded-lg font-medium hover:bg-purple-500">
                    테스트 발송
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h3 class="text-lg font-bold text-gray-800 mb-4">이메일 템플릿 관리</h3>
        <div class="space-y-6">
            <?php foreach (($templates ?? []) as $template): ?>
                <form method="POST" action="/omu-admin/?page=email_settings" class="border border-gray-200 rounded-xl p-4 space-y-3">
                    <input type="hidden" name="action" value="save_email_template">
                    <input type="hidden" name="template_code" value="<?php echo htmlspecialchars($template['template_code']); ?>">
                    <input type="hidden" name="template_name" value="<?php echo htmlspecialchars($template['template_name']); ?>">

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="font-semibold text-gray-900">
                                <?php echo htmlspecialchars($template['template_name']); ?>
                                <span class="text-xs text-gray-400 ml-1">(<?php echo htmlspecialchars($template['template_code']); ?>)</span>
                            </h4>
                            <p class="text-xs text-gray-500"><?php echo htmlspecialchars($template['description'] ?? ''); ?></p>
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="is_enabled" value="1" class="w-4 h-4"
                                <?php echo (int) ($template['is_enabled'] ?? 1) === 1 ? 'checked' : ''; ?>>
                            발송 사용
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">제목</label>
                        <input type="text" name="subject" value="<?php echo htmlspecialchars($template['subject'] ?? ''); ?>"
                            class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none">
                    </div>

                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">HTML 본문</label>
                            <textarea name="html_body" rows="8"
                                class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none font-mono text-xs"><?php echo htmlspecialchars($template['html_body'] ?? ''); ?></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Text 본문 (선택)</label>
                            <textarea name="text_body" rows="8"
                                class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 outline-none font-mono text-xs"><?php echo htmlspecialchars($template['text_body'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <?php if (!empty($template['placeholders']) && is_array($template['placeholders'])): ?>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach ($template['placeholders'] as $placeholder): ?>
                                <span class="px-2 py-1 rounded-md bg-gray-100 text-gray-700 text-xs font-mono">
                                    <?php echo htmlspecialchars($placeholder); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="flex justify-end">
                        <button type="submit" class="bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-800">
                            템플릿 저장
                        </button>
                    </div>
                </form>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h3 class="text-lg font-bold text-gray-800 mb-4">최근 발송 로그</h3>
        <?php if (empty($emailLogs)): ?>
            <p class="text-sm text-gray-500">기록이 없습니다.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-gray-500 border-b">
                        <tr>
                            <th class="py-2 pr-3">시간</th>
                            <th class="py-2 pr-3">템플릿</th>
                            <th class="py-2 pr-3">수신자</th>
                            <th class="py-2 pr-3">상태</th>
                            <th class="py-2">오류</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($emailLogs as $log): ?>
                            <tr class="border-b last:border-0">
                                <td class="py-2 pr-3 text-gray-600"><?php echo htmlspecialchars((string) ($log['created_at'] ?? '')); ?></td>
                                <td class="py-2 pr-3 text-gray-700"><?php echo htmlspecialchars((string) ($log['template_code'] ?? '-')); ?></td>
                                <td class="py-2 pr-3 text-gray-700"><?php echo htmlspecialchars((string) ($log['recipient_email'] ?? '-')); ?></td>
                                <td class="py-2 pr-3">
                                    <?php
                                    $status = (string) ($log['status'] ?? '-');
                                    $statusClass = 'text-gray-600';
                                    $statusLabel = $status;
                                    if ($status === 'success') {
                                        $statusClass = 'text-green-600';
                                        $statusLabel = '성공';
                                    } elseif ($status === 'failed') {
                                        $statusClass = 'text-red-600';
                                        $statusLabel = '실패';
                                    } elseif ($status === 'skipped') {
                                        $statusClass = 'text-amber-600';
                                        $statusLabel = '제외';
                                    }
                                    ?>
                                    <span class="<?php echo $statusClass; ?>"><?php echo htmlspecialchars($statusLabel); ?></span>
                                </td>
                                <td class="py-2 text-gray-500"><?php echo htmlspecialchars((string) ($log['error_message'] ?? '')); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

