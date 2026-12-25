<?php

declare(strict_types=1);

namespace App\Models;

final class DashboardSample
{
    public static function data(): array
    {
        $statuses = [
            ['label' => 'Sẵn sàng', 'count' => 196, 'tone' => 'green', 'color' => '#0d8b6f', 'icon' => 'bi-check-circle'],
            ['label' => 'Đang được mượn', 'count' => 38, 'tone' => 'blue', 'color' => '#285de0', 'icon' => 'bi-arrow-left-right'],
            ['label' => 'Đang bảo trì', 'count' => 14, 'tone' => 'amber', 'color' => '#bd6b10', 'icon' => 'bi-tools'],
        ];

        return [
            'total' => array_sum(array_column($statuses, 'count')),
            'statuses' => $statuses,
            'activity' => [
                'months' => ['Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6'],
                'borrowed' => [34, 48, 42, 66, 56, 78],
                'returned' => [29, 39, 35, 54, 49, 66],
            ],
            'recent' => [
                ['code' => 'MP-0042', 'equipment' => 'Máy chiếu', 'group' => 'Tổ Toán', 'date' => '18/06/2026', 'status' => 'Đang mượn', 'tone' => 'blue'],
                ['code' => 'MP-0041', 'equipment' => 'Bộ thí nghiệm quang học', 'group' => 'Tổ Vật lý', 'date' => '17/06/2026', 'status' => 'Đã trả', 'tone' => 'green'],
                ['code' => 'MP-0040', 'equipment' => 'Loa di động', 'group' => 'Tổ Ngoại ngữ', 'date' => '16/06/2026', 'status' => 'Đã trả', 'tone' => 'green'],
                ['code' => 'MP-0039', 'equipment' => 'Kính hiển vi', 'group' => 'Tổ Sinh học', 'date' => '15/06/2026', 'status' => 'Đang mượn', 'tone' => 'blue'],
            ],
        ];
    }
}
