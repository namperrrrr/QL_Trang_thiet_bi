<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;

final class LoginController
{
    public static function show(): void
    {
        View::render('auth/login', [
            'title' => 'Đăng nhập',
            'layout' => 'login',
        ]);
    }
}
