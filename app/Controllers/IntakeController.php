<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Models\Equipment;
use App\Models\Intake;
use App\Support\AccountInput;
use App\Support\InventoryInput;
use App\Support\InventoryPage;
use DomainException;
use PDOException;

final class IntakeController
{
    public static function index(): void
    {
        $q = InventoryInput::keyword($_GET);
        $date = AccountInput::text($_GET, 'date');
        $date = InventoryInput::date($date) ? $date : '';
        InventoryPage::render('intake/index', 'Nhập trang thiết bị', 'intakes', [
            'filters' => ['q' => $q, 'date' => $date],
            'result' => Intake::search($q, $date, InventoryInput::id($_GET, 'page') ?? 1),
        ]);
    }

    public static function show(): void
    {
        $receipt = self::find();
        if ($receipt !== null) {
            InventoryPage::render('intake/show', 'Chi tiết phiếu nhập', 'intakes', [
                'receipt' => $receipt, 'lines' => Intake::lines((int) $receipt['MaPhieuNhap']),
            ]);
        }
    }

    public static function createForm(): void
    {
        self::form(null, ['date' => date('Y-m-d')], [[]]);
    }

    public static function editForm(): void
    {
        $receipt = self::findDraft();
        if ($receipt !== null) {
            $id = (int) $receipt['MaPhieuNhap'];
            $rows = array_map(static fn (array $row): array => Equipment::formValues($row, true), Intake::lines($id));
            self::form($id, Intake::formValues($receipt), $rows);
        }
    }

    public static function create(): void
    {
        self::save(null);
    }

    public static function edit(): void
    {
        $receipt = self::findDraft();
        if ($receipt !== null) {
            self::save((int) $receipt['MaPhieuNhap']);
        }
    }

    public static function change(bool $confirm): void
    {
        $id = InventoryInput::id($_POST, 'id');
        if ($id === null || Intake::find($id) === null) {
            InventoryPage::missing('phiếu nhập');
            return;
        }

        try {
            if ($confirm) {
                Intake::confirm($id);
                Session::notice('Đã xác nhận phiếu nhập và tạo hồ sơ cho từng thiết bị.');
            } else {
                Intake::cancel($id);
                Session::notice('Đã hủy phiếu nhập nháp.');
            }
        } catch (DomainException $error) {
            Session::notice($error->getMessage(), false);
        } catch (PDOException $error) {
            if (!Intake::duplicate($error)) {
                throw $error;
            }
            Session::notice('Có mã quản lý bị trùng. Phiếu vẫn là bản nháp. Vui lòng kiểm tra các dòng thiết bị.', false);
        }

        redirect_to('intake-show', ['id' => $id]);
    }

    private static function save(?int $id): void
    {
        [$values, $errors] = InventoryInput::receipt($_POST);
        $submitted = $_POST['lines'] ?? [];
        $rows = [];
        if (!is_array($submitted) || ($_POST['complete'] ?? '') !== '1') {
            $errors[] = 'Dữ liệu phiếu chưa được gửi đầy đủ. Vui lòng kiểm tra số dòng và giới hạn yêu cầu của PHP.';
        }
        foreach (is_array($submitted) ? $submitted : [] as $raw) {
            [$row, $lineErrors] = InventoryInput::physical(is_array($raw) ? $raw : [], true);
            $rows[] = $row;
            foreach ($lineErrors as $message) {
                $errors[] = 'Dòng ' . count($rows) . '. ' . $message;
            }
        }

        if ($errors === []) {
            try {
                $savedId = Intake::save($id, (int) Auth::current()['MaNguoiDung'], $values, $rows);
                Session::notice('Đã lưu phiếu nhập nháp.');
                redirect_to('intake-show', ['id' => $savedId]);
            } catch (DomainException $error) {
                $errors[] = $error->getMessage();
            } catch (PDOException $error) {
                if (!Intake::duplicate($error)) {
                    throw $error;
                }
                $errors[] = str_contains($error->errorInfo[2] ?? '', 'uq_phieunhap_sophieu')
                    ? 'Số phiếu đã tồn tại.'
                    : 'Có mã quản lý bị trùng trong phiếu. Vui lòng kiểm tra lại các dòng.';
            }
        }
        self::form($id, $values, $rows, $errors);
    }

    private static function form(?int $id, array $values, array $rows, array $errors = []): void
    {
        InventoryPage::render('intake/form', $id === null ? 'Tạo phiếu nhập' : 'Sửa phiếu nhập nháp', 'intakes', [
            'id' => $id, 'values' => $values, 'rows' => $rows, 'errors' => $errors,
        ] + InventoryPage::directories());
    }

    private static function find(): ?array
    {
        $id = InventoryInput::id($_GET, 'id');
        $receipt = $id === null ? null : Intake::find($id);
        if ($receipt === null) {
            InventoryPage::missing('phiếu nhập');
        }

        return $receipt;
    }

    private static function findDraft(): ?array
    {
        $receipt = self::find();
        if ($receipt !== null && $receipt['TrangThai'] !== Intake::DRAFT) {
            View::error(409, 'Phiếu nhập đã được chốt', 'Chỉ có thể chỉnh sửa phiếu nhập nháp.');
            return null;
        }

        return $receipt;
    }
}
