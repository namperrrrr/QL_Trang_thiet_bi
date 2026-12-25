<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;

final class LoanTime
{
    private const ZONE = 'Asia/Ho_Chi_Minh';

    public static function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone(self::ZONE)))->format('Y-m-d H:i:s');
    }

    public static function fromInput(string $value): ?string
    {
        if (!preg_match('/\A([1-9][0-9]{3}-[0-9]{2}-[0-9]{2})T([01][0-9]|2[0-3]):([0-5][0-9])(?::([0-5][0-9]))?\z/', $value, $parts)
            || !InventoryInput::date($parts[1])) {
            return null;
        }

        return $parts[1] . ' ' . $parts[2] . ':' . $parts[3] . ':' . ($parts[4] ?? '00');
    }

    public static function forInput(string $value): string
    {
        return str_replace(' ', 'T', substr($value, 0, 16));
    }

    public static function display(?string $value): string
    {
        if ($value === null) {
            return '—';
        }

        return (new DateTimeImmutable($value, new DateTimeZone(self::ZONE)))->format('d/m/Y H:i');
    }

    public static function delay(string $due, string $actual): string
    {
        $zone = new DateTimeZone(self::ZONE);
        $seconds = (new DateTimeImmutable($actual, $zone))->getTimestamp()
            - (new DateTimeImmutable($due, $zone))->getTimestamp();
        if ($seconds < 3600) {
            return 'dưới 1 giờ';
        }

        $hours = intdiv($seconds, 3600);
        $days = intdiv($hours, 24);
        $remaining = $hours % 24;

        return $days === 0 ? $hours . ' giờ' : $days . ' ngày' . ($remaining ? ' ' . $remaining . ' giờ' : '');
    }
}
