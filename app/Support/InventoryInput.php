<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Equipment;
use App\Models\InventoryDirectory;

final class InventoryInput
{
    public static function id(array $source, string $key): ?int
    {
        $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647],
        ]);

        return $id === false ? null : $id;
    }

    public static function choice(array $source, string $key, array $choices): string
    {
        $value = AccountInput::text($source, $key);

        return array_key_exists($value, $choices) ? $value : '';
    }

    public static function keyword(array $source): string
    {
        $value = AccountInput::text($source, 'q');

        return AccountInput::bounded($value, 100) ? $value : '';
    }

    public static function date(string $value): bool
    {
        if (preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $value, $parts) !== 1) {
            return false;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    public static function directory(array $source, bool $room): array
    {
        $errors = [];
        $data = [
            'name' => self::field($source, 'name', 'Tên', 100, $errors, true),
            'notes' => self::field($source, 'notes', $room ? 'Ghi chú' : 'Mô tả', 255, $errors),
        ];
        if ($room) {
            $data['code'] = self::field($source, 'code', 'Ký hiệu phòng', 30, $errors, true);
            $data['location'] = self::field($source, 'location', 'Vị trí', 150, $errors);
            $data['type'] = self::choice($source, 'type', InventoryDirectory::ROOM_TYPES);
            if ($data['type'] === '') {
                $errors[] = 'Vui lòng chọn loại phòng hợp lệ.';
            }
        }

        return [$data, $errors];
    }

    public static function equipment(array $source, bool $creating): array
    {
        [$data, $errors] = self::physical($source, false);
        $data['date'] = self::importDate($source, $errors, false);
        $data['funding'] = self::field($source, 'funding', 'Nguồn kinh phí', 150, $errors);
        $data['status'] = self::field($source, 'status', 'Tình trạng', 20, $errors);

        if (($creating || $data['status'] !== null) && !in_array($data['status'], Equipment::MANUAL_STATUSES, true)) {
            $errors[] = 'Chỉ có thể ghi nhận tình trạng Sẵn sàng hoặc Hư hỏng bằng biểu mẫu này.';
        }

        return [$data, $errors];
    }

    public static function receipt(array $source): array
    {
        $errors = [];
        $data = [
            'number' => self::field($source, 'number', 'Số phiếu', 50, $errors, true),
            'date' => self::importDate($source, $errors, true),
            'supplier' => self::field($source, 'supplier', 'Nhà cung cấp', 150, $errors, true),
            'funding' => self::field($source, 'funding', 'Nguồn kinh phí', 150, $errors),
            'notes' => self::field($source, 'notes', 'Ghi chú', 255, $errors),
        ];

        return [$data, $errors];
    }

    public static function physical(array $source, bool $receipt): array
    {
        $errors = [];
        $data = [
            'code' => self::field($source, 'code', 'Mã quản lý', 50, $errors, true),
            'name' => self::field($source, 'name', 'Tên thiết bị', 150, $errors, true),
            'category' => self::id($source, 'category'),
            'room' => self::id($source, 'room'),
            'brand' => self::field($source, 'brand', 'Thương hiệu', 100, $errors),
            'model' => self::field($source, 'model', 'Model', 100, $errors),
            'serial' => self::field($source, 'serial', 'Số serial', 100, $errors),
            'price' => self::field($source, 'price', $receipt ? 'Đơn giá' : 'Nguyên giá', 16, $errors, $receipt),
            'loanable' => 0,
            'notes' => self::field($source, 'notes', 'Ghi chú', 255, $errors),
        ];
        if ($data['category'] === null || $data['room'] === null) {
            $errors[] = 'Vui lòng chọn danh mục và phòng hợp lệ.';
        }
        if ($data['price'] !== null && !preg_match('/\A[0-9]{1,13}(?:\.[0-9]{1,2})?\z/', $data['price'])) {
            $errors[] = 'Giá phải từ 0 trở lên, có tối đa 13 chữ số phần nguyên và 2 chữ số thập phân.';
        }
        $loanable = $source['loanable'] ?? '0';
        if (!in_array($loanable, [0, 1, '0', '1'], true)) {
            $errors[] = 'Giá trị cho phép mượn không hợp lệ.';
        } else {
            $data['loanable'] = (int) $loanable;
        }

        return [$data, $errors];
    }

    private static function importDate(array $source, array &$errors, bool $required): ?string
    {
        $value = self::field($source, 'date', 'Ngày nhập', 10, $errors, $required);
        if ($value !== null && (!self::date($value) || $value > date('Y-m-d'))) {
            $errors[] = 'Ngày nhập phải hợp lệ và không được lớn hơn ngày hiện tại.';
        }

        return $value;
    }

    private static function field(array $source, string $key, string $label, int $max, array &$errors, bool $required = false): ?string
    {
        $value = AccountInput::text($source, $key);
        if ($required && $value === '') {
            $errors[] = $label . ' là thông tin bắt buộc.';
        } elseif ((isset($source[$key]) && !is_string($source[$key])) || !AccountInput::bounded($value, $max)) {
            $errors[] = $label . ' phải có tối đa ' . $max . ' ký tự hợp lệ.';
        }

        return $value === '' ? null : $value;
    }
}
