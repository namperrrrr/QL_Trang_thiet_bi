<?php

declare(strict_types=1);

namespace App\Support;

final class AccountInput
{
    public const MIN_PASSWORD = 12;
    public const MAX_PASSWORD_BYTES = 72;

    public static function text(array $source, string $key): string
    {
        $value = $source[$key] ?? null;

        return is_string($value) ? trim($value) : '';
    }

    public static function password(string $key): string
    {
        $value = $_POST[$key] ?? null;

        return is_string($value) ? $value : '';
    }

    public static function id(array $source, string $key): ?int
    {
        $id = filter_var(self::text($source, $key), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647],
        ]);

        return $id === false ? null : $id;
    }

    public static function usernameIsValid(string $value): bool
    {
        return preg_match('/\A[a-zA-Z0-9._-]{3,50}\z/', $value) === 1;
    }

    public static function passwordIsVerifiable(string $value): bool
    {
        return $value !== '' && strlen($value) <= self::MAX_PASSWORD_BYTES && !str_contains($value, "\0");
    }

    public static function temporaryPassword(): string
    {
        return bin2hex(random_bytes(12));
    }

    public static function bounded(string $value, int $max): bool
    {
        return preg_match('/\A[^\p{C}]{0,' . $max . '}\z/u', $value) === 1;
    }

    public static function profile(array $source): array
    {
        $data = [
            'name' => self::text($source, 'name'),
            'email' => self::optional($source, 'email'),
            'phone' => self::optional($source, 'phone'),
        ];
        $errors = [];

        if ($data['name'] === '' || !self::bounded($data['name'], 100)) {
            $errors[] = 'Họ và tên phải có từ 1 đến 100 ký tự hợp lệ.';
        }
        if ((isset($source['email']) && !is_string($source['email']))
            || ($data['email'] !== null && (!self::bounded($data['email'], 100) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)))) {
            $errors[] = 'Email không hợp lệ hoặc vượt quá 100 ký tự.';
        }
        if ((isset($source['phone']) && !is_string($source['phone']))
            || ($data['phone'] !== null && (strlen($data['phone']) > 15 || !preg_match('/\A\+?[0-9]{7,15}\z/', $data['phone'])))) {
            $errors[] = 'Số điện thoại phải gồm 7–15 chữ số, có thể bắt đầu bằng dấu + và dài tối đa 15 ký tự.';
        }

        return [$data, $errors];
    }

    public static function account(array $source, array $roles): array
    {
        [$data, $errors] = self::profile($source);
        $data['username'] = strtolower(self::text($source, 'username'));
        $data['group'] = self::optional($source, 'group');
        $data['role'] = self::id($source, 'role');

        if (!self::usernameIsValid($data['username'])) {
            $errors[] = 'Tên đăng nhập phải có 3–50 ký tự, gồm chữ cái không dấu, chữ số, dấu chấm, gạch ngang hoặc gạch dưới.';
        }
        if ((isset($source['group']) && !is_string($source['group']))
            || ($data['group'] !== null && !self::bounded($data['group'], 100))) {
            $errors[] = 'Tổ chuyên môn giới hạn 100 ký tự hợp lệ.';
        }
        if (!in_array($data['role'], array_map('intval', array_column($roles, 'MaVaiTro')), true)) {
            $errors[] = 'Vui lòng chọn một vai trò hợp lệ.';
        }

        return [$data, $errors];
    }

    private static function optional(array $source, string $key): ?string
    {
        $value = self::text($source, $key);

        return $value === '' ? null : $value;
    }
}
