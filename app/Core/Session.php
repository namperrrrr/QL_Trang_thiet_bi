<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('TANTRAOSESSID');
        $https = !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';

        if (!session_start([
            'use_strict_mode' => true,
            'use_only_cookies' => true,
            'cookie_httponly' => true,
            'cookie_secure' => $https,
            'cookie_samesite' => 'Lax',
        ])) {
            throw new RuntimeException('Không thể khởi tạo phiên làm việc.');
        }
    }

    public static function rotate(): void
    {
        self::start();

        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Không thể đổi mã phiên làm việc.');
        }

        unset($_SESSION['csrf_token']);
    }

    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);
        session_destroy();
    }

    public static function notice(string $message, bool $success = true): void
    {
        self::start();
        $_SESSION['notice'] = ['message' => $message, 'success' => $success];
    }

    public static function takeNotice(): ?array
    {
        self::start();
        $message = $_SESSION['notice'] ?? null;
        unset($_SESSION['notice']);

        return $message;
    }
}
