<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Maintenance;
use DomainException;

final class MaintenanceInput
{
    public static function text(array $source, string $key, string $label, int $max = 4000, bool $required = false): ?string
    {
        $value = AccountInput::text($source, $key);
        if ((isset($source[$key]) && !is_string($source[$key])) || !AccountInput::bounded($value, $max)) {
            throw new DomainException("$label phải có tối đa $max ký tự hợp lệ.");
        }
        if ($value === '' && $required) {
            throw new DomainException("Vui lòng nhập $label.");
        }
        return $value === '' ? null : $value;
    }

    public static function action(string $action, array $source): array
    {
        if ($action === 'accept') {
            return [];
        }
        if ($action === 'reject') {
            return ['reason' => self::text($source, 'reason', 'lý do từ chối', required: true)];
        }
        $cost = self::text($source, 'cost', 'Chi phí', 16);
        if ($cost !== null && !preg_match('/\A\d{1,13}(?:\.\d{1,2})?\z/', $cost)) {
            throw new DomainException('Chi phí phải từ 0 trở lên và có tối đa hai chữ số thập phân.');
        }
        $data = ['cost' => $cost];
        if ($action !== 'progress') {
            $raw = self::text($source, 'time', 'Thời gian', 19);
            $data['time'] = $raw === null ? null : LoanTime::fromInput($raw);
            if ($raw !== null && $data['time'] === null) {
                throw new DomainException('Ngày giờ không hợp lệ.');
            }
        }
        if ($action === 'finish') {
            $outcome = $source['outcome'] ?? '';
            if (!in_array($outcome, [Maintenance::DONE, Maintenance::FAILED], true)) {
                throw new DomainException('Vui lòng xác nhận điều kiện sử dụng hoặc chọn không thể sửa chữa.');
            }
            return $data + ['outcome' => $outcome, 'result' => self::text($source, 'result', 'kết quả hoặc nguyên nhân', required: true)];
        }
        return $data + [
            'vendor' => self::text($source, 'vendor', 'đơn vị sửa chữa', 150, true),
            'technical' => self::text($source, 'technical', 'Ghi chú kỹ thuật'),
            'progress' => self::text($source, 'progress', 'Nội dung xử lý'),
            'inspection' => self::text($source, 'inspection', 'Kết quả kiểm tra'),
        ];
    }
}
