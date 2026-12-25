<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $page): void
    {
        $views = dirname(__DIR__) . '/Views';
        $viewFile = $views . '/' . $template . '.php';

        require $views . '/layouts/main.php';
    }
}
