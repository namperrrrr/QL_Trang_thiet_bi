<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Equipment;

final class DashboardController
{
    public static function index(): void
    {
        View::render('dashboard/index', [
            'title' => 'Bảng điều khiển',
            'layout' => 'dashboard',
            'section' => 'dashboard',
        ] + Equipment::dashboardData());
    }
}
