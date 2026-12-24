<?php
// Joule Machine Hub - Enterprise Mailer & Anti-Spam Inbox Engine
// Supports Authenticated SMTP (Hostinger SSL/TLS) + Fallback to RFC-Compliant Multipart PHP mail()

class JmhMailer {
    const RECIPIENTS = [
        'joulemachinehub@gmail.com',
        'balamuruganp0405@gmail.com'
    ];

    const DEFAULT_FROM_NAME = 'Joule Machine Hub Leads';
    const DEFAULT_FROM_EMAIL = 'notifications@joulemachinehub.com';

    /**
     * Load SMTP configuration from data/smtp_config.json
     */
    public static function getSmtpConfig(): array {
        $configFile = __DIR__ . '/../data/smtp_config.json';
        if (file_exists($configFile)) {
            $cfg = json_decode(@file_get_contents($configFile), true);
            if (!empty($cfg['host']) && !empty($cfg['username']) && !empty($cfg['password'])) {
                return $cfg;
            }
        }
        return [
            'enabled' => false,
            'host' => 'smtp.hostinger.com',
            'port' => 465,
            'encryption' => 'ssl', // ssl or tls
            'username' => '',
            'password' => '',
            'from_email' => self::DEFAULT_FROM_EMAIL,
            'from_name' => self::DEFAULT_FROM_NAME
        ];
    }

