<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Models\Loan;
use App\Support\AccountInput;
use App\Support\InventoryInput;
use App\Support\LoanInput;
use App\Support\LoanTime;
use DomainException;
use PDOException;

final class LoanController
{
    public const LISTS = [
        'loans' => 'Danh sách yêu cầu mượn',
        'loans-active' => 'Thiết bị đang mượn',
        'loans-overdue' => 'Thiết bị quá hạn',
        'loans-history' => 'Lịch sử mượn trả',
    ];

    public static function index(string $mode): void
    {
        $owner = self::owner();
        $statuses = match ($mode) {
            'loans-active', 'loans-overdue' => [],
            'loans-history' => array_intersect_key(Loan::STATUSES, array_flip([Loan::RETURNED, Loan::REJECTED, Loan::CANCELED])),
            default => Loan::STATUSES + ['overdue' => ['label' => 'Quá hạn trả']],
        };
        $from = AccountInput::text($_GET, 'from');
        $to = AccountInput::text($_GET, 'to');
        $filters = [
            'q' => InventoryInput::keyword($_GET),
            'status' => InventoryInput::choice($_GET, 'status', $statuses),
            'from' => InventoryInput::date($from) ? $from : '',
            'to' => InventoryInput::date($to) ? $to : '',
        ];
        $now = LoanTime::now();
        $errors = $filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']
            ? ['Ngày kết thúc bộ lọc phải từ ngày bắt đầu trở đi.'] : [];
        self::render('index', self::LISTS[$mode], $mode, [
            'filters' => $filters,
            'statuses' => $statuses,
            'metrics' => Loan::statistics($owner, $now),
            'result' => $errors === [] ? Loan::search($owner, $mode, $filters, InventoryInput::id($_GET, 'page') ?? 1, $now)
                : ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1],
            'now' => $now,
            'teacher' => $owner !== null,
            'errors' => $errors,
        ]);
    }

    public static function show(): void
    {
        $request = self::find($_GET);
        if ($request !== null) {
            self::detail($request);
        }
    }

    public static function createForm(): void
    {
        $device = InventoryInput::id($_GET, 'device');
        self::form(null, [], $device === null ? [] : [$device]);
    }

    public static function editForm(): void
    {
        $request = self::pendingRequest();
        if ($request !== null) {
            $id = (int) $request['MaPhieuMuon'];
            self::form($id, [
                'startText' => LoanTime::forInput($request['ThoiGianMuon']),
                'endText' => LoanTime::forInput($request['ThoiGianTraDuKien']),
                'purpose' => $request['MucDichMuon'],
                'notes' => $request['GhiChu'],
            ], array_column(Loan::lines($id), 'MaThietBi'));
        }
    }

    public static function create(): void
    {
        self::save(null);
    }

    public static function edit(): void
    {
        $request = self::pendingRequest();
        if ($request !== null) {
            self::save((int) $request['MaPhieuMuon']);
        }
    }

    public static function picker(): void
    {
        $result = Loan::picker(InventoryInput::keyword($_GET), LoanTime::now(), InventoryInput::id($_GET, 'page') ?? 1);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public static function decide(bool $approve): void
    {
        $request = self::find($_POST);
        if ($request === null) {
            return;
        }
        [$reason, $errors] = $approve ? [null, []] : LoanInput::reason($_POST, 'Lý do từ chối', true);
        if ($errors !== []) {
            self::detail($request, $errors);
            return;
        }

        $id = (int) $request['MaPhieuMuon'];
        self::change(
            $id,
            static fn () => Loan::decide($id, self::actor(), $approve, $reason),
            $approve ? 'Đã duyệt yêu cầu và giữ lịch thiết bị.' : 'Đã từ chối yêu cầu mượn.'
        );
    }

    public static function cancel(): void
    {
        $request = self::find($_POST);
        if ($request === null) {
            return;
        }
        $owner = self::owner();
        [$reason, $errors] = LoanInput::reason($_POST, 'Lý do hủy', $owner === null);
        if ($errors !== []) {
            self::detail($request, $errors);
            return;
        }

        $id = (int) $request['MaPhieuMuon'];
        self::change($id, static fn () => Loan::cancel($id, self::actor(), $owner, $reason), 'Đã hủy yêu cầu mượn.');
    }

    public static function inspect(bool $returning): void
    {
        $request = self::find($_POST);
        if ($request === null) {
            return;
        }
        $id = (int) $request['MaPhieuMuon'];
        [$inspection, $errors] = LoanInput::inspection($_POST, $returning);
        if ($errors !== []) {
            self::detail($request, $errors, $inspection);
            return;
        }

        if ($returning) {
            self::change($id, static fn () => Loan::returnItems($id, self::actor(), $inspection), 'Đã xác nhận trả toàn bộ thiết bị.', $inspection);
        } else {
            self::change($id, static fn () => Loan::handover($id, self::actor(), $inspection), 'Đã bàn giao toàn bộ thiết bị.', $inspection);
        }
    }

    private static function save(?int $id): void
    {
        [$values, $devices, $errors] = LoanInput::request($_POST);
        if ($errors === []) {
            try {
                $saved = Loan::save($id, self::actor(), $values, $devices);
                Session::notice($id === null ? 'Đã gửi yêu cầu mượn thiết bị.' : 'Đã cập nhật yêu cầu đang chờ duyệt.');
                redirect_to('loan-show', ['id' => $saved]);
            } catch (DomainException $error) {
                $errors[] = $error->getMessage();
            }
        }
        self::form($id, $values, $devices, $errors);
    }

    private static function change(int $id, callable $action, string $message, array $inspection = []): void
    {
        try {
            $action();
            Session::notice($message);
        } catch (DomainException $error) {
            $fresh = $inspection === [] ? null : Loan::find($id, self::owner());
            if ($fresh !== null && $inspection !== []) {
                self::detail($fresh, [$error->getMessage()], $inspection);
                return;
            }
            Session::notice($error->getMessage(), false);
        } catch (PDOException $error) {
            if (!in_array((int) ($error->errorInfo[1] ?? 0), [1205, 1213], true)) {
                throw $error;
            }
            Session::notice('Dữ liệu đang được xử lý song song. Vui lòng kiểm tra lại phiếu trước khi thử lại.', false);
        }
        redirect_to('loan-show', ['id' => $id]);
    }

    private static function form(?int $id, array $values, array $devices, array $errors = []): void
    {
        self::render('form', $id === null ? 'Đăng ký mượn thiết bị' : 'Sửa yêu cầu mượn', 'loan-create', [
            'id' => $id, 'values' => $values, 'selected' => Loan::selectedDevices($devices),
            'borrower' => Auth::current()['HoTen'], 'errors' => $errors, 'earliest' => LoanTime::forInput(LoanTime::now()),
        ]);
    }

    private static function detail(array $request, array $errors = [], array $inspection = []): void
    {
        self::render('show', 'Chi tiết phiếu mượn', 'loans', [
            'request' => $request,
            'lines' => Loan::lines((int) $request['MaPhieuMuon']),
            'manager' => Auth::canManageEquipment(Auth::current()),
            'now' => LoanTime::now(),
            'errors' => $errors,
            'inspection' => $inspection,
        ]);
    }

    private static function render(string $view, string $title, string $nav, array $data): void
    {
        if (($data['errors'] ?? []) !== []) {
            http_response_code(422);
        }
        View::render('loans/' . $view, [
            'title' => $title, 'layout' => 'dashboard', 'section' => 'loans', 'nav' => $nav,
        ] + $data);
    }

    private static function pendingRequest(): ?array
    {
        $request = self::find($_GET);
        if ($request !== null && $request['TrangThai'] !== Loan::PENDING) {
            View::error(409, 'Phiếu đã được xử lý', 'Chỉ có thể sửa yêu cầu đang chờ duyệt.');
            return null;
        }

        return $request;
    }

    private static function find(array $source): ?array
    {
        $id = InventoryInput::id($source, 'id');
        $row = $id === null ? null : Loan::find($id, self::owner());
        if ($row === null) {
            View::error(404, 'Không tìm thấy phiếu mượn', 'Vui lòng chọn phiếu trong danh sách bạn có quyền xem.');
        }

        return $row;
    }

    private static function actor(): int
    {
        return (int) Auth::current()['MaNguoiDung'];
    }

    private static function owner(): ?int
    {
        return Auth::canManageEquipment(Auth::current()) ? null : self::actor();
    }
}
