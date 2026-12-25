<?php

declare(strict_types=1);

use App\Controllers\DashboardController;
use App\Controllers\LoginController;

return [
    'dashboard' => ['GET' => [DashboardController::class, 'index']],
    'login' => ['GET' => [LoginController::class, 'show']],
];