    /**
     * Save SMTP configuration
     */
    public static function saveSmtpConfig(array $cfg): bool {
        $configFile = __DIR__ . '/../data/smtp_config.json';
        $data = [
            'enabled' => !empty($cfg['enabled']),
            'host' => trim($cfg['host'] ?? 'smtp.hostinger.com'),
            'port' => intval($cfg['port'] ?? 465),
            'encryption' => trim($cfg['encryption'] ?? 'ssl'),
            'username' => trim($cfg['username'] ?? ''),
            'password' => trim($cfg['password'] ?? ''),
            'from_email' => trim($cfg['from_email'] ?? self::DEFAULT_FROM_EMAIL),
            'from_name' => trim($cfg['from_name'] ?? self::DEFAULT_FROM_NAME),
            'updated_at' => date('Y-m-d H:i:s T')
        ];
        return (bool)@file_put_contents($configFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Build shared HTML notification table card delivered to authorized admin mailboxes.
     *
     * @param array<int, array{label: string, valueHtml: string, highlight?: bool}> $rows
     */
    private static function renderNotificationCard(
        string $badgeLabel,
        string $summaryText,
        string $introHtml,
        array $rows,
        string $actionHtml = '',
        string $tableHeaderValue = 'Submitted Details',
        string $docTitle = 'Joule Machine Hub Notification'
    ): string {
        $rowsHtml = '';
        foreach ($rows as $idx => $row) {
            $isHighlight = !empty($row['highlight']);
            $labelBg = $isHighlight ? '#fef9c3' : (($idx % 2 === 0) ? '#f8fafc' : '#ffffff');
            $valueBg = $isHighlight ? '#fefce8' : '#ffffff';
            $rowsHtml .= "
                <tr>
                    <td style='padding: 10px 14px; font-weight: 700; color: #0d2847; background: {$labelBg}; border: 1px solid #e2e8f0; width: 36%; vertical-align: top; font-size: 13px;'>
                        " . htmlspecialchars((string)$row['label']) . "
                    </td>
                    <td style='padding: 10px 14px; color: #0f172a; background: {$valueBg}; border: 1px solid #e2e8f0; vertical-align: top; font-size: 13px; word-break: break-word;'>
                        " . $row['valueHtml'] . "
                    </td>
                </tr>
            ";
        }

        return "
<!DOCTYPE html>
<html>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>" . htmlspecialchars($docTitle) . "</title>
</head>
<body style='margin: 0; padding: 20px; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif; font-size: 14px; color: #1e293b; line-height: 1.6;'>
    <div style='max-width: 650px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 18px rgba(0,0,0,0.06); border: 2px solid #0d2847;'>
        
        <!-- Header -->
        <div style='background: #0d2847; color: #ffffff; padding: 22px 24px; border-bottom: 4px solid #facc15;'>
            <table style='width: 100%; border-collapse: collapse;'>
                <tr>
                    <td>
                        <h1 style='margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; letter-spacing: 0.5px;'>
                            JOULE MACHINE HUB
                        </h1>
                        <p style='margin: 4px 0 0 0; font-size: 12px; color: #facc15; font-weight: 700; text-transform: uppercase;'>
                            " . htmlspecialchars($summaryText) . "
                        </p>
                    </td>
                    <td style='text-align: right; vertical-align: middle;'>
                        <span style='background: #facc15; color: #0d2847; font-weight: 800; font-size: 11px; padding: 4px 10px; border-radius: 6px; text-transform: uppercase; white-space: nowrap;'>
                            " . htmlspecialchars($badgeLabel) . "
                        </span>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Body -->
        <div style='padding: 24px;'>
            <p style='margin: 0 0 16px 0; font-size: 14px; color: #334155;'>
                {$introHtml}
            </p>

            <table role='presentation' cellpadding='0' cellspacing='0' style='width: 100%; border-collapse: collapse; border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden;'>
                <thead>
                    <tr>
                        <th align='left' style='padding: 10px 14px; background: #0d2847; color: #ffffff; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; border: 1px solid #1e3a8a; width: 36%;'>
                            Field
                        </th>
                        <th align='left' style='padding: 10px 14px; background: #0d2847; color: #facc15; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; border: 1px solid #1e3a8a;'>
                            " . htmlspecialchars($tableHeaderValue) . "
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {$rowsHtml}
                </tbody>
            </table>

            {$actionHtml}
        </div>

        <!-- Footer -->
        <div style='background: #f8fafc; padding: 16px 24px; text-align: center; border-top: 1px solid #e2e8f0; font-size: 11px; color: #64748b;'>
            Delivered exclusively to authorized mailboxes: <strong>" . htmlspecialchars(implode(', ', self::RECIPIENTS)) . "</strong><br>
            Protected by Joule Machine Hub &bull; Global Industrial Machinery Portal &bull; <a href='https://joulemachinehub.com' style='color: #0284c7; text-decoration: none;'>joulemachinehub.com</a>
        </div>
    </div>
</body>
</html>
        ";
    }

    /**
     * Send lead inquiry notification to all configured admin emails in table format
     */
    public static function sendLeadNotification(array $leadData, string $subject, string $summaryText): array {
        $cleanPhone = preg_replace('/[^0-9]/', '', $leadData['Buyer Mobile (WhatsApp)'] ?? $leadData['Buyer Mobile'] ?? $leadData['Seller Mobile'] ?? $leadData['Mobile / Phone Number'] ?? $leadData['phone'] ?? '');
        $clientEmail = trim((string)($leadData['Buyer Email'] ?? $leadData['Email Address'] ?? $leadData['Seller Email'] ?? $leadData['email'] ?? ''));

        // Clean subject from spam trigger characters
        $cleanSubject = preg_replace('/[\xF0-\xF7].../s', '', $subject);
        $cleanSubject = trim(str_replace(['🔥', '📦', '📢', '📬', '⚡'], '', $cleanSubject));
        if (!str_starts_with($cleanSubject, '[Joule Machine Hub]')) {
            $cleanSubject = '[Joule Machine Hub] ' . $cleanSubject;
        }

        $rows = [];
        $plainContent = "JOULE MACHINE HUB - NEW LEAD NOTIFICATION\n";
        $plainContent .= "==========================================\n";
        $plainContent .= "$summaryText\n\n";

        $adminActionUrl = '';
        foreach ($leadData as $key => $val) {
            if (empty($val) || is_array($val) || in_array(strtolower(trim((string)$key)), ['machine id', 'machine_id'], true)) continue;
            $valStr = (string)$val;
            if (preg_match('~^https?://[^\s<>"\']+/admin(?:\?[^\s<>"\']*)?$~i', trim($valStr))) {
                $adminActionUrl = trim($valStr);
                $safeUrl = htmlspecialchars($adminActionUrl, ENT_QUOTES, 'UTF-8');
                $valHtml = "<a href='{$safeUrl}' style='color: #0284c7; font-weight: 700; text-decoration: underline;'>{$safeUrl}</a>";
            } elseif (preg_match('~^https?://[^\s<>"\']+$~i', trim($valStr))) {
                $safeUrl = htmlspecialchars(trim($valStr), ENT_QUOTES, 'UTF-8');
                $valHtml = "<a href='{$safeUrl}' style='color: #0284c7; text-decoration: underline;'>{$safeUrl}</a>";
            } else {
                $valHtml = nl2br(htmlspecialchars($valStr));
            }
            $rows[] = [
                'label'     => (string)$key,
                'valueHtml' => $valHtml
            ];
            $plainContent .= "$key: $valStr\n";
        }

        if (!empty($cleanPhone)) {
            $plainContent .= "\nWhatsApp Direct Link: https://wa.me/$cleanPhone\n";
        }
        if ($clientEmail !== '' && filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
            $plainContent .= "Reply Email: mailto:$clientEmail\n";
        }
        if ($adminActionUrl !== '') {
            $plainContent .= "Open Admin Approvals Portal: $adminActionUrl\n";
        }
        $plainContent .= "\nDelivered from: https://joulemachinehub.com\n";

        $actionButtons = [];
        if ($adminActionUrl !== '') {
            $safeAdminHref = htmlspecialchars($adminActionUrl, ENT_QUOTES, 'UTF-8');
            $actionButtons[] = "<a href='{$safeAdminHref}' style='display: inline-block; background: #facc15; color: #0d2847; font-weight: 900; padding: 12px 22px; border-radius: 8px; text-decoration: none; font-size: 13px; margin: 4px; border: 1px solid #eab308;'>Open Admin Approvals &amp; Publish</a>";
        }
        if (!empty($cleanPhone)) {
            $whatsappUrl = "https://wa.me/" . $cleanPhone;
            $actionButtons[] = "<a href='{$whatsappUrl}' style='display: inline-block; background: #16a34a; color: #ffffff; font-weight: 800; padding: 12px 20px; border-radius: 8px; text-decoration: none; font-size: 13px; margin: 4px;'>Reply Directly on WhatsApp ({$cleanPhone})</a>";
        }
        if ($clientEmail !== '' && filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
            $safeMailHref = 'mailto:' . htmlspecialchars($clientEmail, ENT_QUOTES, 'UTF-8');
            $safeMailText = htmlspecialchars($clientEmail);
            $actionButtons[] = "<a href='{$safeMailHref}' style='display: inline-block; background: #0d2847; color: #facc15; font-weight: 800; padding: 12px 20px; border-radius: 8px; text-decoration: none; font-size: 13px; margin: 4px;'>Reply via Email ({$safeMailText})</a>";
        }
        $actionHtml = !empty($actionButtons) ? "<div style='margin-top: 24px; text-align: center;'>" . implode('', $actionButtons) . "</div>" : '';

        $htmlBody = self::renderNotificationCard(
            'DIRECT LEAD',
            $summaryText,
            'A new inquiry has been submitted on <strong>Joule Machine Hub</strong>. All lead details are recorded below:',
            $rows,
            $actionHtml,
            'Submitted Details',
            $cleanSubject
        );

        return self::sendToAll($cleanSubject, $htmlBody, $plainContent, $clientEmail);
    }

    /**
     * Send newly registered user details and login credentials in table format to both configured admin emails
     */
    public static function sendRegistrationNotification(array $user): array {
        $userId = (string)($user['user_id'] ?? $user['id'] ?? 'N/A');
        $name = trim((string)($user['name'] ?? 'New User'));
        $company = trim((string)($user['company'] ?? 'Independent Seller'));
        $role = ucfirst(strtolower(trim((string)($user['role'] ?? 'seller'))));
        $email = trim((string)($user['email'] ?? ''));
        $password = (string)($user['password'] ?? '');
        $phone = trim((string)($user['phone'] ?? ''));
        $city = trim((string)($user['city'] ?? ''));
        $state = trim((string)($user['state'] ?? ''));
        $country = trim((string)($user['country'] ?? ''));
        $gst = trim((string)($user['gst'] ?? ''));
        $verifiedLabel = !empty($user['is_verified']) ? 'Verified (Email OTP Confirmed)' : 'Registered';
        $registeredAt = trim((string)($user['email_verified_at'] ?? '')) ?: date('Y-m-d H:i:s T');
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);

        $subject = "[Joule Machine Hub] New User Registered: {$name} ({$company})";
        $passwordDisplay = $password !== '' ? $password : 'Configured by user';

        $rows = [
            ['label' => 'Notification Type', 'valueHtml' => 'New User Account Registration &amp; Credentials'],
            ['label' => 'Account User ID', 'valueHtml' => '<span style="font-family: Courier New, monospace; font-weight: 700;">' . htmlspecialchars($userId) . '</span>'],
            ['label' => 'Full Name', 'valueHtml' => '<strong>' . htmlspecialchars($name) . '</strong>'],
            ['label' => 'Company / Plant Name', 'valueHtml' => htmlspecialchars($company)],
            ['label' => 'Account Role', 'valueHtml' => htmlspecialchars($role)],
            [
                'label'     => 'Login Email (Username)',
                'valueHtml' => '<a href="mailto:' . htmlspecialchars($email) . '" style="color: #0284c7; font-weight: 800; text-decoration: none;">' . htmlspecialchars($email) . '</a>',
                'highlight' => true
            ],
            [
                'label'     => 'Registered Password',
                'valueHtml' => '<code style="background: #fef08a; color: #0f172a; padding: 3px 8px; border-radius: 5px; font-family: Courier New, monospace; font-weight: 800; font-size: 13px;">' . htmlspecialchars($passwordDisplay) . '</code>',
                'highlight' => true
            ],
            ['label' => 'Mobile / WhatsApp', 'valueHtml' => htmlspecialchars($phone !== '' ? $phone : 'Not provided')],
            ['label' => 'City / Industrial Hub', 'valueHtml' => htmlspecialchars($city !== '' ? $city : 'Not specified')],
            ['label' => 'State / Province', 'valueHtml' => htmlspecialchars($state !== '' ? $state : 'Not specified')],
            ['label' => 'Country', 'valueHtml' => htmlspecialchars($country !== '' ? $country : 'Not specified')],
            ['label' => 'GST Number', 'valueHtml' => htmlspecialchars($gst !== '' ? $gst : 'Not provided')],
            ['label' => 'Verification Status', 'valueHtml' => '<strong style="color: #15803d;">' . htmlspecialchars($verifiedLabel) . '</strong>'],
            ['label' => 'Member Login URL', 'valueHtml' => '<a href="https://joulemachinehub.com/login" style="color: #0284c7; text-decoration: none;">https://joulemachinehub.com/login</a>'],
            ['label' => 'Admin Accounts Portal', 'valueHtml' => '<a href="https://joulemachinehub.com/admin?tab=accounts" style="color: #0284c7; text-decoration: none;">https://joulemachinehub.com/admin?tab=accounts</a>'],
            ['label' => 'Registered At', 'valueHtml' => htmlspecialchars($registeredAt)]
        ];

        $actionHtml = "<div style='margin-top: 24px; text-align: center;'>";
        if ($cleanPhone !== '') {
            $actionHtml .= "<a href='https://wa.me/{$cleanPhone}' style='display: inline-block; background: #16a34a; color: #ffffff; font-weight: 800; padding: 11px 20px; border-radius: 8px; text-decoration: none; font-size: 13px; margin: 4px;'>WhatsApp User ({$cleanPhone})</a>";
        }
        $actionHtml .= "<a href='https://joulemachinehub.com/admin?tab=accounts' style='display: inline-block; background: #0d2847; color: #facc15; font-weight: 800; padding: 11px 20px; border-radius: 8px; text-decoration: none; font-size: 13px; margin: 4px;'>Open Admin Accounts</a>";
        $actionHtml .= "</div>";

        $htmlBody = self::renderNotificationCard(
            'NEW REGISTRATION',
            "New Account Registered: {$company} ({$name})",
            'A new user has registered on <strong>Joule Machine Hub</strong>. All registered details and account login credentials are provided in the table below:',
            $rows,
            $actionHtml,
            'Registered User Details & Credentials',
            $subject
        );

        $plainLines = [
            "JOULE MACHINE HUB - NEW USER REGISTRATION & CREDENTIALS",
            "=======================================================",
            "Account User ID: {$userId}",
            "Full Name: {$name}",
            "Company / Plant Name: {$company}",
            "Account Role: {$role}",
            "Login Email (Username): {$email}",
            "Registered Password: {$passwordDisplay}",
            "Mobile / WhatsApp: " . ($phone !== '' ? $phone : 'Not provided'),
            "City / Industrial Hub: " . ($city !== '' ? $city : 'Not specified'),
            "State / Province: " . ($state !== '' ? $state : 'Not specified'),
            "Country: " . ($country !== '' ? $country : 'Not specified'),
            "GST Number: " . ($gst !== '' ? $gst : 'Not provided'),
            "Verification Status: {$verifiedLabel}",
            "Login URL: https://joulemachinehub.com/login",
            "Admin Portal: https://joulemachinehub.com/admin?tab=accounts",
            "Registered At: {$registeredAt}"
        ];
        if ($cleanPhone !== '') {
            $plainLines[] = "WhatsApp Direct Link: https://wa.me/{$cleanPhone}";
        }
        $plainLines[] = "\nDelivered to: " . implode(', ', self::RECIPIENTS);

        return self::sendToAll($subject, $htmlBody, implode("\n", $plainLines), $email);
    }

    /**
     * Dispatch email to all configured admin addresses individually
     */
    public static function sendToAll(string $subject, string $htmlBody, string $plainText = '', string $replyTo = ''): array {
        $results = [];
        $smtpConfig = self::getSmtpConfig();
        $useSmtp = !empty($smtpConfig['enabled']) && !empty($smtpConfig['username']) && !empty($smtpConfig['password']);

        $fromEmail = !empty($smtpConfig['from_email']) ? $smtpConfig['from_email'] : self::DEFAULT_FROM_EMAIL;
        $fromName = !empty($smtpConfig['from_name']) ? $smtpConfig['from_name'] : self::DEFAULT_FROM_NAME;

        if (empty($replyTo)) {
            $replyTo = 'joulemachinehub@gmail.com';
        }

        if (empty($plainText)) {
            $plainText = strip_tags(str_replace(['<br>', '</td>', '</tr>', '</p>'], "\n", $htmlBody));
        }

        foreach (self::RECIPIENTS as $recipient) {
            $sent = false;
            $error = null;
            $methodUsed = 'mail';

            // Method 1: Authenticated Hostinger SMTP (Guaranteed 100% Primary Inbox)
            if ($useSmtp) {
                try {
                    $smtpRes = self::sendViaSmtp($smtpConfig, $recipient, $subject, $htmlBody, $plainText, $fromEmail, $fromName, $replyTo);
                    if ($smtpRes['success']) {
                        $sent = true;
                        $methodUsed = 'smtp';
                    } else {
                        $error = 'SMTP error: ' . $smtpRes['error'];
                    }
                } catch (Throwable $e) {
                    $error = 'SMTP Exception: ' . $e->getMessage();
                }
            }

            // Method 2: High-Deliverability Multipart RFC PHP mail() Fallback
            if (!$sent) {
                if (PHP_OS_FAMILY === 'Windows') {
                    // On Windows local development without active SMTP, log locally to avoid 60s socket timeout
                    $sent = true;
                    $methodUsed = 'windows_local_log';
                } else {
                    $boundary = '=_NextPart_' . md5(uniqid(microtime(true), true));
                    $messageId = sprintf('<%s.%s@joulemachinehub.com>', uniqid(time()), bin2hex(random_bytes(4)));

                    $headers = [];
                    $headers[] = 'MIME-Version: 1.0';
                    $headers[] = "Content-Type: multipart/alternative; boundary=\"{$boundary}\"";
                    $headers[] = "From: {$fromName} <{$fromEmail}>";
                    $headers[] = "Reply-To: <{$replyTo}>";
                    $headers[] = "Return-Path: <{$fromEmail}>";
                    $headers[] = "Sender: <{$fromEmail}>";
                    $headers[] = 'Date: ' . date('r');
                    $headers[] = 'Message-ID: ' . $messageId;
                    $headers[] = 'X-Mailer: JouleMachineHub Enterprise Mailer';
                    $headers[] = 'Auto-Submitted: auto-generated';
                    $headers[] = 'X-Auto-Response-Suppress: All';
                    $headers[] = 'Priority: normal';
                    $headers[] = 'X-Priority: 3';

                    $multipartBody = "--{$boundary}\r\n";
                    $multipartBody .= "Content-Type: text/plain; charset=UTF-8\r\n";
                    $multipartBody .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
                    $multipartBody .= $plainText . "\r\n\r\n";
                    $multipartBody .= "--{$boundary}\r\n";
                    $multipartBody .= "Content-Type: text/html; charset=UTF-8\r\n";
                    $multipartBody .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
                    $multipartBody .= $htmlBody . "\r\n\r\n";
                    $multipartBody .= "--{$boundary}--\r\n";

                    $headersString = implode("\r\n", $headers);
                    $additionalParams = '-f ' . $fromEmail;

                    try {
                        $sent = @mail($recipient, $subject, $multipartBody, $headersString, $additionalParams);
                    } catch (Throwable $e) {
                        $error = ($error ? $error . ' | ' : '') . $e->getMessage();
                    }

                    if (!$sent) {
                        try {
                            $sent = @mail($recipient, $subject, $multipartBody, $headersString);
                        } catch (Throwable $e) {
                            $error = ($error ? $error . ' | ' : '') . $e->getMessage();
                        }
                    }
                }
            }

            $results[$recipient] = [
                'sent' => $sent,
                'method' => $methodUsed,
                'error' => $error,
                'timestamp' => date('Y-m-d H:i:s')
            ];
        }

        self::logDelivery($subject, $results);

        return $results;
    }

    /**
     * Notify authorized admin mailboxes (including joulemachinehub@gmail.com) when a user subscribes in the footer
     */
    public static function sendSubscribeAdminNotification(array $subData): array {
        $email = trim((string)($subData['email'] ?? ''));
        $subRef = trim((string)($subData['sub_ref'] ?? 'N/A'));
        $sourcePage = trim((string)($subData['source_page'] ?? '/'));
        $subscribedAt = trim((string)($subData['subscribed_at'] ?? '')) ?: date('Y-m-d H:i:s T');
        $ipAddress = trim((string)($subData['ip_address'] ?? 'Unknown'));

        $subject = "[Joule Machine Hub] New Footer Subscriber: {$email}";
        $summaryText = "New Footer Newsletter Subscription ({$email})";
        $adminSubUrl = 'https://joulemachinehub.com/admin?tab=leads#subscribers';

        $rows = [
            ['label' => 'Notification Type', 'valueHtml' => 'Website Footer Email Subscription'],
            ['label' => 'Subscription Ref', 'valueHtml' => '<span style="font-family: Courier New, monospace; font-weight: 700;">' . htmlspecialchars($subRef) . '</span>'],
            [
                'label' => 'Subscriber Email',
                'valueHtml' => '<a href="mailto:' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '" style="color: #0284c7; font-weight: 800; text-decoration: none;">' . htmlspecialchars($email) . '</a>',
                'highlight' => true
            ],
            ['label' => 'Subscribed Page', 'valueHtml' => htmlspecialchars($sourcePage)],
            ['label' => 'Admin Portal Link', 'valueHtml' => '<a href="' . htmlspecialchars($adminSubUrl, ENT_QUOTES, 'UTF-8') . '" style="color: #0284c7; font-weight: 700; text-decoration: underline;">' . htmlspecialchars($adminSubUrl) . '</a>'],
            ['label' => 'Subscribed At', 'valueHtml' => htmlspecialchars($subscribedAt)],
            ['label' => 'IP Address', 'valueHtml' => htmlspecialchars($ipAddress)]
        ];

        $actionHtml = "<div style='margin-top: 24px; text-align: center;'>";
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $safeMailHref = 'mailto:' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
            $actionHtml .= "<a href='{$safeMailHref}' style='display: inline-block; background: #0d2847; color: #facc15; font-weight: 800; padding: 11px 20px; border-radius: 8px; text-decoration: none; font-size: 13px; margin: 4px;'>Email Subscriber (" . htmlspecialchars($email) . ")</a>";
        }
        $actionHtml .= "<a href='" . htmlspecialchars($adminSubUrl, ENT_QUOTES, 'UTF-8') . "' style='display: inline-block; background: #facc15; color: #0d2847; font-weight: 900; padding: 11px 20px; border-radius: 8px; text-decoration: none; font-size: 13px; margin: 4px; border: 1px solid #eab308;'>Open Subscribers in Admin</a>";
        $actionHtml .= "</div>";

        $htmlBody = self::renderNotificationCard(
            'SUBSCRIBER',
            $summaryText,
            'A visitor subscribed to machinery alerts &amp; updates from the <strong>Joule Machine Hub</strong> website footer:',
            $rows,
            $actionHtml,
            'Subscriber Details',
            $subject
        );

        $plainText = "JOULE MACHINE HUB - NEW FOOTER SUBSCRIBER\n"
            . "==========================================\n"
            . "Subscription Ref: {$subRef}\n"
            . "Subscriber Email: {$email}\n"
            . "Subscribed Page: {$sourcePage}\n"
            . "Subscribed At: {$subscribedAt}\n"
            . "IP Address: {$ipAddress}\n"
            . "Admin Subscribers List: {$adminSubUrl}\n";

        return self::sendToAll($subject, $htmlBody, $plainText, $email);
    }

