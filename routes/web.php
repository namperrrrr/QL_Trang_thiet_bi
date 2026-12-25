<?php

declare(strict_types=1);

use App\Controllers\DashboardController;
use App\Controllers\AdminUsersController;
use App\Controllers\EquipmentController;
use App\Controllers\IntakeController;
use App\Controllers\InventoryDirectoryController;
use App\Controllers\LoginController;
use App\Controllers\LoanController;
use App\Controllers\MaintenanceController;
use App\Controllers\ProfileController;
use App\Controllers\ReportController;

$routes = [
    'dashboard' => ['access' => 'member', 'methods' => ['GET' => [DashboardController::class, 'index']]],
    'reports' => ['access' => 'equipment-manager', 'methods' => ['GET' => [ReportController::class, 'show']]],
    'report-charts' => ['access' => 'equipment-manager', 'methods' => ['GET' => static fn () => ReportController::handle('charts')]],
    'report-xlsx' => ['access' => 'equipment-manager', 'methods' => ['GET' => static fn () => ReportController::handle('xlsx')]],
    'report-pdf' => ['access' => 'equipment-manager', 'methods' => ['GET' => static fn () => ReportController::handle('pdf')]],
    'report-print' => ['access' => 'equipment-manager', 'methods' => ['GET' => static fn () => ReportController::handle('print')]],
    'login' => ['access' => 'guest', 'methods' => [
        'GET' => [LoginController::class, 'show'],
        'POST' => [LoginController::class, 'authenticate'],
    ]],
    'logout' => ['access' => 'session', 'methods' => ['POST' => [LoginController::class, 'logout']]],
    'profile' => ['access' => 'member', 'methods' => [
        'GET' => [ProfileController::class, 'show'],
        'POST' => [ProfileController::class, 'update'],
    ]],
    'password' => ['access' => 'session', 'methods' => [
        'GET' => [ProfileController::class, 'showPassword'],
        'POST' => [ProfileController::class, 'changePassword'],
    ]],
    'avatar' => ['access' => 'member', 'methods' => ['GET' => [ProfileController::class, 'avatar']]],
    'users' => ['access' => 'admin', 'methods' => ['GET' => [AdminUsersController::class, 'index']]],
    'user-create' => ['access' => 'admin', 'methods' => [
        'GET' => [AdminUsersController::class, 'createForm'],
        'POST' => [AdminUsersController::class, 'create'],
    ]],
    'user-edit' => ['access' => 'admin', 'methods' => [
        'GET' => [AdminUsersController::class, 'editForm'],
        'POST' => [AdminUsersController::class, 'edit'],
    ]],
    'user-status' => ['access' => 'admin', 'methods' => ['POST' => [AdminUsersController::class, 'status']]],
    'user-reset' => ['access' => 'admin', 'methods' => ['POST' => [AdminUsersController::class, 'reset']]],
    'equipment' => ['access' => 'member', 'methods' => ['GET' => [EquipmentController::class, 'index']]],
    'equipment-show' => ['access' => 'member', 'methods' => ['GET' => [EquipmentController::class, 'show']]],
    'equipment-image' => ['access' => 'member', 'methods' => ['GET' => [EquipmentController::class, 'image']]],
    'equipment-create' => ['access' => 'equipment-manager', 'methods' => [
        'GET' => [EquipmentController::class, 'createForm'], 'POST' => [EquipmentController::class, 'create'],
    ]],
    'equipment-edit' => ['access' => 'equipment-manager', 'methods' => [
        'GET' => [EquipmentController::class, 'editForm'], 'POST' => [EquipmentController::class, 'edit'],
    ]],
    'equipment-stop' => ['access' => 'equipment-manager', 'methods' => ['POST' => [EquipmentController::class, 'stop']]],
    'categories' => ['access' => 'equipment-manager', 'methods' => ['GET' => static fn () => InventoryDirectoryController::index(false)]],
    'categories-form' => ['access' => 'equipment-manager', 'methods' => [
        'GET' => static fn () => InventoryDirectoryController::edit(false), 'POST' => static fn () => InventoryDirectoryController::save(false),
    ]],
    'categories-status' => ['access' => 'equipment-manager', 'methods' => ['POST' => static fn () => InventoryDirectoryController::status(false)]],
    'rooms' => ['access' => 'equipment-manager', 'methods' => ['GET' => static fn () => InventoryDirectoryController::index(true)]],
    'rooms-form' => ['access' => 'equipment-manager', 'methods' => [
        'GET' => static fn () => InventoryDirectoryController::edit(true), 'POST' => static fn () => InventoryDirectoryController::save(true),
    ]],
    'rooms-status' => ['access' => 'equipment-manager', 'methods' => ['POST' => static fn () => InventoryDirectoryController::status(true)]],
    'intakes' => ['access' => 'equipment-manager', 'methods' => ['GET' => [IntakeController::class, 'index']]],
    'intake-show' => ['access' => 'equipment-manager', 'methods' => ['GET' => [IntakeController::class, 'show']]],
    'intake-create' => ['access' => 'equipment-manager', 'methods' => [
        'GET' => [IntakeController::class, 'createForm'], 'POST' => [IntakeController::class, 'create'],
    ]],
    'intake-edit' => ['access' => 'equipment-manager', 'methods' => [
        'GET' => [IntakeController::class, 'editForm'], 'POST' => [IntakeController::class, 'edit'],
    ]],
    'intake-confirm' => ['access' => 'equipment-manager', 'methods' => ['POST' => static fn () => IntakeController::change(true)]],
    'intake-cancel' => ['access' => 'equipment-manager', 'methods' => ['POST' => static fn () => IntakeController::change(false)]],
    'loans' => ['access' => 'member', 'methods' => ['GET' => static fn () => LoanController::index('loans')]],
    'loans-active' => ['access' => 'equipment-manager', 'methods' => ['GET' => static fn () => LoanController::index('loans-active')]],
    'loans-overdue' => ['access' => 'equipment-manager', 'methods' => ['GET' => static fn () => LoanController::index('loans-overdue')]],
    'loans-history' => ['access' => 'member', 'methods' => ['GET' => static fn () => LoanController::index('loans-history')]],
    'loan-show' => ['access' => 'member', 'methods' => ['GET' => [LoanController::class, 'show']]],
    'loan-create' => ['access' => 'teacher', 'methods' => [
        'GET' => [LoanController::class, 'createForm'], 'POST' => [LoanController::class, 'create'],
    ]],
    'loan-edit' => ['access' => 'teacher', 'methods' => [
        'GET' => [LoanController::class, 'editForm'], 'POST' => [LoanController::class, 'edit'],
    ]],
    'loan-picker' => ['access' => 'teacher', 'methods' => ['GET' => [LoanController::class, 'picker']]],
    'loan-approve' => ['access' => 'equipment-manager', 'methods' => ['POST' => static fn () => LoanController::decide(true)]],
    'loan-reject' => ['access' => 'equipment-manager', 'methods' => ['POST' => static fn () => LoanController::decide(false)]],
    'loan-cancel' => ['access' => 'member', 'methods' => ['POST' => [LoanController::class, 'cancel']]],
    'loan-handover' => ['access' => 'equipment-manager', 'methods' => ['POST' => static fn () => LoanController::inspect(false)]],
    'loan-return' => ['access' => 'equipment-manager', 'methods' => ['POST' => static fn () => LoanController::inspect(true)]],
    'maintenance-report' => ['access' => 'member', 'methods' => [
        'GET' => [MaintenanceController::class, 'reportForm'], 'POST' => [MaintenanceController::class, 'report'],
    ]],
    'maintenance-show' => ['access' => 'member', 'methods' => ['GET' => [MaintenanceController::class, 'show']]],
];
foreach (MaintenanceController::LISTS as $mode => $title) {
    $routes[$mode] = ['access' => $mode === 'maintenance' ? 'member' : 'equipment-manager',
        'methods' => ['GET' => static fn () => MaintenanceController::index($mode)]];
}
foreach (['accept', 'reject', 'start', 'progress', 'finish'] as $action) {
    $routes['maintenance-' . $action] = ['access' => 'equipment-manager',
        'methods' => ['POST' => static fn () => MaintenanceController::process($action)]];
}
return $routes;
