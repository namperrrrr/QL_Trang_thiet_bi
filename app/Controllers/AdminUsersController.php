<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Models\User;
use App\Support\AccountInput;
use DomainException;
use PDOException;

final class AdminUsersController
{
    public static function index(): void
    {
        $keyword = AccountInput::text($_GET, 'q');
        $keyword = AccountInput::bounded($keyword, 100) ? $keyword : '';
        $role = AccountInput::id($_GET, 'role');
        $statusText = AccountInput::text($_GET, 'status');
        $status = in_array($statusText, ['0', '1'], true) ? (int) $statusText : null;
        $roles = User::roles();
        if (!in_array($role, array_map('intval', array_column($roles, 'MaVaiTro')), true)) {
            $role = null;
        }

        View::render('users/index', [
            'title' => 'Quản lý người dùng',
            'layout' => 'dashboard',
            'section' => 'users',
            'roles' => $roles,
            'filters' => ['q' => $keyword, 'role' => $role, 'status' => $status],
            'statistics' => User::statistics(),
            'results' => User::search($keyword, $role, $status, AccountInput::id($_GET, 'page') ?? 1),
        ]);
    }

    public static function createForm(): void
    {
        self::renderForm(null, [], User::roles());
    }

    public static function editForm(): void
    {
        $user = self::targetFromQuery();
        if ($user === null) {
            return;
        }

        self::renderForm((int) $user['MaNguoiDung'], [
            'name' => $user['HoTen'],
            'username' => $user['TenDangNhap'],
            'email' => $user['Email'],
            'phone' => $user['SoDienThoai'],
            'group' => $user['ToChuyenMon'],
            'role' => (int) $user['MaVaiTro'],
        ], User::roles());
    }

    public static function create(): void
    {
        self::save(null);
    }

    public static function edit(): void
    {
        $user = self::targetFromQuery();
        if ($user !== null) {
            self::save((int) $user['MaNguoiDung']);
        }
    }

    public static function status(): void
    {
        $id = AccountInput::id($_POST, 'id');
        $status = AccountInput::text($_POST, 'status');
        if ($id === null || !in_array($status, ['0', '1'], true)) {
            View::error(400, 'Dữ liệu không hợp lệ', 'Vui lòng chọn tài khoản và trạng thái hợp lệ.');
            return;
        }

        try {
            User::adminAction(Auth::current(), static fn (int $adminRole) => User::setStatus($id, (int) $status, $adminRole));
            Session::notice($status === '1' ? 'Đã mở khóa tài khoản.' : 'Đã khóa tài khoản.');
        } catch (DomainException $error) {
            Session::notice($error->getMessage(), false);
        }

        redirect_to('users');
    }

    public static function reset(): void
    {
        $id = AccountInput::id($_POST, 'id');
        if ($id === null) {
            View::error(400, 'Dữ liệu không hợp lệ', 'Vui lòng chọn một tài khoản hợp lệ.');
            return;
        }

        $actor = Auth::current();
        $temporary = AccountInput::temporaryPassword();
        $hash = password_hash($temporary, PASSWORD_DEFAULT);

        try {
            $target = User::adminAction($actor, static fn (): array => User::resetPassword($id, $hash));
        } catch (DomainException $error) {
            Session::notice($error->getMessage(), false);
            redirect_to('users');
        }

        $self = (int) $actor['MaNguoiDung'] === $id;
        if ($self) {
            Auth::signOut();
        }
        self::renderTemporary($target['TenDangNhap'], $temporary, 'Đã đặt lại mật khẩu', $self);
    }

    private static function save(?int $id): void
    {
        $roles = User::roles();
        [$data, $errors] = AccountInput::account($_POST, $roles);
        if ($errors !== []) {
            self::renderForm($id, $data, $roles, $errors);
            return;
        }

        $actor = Auth::current();

        try {
            if ($id === null) {
                $temporary = AccountInput::temporaryPassword();
                $hash = password_hash($temporary, PASSWORD_DEFAULT);
                User::adminAction($actor, static fn (): int => User::create($data, $hash));
                self::renderTemporary($data['username'], $temporary, 'Đã thêm tài khoản');
                return;
            }
            User::adminAction($actor, static fn (int $adminRole) => User::edit($id, $data, $adminRole));
        } catch (DomainException $error) {
            self::renderForm($id, $data, $roles, [$error->getMessage()]);
            return;
        } catch (PDOException $error) {
            $message = User::duplicateMessage($error);
            if ($message === null) {
                throw $error;
            }
            self::renderForm($id, $data, $roles, [$message]);
            return;
        }

        $stillAdmin = (int) $actor['MaNguoiDung'] !== $id || (int) $actor['MaVaiTro'] === $data['role'];
        Session::notice('Đã cập nhật thông tin tài khoản.');
        redirect_to($stillAdmin ? 'users' : 'dashboard');
    }

    private static function targetFromQuery(): ?array
    {
        $id = AccountInput::id($_GET, 'id');
        $user = $id === null ? null : User::find($id);
        if ($user === null) {
            View::error(404, 'Không tìm thấy tài khoản', 'Vui lòng chọn tài khoản trong danh sách.');
        }

        return $user;
    }

    private static function renderForm(?int $id, array $data, array $roles, array $errors = []): void
    {
        if ($errors !== []) {
            http_response_code(422);
        }

        View::render('users/form', [
            'title' => $id === null ? 'Thêm tài khoản' : 'Sửa tài khoản',
            'layout' => 'dashboard',
            'section' => 'users',
            'id' => $id,
            'values' => $data,
            'roles' => $roles,
            'errors' => $errors,
        ]);
    }

    private static function renderTemporary(string $username, string $password, string $title, bool $signedOut = false): void
    {
        View::render('users/temporary', [
            'title' => $title,
            'layout' => $signedOut ? 'simple' : 'dashboard',
            'section' => 'users',
            'username' => $username,
            'password' => $password,
            'signedOut' => $signedOut,
        ]);
    }
}
