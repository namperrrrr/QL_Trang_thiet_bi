<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Storage
{
    public static function directory(string $name): string
    {
        $directory = self::path($name);

        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Không thể tạo thư mục dữ liệu cục bộ.');
        }

        return $directory;
    }

    public static function path(string $name): string
    {
        return dirname(__DIR__, 2) . '/storage/' . $name;
    }
}
