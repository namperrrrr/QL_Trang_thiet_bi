<?php

declare(strict_types=1);

use App\Core\Router;
use App\Core\View;

require dirname(__DIR__) . '/app/bootstrap.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('Asia/Ho_Chi_Minh');

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

try {
    $routes = require dirname(__DIR__) . '/routes/web.php';
    $router = new Router($routes);
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_GET['route'] ?? 'dashboard');
} catch (Throwable $error) {
    error_log(sprintf(
        'Thiết bị Tân Trào: lỗi %s tại %s:%d',
        get_class($error),
        $error->getFile(),
        $error->getLine()
    ));
    http_response_code(500);
    View::render('errors/status', [
        'title' => 'Có lỗi khi tải trang',
        'message' => 'Vui lòng thử lại sau.',
        'status' => 500,
    ]);
}
