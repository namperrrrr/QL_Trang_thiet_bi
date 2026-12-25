<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        Session::start();

        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    public static function accepts(mixed $submittedToken): bool
    {
        Session::start();
        $sessionToken = $_SESSION['csrf_token'] ?? null;

        return is_string($sessionToken)
            && is_string($submittedToken)
            && hash_equals($sessionToken, $submittedToken);
    }
}
