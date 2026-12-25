<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class LoginThrottle
{
    private const WINDOW = 900;
    private const PER_ACCOUNT = 5;
    private const PER_IP = 30;

    /** Returns a reservation or the number of seconds before a retry is allowed. */
    public static function reserve(string $username, string $ip): array|int
    {
        $limits = [
            'ip:' . hash('sha256', $ip) => self::PER_IP,
            'account:' . hash('sha256', strtolower($username)) => self::PER_ACCOUNT,
        ];

        return self::withCounters(static function (array &$counters) use ($limits): array|int {
            $now = time();
            $wait = 0;
            foreach ($limits as $key => $limit) {
                $bucket = $counters[$key] ?? ['count' => 0, 'expires' => $now + self::WINDOW];
                if ($bucket['count'] >= $limit) {
                    $wait = max($wait, $bucket['expires'] - $now);
                }
            }
            if ($wait > 0) {
                return $wait;
            }

            $reservation = [];
            foreach ($limits as $key => $limit) {
                $counters[$key] ??= ['count' => 0, 'expires' => $now + self::WINDOW];
                $counters[$key]['count']++;
                $reservation[$key] = $counters[$key]['expires'];
            }

            return $reservation;
        });
    }

    public static function successful(array $reservation): void
    {
        self::withCounters(static function (array &$counters) use ($reservation): void {
            foreach ($reservation as $key => $expires) {
                if (($counters[$key]['expires'] ?? null) !== $expires) {
                    continue;
                }

                $counters[$key]['count']--;
                if ($counters[$key]['count'] === 0) {
                    unset($counters[$key]);
                }
            }
        });
    }

    private static function withCounters(callable $action): mixed
    {
        $path = Storage::directory('login') . '/attempts.json';
        $file = @fopen($path, 'c+b');
        if ($file === false) {
            throw new RuntimeException('Không thể mở dữ liệu giới hạn đăng nhập.');
        }

        try {
            if (!flock($file, LOCK_EX)) {
                throw new RuntimeException('Không thể khóa dữ liệu giới hạn đăng nhập.');
            }
            $saved = stream_get_contents($file);
            if ($saved === false) {
                throw new RuntimeException('Không thể đọc dữ liệu giới hạn đăng nhập.');
            }

            $counters = $saved === '' ? [] : json_decode($saved, true, flags: JSON_THROW_ON_ERROR);
            $now = time();
            $counters = array_filter($counters, static fn (array $bucket): bool => $bucket['expires'] > $now);
            $result = $action($counters);
            $encoded = json_encode($counters, JSON_THROW_ON_ERROR);

            if ($encoded !== $saved) {
                if (!rewind($file) || fwrite($file, $encoded) !== strlen($encoded)
                    || !ftruncate($file, strlen($encoded)) || !fflush($file)) {
                    throw new RuntimeException('Không thể lưu dữ liệu giới hạn đăng nhập.');
                }
            }

            return $result;
        } finally {
            fclose($file);
        }
    }
}
