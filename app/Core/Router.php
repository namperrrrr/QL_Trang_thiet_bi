<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @param array<string, array<string, callable(): void>> $routes */
    public function __construct(private array $routes)
    {
    }

    public function dispatch(string $method, mixed $route): void
    {
        $handlers = is_string($route) ? ($this->routes[$route] ?? []) : [];

        if ($handlers === []) {
            $this->renderError(404, 'Không tìm thấy trang', 'Vui lòng kiểm tra lại địa chỉ hoặc trở về bảng điều khiển.');
            return;
        }

        $handler = $handlers[$method === 'HEAD' ? 'GET' : $method] ?? null;

        if ($handler === null) {
            $allowed = array_keys($handlers);

            if (isset($handlers['GET'])) {
                $allowed[] = 'HEAD';
            }

            header('Allow: ' . implode(', ', $allowed));
            $this->renderError(405, 'Phương thức không được hỗ trợ', 'Vui lòng quay lại bảng điều khiển để tiếp tục.');
            return;
        }

        if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true) && !Csrf::accepts($_POST['_csrf'] ?? null)) {
            $this->renderError(403, 'Không thể xác thực yêu cầu', 'Vui lòng tải lại trang và thử lại.');
            return;
        }

        $handler();
    }

    private function renderError(int $status, string $title, string $message): void
    {
        http_response_code($status);
        View::render('errors/status', [
            'title' => $title,
            'message' => $message,
            'status' => $status,
        ]);
    }
}
