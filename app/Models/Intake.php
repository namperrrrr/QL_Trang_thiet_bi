<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\InventoryInput;
use DomainException;

final class Intake extends InventoryStore
{
    public const DRAFT = 'NHAP';
    public const CONFIRMED = 'DA_XAC_NHAN';
    public const CANCELED = 'DA_HUY';
    public const STATUSES = [
        self::DRAFT => ['label' => 'Bản nháp', 'tone' => 'amber'],
        self::CONFIRMED => ['label' => 'Đã xác nhận', 'tone' => 'green'],
        self::CANCELED => ['label' => 'Đã hủy', 'tone' => 'gray'],
    ];

    public static function search(string $keyword, string $date, int $page): array
    {
        $conditions = [];
        $params = [];
        if ($keyword !== '') {
            $conditions[] = "(p.SoPhieu LIKE ? ESCAPE '!' OR p.NhaCungCap LIKE ? ESCAPE '!')";
            $params = array_fill(0, 2, self::keyword($keyword));
        }
        if ($date !== '') {
            $conditions[] = 'p.NgayNhap = ?';
            $params[] = $date;
        }
        $sql = 'FROM phieunhap p JOIN nguoidung u ON u.MaNguoiDung = p.MaNguoiLap'
            . ($conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions));

        return self::paginate($sql, self::summaryColumns(), 'p.MaPhieuNhap DESC', $params, $page);
    }

    public static function find(int $id): ?array
    {
        return self::one(
            'SELECT ' . self::summaryColumns() . ' FROM phieunhap p
             JOIN nguoidung u ON u.MaNguoiDung = p.MaNguoiLap WHERE p.MaPhieuNhap = ?',
            [$id]
        );
    }

    public static function lines(int $id): array
    {
        return self::query(
            'SELECT c.*, l.TenLoai, p.KyHieuPhong, p.TenPhong FROM chitietphieunhap c
             JOIN loaithietbi l ON l.MaLoai = c.MaLoai JOIN phonghoc p ON p.MaPhong = c.MaPhong
             WHERE c.MaPhieuNhap = ? ORDER BY c.MaChiTiet',
            [$id]
        )->fetchAll();
    }

    public static function save(?int $id, int $creator, array $form, array $rows): int
    {
        return self::transaction(static function () use ($id, $creator, $form, $rows): int {
            $header = [$form['number'], $form['date'], $form['supplier'], $form['funding'], $form['notes']];
            if ($id === null) {
                $id = self::insert(
                    'INSERT INTO phieunhap (SoPhieu, NgayNhap, NhaCungCap, NguonKinhPhi, GhiChu, MaNguoiLap)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [...$header, $creator]
                );
            } else {
                self::lockDraft($id);
                self::query(
                    'UPDATE phieunhap SET SoPhieu = ?, NgayNhap = ?, NhaCungCap = ?, NguonKinhPhi = ?, GhiChu = ?
                     WHERE MaPhieuNhap = ?',
                    [...$header, $id]
                );
                self::query('DELETE FROM chitietphieunhap WHERE MaPhieuNhap = ? AND MaThietBi IS NULL', [$id]);
            }

            InventoryDirectory::requireActive(array_column($rows, 'category'), array_column($rows, 'room'));
            foreach ($rows as $row) {
                self::query(
                    'INSERT INTO chitietphieunhap
                     (MaPhieuNhap, MaQuanLy, TenThietBi, MaLoai, MaPhong, ThuongHieu, Model, SoSerial, DonGia, ChoPhepMuon, GhiChu)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$id, $row['code'], $row['name'], $row['category'], $row['room'], $row['brand'], $row['model'],
                        $row['serial'], $row['price'], $row['loanable'], $row['notes']]
                );
            }

            return $id;
        });
    }

    public static function confirm(int $id): void
    {
        self::transaction(static function () use ($id): void {
            $receipt = self::lockDraft($id);
            [, $headerErrors] = InventoryInput::receipt(self::formValues($receipt));
            if ($headerErrors !== []) {
                throw new DomainException('Thông tin phiếu chưa hợp lệ. ' . $headerErrors[0]);
            }

            $lines = self::query(
                'SELECT * FROM chitietphieunhap WHERE MaPhieuNhap = ? ORDER BY MaChiTiet FOR UPDATE', [$id]
            )->fetchAll();
            if ($lines === []) {
                throw new DomainException('Phiếu phải có ít nhất một thiết bị để xác nhận.');
            }
            $rows = [];
            foreach ($lines as $index => $line) {
                [$item, $errors] = InventoryInput::physical(Equipment::formValues($line, true), true);
                if ($line['MaThietBi'] !== null || $errors !== []) {
                    throw new DomainException('Dòng thiết bị ' . ($index + 1) . ' không hợp lệ. ' . ($errors[0] ?? 'Dòng đã được liên kết.'));
                }
                $rows[] = $item;
            }

            InventoryDirectory::requireActive(array_column($rows, 'category'), array_column($rows, 'room'));
            $uniqueCodes = (int) self::query(
                'SELECT COUNT(DISTINCT MaQuanLy) FROM chitietphieunhap WHERE MaPhieuNhap = ?', [$id]
            )->fetchColumn();
            if ($uniqueCodes !== count($lines)) {
                throw new DomainException('Các dòng trong phiếu phải có mã quản lý riêng.');
            }
            Equipment::assertUnused(array_column($rows, 'code'));
            foreach ($rows as $index => $item) {
                $equipmentId = Equipment::insertDevice($item + [
                    'date' => $receipt['NgayNhap'],
                    'funding' => $receipt['NguonKinhPhi'],
                    'status' => Equipment::READY,
                ]);
                self::query('UPDATE chitietphieunhap SET MaThietBi = ? WHERE MaChiTiet = ?', [
                    $equipmentId, (int) $lines[$index]['MaChiTiet'],
                ]);
            }

            self::query(
                'UPDATE phieunhap SET TrangThai = ?, NgayXacNhan = CURRENT_TIMESTAMP WHERE MaPhieuNhap = ?',
                [self::CONFIRMED, $id]
            );
        });
    }

    public static function cancel(int $id): void
    {
        self::transaction(static function () use ($id): void {
            self::lockDraft($id);
            self::query('UPDATE phieunhap SET TrangThai = ? WHERE MaPhieuNhap = ?', [self::CANCELED, $id]);
        });
    }

    public static function formValues(array $row): array
    {
        return [
            'number' => $row['SoPhieu'],
            'date' => $row['NgayNhap'],
            'supplier' => $row['NhaCungCap'],
            'funding' => $row['NguonKinhPhi'],
            'notes' => $row['GhiChu'],
        ];
    }

    private static function lockDraft(int $id): array
    {
        $receipt = self::one('SELECT * FROM phieunhap WHERE MaPhieuNhap = ? FOR UPDATE', [$id]);
        if ($receipt === null || $receipt['TrangThai'] !== self::DRAFT) {
            throw new DomainException('Chỉ có thể thao tác khi phiếu còn ở trạng thái bản nháp.');
        }

        return $receipt;
    }

    private static function summaryColumns(): string
    {
        return 'p.*, u.HoTen AS NguoiLap,
            (SELECT COUNT(*) FROM chitietphieunhap c WHERE c.MaPhieuNhap = p.MaPhieuNhap) AS SoLuong,
            (SELECT COALESCE(SUM(c.DonGia), 0) FROM chitietphieunhap c WHERE c.MaPhieuNhap = p.MaPhieuNhap) AS TongGiaTri';
    }
}