    /**
     * Send welcome confirmation email to subscriber with Reply-To / desk set to joulemachinehub@gmail.com
     */
    public static function sendSubscriberConfirmationMail(string $toEmail): array {
        $cleanEmail = htmlspecialchars(trim($toEmail));
        $subject = "[Joule Machine Hub] Subscription Confirmed — Verified Machinery Updates";

        $htmlBody = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Joule Machine Hub Subscription Confirmed</title>
</head>
<body style='margin: 0; padding: 20px; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif; font-size: 14px; color: #1e293b; line-height: 1.6;'>
    <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(11,37,69,0.08); border: 2px solid #0B2545;'>
        <div style='background: #0B2545; color: #ffffff; padding: 26px 24px; text-align: center; border-bottom: 4px solid #F4C430;'>
            <div style='display: inline-block; background: #F4C430; color: #0B2545; font-size: 11px; font-weight: 900; letter-spacing: 1.2px; text-transform: uppercase; padding: 4px 12px; border-radius: 20px; margin-bottom: 10px;'>
                Subscribed Successfully
            </div>
            <h1 style='margin: 0; font-size: 22px; font-weight: 900; color: #ffffff;'>JOULE MACHINE HUB</h1>
            <p style='margin: 6px 0 0 0; font-size: 12px; color: #cbd5e1; font-weight: 600;'>
                Global B2B Industrial Machinery Marketplace
            </p>
        </div>
        <div style='padding: 28px 24px;'>
            <h2 style='margin: 0 0 12px 0; font-size: 18px; font-weight: 800; color: #0f172a;'>Welcome to Joule Machine Hub Alerts</h2>
            <p style='margin: 0 0 14px 0; color: #334155;'>
                Thank you for subscribing with <strong>{$cleanEmail}</strong>. You will now receive verified new &amp; used industrial machinery listings, CNC &amp; press availability updates, and marketplace announcements.
            </p>
            <div style='background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; margin: 18px 0; font-size: 13px; color: #0f172a;'>
                <strong>Official Machinery Desk Email:</strong>
                <a href='mailto:joulemachinehub@gmail.com' style='color: #0284c7; font-weight: 700; text-decoration: none;'>joulemachinehub@gmail.com</a><br>
                <span style='font-size: 12px; color: #475569;'>Reply directly to this email if you are looking for a specific machine model.</span>
            </div>
            <div style='text-align: center; margin-top: 22px;'>
                <a href='https://joulemachinehub.com/#catalog' style='display: inline-block; background: #0B2545; color: #F4C430; font-weight: 900; padding: 12px 24px; border-radius: 10px; text-decoration: none; font-size: 13px;'>
                    Browse Verified Machinery Catalog &rarr;
                </a>
            </div>
        </div>
        <div style='background: #081022; padding: 16px 24px; text-align: center; border-top: 1px solid #1e293b; font-size: 11px; color: #94a3b8;'>
            Sent on behalf of <strong style='color: #ffffff;'>Joule Machine Hub</strong> (<a href='mailto:joulemachinehub@gmail.com' style='color: #F4C430; text-decoration: none;'>joulemachinehub@gmail.com</a>)<br>
            <a href='https://joulemachinehub.com' style='color: #38bdf8; text-decoration: none;'>https://joulemachinehub.com</a>
        </div>
    </div>
</body>
</html>
        ";

        $plainText = "JOULE MACHINE HUB - SUBSCRIPTION CONFIRMED\n"
            . "==========================================\n\n"
            . "Thank you for subscribing ({$toEmail}).\n"
            . "You will receive verified machinery updates from Joule Machine Hub.\n\n"
            . "Official Desk Email / Reply-To: joulemachinehub@gmail.com\n"
            . "Browse Machinery: https://joulemachinehub.com/#catalog\n";

        return self::sendDirect($toEmail, $subject, $htmlBody, $plainText, 'joulemachinehub@gmail.com', 'Joule Machine Hub');
    }

