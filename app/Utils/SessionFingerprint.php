<?php

declare(strict_types=1);

namespace App\Utils;

class SessionFingerprint
{
    private const FINGERPRINT_KEY = 'session_fingerprint';

    public static function bind(): void
    {
        $fingerprint = self::generate();
        $_SESSION[self::FINGERPRINT_KEY] = $fingerprint;
    }

    public static function verify(): bool
    {
        if (!isset($_SESSION[self::FINGERPRINT_KEY])) {
            return true;
        }

        return hash_equals($_SESSION[self::FINGERPRINT_KEY], self::generate());
    }

    private static function generate(): string
    {
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        $raw = sprintf(
            '%s|%s|%s',
            $ip,
            substr($ua, 0, 200),
            (string)(int)(date('z') / 7)
        );

        return hash('sha256', $raw);
    }
}
