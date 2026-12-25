<?php

declare(strict_types=1);

namespace App\Support;

final class Avatar
{
    public static function upload(?array $file): ?string
    {
        return UploadedImage::upload($file, 'avatars', 'Ảnh đại diện');
    }

    public static function locate(?string $name): ?array
    {
        return UploadedImage::locate($name, 'avatars');
    }

    public static function discard(?string $name): void
    {
        UploadedImage::discard($name, 'avatars');
    }
}
