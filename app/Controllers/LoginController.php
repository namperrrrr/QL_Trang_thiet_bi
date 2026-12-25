<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\LoginThrottle;
use App\Core\View;
use App\Models\User;
use App\Support\AccountInput;

final class LoginController
{
    public static function show(string $username = '', ?string $error = null): void
    {
        View::render('auth/login', [
            'title' => 'Đăng nhập',
            'layout' => 'login',
            'username' => $username,
            'error' => $error,
        ]);
    }

    public static function authenticate(): void
    {
        $username = AccountInput::text($_POST, 'username');
        $password = AccountInput::password('password');
        $validName = $username !== '' && AccountInput::bounded($username, 50);
        $reservation = LoginThrottle::reserve($validName ? $username : '', $_SERVER['REMOTE_ADDR'] ?? '');

        if (is_int($reservation)) {
            header('Retry-After: ' . $reservation);
            http_response_code(429);
            self::show($validName ? $username : '', 'Bạn đã thử đăng nhập quá nhiều lần. Vui lòng chờ rồi thử lại.');
            return;
        }

        $user = $validName ? User::byUsername($username) : null;
        $hash = $user['MatKhau'] ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        $validPassword = AccountInput::passwordIsVerifiable($password);
        $matches = password_verify($validPassword ? $password : '', $hash);

        if (!$user || !$validPassword || !$matches || !User::canSignIn($user)) {
            http_response_code(422);
            self::show($validName ? $username : '', 'Tên đăng nhập hoặc mật khẩu không hợp lệ, hoặc tài khoản đã bị khóa.');
            return;
        }

        LoginThrottle::successful($reservation);
        Auth::signIn((int) $user['MaNguoiDung'], $hash);
        redirect_to((int) $user['BatBuocDoiMatKhau'] === 1 ? 'password' : 'dashboard');
    }

    public static function logout(): void
    {
        Auth::signOut();
        redirect_to('login');
    }
}