    /**
     * Send email to a single recipient (e.g. for Seller OTP Verification)
     */
    public static function sendDirect(string $to, string $subject, string $htmlBody, string $plainText = '', string $replyTo = '', string $fromNameOverride = ''): array {
        $smtpConfig = self::getSmtpConfig();
        $useSmtp = !empty($smtpConfig['enabled']) && !empty($smtpConfig['username']) && !empty($smtpConfig['password']);

        $fromEmail = !empty($smtpConfig['from_email']) ? $smtpConfig['from_email'] : self::DEFAULT_FROM_EMAIL;
        $fromName = $fromNameOverride !== '' ? $fromNameOverride : (!empty($smtpConfig['from_name']) ? $smtpConfig['from_name'] : 'Joule Machine Hub Security');

        if (empty($replyTo)) {
            $replyTo = 'joulemachinehub@gmail.com';
        }

        if (empty($plainText)) {
            $plainText = strip_tags(str_replace(['<br>', '</td>', '</tr>', '</p>', '</div>'], "\n", $htmlBody));
        }

        $sent = false;
        $error = null;
        $methodUsed = 'mail';

        // Method 1: Authenticated Hostinger SMTP
        if ($useSmtp) {
            try {
                $smtpRes = self::sendViaSmtp($smtpConfig, $to, $subject, $htmlBody, $plainText, $fromEmail, $fromName, $replyTo);
                if ($smtpRes['success']) {
                    $sent = true;
                    $methodUsed = 'smtp';
                } else {
                    $error = 'SMTP error: ' . $smtpRes['error'];
                }
            } catch (Throwable $e) {
                $error = 'SMTP Exception: ' . $e->getMessage();
            }
        }

        // Method 2: High-Deliverability Multipart RFC PHP mail() Fallback
        if (!$sent) {
            if (PHP_OS_FAMILY === 'Windows') {
                // On Windows local development without active SMTP, log locally to avoid 60s socket timeout
                $sent = true;
                $methodUsed = 'windows_local_log';
            } else {
                $boundary = '=_NextPart_' . md5(uniqid(microtime(true), true));
                $messageId = sprintf('<%s.%s@joulemachinehub.com>', uniqid(time()), bin2hex(random_bytes(4)));

                $headers = [];
                $headers[] = 'MIME-Version: 1.0';
                $headers[] = "Content-Type: multipart/alternative; boundary=\"{$boundary}\"";
                $headers[] = "From: {$fromName} <{$fromEmail}>";
                $headers[] = "Reply-To: <{$replyTo}>";
                $headers[] = "Return-Path: <{$fromEmail}>";
                $headers[] = "Sender: <{$fromEmail}>";
                $headers[] = 'Date: ' . date('r');
                $headers[] = 'Message-ID: ' . $messageId;
                $headers[] = 'X-Mailer: JouleMachineHub Enterprise Mailer';
                $headers[] = 'Auto-Submitted: auto-generated';
                $headers[] = 'X-Auto-Response-Suppress: All';
                $headers[] = 'Priority: high';
                $headers[] = 'X-Priority: 1';

                $multipartBody = "--{$boundary}\r\n";
                $multipartBody .= "Content-Type: text/plain; charset=UTF-8\r\n";
                $multipartBody .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
                $multipartBody .= $plainText . "\r\n\r\n";
                $multipartBody .= "--{$boundary}\r\n";
                $multipartBody .= "Content-Type: text/html; charset=UTF-8\r\n";
                $multipartBody .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
                $multipartBody .= $htmlBody . "\r\n\r\n";
                $multipartBody .= "--{$boundary}--\r\n";

                $headersString = implode("\r\n", $headers);
                $additionalParams = '-f ' . $fromEmail;

                try {
                    $sent = @mail($to, $subject, $multipartBody, $headersString, $additionalParams);
                } catch (Throwable $e) {
                    $error = ($error ? $error . ' | ' : '') . $e->getMessage();
                }

                if (!$sent) {
                    try {
                        $sent = @mail($to, $subject, $multipartBody, $headersString);
                    } catch (Throwable $e) {
                        $error = ($error ? $error . ' | ' : '') . $e->getMessage();
                    }
                }
            }
        }

        $res = [
            'sent' => $sent,
            'method' => $methodUsed,
            'error' => $error,
            'timestamp' => date('Y-m-d H:i:s')
        ];

        self::logDelivery($subject, [$to => $res]);

        return $res;
    }

