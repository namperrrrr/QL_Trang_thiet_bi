<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Loan;
use App\Models\Maintenance;

final class ReportFormat
{
    public const DATES = ['date', 'handed_at', 'returned_at', 'due_at', 'started_at', 'finished_at'];
    public const COUNTS = ['n', 'unknown', 'handed', 'returned', 'late', 'SAN_SANG', 'DANG_MUON', 'HU_HONG', 'DANG_SUA_CHUA', 'NGUNG_SU_DUNG'];

    public static function metric(mixed $value): string
    {
        return is_int($value) ? number_format($value, 0, ',', '.') : self::money($value);
    }

    public static function money(?string $value): string
    {
        return $value === null ? 'Chưa xác định' : InventoryPage::money($value);
    }

    public static function cell(string $type, string $column, mixed $value): string
    {
        if ($column === 'money') {
            return self::money($value);
        }
        if ($value === null || $value === '') {
            return '—';
        }
        if (in_array($column, self::DATES, true)) {
            return $type === 'intakes' ? date('d/m/Y', strtotime($value)) : LoanTime::display($value);
        }
        if ($column === 'status') {
            $statuses = $type === 'loans' ? Loan::STATUSES : Maintenance::STATUSES;
            return $statuses[$value]['label'] ?? $value;
        }
        if ($column === 'delay') {
            $hours = intdiv((int) $value, 60);
            return $hours >= 24 ? intdiv($hours, 24) . ' ngày ' . $hours % 24 . ' giờ'
                : ($hours > 0 ? $hours . ' giờ' : 'Dưới 1 giờ');
        }
        return (string) $value;
    }
}
