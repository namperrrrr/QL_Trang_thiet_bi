<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\View;
use App\Models\InventoryDirectory;

final class InventoryPage
{
    public static function render(string $view, string $title, string $nav, array $data = []): void
    {
        if (($data['errors'] ?? []) !== []) {
            http_response_code(422);
        }

        View::render('inventory/' . $view, [
            'title' => $title,
            'layout' => 'dashboard',
            'section' => 'inventory',
            'nav' => $nav,
        ] + $data);
    }

    public static function directories(): array
    {
        return ['categories' => InventoryDirectory::options(false), 'rooms' => InventoryDirectory::options(true)];
    }

    public static function missing(string $subject): void
    {
        View::error(404, 'Không tìm thấy ' . $subject, 'Vui lòng chọn bản ghi còn tồn tại trong danh sách.');
    }

    public static function money(?string $value): string
    {
        if ($value === null) {
            return '—';
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole);

        return $whole . (trim($fraction, '0') === '' ? '' : ',' . $fraction) . ' ₫';
    }
}
