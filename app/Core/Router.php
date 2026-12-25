<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Router
{
    /** @param array<string, array{access: string, methods: array<string, callable(): void>}> $routes */
    public function __construct(private array $routes)
    {
    }

    public function dispatch(string $method, mixed $route): void
    {
        $entry = is_string($route) ? ($this->routes[$route] ?? null) : null;

        if ($entry === null) {
            View::error(404, 'Không tìm thấy trang', 'Vui lòng kiểm tra lại địa chỉ hoặc trở về bảng điều khiển.');
            return;
        }

        $handlers = $entry['methods'];
        $handler = $handlers[$method === 'HEAD' ? 'GET' : $method] ?? null;

        if ($handler === null) {
            $allowed = array_keys($handlers);

            if (isset($handlers['GET'])) {
                $allowed[] = 'HEAD';
            }

            header('Allow: ' . implode(', ', $allowed));
            View::error(405, 'Phương thức không được hỗ trợ', 'Vui lòng quay lại bảng điều khiển để tiếp tục.');
            return;
        }

        header('Cache-Control: no-store');
        $access = $entry['access'];
        $user = Auth::current();

        if ($user === null && $access !== 'guest') {
            redirect_to('login');
        }
        if ($user !== null && $access === 'guest') {
            redirect_to((int) $user['BatBuocDoiMatKhau'] === 1 ? 'password' : 'dashboard');
        }
        if ($user !== null && (int) $user['BatBuocDoiMatKhau'] === 1 && $access !== 'session') {
            redirect_to('password');
        }
        if ($access === 'admin' && $user['MaDinhDanh'] !== User::ADMIN) {
            View::error(403, 'Bạn không có quyền truy cập', 'Chức năng này dành cho quản trị viên.');
            return;
        }
        if ($access === 'equipment-manager' && !Auth::canManageEquipment($user)) {
            View::error(403, 'Bạn không có quyền truy cập', 'Chức năng này dành cho quản trị viên và cán bộ thiết bị.');
            return;
        }
        if ($access === 'teacher' && !Auth::isTeacher($user)) {
            View::error(403, 'Bạn không có quyền truy cập', 'Chức năng đăng ký mượn dành cho giáo viên.');
            return;
        }

        if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true) && !Csrf::accepts($_POST['_csrf'] ?? null)) {
            View::error(403, 'Không thể xác thực yêu cầu', 'Vui lòng tải lại trang và thử lại.');
            return;
        }

        $handler();
    }
}
