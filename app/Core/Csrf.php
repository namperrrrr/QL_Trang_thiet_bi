<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Csrf
{
    public static function token(): string
    {
        self::startSession();

        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    public static function accepts(mixed $submittedToken): bool
    {
        self::startSession();
        $sessionToken = $_SESSION['csrf_token'] ?? null;

        return is_string($sessionToken)
            && is_string($submittedToken)
            && hash_equals($sessionToken, $submittedToken);
    }

    private static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('TANTRAOSESSID');
        $https = !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';

        $started = session_start([
            'use_strict_mode' => true,
            'use_only_cookies' => true,
            'cookie_httponly' => true,
            'cookie_secure' => $https,
            'cookie_samesite' => 'Lax',
        ]);

        if (!$started) {
            throw new RuntimeException('Không thể khởi tạo phiên làm việc.');
        }
    }
}
