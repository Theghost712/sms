<?php

declare(strict_types=1);

namespace App\Utils;

class CaptchaUtils
{
    public static function verify(string $token): bool
    {
        if (!defined('TURNSTILE_ENABLED') || !TURNSTILE_ENABLED) {
            return true;
        }

        if (empty($token)) {
            return false;
        }

        $response = self::postVerify($token);
        return $response['success'] ?? false;
    }

    private static function postVerify(string $token): array
    {
        $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
        $data = http_build_query([
            'secret' => TURNSTILE_SECRET_KEY,
            'response' => $token,
            'remoteip' => $_SERVER['REMOTE_ADDR'] ?? ''
        ]);

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $data,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded']
            ]);
            $result = curl_exec($ch);
            $error = curl_error($ch);
            curl_close($ch);

            if ($result === false || !empty($error)) {
                error_log('Turnstile verification request failed: ' . $error);
                return ['success' => false];
            }
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/x-www-form-urlencoded\r\n" .
                                 "Content-Length: " . strlen($data) . "\r\n",
                    'content' => $data,
                    'timeout' => 10
                ]
            ]);

            $result = @file_get_contents($url, false, $context);
            if ($result === false) {
                error_log('Turnstile verification request failed');
                return ['success' => false];
            }
        }

        $decoded = json_decode($result, true);
        if (!is_array($decoded)) {
            error_log('Turnstile returned invalid response');
            return ['success' => false];
        }

        if (!empty($decoded['error-codes'])) {
            error_log('Turnstile errors: ' . implode(', ', $decoded['error-codes']));
        }

        return $decoded;
    }
}
