<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Models\User;
use App\Support\AccountInput;
use App\Support\Avatar;
use DomainException;
use PDOException;

final class ProfileController
{
    public static function show(): void
    {
        $user = Auth::current();
        self::renderProfile($user, [
            'name' => $user['HoTen'],
            'email' => $user['Email'],
            'phone' => $user['SoDienThoai'],
        ]);
    }

    public static function update(): void
    {
        $user = Auth::current();
        [$data, $errors] = AccountInput::profile($_POST);

        if ($errors !== []) {
            self::renderProfile($user, $data, $errors);
            return;
        }

        $avatar = null;
        $saved = false;

        try {
            $file = $_FILES['avatar'] ?? null;
            $avatar = Avatar::upload(is_array($file) ? $file : null);
            $old = User::updateProfile($user, $data, $avatar);
            $saved = true;
            Avatar::discard($old);
        } catch (DomainException $error) {
            self::renderProfile($user, $data, [$error->getMessage()]);
            return;
        } catch (PDOException $error) {
            if (User::duplicateMessage($error) === null) {
                throw $error;
            }
            self::renderProfile($user, $data, ['Email đã được sử dụng. Vui lòng chọn email khác.']);
            return;
        } finally {
            if (!$saved) {
                Avatar::discard($avatar);
            }
        }

        Session::notice('Đã cập nhật thông tin cá nhân.');
        redirect_to('profile');
    }

    public static function showPassword(array $errors = []): void
    {
        if ($errors !== []) {
            http_response_code(422);
        }

        View::render('profile/password', [
            'title' => 'Đổi mật khẩu',
            'layout' => 'dashboard',
            'section' => 'password',
            'forced' => (int) Auth::current()['BatBuocDoiMatKhau'] === 1,
            'errors' => $errors,
        ]);
    }

    public static function changePassword(): void
    {
        $user = Auth::current();
        $current = AccountInput::password('current_password');
        $new = AccountInput::password('new_password');
        $confirm = AccountInput::password('confirm_password');
        $errors = [];
        $validNew = AccountInput::passwordIsVerifiable($new)
            && preg_match('/\A.{' . AccountInput::MIN_PASSWORD . ',}\z/us', $new) === 1;

        if (!AccountInput::passwordIsVerifiable($current) || !password_verify($current, $user['MatKhau'])) {
            $errors[] = 'Mật khẩu hiện tại không đúng.';
        }
        if (!$validNew) {
            $errors[] = 'Mật khẩu mới cần ít nhất 12 ký tự và tối đa 72 byte.';
        } elseif (password_verify($new, $user['MatKhau'])) {
            $errors[] = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
        }
        if ($new !== $confirm) {
            $errors[] = 'Mật khẩu xác nhận không khớp.';
        }

        if ($errors !== []) {
            self::showPassword($errors);
            return;
        }

        $hash = password_hash($new, PASSWORD_DEFAULT);
        if (!User::changePassword($user, $hash)) {
            Auth::signOut();
            redirect_to('login');
        }

        Auth::signIn((int) $user['MaNguoiDung'], $hash);
        Session::notice('Đã đổi mật khẩu thành công.');
        redirect_to((int) $user['BatBuocDoiMatKhau'] === 1 ? 'dashboard' : 'profile');
    }

    public static function avatar(): void
    {
        $avatar = Avatar::locate(Auth::current()['AnhDaiDien']);
        $file = $avatar === null ? false : @fopen($avatar['path'], 'rb');

        if ($file === false) {
            http_response_code(404);
            return;
        }

        header('Content-Type: ' . $avatar['mime']);
        header('Content-Disposition: inline');
        session_write_close();
        fpassthru($file);
        fclose($file);
    }

    private static function renderProfile(array $user, array $data, array $errors = []): void
    {
        if ($errors !== []) {
            http_response_code(422);
        }

        View::render('profile/index', [
            'title' => 'Thông tin cá nhân',
            'layout' => 'dashboard',
            'section' => 'profile',
            'member' => $user,
            'values' => $data,
            'errors' => $errors,
        ]);
    }
}
