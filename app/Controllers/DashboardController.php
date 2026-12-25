<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Core\Auth;
use App\Models\Maintenance;
use App\Models\Equipment;

final class DashboardController
{
    public static function index(): void
    {
        $user = Auth::current();
        $owner = Auth::canManageEquipment($user) ? null : (int) $user['MaNguoiDung'];
        View::render('dashboard/index', [
            'title' => 'Bảng điều khiển',
            'layout' => 'dashboard',
            'section' => 'dashboard',
            'overview' => array_intersect_key(Maintenance::overview($owner), array_flip([Maintenance::PENDING, Maintenance::DONE, 'cost'])),
            'maintenanceRecent' => Maintenance::recent($owner),
        ] + Equipment::dashboardData());
    }
}
