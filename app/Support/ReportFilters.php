<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Equipment;
use App\Models\Loan;
use App\Models\Maintenance;
use DateTimeImmutable;
use DomainException;

final class ReportFilters
{
    public const TITLES = [
        'equipment' => 'Thống kê trang thiết bị',
        'intakes' => 'Thống kê nhập thiết bị',
        'loans' => 'Thống kê mượn trả',
        'overdue' => 'Thiết bị mượn quá hạn',
        'maintenance' => 'Thống kê bảo trì và sửa chữa',
        'costs' => 'Báo cáo chi phí sửa chữa',
    ];

    public static function statuses(string $type): array
    {
        return match ($type) {
            'equipment' => Equipment::STATUSES,
            'loans' => Loan::STATUSES,
            'maintenance' => Maintenance::STATUSES,
            'costs' => array_intersect_key(Maintenance::STATUSES, array_flip([Maintenance::DONE, Maintenance::FAILED])),
            default => [],
        };
    }

    public static function fields(string $type): array
    {
        return match ($type) {
            'equipment' => ['category', 'room', 'status'],
            'overdue' => ['category', 'room'],
            'intakes' => ['from', 'to', 'month', 'year', 'category', 'funding'],
            default => ['from', 'to', 'month', 'year', 'category', 'room', 'status'],
        };
    }

    public static function read(string $type, array $input): array
    {
        $filters = [];
        foreach (self::fields($type) as $field) {
            if (isset($input[$field]) && !is_string($input[$field])) {
                throw new DomainException('Bộ lọc không hợp lệ.');
            }
            $value = AccountInput::text($input, $field);
            if ($value === '') {
                continue;
            }
            $valid = match ($field) {
                'from', 'to' => InventoryInput::date($value) && $value < '9999-12-31',
                'year' => preg_match('/\A[1-9]\d{3}\z/', $value) && $value !== '9999',
                'month' => preg_match('/\A(?:0?[1-9]|1[0-2])\z/', $value),
                'category', 'room' => InventoryInput::id($input, $field) !== null,
                'status' => isset(self::statuses($type)[$value]),
                'funding' => AccountInput::bounded($value, 150),
            };
            if (!$valid) {
                throw new DomainException('Ngày hoặc giá trị bộ lọc không hợp lệ.');
            }
            $filters[$field] = $value;
        }
        if (isset($filters['month']) && !isset($filters['year'])) {
            throw new DomainException('Vui lòng chọn năm khi lọc theo tháng.');
        }
        if (isset($filters['year']) && (isset($filters['from']) || isset($filters['to']))) {
            throw new DomainException('Vui lòng chọn một khoảng ngày hoặc một tháng/năm.');
        }
        if (isset($filters['from'], $filters['to']) && $filters['from'] > $filters['to']) {
            throw new DomainException('Từ ngày phải trước hoặc bằng đến ngày.');
        }
        return $filters;
    }

    public static function range(array $filters): array
    {
        if (isset($filters['year'])) {
            $month = isset($filters['month']) ? sprintf('%02d', $filters['month']) : '01';
            $start = new DateTimeImmutable($filters['year'] . '-' . $month . '-01');
            return [$start->format('Y-m-d'), $start->modify(isset($filters['month']) ? '+1 month' : '+1 year')->format('Y-m-d')];
        }
        return [$filters['from'] ?? null, isset($filters['to']) ? (new DateTimeImmutable($filters['to']))->modify('+1 day')->format('Y-m-d') : null];
    }

    public static function period(array $filters): string
    {
        [$first, $end] = self::range($filters);
        $from = $first === null ? null : (new DateTimeImmutable($first))->format('d/m/Y');
        $to = $end === null ? null : (new DateTimeImmutable($end))->modify('-1 day')->format('d/m/Y');
        return match (true) {
            $from !== null && $to !== null => $from . ' – ' . $to,
            $from !== null => 'Từ ' . $from,
            $to !== null => 'Đến ' . $to,
            default => 'Toàn bộ thời gian',
        };
    }
}