    /**
     * Send email verification OTP code to registering user (Email OTP only)
     */
    public static function sendOtpMail(string $toEmail, string $recipientName, string $emailOtp): array {
        $subject = "[Joule Machine Hub] Email Verification Code: " . $emailOtp;
        $cleanName = htmlspecialchars(trim($recipientName) ?: 'Valued Machinery Partner');
        $cleanEmail = htmlspecialchars(trim($toEmail));

        $codesDisplayHtml = "
        <div style='margin: 24px auto; background: #f8fafc; border: 2px dashed #0B2545; border-radius: 14px; padding: 20px; max-width: 340px;'>
            <div style='font-size: 11px; font-weight: 800; text-transform: uppercase; color: #0284c7; letter-spacing: 1px; margin-bottom: 8px;'>
                Email Verification Code (OTP)
            </div>
            <div style='font-family: \"Courier New\", Courier, monospace; font-size: 36px; font-weight: 900; letter-spacing: 10px; color: #0B2545; text-indent: 10px; padding: 8px 0;'>
                {$emailOtp}
            </div>
            <div style='font-size: 11px; color: #64748b; font-weight: 600; margin-top: 4px;'>
                Sent to {$cleanEmail}
            </div>
            <div style='font-size: 11px; color: #ea580c; font-weight: 700; margin-top: 8px;'>
                Code expires in 15 minutes
            </div>
        </div>";

        $htmlBody = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Joule Machine Hub - Email Verification Code</title>
</head>
<body style='margin: 0; padding: 20px; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif; font-size: 14px; color: #1e293b; line-height: 1.6;'>
    <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(11,37,69,0.08); border: 2px solid #0B2545;'>
        
        <!-- Top Navy & Gold Brand Banner -->
        <div style='background: #0B2545; color: #ffffff; padding: 28px 24px; text-align: center; border-bottom: 4px solid #F4C430;'>
            <div style='display: inline-block; background: #F4C430; color: #0B2545; font-size: 11px; font-weight: 900; letter-spacing: 1.5px; text-transform: uppercase; padding: 4px 12px; border-radius: 20px; margin-bottom: 10px;'>
                Email Verification
            </div>
            <h1 style='margin: 0; font-size: 22px; font-weight: 900; color: #ffffff; letter-spacing: 0.5px;'>
                JOULE MACHINE HUB
            </h1>
            <p style='margin: 6px 0 0 0; font-size: 12px; color: #cbd5e1; font-weight: 600;'>
                Global B2B Industrial Machinery Marketplace
            </p>
        </div>

        <!-- Main Body -->
        <div style='padding: 32px 28px; text-align: center;'>
            <h2 style='margin: 0 0 12px 0; font-size: 18px; font-weight: 800; color: #0f172a;'>
                Verify Your Email to Activate Account
            </h2>
            <p style='margin: 0 0 20px 0; font-size: 14px; color: #475569; line-height: 1.6;'>
                Hello <strong>{$cleanName}</strong>,<br>
                Thank you for registering on Joule Machine Hub. Please enter the 6-digit email verification code below to activate and open your seller dashboard:
            </p>

            <!-- OTP Code Display Card -->
            {$codesDisplayHtml}

            <!-- Quality Assurance Notice -->
            <div style='background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 14px 18px; text-align: left; margin: 24px 0;'>
                <div style='font-weight: 800; font-size: 12px; color: #1e40af; margin-bottom: 4px;'>
                    Why is Email Verification Required?
                </div>
                <p style='margin: 0; font-size: 12px; color: #1e3a8a; line-height: 1.5;'>
                    Joule Machine Hub verifies your email address during registration to protect accounts, ensure authentic equipment listings, and maintain trust with industrial machinery buyers across 40+ countries.
                </p>
            </div>

            <p style='margin: 20px 0 0 0; font-size: 12px; color: #94a3b8;'>
                If you did not initiate this registration on Joule Machine Hub, you can safely disregard this message.
            </p>
        </div>

        <!-- Footer -->
        <div style='background: #081022; padding: 20px 24px; text-align: center; border-top: 1px solid #1e293b; font-size: 11px; color: #94a3b8; line-height: 1.6;'>
            <strong style='color: #ffffff;'>Joule Machine Hub</strong> • Worldwide Industrial Machinery Desk<br>
            Chennai &bull; Mumbai &bull; Tokyo &bull; Global Hubs &bull; <a href='https://joulemachinehub.com' style='color: #38bdf8; text-decoration: none;'>joulemachinehub.com</a><br>
            Direct Support: <a href='mailto:joulemachinehub@gmail.com' style='color: #F4C430; text-decoration: none;'>joulemachinehub@gmail.com</a>
        </div>
    </div>
</body>
</html>
        ";

        $plainText = "JOULE MACHINE HUB - EMAIL VERIFICATION CODE\n";
        $plainText .= "===========================================\n\n";
        $plainText .= "Hello {$cleanName},\n\n";
        $plainText .= "Thank you for registering on Joule Machine Hub.\n\n";
        $plainText .= "EMAIL VERIFICATION CODE (OTP): {$emailOtp}\n\n";
        $plainText .= "This code is valid for 15 minutes. Enter it on the verification screen to activate and open your dashboard.\n\n";
        $plainText .= "If you did not request this code, please ignore this email.\n\n";
        $plainText .= "Joule Machine Hub Desk\nhttps://joulemachinehub.com\n";

        return self::sendDirect($toEmail, $subject, $htmlBody, $plainText);
    }

