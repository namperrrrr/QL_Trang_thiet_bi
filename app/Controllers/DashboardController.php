<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Core\Auth;
use App\Models\ReportDashboard;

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
        ] + ReportDashboard::data($owner));
    }
}
