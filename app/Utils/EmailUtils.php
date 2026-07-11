<?php

declare(strict_types=1);

namespace App\Utils;

class EmailUtils
{
    public static function sendLoginNotification(string $email, string $userName, string $ipAddress, string $userAgent): bool
    {
        if (empty(SMTP_HOST) && empty(MAIL_FROM_EMAIL)) {
            return false;
        }

        $subject = 'New Login Notification - ' . MAIL_FROM_NAME;
        $deviceInfo = self::parseUserAgent($userAgent);
        $time = date('F j, Y \a\t g:i A T');

        $htmlBody = self::renderLoginEmail($userName, $ipAddress, $deviceInfo, $time);
        $textBody = self::renderLoginEmailText($userName, $ipAddress, $deviceInfo, $time);

        return self::send($email, $subject, $htmlBody, $textBody);
    }

    private static function send(string $to, string $subject, string $htmlBody, string $textBody): bool
    {
        $boundary = md5(uniqid((string)time()));

        $headers = "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM_EMAIL . ">\r\n";
        $headers .= "Reply-To: " . MAIL_FROM_EMAIL . "\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
        $headers .= "Date: " . date('r') . "\r\n";

        $body = "--{$boundary}\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $body .= $textBody . "\r\n\r\n";
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $body .= $htmlBody . "\r\n\r\n";
        $body .= "--{$boundary}--";

        $result = @mail($to, $subject, $body, $headers);

        if (!$result) {
            error_log("Failed to send login notification email to: {$to}");
        }

        return $result;
    }

    private static function parseUserAgent(string $ua): string
    {
        if (empty($ua)) return 'Unknown device';

        if (stripos($ua, 'Mobile') !== false || stripos($ua, 'Android') !== false) {
            if (stripos($ua, 'iPhone') !== false) return 'iPhone';
            if (stripos($ua, 'iPad') !== false) return 'iPad';
            if (stripos($ua, 'Android') !== false) return 'Android device';
            return 'Mobile device';
        }

        if (stripos($ua, 'Windows') !== false) return 'Windows PC';
        if (stripos($ua, 'Mac OS') !== false) return 'Mac';
        if (stripos($ua, 'Linux') !== false) return 'Linux PC';
        if (stripos($ua, 'CrOS') !== false) return 'Chromebook';

        return 'Computer';
    }

    private static function renderLoginEmail(string $userName, string $ip, string $device, string $time): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0;padding:0;background:#f5f7fa;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;">
    <div style="max-width:500px;margin:30px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
        <div style="background:#4A90E2;padding:24px;text-align:center;">
            <h1 style="color:#fff;margin:0;font-size:20px;">🔐 Login Notification</h1>
        </div>
        <div style="padding:24px;">
            <p style="color:#333;font-size:15px;line-height:1.6;">Hello <strong>{$userName}</strong>,</p>
            <p style="color:#666;font-size:14px;line-height:1.6;">We detected a new login to your account:</p>
            <div style="background:#f8f9fa;border-radius:8px;padding:16px;margin:16px 0;">
                <p style="margin:4px 0;color:#333;font-size:14px;"><strong>Time:</strong> {$time}</p>
                <p style="margin:4px 0;color:#333;font-size:14px;"><strong>Device:</strong> {$device}</p>
                <p style="margin:4px 0;color:#333;font-size:14px;"><strong>IP Address:</strong> {$ip}</p>
            </div>
            <p style="color:#E74C3C;font-size:13px;line-height:1.6;">⚠️ If you did NOT make this login, please change your password immediately and contact your administrator.</p>
        </div>
        <div style="background:#f8f9fa;padding:16px;text-align:center;border-top:1px solid #eee;">
            <p style="color:#999;font-size:12px;margin:0;">This is an automated security notification from School Management System</p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    private static function renderLoginEmailText(string $userName, string $ip, string $device, string $time): string
    {
        return "LOGIN NOTIFICATION\n" .
               "==================\n\n" .
               "Hello {$userName},\n\n" .
               "We detected a new login to your account:\n\n" .
               "Time: {$time}\n" .
               "Device: {$device}\n" .
               "IP Address: {$ip}\n\n" .
               "If you did NOT make this login, please change your password immediately and contact your administrator.\n\n" .
               "---\n" .
               "School Management System - Automated Security Notification";
    }
}
