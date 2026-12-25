<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Storage;
use DomainException;
use finfo;
use RuntimeException;

final class UploadedImage
{
    private const MAX_BYTES = 2 * 1024 * 1024;
    private const MAX_DIMENSION = 4096;
    private const TYPES = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    public static function upload(?array $file, string $folder, string $label): ?string
    {
        if ($file === null || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
            || !is_uploaded_file($file['tmp_name'])) {
            throw new DomainException('Không thể nhận ảnh tải lên. Vui lòng chọn ảnh có dung lượng tối đa 2 MB.');
        }

        $path = $file['tmp_name'];
        $size = filesize($path);
        if ($size === false || $size === 0 || $size > self::MAX_BYTES) {
            throw new DomainException($label . ' phải có dung lượng tối đa 2 MB.');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        $extension = array_search($mime, self::TYPES, true);
        $image = $extension === false ? false : @getimagesize($path);
        if (!$image || $image['mime'] !== $mime || min($image[0], $image[1]) < 1
            || max($image[0], $image[1]) > self::MAX_DIMENSION) {
            throw new DomainException('Vui lòng chọn ảnh JPG, PNG hoặc WebP hợp lệ, tối đa 4096 × 4096 pixel.');
        }

        $name = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($path, Storage::directory($folder) . '/' . $name)) {
            throw new RuntimeException('Không thể lưu ảnh tải lên.');
        }

        return $name;
    }

    public static function locate(?string $name, string $folder): ?array
    {
        if ($name === null || !preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $name, $matches)) {
            return null;
        }

        $path = Storage::path($folder) . '/' . $name;

        return is_file($path) ? ['path' => $path, 'mime' => self::TYPES[$matches[1]]] : null;
    }

    public static function discard(?string $name, string $folder): void
    {
        $image = self::locate($name, $folder);
        if ($image !== null && !@unlink($image['path'])) {
            error_log('Thiết bị Tân Trào: không thể dọn tệp ảnh cũ.');
        }
    }
}
