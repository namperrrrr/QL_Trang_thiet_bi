<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $page): void
    {
        $views = dirname(__DIR__) . '/Views';
        $viewFile = $views . '/' . $template . '.php';
        $currentUser = ($page['layout'] ?? '') === 'dashboard' ? Auth::current() : null;

        require $views . '/layouts/main.php';
    }

    public static function error(int $status, string $title, string $message): void
    {
        http_response_code($status);
        self::render('errors/status', [
            'title' => $title,
            'message' => $message,
            'status' => $status,
        ]);
    }
}
