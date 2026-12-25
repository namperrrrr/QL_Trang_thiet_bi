<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    private static bool $loaded = false;
    private static ?array $user = null;

    public static function current(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }

        Session::start();
        self::$loaded = true;
        $id = $_SESSION['user_id'] ?? null;
        $proof = $_SESSION['credential'] ?? null;

        if (!is_int($id) || !is_string($proof)) {
            return null;
        }

        $user = User::find($id);
        if ($user && User::canSignIn($user) && hash_equals(self::credential($user['MatKhau']), $proof)) {
            return self::$user = $user;
        }

        unset($_SESSION['user_id'], $_SESSION['credential']);
        Session::rotate();

        return null;
    }

    public static function signIn(int $id, string $hash): void
    {
        Session::start();
        $_SESSION = [];
        Session::rotate();
        $_SESSION['user_id'] = $id;
        $_SESSION['credential'] = self::credential($hash);
        self::$loaded = false;
        self::$user = null;
    }

    public static function signOut(): void
    {
        Session::destroy();
        self::$loaded = true;
        self::$user = null;
    }

    public static function canManageEquipment(?array $user): bool
    {
        return $user !== null && in_array($user['MaDinhDanh'], [User::ADMIN, 'CANBO'], true);
    }

    public static function isTeacher(?array $user): bool
    {
        return ($user['MaDinhDanh'] ?? null) === 'GIAOVIEN';
    }

    private static function credential(string $hash): string
    {
        return hash('sha256', $hash);
    }
}
