<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Models\Equipment;
use App\Models\Maintenance;
use App\Support\InventoryInput;
use App\Support\InventoryPage;
use App\Support\UploadedImage;
use DomainException;
use PDOException;

final class EquipmentController
{
    private const IMAGES = 'equipment';

    public static function index(): void
    {
        $filters = [
            'q' => InventoryInput::keyword($_GET),
            'category' => InventoryInput::id($_GET, 'category'),
            'room' => InventoryInput::id($_GET, 'room'),
            'status' => InventoryInput::choice($_GET, 'status', Equipment::STATUSES),
        ];
        InventoryPage::render('equipment/index', 'Danh sách trang thiết bị', 'equipment', [
            'filters' => $filters,
            'metrics' => Equipment::metrics(),
            'result' => Equipment::search($filters, InventoryInput::id($_GET, 'page') ?? 1),
            'manageable' => Auth::canManageEquipment(Auth::current()),
        ] + InventoryPage::directories());
    }

    public static function show(): void
    {
        $allowed = Auth::canManageEquipment(Auth::current());
        $row = self::findFromQuery($allowed);
        if ($row !== null) {
            InventoryPage::render('equipment/show', 'Chi tiết thiết bị', 'equipment', [
                'device' => $row, 'manageable' => $allowed,
                'history' => $allowed ? Maintenance::search('maintenance-history', null, ['q' => '', 'device' => $row['MaThietBi']], 1) : null,
            ]);
        }
    }

    public static function createForm(): void
    {
        self::form(null, ['status' => Equipment::READY]);
    }

    public static function editForm(): void
    {
        $row = self::findFromQuery(true);
        if ($row !== null) {
            self::form($row, Equipment::formValues($row) + [
                'status' => $row['TinhTrang'], 'date' => $row['NgayNhap'], 'funding' => $row['NguonKinhPhi'],
            ]);
        }
    }

    public static function create(): void
    {
        self::save(null);
    }

    public static function edit(): void
    {
        $row = self::findFromQuery(true);
        if ($row !== null) {
            self::save($row);
        }
    }

    public static function stop(): void
    {
        $id = InventoryInput::id($_POST, 'id');
        if ($id === null) {
            InventoryPage::missing('thiết bị');
            return;
        }

        try {
            Equipment::stop($id);
            Session::notice('Đã ngừng sử dụng thiết bị.');
        } catch (DomainException $error) {
            Session::notice($error->getMessage(), false);
        }
        redirect_to('equipment-show', ['id' => $id]);
    }

    public static function image(): void
    {
        $id = InventoryInput::id($_GET, 'id');
        $image = $id === null ? null : UploadedImage::locate(Equipment::imageName($id), self::IMAGES);
        $file = $image === null ? false : @fopen($image['path'], 'rb');
        if ($file === false) {
            http_response_code(404);
            return;
        }

        header('Content-Type: ' . $image['mime']);
        header('Content-Disposition: inline');
        session_write_close();
        fpassthru($file);
        fclose($file);
    }

    private static function save(?array $row): void
    {
        [$data, $errors] = InventoryInput::equipment($_POST, $row === null);
        if ($errors !== []) {
            self::form($row, $data, $errors);
            return;
        }

        $image = null;
        $saved = false;
        try {
            $file = $_FILES['image'] ?? null;
            $image = UploadedImage::upload(is_array($file) ? $file : null, self::IMAGES, 'Ảnh thiết bị');
            if ($row === null) {
                $id = Equipment::register($data, $image);
                $oldImage = null;
            } else {
                $id = (int) $row['MaThietBi'];
                $oldImage = Equipment::edit($id, $data, $image);
            }
            $saved = true;
            UploadedImage::discard($oldImage, self::IMAGES);
        } catch (DomainException $error) {
            self::form($row, $data, [$error->getMessage()]);
            return;
        } catch (PDOException $error) {
            if (!Equipment::duplicate($error)) {
                throw $error;
            }
            self::form($row, $data, ['Mã quản lý đã tồn tại. Hãy dùng mã riêng cho mỗi thiết bị.']);
            return;
        } finally {
            if (!$saved) {
                UploadedImage::discard($image, self::IMAGES);
            }
        }

        Session::notice($row === null ? 'Đã đăng ký hồ sơ thiết bị hiện có.' : 'Đã cập nhật thiết bị.');
        redirect_to('equipment-show', ['id' => $id]);
    }

    private static function form(?array $row, array $values, array $errors = []): void
    {
        InventoryPage::render('equipment/form', $row === null ? 'Đăng ký thiết bị hiện có' : 'Sửa thiết bị', 'equipment', [
            'device' => $row, 'values' => $values, 'errors' => $errors,
        ] + InventoryPage::directories());
    }

    private static function findFromQuery(bool $internal): ?array
    {
        $id = InventoryInput::id($_GET, 'id');
        $row = $id === null ? null : Equipment::find($id, $internal);
        if ($row === null) {
            InventoryPage::missing('thiết bị');
        }

        return $row;
    }
}
