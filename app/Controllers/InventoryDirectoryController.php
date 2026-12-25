<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Models\InventoryDirectory;
use App\Support\AccountInput;
use App\Support\InventoryInput;
use App\Support\InventoryPage;
use DomainException;
use PDOException;

final class InventoryDirectoryController
{
    public static function index(bool $room): void
    {
        $keyword = InventoryInput::keyword($_GET);
        $type = $room ? InventoryInput::choice($_GET, 'type', InventoryDirectory::ROOM_TYPES) : '';
        InventoryPage::render('directory/index', $room ? 'Quản lý phòng học' : 'Danh mục thiết bị', self::route($room), [
            'room' => $room,
            'filters' => ['q' => $keyword, 'type' => $type],
            'result' => InventoryDirectory::search($room, $keyword, $type, InventoryInput::id($_GET, 'page') ?? 1),
        ]);
    }

    public static function edit(bool $room): void
    {
        $id = InventoryInput::id($_GET, 'id');
        $row = $id === null ? null : InventoryDirectory::find($room, $id);
        if (isset($_GET['id']) && $row === null) {
            InventoryPage::missing($room ? 'phòng' : 'danh mục');
            return;
        }
        $data = $room
            ? ['code' => $row['KyHieuPhong'] ?? '', 'name' => $row['TenPhong'] ?? '', 'type' => $row['LoaiPhong'] ?? '',
                'location' => $row['ViTri'] ?? '', 'notes' => $row['GhiChu'] ?? '']
            : ['name' => $row['TenLoai'] ?? '', 'notes' => $row['MoTa'] ?? ''];

        self::form($room, $id, $data);
    }

    public static function save(bool $room): void
    {
        $id = InventoryInput::id($_GET, 'id');
        if (isset($_GET['id']) && ($id === null || InventoryDirectory::find($room, $id) === null)) {
            InventoryPage::missing($room ? 'phòng' : 'danh mục');
            return;
        }
        [$data, $errors] = InventoryInput::directory($_POST, $room);
        if ($errors === []) {
            try {
                InventoryDirectory::save($room, $id, $data);
                Session::notice($id === null ? 'Đã thêm bản ghi.' : 'Đã cập nhật thông tin.');
                redirect_to(self::route($room));
            } catch (PDOException $error) {
                if (!InventoryDirectory::duplicate($error)) {
                    throw $error;
                }
                $errors[] = $room ? 'Ký hiệu phòng đã tồn tại.' : 'Tên danh mục đã tồn tại.';
            }
        }

        self::form($room, $id, $data, $errors);
    }

    public static function status(bool $room): void
    {
        $id = InventoryInput::id($_POST, 'id');
        $status = AccountInput::text($_POST, 'status');
        if ($id === null || !in_array($status, ['0', '1'], true)) {
            View::error(400, 'Dữ liệu không hợp lệ', 'Vui lòng chọn bản ghi và trạng thái hợp lệ.');
            return;
        }

        try {
            InventoryDirectory::setStatus($room, $id, (int) $status);
            Session::notice($status === '1' ? 'Đã kích hoạt lại.' : 'Đã ngừng sử dụng.');
        } catch (DomainException $error) {
            Session::notice($error->getMessage(), false);
        }
        redirect_to(self::route($room));
    }

    private static function form(bool $room, ?int $id, array $data, array $errors = []): void
    {
        $title = ($id === null ? 'Thêm ' : 'Sửa ') . ($room ? 'phòng học' : 'danh mục thiết bị');
        InventoryPage::render('directory/form', $title, self::route($room), [
            'room' => $room, 'id' => $id, 'values' => $data, 'errors' => $errors,
        ]);
    }

    private static function route(bool $room): string
    {
        return $room ? 'rooms' : 'categories';
    }
}
