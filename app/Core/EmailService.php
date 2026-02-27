<?php

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Settings.php';

class EmailService
{
    private static $schemaEnsured = false;
    private static $lastError = '';

    public static function getLastError(): string
    {
        return self::$lastError;
    }

    public static function ensureSchema(?PDO $db = null): void
    {
        if (self::$schemaEnsured) {
            return;
        }

        $db = $db ?: Database::getInstance()->getConnection();

        $db->exec("
            CREATE TABLE IF NOT EXISTS email_templates (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                template_code VARCHAR(64) NOT NULL,
                template_name VARCHAR(120) NOT NULL,
                subject VARCHAR(255) NOT NULL,
                html_body MEDIUMTEXT NOT NULL,
                text_body MEDIUMTEXT NULL,
                is_enabled TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_template_code (template_code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS email_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                template_code VARCHAR(64) NULL,
                recipient_email VARCHAR(255) NOT NULL,
                subject VARCHAR(255) NOT NULL,
                status VARCHAR(20) NOT NULL,
                error_message TEXT NULL,
                payload_json MEDIUMTEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_email_logs_created (created_at),
                KEY idx_email_logs_template (template_code),
                KEY idx_email_logs_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $insertStmt = $db->prepare("
            INSERT INTO email_templates (template_code, template_name, subject, html_body, text_body, is_enabled)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $existsStmt = $db->prepare("SELECT id FROM email_templates WHERE template_code = ? LIMIT 1");

        foreach (self::getDefaultTemplates() as $code => $template) {
            $existsStmt->execute([$code]);
            if ($existsStmt->fetchColumn()) {
                continue;
            }
            $insertStmt->execute([
                $code,
                $template['name'],
                $template['subject'],
                $template['html_body'],
                $template['text_body'],
                (int) ($template['is_enabled'] ?? 1),
            ]);
        }

        self::$schemaEnsured = true;
    }

    public static function getTemplatesForAdmin(?PDO $db = null): array
    {
        $db = $db ?: Database::getInstance()->getConnection();
        $rows = [];

        try {
            self::ensureSchema($db);
            $rows = self::fetchTemplateRows($db);
        } catch (Throwable $e) {
            if (self::isConnectionGoneAway($e)) {
                try {
                    self::$schemaEnsured = false;
                    $db = Database::getInstance()->reconnect();
                    self::ensureSchema($db);
                    $rows = self::fetchTemplateRows($db);
                } catch (Throwable $retryError) {
                    self::$lastError = $retryError->getMessage();
                    $rows = [];
                }
            } else {
                self::$lastError = $e->getMessage();
                $rows = [];
            }
        }

        $stored = [];
        foreach ($rows as $row) {
            $stored[(string) $row['template_code']] = $row;
        }

        $result = [];
        foreach (self::getDefaultTemplates() as $code => $default) {
            $row = $stored[$code] ?? [];
            $result[] = [
                'template_code' => $code,
                'template_name' => (string) ($row['template_name'] ?? $default['name']),
                'subject' => (string) ($row['subject'] ?? $default['subject']),
                'html_body' => (string) ($row['html_body'] ?? $default['html_body']),
                'text_body' => (string) ($row['text_body'] ?? $default['text_body']),
                'is_enabled' => (int) ($row['is_enabled'] ?? $default['is_enabled']),
                'updated_at' => (string) ($row['updated_at'] ?? ''),
                'description' => (string) ($default['description'] ?? ''),
                'placeholders' => $default['placeholders'] ?? [],
            ];
        }

        return $result;
    }

    private static function fetchTemplateRows(PDO $db): array
    {
        return $db->query("
            SELECT template_code, template_name, subject, html_body, text_body, is_enabled, updated_at
            FROM email_templates
            ORDER BY template_code ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function isConnectionGoneAway(Throwable $e): bool
    {
        $message = strtolower((string) $e->getMessage());
        $code = (string) $e->getCode();

        if (in_array($code, ['2006', '2013'], true)) {
            return true;
        }

        return strpos($message, 'server has gone away') !== false
            || strpos($message, 'lost connection') !== false;
    }

    public static function saveTemplate(string $templateCode, array $payload, ?PDO $db = null): void
    {
        $templateCode = trim($templateCode);
        if ($templateCode === '') {
            throw new InvalidArgumentException('template_code is required');
        }

        $defaults = self::getDefaultTemplates();
        if (!isset($defaults[$templateCode])) {
            throw new InvalidArgumentException('Unknown template_code: ' . $templateCode);
        }

        $db = $db ?: Database::getInstance()->getConnection();
        self::ensureSchema($db);

        $base = $defaults[$templateCode];
        $templateName = trim((string) ($payload['template_name'] ?? $base['name']));
        $subject = trim((string) ($payload['subject'] ?? $base['subject']));
        $htmlBody = (string) ($payload['html_body'] ?? $base['html_body']);
        $textBody = (string) ($payload['text_body'] ?? $base['text_body']);
        $isEnabled = isset($payload['is_enabled']) && (int) $payload['is_enabled'] === 0 ? 0 : 1;

        if ($templateName === '') {
            $templateName = $base['name'];
        }
        if ($subject === '') {
            throw new InvalidArgumentException('subject is required');
        }
        if (trim($htmlBody) === '' && trim($textBody) === '') {
            throw new InvalidArgumentException('Either html_body or text_body is required');
        }
        if (trim($htmlBody) === '') {
            $htmlBody = nl2br(htmlspecialchars($textBody, ENT_QUOTES, 'UTF-8'));
        }

        $stmt = $db->prepare("
            INSERT INTO email_templates (template_code, template_name, subject, html_body, text_body, is_enabled)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                template_name = VALUES(template_name),
                subject = VALUES(subject),
                html_body = VALUES(html_body),
                text_body = VALUES(text_body),
                is_enabled = VALUES(is_enabled),
                updated_at = CURRENT_TIMESTAMP
        ");
        $stmt->execute([
            $templateCode,
            $templateName,
            $subject,
            $htmlBody,
            $textBody,
            $isEnabled,
        ]);
    }

    public static function sendTemplate(string $templateCode, string $toEmail, array $variables = [], array $meta = []): bool
    {
        $toEmail = trim($toEmail);
        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            self::$lastError = 'Invalid recipient email';
            return false;
        }

        try {
            $db = Database::getInstance()->getConnection();
            self::ensureSchema($db);

            $template = self::getTemplateByCode($templateCode, $db);
            if (!$template) {
                self::$lastError = 'Template not found: ' . $templateCode;
                self::logDelivery($db, $templateCode, $toEmail, '', 'failed', self::$lastError, $meta);
                return false;
            }
            if ((int) ($template['is_enabled'] ?? 1) !== 1) {
                self::$lastError = 'Template is disabled';
                self::logDelivery($db, $templateCode, $toEmail, (string) ($template['subject'] ?? ''), 'skipped', self::$lastError, $meta);
                return false;
            }

            $smtpEnabled = self::isTruthy(Settings::get('EMAIL_DELIVERY_ENABLED', '0'));
            if (!$smtpEnabled) {
                self::$lastError = 'Email delivery is disabled';
                self::logDelivery($db, $templateCode, $toEmail, (string) ($template['subject'] ?? ''), 'skipped', self::$lastError, $meta);
                return false;
            }

            $siteName = (string) Settings::get('FOOTER_BRAND_TITLE', 'OMU');
            $host = $_SERVER['HTTP_HOST'] ?? 'omu.co.kr';
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $defaultVars = [
                'site_name' => $siteName !== '' ? $siteName : 'OMU',
                'site_url' => $scheme . '://' . $host,
                'library_url' => $scheme . '://' . $host . '/studio/library.php',
                'pricing_url' => $scheme . '://' . $host . '/studio/pricing.php',
                'studio_url' => $scheme . '://' . $host . '/studio/',
                'support_email' => (string) Settings::get('FOOTER_CONTACT_EMAIL', 'support@' . $host),
            ];
            $mergedVars = array_merge($defaultVars, $variables);

            $subject = self::renderTemplate((string) ($template['subject'] ?? ''), $mergedVars);
            $htmlBody = self::renderTemplate((string) ($template['html_body'] ?? ''), $mergedVars);
            $textBody = self::renderTemplate((string) ($template['text_body'] ?? ''), $mergedVars);

            if (trim($htmlBody) === '' && trim($textBody) === '') {
                $defaults = self::getDefaultTemplates();
                if (isset($defaults[$templateCode])) {
                    $fallback = $defaults[$templateCode];
                    $htmlBody = self::renderTemplate((string) ($fallback['html_body'] ?? ''), $mergedVars);
                    $textBody = self::renderTemplate((string) ($fallback['text_body'] ?? ''), $mergedVars);
                }
            }

            if (trim($textBody) === '') {
                $textBody = self::buildTextBodyFromHtml($htmlBody);
            }
            if (trim($htmlBody) === '' && trim($textBody) !== '') {
                $htmlBody = nl2br(htmlspecialchars($textBody, ENT_QUOTES, 'UTF-8'));
            }
            if (trim($textBody) === '' && trim($htmlBody) === '') {
                $textBody = 'Message content is empty.';
                $htmlBody = '<p>Message content is empty.</p>';
            }

            $sent = self::sendRaw($toEmail, (string) ($variables['user_name'] ?? ''), $subject, $htmlBody, $textBody);
            $status = $sent ? 'success' : 'failed';
            self::logDelivery($db, $templateCode, $toEmail, $subject, $status, self::$lastError, array_merge($meta, ['variables' => $mergedVars]));
            return $sent;
        } catch (Throwable $e) {
            self::$lastError = $e->getMessage();
            return false;
        }
    }

    public static function sendRaw(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody = ''): bool
    {
        $config = self::getSmtpConfig();

        if ($config['host'] === '') {
            self::$lastError = 'SMTP host is empty';
            return false;
        }
        if (!filter_var($config['from_email'], FILTER_VALIDATE_EMAIL)) {
            self::$lastError = 'Invalid FROM email address';
            return false;
        }

        return self::smtpSend($config, $toEmail, $toName, $subject, $htmlBody, $textBody);
    }

    private static function getTemplateByCode(string $templateCode, PDO $db): ?array
    {
        $stmt = $db->prepare("
            SELECT template_code, template_name, subject, html_body, text_body, is_enabled
            FROM email_templates
            WHERE template_code = ?
            LIMIT 1
        ");
        $stmt->execute([$templateCode]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $row;
        }

        $defaults = self::getDefaultTemplates();
        if (!isset($defaults[$templateCode])) {
            return null;
        }

        $base = $defaults[$templateCode];
        return [
            'template_code' => $templateCode,
            'template_name' => $base['name'],
            'subject' => $base['subject'],
            'html_body' => $base['html_body'],
            'text_body' => $base['text_body'],
            'is_enabled' => (int) ($base['is_enabled'] ?? 1),
        ];
    }

    private static function getSmtpConfig(): array
    {
        $port = (int) Settings::get('SMTP_PORT', 587);
        if ($port <= 0) {
            $port = 587;
        }

        $secure = strtolower(trim((string) Settings::get('SMTP_SECURE', 'tls')));
        if (!in_array($secure, ['none', 'ssl', 'tls'], true)) {
            $secure = 'tls';
        }

        $timeout = (int) Settings::get('SMTP_TIMEOUT', 20);
        if ($timeout < 5) {
            $timeout = 20;
        }

        $host = trim((string) Settings::get('SMTP_HOST', ''));
        $fromEmail = trim((string) Settings::get('EMAIL_FROM_ADDRESS', ''));
        $fromName = trim((string) Settings::get('EMAIL_FROM_NAME', 'OMU'));

        return [
            'host' => $host,
            'port' => $port,
            'secure' => $secure,
            'auth' => self::isTruthy(Settings::get('SMTP_AUTH', '1')),
            'username' => trim((string) Settings::get('SMTP_USERNAME', '')),
            'password' => (string) Settings::get('SMTP_PASSWORD', ''),
            'timeout' => $timeout,
            'from_email' => $fromEmail,
            'from_name' => $fromName !== '' ? $fromName : 'OMU',
        ];
    }

    private static function smtpSend(array $config, string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody): bool
    {
        $host = $config['host'];
        $port = (int) $config['port'];
        $secure = (string) $config['secure'];
        $timeout = (int) $config['timeout'];
        $connectHost = $secure === 'ssl' ? 'ssl://' . $host : $host;

        $errno = 0;
        $errstr = '';
        $socket = @fsockopen($connectHost, $port, $errno, $errstr, $timeout);
        if (!$socket) {
            self::$lastError = 'SMTP connect failed: ' . $errstr;
            return false;
        }

        stream_set_timeout($socket, $timeout);

        $read = static function ($fp, array $okCodes, string $step) {
            $response = '';
            while (($line = fgets($fp, 515)) !== false) {
                $response .= $line;
                if (strlen($line) < 4 || $line[3] === ' ') {
                    break;
                }
            }

            $code = (int) substr($response, 0, 3);
            if (!in_array($code, $okCodes, true)) {
                return [false, trim($response) !== '' ? trim($response) : ('SMTP ' . $step . ' failed')];
            }
            return [true, $response];
        };

        $write = static function ($fp, string $command): bool {
            return self::writeToSocket($fp, $command . "\r\n");
        };

        [$ok, $resp] = $read($socket, [220], 'connect');
        if (!$ok) {
            fclose($socket);
            self::$lastError = $resp;
            return false;
        }

        $helloHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $write($socket, 'EHLO ' . $helloHost);
        [$okEhlo, $respEhlo] = $read($socket, [250], 'EHLO');
        if (!$okEhlo) {
            $write($socket, 'HELO ' . $helloHost);
            [$okHelo, $respHelo] = $read($socket, [250], 'HELO');
            if (!$okHelo) {
                fclose($socket);
                self::$lastError = $respHelo ?: $respEhlo;
                return false;
            }
        }

        if ($secure === 'tls') {
            $write($socket, 'STARTTLS');
            [$okTls, $respTls] = $read($socket, [220], 'STARTTLS');
            if (!$okTls) {
                fclose($socket);
                self::$lastError = $respTls;
                return false;
            }

            $cryptoEnabled = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($cryptoEnabled !== true) {
                fclose($socket);
                self::$lastError = 'Failed to enable TLS encryption';
                return false;
            }

            $write($socket, 'EHLO ' . $helloHost);
            [$okEhlo2, $respEhlo2] = $read($socket, [250], 'EHLO after STARTTLS');
            if (!$okEhlo2) {
                fclose($socket);
                self::$lastError = $respEhlo2;
                return false;
            }
        }

        if (!empty($config['auth'])) {
            if (trim((string) $config['username']) === '' || trim((string) $config['password']) === '') {
                fclose($socket);
                self::$lastError = 'SMTP auth is enabled but username/password are empty';
                return false;
            }

            $write($socket, 'AUTH LOGIN');
            [$okAuth, $respAuth] = $read($socket, [334], 'AUTH LOGIN');
            if (!$okAuth) {
                fclose($socket);
                self::$lastError = $respAuth;
                return false;
            }

            $write($socket, base64_encode((string) $config['username']));
            [$okUser, $respUser] = $read($socket, [334], 'AUTH USER');
            if (!$okUser) {
                fclose($socket);
                self::$lastError = $respUser;
                return false;
            }

            $write($socket, base64_encode((string) $config['password']));
            [$okPass, $respPass] = $read($socket, [235], 'AUTH PASS');
            if (!$okPass) {
                fclose($socket);
                self::$lastError = $respPass;
                return false;
            }
        }

        $fromEmail = trim((string) $config['from_email']);
        $write($socket, 'MAIL FROM:<' . $fromEmail . '>');
        [$okMail, $respMail] = $read($socket, [250], 'MAIL FROM');
        if (!$okMail) {
            fclose($socket);
            self::$lastError = $respMail;
            return false;
        }

        $write($socket, 'RCPT TO:<' . $toEmail . '>');
        [$okRcpt, $respRcpt] = $read($socket, [250, 251], 'RCPT TO');
        if (!$okRcpt) {
            fclose($socket);
            self::$lastError = $respRcpt;
            return false;
        }

        $write($socket, 'DATA');
        [$okData, $respData] = $read($socket, [354], 'DATA');
        if (!$okData) {
            fclose($socket);
            self::$lastError = $respData;
            return false;
        }

        $textBody = trim($textBody) !== '' ? $textBody : self::buildTextBodyFromHtml($htmlBody);
        try {
            $boundary = 'omu_' . bin2hex(random_bytes(8));
        } catch (Throwable $e) {
            $boundary = 'omu_' . md5(uniqid('omu', true));
        }
        $headers = [
            'Date: ' . date('r'),
            'From: ' . self::buildAddress($fromEmail, (string) $config['from_name']),
            'To: ' . self::buildAddress($toEmail, $toName),
            'Subject: ' . self::encodeHeader($subject),
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];

        $normalizedTextBody = self::normalizeNewlines($textBody);
        $normalizedHtmlBody = self::normalizeNewlines($htmlBody);
        $encodedTextBody = self::encodeMimeBody($normalizedTextBody);
        $encodedHtmlBody = self::encodeMimeBody($normalizedHtmlBody);

        $body = implode("\r\n", $headers) . "\r\n\r\n";
        $body .= '--' . $boundary . "\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: " . $encodedTextBody['encoding'] . "\r\n\r\n";
        $body .= $encodedTextBody['body'];
        $body .= "\r\n\r\n--" . $boundary . "\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: " . $encodedHtmlBody['encoding'] . "\r\n\r\n";
        $body .= $encodedHtmlBody['body'];
        $body .= "\r\n\r\n--" . $boundary . "--\r\n";

        $body = self::normalizeToCrlf($body);
        $body = preg_replace('/^\./m', '..', $body);

        if (!self::writeToSocket($socket, $body . "\r\n.\r\n")) {
            fclose($socket);
            self::$lastError = 'SMTP DATA write failed';
            return false;
        }

        [$okDone, $respDone] = $read($socket, [250], 'DATA END');
        if (!$okDone) {
            fclose($socket);
            self::$lastError = $respDone;
            return false;
        }

        $write($socket, 'QUIT');
        fclose($socket);
        self::$lastError = '';
        return true;
    }

    private static function logDelivery(PDO $db, string $templateCode, string $recipientEmail, string $subject, string $status, string $errorMessage, array $payload = []): void
    {
        try {
            self::ensureSchema($db);
            $stmt = $db->prepare("
                INSERT INTO email_logs (template_code, recipient_email, subject, status, error_message, payload_json)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $templateCode !== '' ? $templateCode : null,
                $recipientEmail,
                mb_substr($subject, 0, 255),
                $status,
                $errorMessage !== '' ? $errorMessage : null,
                !empty($payload) ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            ]);
        } catch (Throwable $e) {
            // Intentionally ignored to avoid affecting user flow.
        }
    }

    private static function renderTemplate(string $content, array $variables): string
    {
        if ($content === '') {
            return '';
        }
        $rendered = preg_replace_callback('/{{\s*([a-zA-Z0-9_]+)\s*}}/', static function (array $matches) use ($variables) {
            $key = (string) ($matches[1] ?? '');
            return array_key_exists($key, $variables) ? (string) $variables[$key] : '';
        }, $content);

        return is_string($rendered) ? $rendered : $content;
    }

    private static function buildTextBodyFromHtml(string $html): string
    {
        $normalized = preg_replace('/<br\s*\/?>/i', "\n", $html);
        $normalized = preg_replace('/<\/p>/i', "\n\n", (string) $normalized);
        $stripped = strip_tags((string) $normalized);
        return trim(html_entity_decode($stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function normalizeNewlines(string $value): string
    {
        return str_replace(["\r\n", "\r"], "\n", $value);
    }

    private static function normalizeToCrlf(string $value): string
    {
        return str_replace("\n", "\r\n", self::normalizeNewlines($value));
    }

    private static function encodeMimeBody(string $value): array
    {
        $normalized = self::normalizeNewlines($value);

        if (function_exists('quoted_printable_encode')) {
            $encoded = quoted_printable_encode($normalized);
            return [
                'encoding' => 'quoted-printable',
                'body' => self::normalizeToCrlf((string) $encoded),
            ];
        }

        $encoded = chunk_split(base64_encode($normalized), 76, "\r\n");
        return [
            'encoding' => 'base64',
            'body' => rtrim($encoded, "\r\n"),
        ];
    }

    private static function writeToSocket($fp, string $data): bool
    {
        $total = strlen($data);
        $written = 0;

        while ($written < $total) {
            $chunk = fwrite($fp, substr($data, $written));
            if ($chunk === false || $chunk === 0) {
                return false;
            }
            $written += $chunk;
        }

        return true;
    }

    private static function encodeHeader(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }

    private static function buildAddress(string $email, string $name = ''): string
    {
        $email = trim($email);
        $name = trim($name);
        if ($name === '') {
            return '<' . $email . '>';
        }
        return self::encodeHeader($name) . ' <' . $email . '>';
    }

    private static function isTruthy($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        $normalized = strtolower(trim((string) $value));
        return in_array($normalized, ['1', 'true', 'yes', 'on'], true);
    }

    private static function getDefaultTemplates(): array
    {
        return [
            'user_signup_welcome' => [
                'name' => '회원 가입 환영',
                'description' => '사용자가 가입했을 때 발송됩니다.',
                'subject' => '[{{site_name}}] 가입을 환영합니다, {{user_name}}님',
                'html_body' => <<<HTML
<h2>{{user_name}}님, 가입을 환영합니다.</h2>
<p>{{site_name}} 계정이 정상적으로 생성되었습니다.</p>
<p>아래 링크에서 바로 음악 제작을 시작해보세요.</p>
<p><a href="{{studio_url}}">스튜디오 바로가기</a></p>
<hr>
<p style="font-size:12px;color:#666;">문의: {{support_email}}</p>
HTML,
                'text_body' => "가입을 환영합니다, {{user_name}}님.\n스튜디오: {{studio_url}}\n문의: {{support_email}}",
                'is_enabled' => 1,
                'placeholders' => ['{{user_name}}', '{{site_name}}', '{{studio_url}}', '{{support_email}}'],
            ],
            'payment_completed' => [
                'name' => '결제 완료',
                'description' => '크레딧 결제가 완료되면 발송됩니다.',
                'subject' => '[{{site_name}}] 결제가 완료되었습니다 ({{plan_name}})',
                'html_body' => <<<HTML
<h2>결제가 완료되었습니다.</h2>
<p><strong>{{user_name}}</strong>님, 결제가 정상 처리되었습니다.</p>
<ul>
  <li>플랜: {{plan_name}}</li>
  <li>결제 금액: {{amount}}원</li>
  <li>충전 크레딧: {{credits}}</li>
  <li>현재 보유 크레딧: {{balance_credits}}</li>
</ul>
<p><a href="{{pricing_url}}">요금제 페이지 보기</a></p>
HTML,
                'text_body' => "결제가 완료되었습니다.\n플랜: {{plan_name}}\n결제 금액: {{amount}}원\n충전 크레딧: {{credits}}\n현재 보유 크레딧: {{balance_credits}}",
                'is_enabled' => 1,
                'placeholders' => ['{{user_name}}', '{{plan_name}}', '{{amount}}', '{{credits}}', '{{balance_credits}}', '{{pricing_url}}'],
            ],
            'music_ready' => [
                'name' => '음악 제작 완료',
                'description' => '음악 생성이 완료되면 발송됩니다.',
                'subject' => '[{{site_name}}] "{{song_title}}" 제작이 완료되었습니다',
                'html_body' => <<<HTML
<h2>음악 제작이 완료되었습니다.</h2>
<p>{{user_name}}님, <strong>{{song_title}}</strong>이(가) 준비되었습니다.</p>
<p>내 음악함에서 바로 재생/다운로드할 수 있습니다.</p>
<p><a href="{{library_url}}">내 음악함 열기</a></p>
HTML,
                'text_body' => "{{song_title}} 제작이 완료되었습니다.\n내 음악함: {{library_url}}",
                'is_enabled' => 1,
                'placeholders' => ['{{user_name}}', '{{song_title}}', '{{library_url}}'],
            ],
            'video_ready' => [
                'name' => '뮤직비디오 제작 완료',
                'description' => '뮤직비디오 생성이 완료되면 발송됩니다.',
                'subject' => '[{{site_name}}] "{{song_title}}" 뮤직비디오가 준비되었습니다',
                'html_body' => <<<HTML
<h2>뮤직비디오 제작이 완료되었습니다.</h2>
<p>{{user_name}}님, <strong>{{song_title}}</strong>의 뮤직비디오가 준비되었습니다.</p>
<p><a href="{{library_url}}">내 음악함에서 확인하기</a></p>
<p>직접 링크: <a href="{{video_url}}">{{video_url}}</a></p>
HTML,
                'text_body' => "{{song_title}} 뮤직비디오가 준비되었습니다.\n내 음악함: {{library_url}}\n영상 링크: {{video_url}}",
                'is_enabled' => 1,
                'placeholders' => ['{{user_name}}', '{{song_title}}', '{{library_url}}', '{{video_url}}'],
            ],
        ];
    }
}
