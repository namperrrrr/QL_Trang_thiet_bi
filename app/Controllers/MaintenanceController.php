<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Models\Equipment;
use App\Models\InventoryDirectory;
use App\Models\Maintenance;
use App\Models\MaintenanceWorkflow;
use App\Support\AccountInput;
use App\Support\InventoryInput;
use App\Support\InventoryPage;
use App\Support\MaintenanceInput;
use DomainException;
use PDOException;

final class MaintenanceController
{
    public const LISTS = [
        'maintenance' => 'Danh sách yêu cầu sửa chữa',
        'maintenance-tickets' => 'Quản lý phiếu bảo trì',
        'maintenance-history' => 'Lịch sử bảo trì',
    ];

    private static function owner(): ?int
    {
        $user = Auth::current();
        return Auth::canManageEquipment($user) ? null : (int) $user['MaNguoiDung'];
    }

    public static function index(string $mode): void
    {
        $owner = self::owner();
        $statuses = Maintenance::STATUSES;
        if ($mode === 'maintenance-tickets') {
            $statuses = array_intersect_key($statuses, array_flip([Maintenance::REPAIR, Maintenance::DONE, Maintenance::FAILED]));
        } elseif ($mode === 'maintenance-history') {
            $statuses = array_intersect_key($statuses, array_flip([Maintenance::REJECTED, Maintenance::DONE, Maintenance::FAILED]));
        }
        $filters = ['q' => InventoryInput::keyword($_GET), 'status' => InventoryInput::choice($_GET, 'status', $statuses),
            'room' => InventoryInput::id($_GET, 'room'), 'device' => InventoryInput::id($_GET, 'device'),
            'from' => AccountInput::text($_GET, 'from'), 'to' => AccountInput::text($_GET, 'to')];
        $errors = [];
        foreach (['from', 'to'] as $field) {
            if ($filters[$field] !== '' && !InventoryInput::date($filters[$field])) {
                $errors[] = 'Ngày lọc không hợp lệ.';
                break;
            }
        }
        if ($filters['to'] !== '' && $filters['from'] > $filters['to']) {
            $errors[] = 'Ngày kết thúc phải từ ngày bắt đầu trở đi.';
        }
        self::render('index', self::LISTS[$mode], $mode, [
            'filters' => $filters, 'statuses' => $statuses, 'rooms' => InventoryDirectory::options(true),
            'overview' => Maintenance::overview($owner), 'errors' => $errors,
            'result' => $errors ? ['rows' => [], 'total' => 0, 'pages' => 1, 'page' => 1]
                : Maintenance::search($mode, $owner, $filters, InventoryInput::id($_GET, 'page') ?? 1),
        ]);
    }

    public static function reportForm(array $errors = [], ?int $selected = null): void
    {
        $device = $selected ?? InventoryInput::id($_GET, 'device');
        $q = InventoryInput::keyword($_GET);
        $result = Equipment::search(['q' => $q, 'room' => null, 'category' => null, 'status' => ''],
            InventoryInput::id($_GET, 'page') ?? 1);
        self::render('report', 'Báo cáo hư hỏng', 'maintenance-report', [
            'device' => $device === null ? null : Equipment::find($device, false),
            'filters' => ['q' => $q], 'result' => $result, 'errors' => $errors,
        ]);
    }

    public static function report(): void
    {
        $device = InventoryInput::id($_POST, 'device');
        try {
            if ($device === null) {
                throw new DomainException('Vui lòng chọn thiết bị.');
            }
            $id = MaintenanceWorkflow::report($device, (int) Auth::current()['MaNguoiDung'],
                MaintenanceInput::text($_POST, 'damage', 'nội dung hư hỏng', required: true),
                MaintenanceInput::text($_POST, 'notes', 'Ghi chú'));
            Session::notice('Đã gửi báo cáo hư hỏng.');
            redirect_to('maintenance-show', ['id' => $id]);
        } catch (DomainException | PDOException $error) {
            self::reportForm([self::message($error)], $device);
        }
    }

    public static function show(): void
    {
        self::detail(InventoryInput::id($_GET, 'id') ?? 0);
    }

    private static function detail(int $id, array $errors = []): void
    {
        $row = Maintenance::find($id, self::owner());
        if ($row === null) {
            InventoryPage::missing('yêu cầu sửa chữa');
            return;
        }
        self::render('show', 'Chi tiết yêu cầu sửa chữa', 'maintenance', ['row' => $row, 'errors' => $errors]);
    }

    public static function process(string $action): void
    {
        $id = InventoryInput::id($_POST, 'id') ?? 0;
        $row = Maintenance::find($id, null);
        if ($row === null) {
            InventoryPage::missing('yêu cầu sửa chữa');
            return;
        }
        try {
            MaintenanceWorkflow::process($id, (int) $row['MaThietBi'], (int) Auth::current()['MaNguoiDung'],
                $action, MaintenanceInput::action($action, $_POST));
            Session::notice('Đã lưu kết quả xử lý yêu cầu.');
            redirect_to('maintenance-show', ['id' => $id]);
        } catch (DomainException | PDOException $error) {
            self::detail($id, [self::message($error)]);
        }
    }

    private static function message(DomainException | PDOException $error): string
    {
        if ($error instanceof DomainException) {
            return $error->getMessage();
        }
        if (in_array((int) ($error->errorInfo[1] ?? 0), [1062, 1205, 1213], true)) {
            return 'Dữ liệu vừa được xử lý. Hãy tải lại yêu cầu và kiểm tra trạng thái.';
        }
        throw $error;
    }

    private static function render(string $view, string $title, string $nav, array $data): void
    {
        if ($data['errors'] ?? []) {
            http_response_code(422);
        }
        View::render('maintenance/' . $view, ['layout' => 'dashboard', 'section' => 'maintenance', 'title' => $title,
            'nav' => $nav, 'manager' => self::owner() === null] + $data);
    }
}