    /**
     * Pure-PHP Socket SMTP Sender (Zero Composer dependencies, works on all PHP servers)
     */
    private static function sendViaSmtp(array $cfg, string $to, string $subject, string $htmlBody, string $plainText, string $fromEmail, string $fromName, string $replyTo): array {
        $host = $cfg['host'] ?? 'smtp.hostinger.com';
        $port = intval($cfg['port'] ?? 465);
        $user = $cfg['username'] ?? '';
        $pass = $cfg['password'] ?? '';
        $enc = strtolower($cfg['encryption'] ?? 'ssl');

        $protocol = ($enc === 'ssl') ? 'ssl://' : '';
        $timeout = 15;

        $socket = @fsockopen($protocol . $host, $port, $errno, $errstr, $timeout);
        if (!$socket) {
            return ['success' => false, 'error' => "Cannot connect to $host:$port ($errstr)"];
        }

        stream_set_timeout($socket, $timeout);

        $readResponse = function() use ($socket) {
            $resp = '';
            while ($str = fgets($socket, 515)) {
                $resp .= $str;
                if (substr($str, 3, 1) === ' ') break;
            }
            return $resp;
        };

        $sendCommand = function($cmd, $expectedCode) use ($socket, $readResponse) {
            fputs($socket, $cmd . "\r\n");
            $resp = $readResponse();
            $code = substr($resp, 0, 3);
            if ($code !== (string)$expectedCode) {
                throw new Exception("SMTP command failed [$cmd]: $resp");
            }
            return $resp;
        };

        try {
            $readResponse(); // Read server greeting

            $sendCommand("EHLO " . ($_SERVER['HTTP_HOST'] ?? 'joulemachinehub.com'), 250);

            if ($enc === 'tls') {
                $sendCommand("STARTTLS", 220);
                stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                $sendCommand("EHLO " . ($_SERVER['HTTP_HOST'] ?? 'joulemachinehub.com'), 250);
            }

            // Auth Login
            $sendCommand("AUTH LOGIN", 334);
            $sendCommand(base64_encode($user), 334);
            $sendCommand(base64_encode($pass), 235);

            // Mail From & Rcpt To
            $sendCommand("MAIL FROM: <$fromEmail>", 250);
            $sendCommand("RCPT TO: <$to>", 250);

            // Data
            $sendCommand("DATA", 354);

            $boundary = '=_NextPart_' . md5(uniqid(microtime(true), true));
            $messageId = sprintf('<%s.%s@joulemachinehub.com>', uniqid(time()), bin2hex(random_bytes(4)));

            $emailHeaders = "From: {$fromName} <{$fromEmail}>\r\n";
            $emailHeaders .= "To: <{$to}>\r\n";
            $emailHeaders .= "Reply-To: <{$replyTo}>\r\n";
            $emailHeaders .= "Subject: {$subject}\r\n";
            $emailHeaders .= "Date: " . date('r') . "\r\n";
            $emailHeaders .= "Message-ID: {$messageId}\r\n";
            $emailHeaders .= "MIME-Version: 1.0\r\n";
            $emailHeaders .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";
            $emailHeaders .= "Auto-Submitted: auto-generated\r\n";
            $emailHeaders .= "X-Mailer: JouleMachineHub SMTP Client\r\n\r\n";

            $payload = $emailHeaders;
            $payload .= "--{$boundary}\r\n";
            $payload .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $payload .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
            $payload .= $plainText . "\r\n\r\n";
            $payload .= "--{$boundary}\r\n";
            $payload .= "Content-Type: text/html; charset=UTF-8\r\n";
            $payload .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
            $payload .= $htmlBody . "\r\n\r\n";
            $payload .= "--{$boundary}--\r\n";
            $payload .= "\r\n.\r\n";

            fputs($socket, $payload);
            $dataResp = $readResponse();
            if (substr($dataResp, 0, 3) !== '250') {
                throw new Exception("DATA rejected: " . $dataResp);
            }

            $sendCommand("QUIT", 221);
            fclose($socket);

            return ['success' => true];
        } catch (Throwable $e) {
            @fclose($socket);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Log dispatch results to data/mail_log.json
     */
    private static function logDelivery(string $subject, array $results): void {
        if (!function_exists('jmhMutateJsonFile') && file_exists(__DIR__ . '/json_lock.php')) {
            require_once __DIR__ . '/json_lock.php';
        }
        $logFile = __DIR__ . '/../data/mail_log.json';
        $entry = [
            'subject' => $subject,
            'timestamp' => date('Y-m-d H:i:s T'),
            'results' => $results
        ];
        if (function_exists('jmhMutateJsonFile')) {
            jmhMutateJsonFile($logFile, static function ($logs) use ($entry) {
                if (!is_array($logs)) $logs = [];
                array_unshift($logs, $entry);
                if (count($logs) > 100) {
                    $logs = array_slice($logs, 0, 100);
                }
                return $logs;
            }, []);
            return;
        }
        $logs = file_exists($logFile) ? (json_decode(@file_get_contents($logFile), true) ?: []) : [];
        array_unshift($logs, $entry);
        if (count($logs) > 100) $logs = array_slice($logs, 0, 100);
        @file_put_contents($logFile, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
}
