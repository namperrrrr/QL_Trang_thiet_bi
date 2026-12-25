<?php

declare(strict_types=1);

use App\Controllers\DashboardController;
use App\Controllers\AdminUsersController;
use App\Controllers\EquipmentController;
use App\Controllers\IntakeController;
use App\Controllers\InventoryDirectoryController;
use App\Controllers\LoginController;
use App\Controllers\ProfileController;

return [
    'dashboard' => ['access' => 'member', 'methods' => ['GET' => [DashboardController::class, 'index']]],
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
];
