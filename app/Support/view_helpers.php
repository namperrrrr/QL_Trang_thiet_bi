<?php

declare(strict_types=1);

function e(string|int|float $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function route_url(string $route, array $params = []): string
{
    return 'index.php?' . http_build_query(['route' => $route] + $params, '', '&', PHP_QUERY_RFC3986);
}

function redirect_to(string $route, array $params = []): never
{
    header('Location: ' . route_url($route, $params), true, 303);
    exit;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(App\Core\Csrf::token()) . '">';
}
