<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\LoanTime;
use DomainException;

final class Loan extends InventoryStore
{
    public const PENDING = 'CHO_DUYET';
    public const APPROVED = 'DA_DUYET';
    public const REJECTED = 'TU_CHOI';
    public const HANDED = 'DA_BAN_GIAO';
    public const RETURNED = 'DA_TRA';
    public const CANCELED = 'DA_HUY';
    public const STATUSES = [
        self::PENDING => ['label' => 'Chờ duyệt', 'tone' => 'amber'],
        self::APPROVED => ['label' => 'Đã duyệt', 'tone' => 'blue'],
        self::REJECTED => ['label' => 'Từ chối', 'tone' => 'red'],
        self::HANDED => ['label' => 'Đã bàn giao', 'tone' => 'blue'],
        self::RETURNED => ['label' => 'Đã trả', 'tone' => 'green'],
        self::CANCELED => ['label' => 'Đã hủy', 'tone' => 'gray'],
    ];
    public const RETURN_CONDITIONS = [Equipment::READY => 'Bình thường', Equipment::DAMAGED => 'Hư hỏng'];

    private const DEVICES = 't.MaThietBi, t.MaQuanLy, t.TenThietBi, t.HinhAnh, t.TinhTrang, l.TenLoai, r.KyHieuPhong, r.TenPhong';
    private const DEVICE_JOIN = 'FROM thietbi t JOIN loaithietbi l ON l.MaLoai = t.MaLoai JOIN phonghoc r ON r.MaPhong = t.MaPhong';

    public static function search(?int $owner, string $mode, array $filters, int $page, string $now): array
    {
        $where = [];
        $params = [];
        if ($owner !== null) {
            $where[] = 'p.MaNguoiMuon = ?';
            $params[] = $owner;
        }
        if (in_array($mode, ['loans-active', 'loans-overdue'], true)) {
            $where[] = 'p.TrangThai = ?';
            $params[] = self::HANDED;
        } elseif ($mode === 'loans-history') {
            $where[] = 'p.TrangThai IN (?, ?, ?)';
            array_push($params, self::RETURNED, self::REJECTED, self::CANCELED);
        }
        if ($mode === 'loans-overdue' || $filters['status'] === 'overdue') {
            $where[] = 'p.ThoiGianTraDuKien < ?';
            $params[] = $now;
            if ($mode !== 'loans-overdue') {
                $where[] = 'p.TrangThai = ?';
                $params[] = self::HANDED;
            }
        } elseif ($filters['status'] !== '') {
            $where[] = 'p.TrangThai = ?';
            $params[] = $filters['status'];
        }
        if ($filters['q'] !== '') {
            $where[] = "(p.SoPhieuMuon LIKE ? ESCAPE '!' OR u.HoTen LIKE ? ESCAPE '!'
                OR EXISTS (SELECT 1 FROM chitietphieumuon c JOIN thietbi t ON t.MaThietBi = c.MaThietBi
                           WHERE c.MaPhieuMuon = p.MaPhieuMuon AND t.MaQuanLy LIKE ? ESCAPE '!'))";
            array_push($params, ...array_fill(0, 3, self::keyword($filters['q'])));
        }
        if ($filters['from'] !== '') {
            $where[] = 'p.ThoiGianMuon >= ?';
            $params[] = $filters['from'] . ' 00:00:00';
        }
        if ($filters['to'] !== '') {
            $where[] = 'p.ThoiGianMuon <= ?';
            $params[] = $filters['to'] . ' 23:59:59';
        }
        $sql = 'FROM phieumuon p JOIN nguoidung u ON u.MaNguoiDung = p.MaNguoiMuon'
            . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where));

        return self::paginate(
            $sql,
            'p.MaPhieuMuon, p.SoPhieuMuon, p.NgayDangKy, p.ThoiGianMuon, p.ThoiGianTraDuKien, p.ThoiGianTraThucTe,
             p.TrangThai, u.HoTen AS NguoiMuon, (SELECT COUNT(*) FROM chitietphieumuon c WHERE c.MaPhieuMuon = p.MaPhieuMuon) AS SoLuong',
            $mode === 'loans-overdue' ? 'p.ThoiGianTraDuKien, p.MaPhieuMuon' : 'p.MaPhieuMuon DESC',
            $params,
            $page
        );
    }

    public static function statistics(?int $owner, string $now): array
    {
        $params = [self::PENDING, self::APPROVED, self::HANDED, self::HANDED, $now];
        $where = '';
        if ($owner !== null) {
            $where = ' WHERE MaNguoiMuon = ?';
            $params[] = $owner;
        }
        $counts = self::one(
            'SELECT COALESCE(SUM(TrangThai = ?), 0) pending, COALESCE(SUM(TrangThai = ?), 0) approved,
                    COALESCE(SUM(TrangThai = ?), 0) handed,
                    COALESCE(SUM(TrangThai = ? AND ThoiGianTraDuKien < ?), 0) overdue FROM phieumuon' . $where, $params
        );

        return [
            ['label' => 'Chờ duyệt', 'count' => $counts['pending'], 'tone' => 'amber', 'icon' => 'bi-hourglass-split'],
            ['label' => 'Đã duyệt', 'count' => $counts['approved'], 'tone' => 'blue', 'icon' => 'bi-check2-circle'],
            ['label' => 'Đang mượn', 'count' => $counts['handed'], 'tone' => 'navy', 'icon' => 'bi-arrow-left-right'],
            ['label' => 'Quá hạn', 'count' => $counts['overdue'], 'tone' => 'red', 'icon' => 'bi-clock-history'],
        ];
    }

    public static function find(int $id, ?int $owner): ?array
    {
        $sql = 'SELECT p.*, u.HoTen AS NguoiMuon, x.HoTen AS NguoiXuLy, g.HoTen AS NguoiBanGiao,
                       n.HoTen AS NguoiNhanTra, h.HoTen AS NguoiHuy, u.TrangThai AS TaiKhoanHoatDong
                FROM phieumuon p JOIN nguoidung u ON u.MaNguoiDung = p.MaNguoiMuon
                LEFT JOIN nguoidung x ON x.MaNguoiDung = p.MaNguoiXuLy
                LEFT JOIN nguoidung g ON g.MaNguoiDung = p.MaNguoiBanGiao
                LEFT JOIN nguoidung n ON n.MaNguoiDung = p.MaNguoiNhanTra
                LEFT JOIN nguoidung h ON h.MaNguoiDung = p.MaNguoiHuy WHERE p.MaPhieuMuon = ?';

        return $owner === null ? self::one($sql, [$id]) : self::one($sql . ' AND p.MaNguoiMuon = ?', [$id, $owner]);
    }

    public static function lines(int $id): array
    {
        return self::query(
            'SELECT ' . self::DEVICES . ', c.TinhTrangTruocMuon, c.TinhTrangSauMuon, c.GhiChuBanGiao, c.GhiChuTra,
             EXISTS (SELECT 1 FROM phieubaotri b WHERE b.ThietBiDangXuLy = t.MaThietBi) AS ChoBaoTri '
            . self::DEVICE_JOIN . ' JOIN chitietphieumuon c ON c.MaThietBi = t.MaThietBi
            WHERE c.MaPhieuMuon = ? ORDER BY c.MaChiTiet',
            [$id]
        )->fetchAll();
    }

    public static function picker(string $keyword, string $now, int $page): array
    {
        $sql = self::DEVICE_JOIN . ' WHERE t.ChoPhepMuon = 1 AND
            (t.TinhTrang = ? OR (t.TinhTrang = ? AND EXISTS (
                SELECT 1 FROM chitietphieumuon c JOIN phieumuon p ON p.MaPhieuMuon = c.MaPhieuMuon
                WHERE c.MaThietBi = t.MaThietBi AND p.TrangThai = ? AND p.ThoiGianTraDuKien >= ?
            )))';
        $params = [Equipment::READY, Equipment::BORROWED, self::HANDED, $now];
        if ($keyword !== '') {
            $sql .= " AND (t.MaQuanLy LIKE ? ESCAPE '!' OR t.TenThietBi LIKE ? ESCAPE '!')";
            array_push($params, ...array_fill(0, 2, self::keyword($keyword)));
        }

        return self::paginate($sql, self::DEVICES . ', ' . self::expectedReturnColumn(), 't.MaQuanLy', $params, $page);
    }

    public static function selectedDevices(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return self::query(
            'SELECT ' . self::DEVICES . ', ' . self::expectedReturnColumn() . ' ' . self::DEVICE_JOIN
                . ' WHERE t.MaThietBi IN (' . LoanSchedule::slots($ids) . ') ORDER BY t.MaQuanLy',
            $ids
        )->fetchAll();
    }

    public static function save(?int $id, int $borrower, array $data, array $ids): int
    {
        return self::transaction(static function () use ($id, $borrower, $data, $ids): int {
            if ($id !== null) {
                self::lock($id, $borrower, [self::PENDING]);
            }
            self::requireActiveBorrower($borrower);
            $devices = LoanSchedule::lockDevices($ids);
            $now = LoanTime::now();
            if ($data['start'] < $now || $data['end'] <= $data['start']) {
                throw new DomainException('Thời gian mượn phải từ hiện tại và thời gian trả phải sau thời gian mượn.');
            }
            LoanSchedule::checkEligibility($devices, $data['start'], $now);

            $fields = [$data['start'], $data['end'], $data['purpose'], $data['notes']];
            if ($id === null) {
                $number = 'PM-' . substr(str_replace('-', '', $now), 0, 8) . '-' . strtoupper(bin2hex(random_bytes(8)));
                $id = self::insert(
                    'INSERT INTO phieumuon (SoPhieuMuon, MaNguoiMuon, NgayDangKy, ThoiGianMuon, ThoiGianTraDuKien, MucDichMuon, GhiChu)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$number, $borrower, $now, ...$fields]
                );
            } else {
                self::query(
                    'UPDATE phieumuon SET ThoiGianMuon = ?, ThoiGianTraDuKien = ?, MucDichMuon = ?, GhiChu = ? WHERE MaPhieuMuon = ?',
                    [...$fields, $id]
                );
                self::query('DELETE FROM chitietphieumuon WHERE MaPhieuMuon = ?', [$id]);
            }
            foreach ($devices as $deviceId => $device) {
                self::query('INSERT INTO chitietphieumuon (MaPhieuMuon, MaThietBi) VALUES (?, ?)', [$id, $deviceId]);
            }

            return $id;
        });
    }

    public static function decide(int $id, int $actor, bool $approve, ?string $reason): void
    {
        self::transaction(static function () use ($id, $actor, $approve, $reason): void {
            $request = self::lock($id, null, [self::PENDING]);
            if ($approve) {
                self::requireActiveBorrower((int) $request['MaNguoiMuon']);
                $devices = LoanSchedule::lockDevices(self::deviceIds($id));
                $now = LoanTime::now();
                if ($request['ThoiGianTraDuKien'] <= $now) {
                    throw new DomainException('Thời gian trả dự kiến đã qua. Phiếu không thể được duyệt.');
                }
                Maintenance::guard(array_keys($devices));
                LoanSchedule::checkEligibility($devices, $request['ThoiGianMuon'], $now);
                LoanSchedule::checkOverlap(array_keys($devices), $request);
            } else {
                if ($reason === null) {
                    throw new DomainException('Vui lòng nhập lý do từ chối.');
                }
                $now = LoanTime::now();
            }
            self::query(
                'UPDATE phieumuon SET TrangThai = ?, MaNguoiXuLy = ?, ThoiGianXuLy = ?, LyDoTuChoi = ? WHERE MaPhieuMuon = ?',
                [$approve ? self::APPROVED : self::REJECTED, $actor, $now, $reason, $id]
            );
        });
    }

    public static function cancel(int $id, int $actor, ?int $owner, ?string $reason): void
    {
        self::transaction(static function () use ($id, $actor, $owner, $reason): void {
            $request = self::lock($id, $owner, [self::PENDING, self::APPROVED]);
            if ($owner === null && $reason === null) {
                throw new DomainException('Vui lòng nhập lý do hủy.');
            }
            if ($request['TrangThai'] === self::APPROVED) {
                LoanSchedule::lockDevices(self::deviceIds($id));
            }
            self::query(
                'UPDATE phieumuon SET TrangThai = ?, LyDoHuy = ?, MaNguoiHuy = ?, ThoiGianHuy = ? WHERE MaPhieuMuon = ?',
                [self::CANCELED, $reason, $actor, LoanTime::now(), $id]
            );
        });
    }

    public static function handover(int $id, int $actor, array $inspection): void
    {
        self::transaction(static function () use ($id, $actor, $inspection): void {
            $request = self::lock($id, null, [self::APPROVED]);
            self::requireActiveBorrower((int) $request['MaNguoiMuon']);
            $devices = LoanSchedule::lockDevices(self::deviceIds($id));
            self::matchInspection($devices, $inspection);
            $now = LoanTime::now();
            if ($now < $request['ThoiGianMuon'] || $now >= $request['ThoiGianTraDuKien']) {
                throw new DomainException('Chỉ có thể bàn giao trong khoảng thời gian mượn đã duyệt.');
            }
            Maintenance::guard(array_keys($devices));
            LoanSchedule::checkHandover($devices);
            foreach ($devices as $deviceId => $device) {
                self::query(
                    'UPDATE chitietphieumuon SET TinhTrangTruocMuon = ?, GhiChuBanGiao = ? WHERE MaPhieuMuon = ? AND MaThietBi = ?',
                    [$device['TinhTrang'], $inspection[$deviceId]['note'], $id, $deviceId]
                );
                self::setEquipmentStatus($deviceId, Equipment::BORROWED);
            }
            self::query(
                'UPDATE phieumuon SET TrangThai = ?, MaNguoiBanGiao = ?, ThoiGianBanGiao = ? WHERE MaPhieuMuon = ?',
                [self::HANDED, $actor, $now, $id]
            );
        });
    }

    public static function returnItems(int $id, int $actor, array $inspection): void
    {
        self::transaction(static function () use ($id, $actor, $inspection): void {
            self::lock($id, null, [self::HANDED]);
            $devices = LoanSchedule::lockDevices(self::deviceIds($id));
            self::matchInspection($devices, $inspection);
            LoanSchedule::checkReturn($devices, $id);
            foreach ($devices as $deviceId => $device) {
                $result = $inspection[$deviceId];
                if (!isset(self::RETURN_CONDITIONS[$result['condition']]) || ($result['condition'] === Equipment::DAMAGED && $result['note'] === null)) {
                    throw new DomainException('Vui lòng ghi kết quả kiểm tra và ghi chú hư hỏng cho từng thiết bị liên quan.');
                }
                self::query(
                    'UPDATE chitietphieumuon SET TinhTrangSauMuon = ?, GhiChuTra = ? WHERE MaPhieuMuon = ? AND MaThietBi = ?',
                    [$result['condition'], $result['note'], $id, $deviceId]
                );
                self::setEquipmentStatus($deviceId, $result['condition']);
                if ($result['condition'] === Equipment::DAMAGED) {
                    MaintenanceWorkflow::damagedReturn($id, $deviceId, $actor, $result['note']);
                }
            }
            self::query(
                'UPDATE phieumuon SET TrangThai = ?, MaNguoiNhanTra = ?, ThoiGianTraThucTe = ? WHERE MaPhieuMuon = ?',
                [self::RETURNED, $actor, LoanTime::now(), $id]
            );
        });
    }

    private static function lock(int $id, ?int $owner, array $states): array
    {
        $row = self::one(
            'SELECT * FROM phieumuon WHERE MaPhieuMuon = ?' . ($owner === null ? '' : ' AND MaNguoiMuon = ?') . ' FOR UPDATE',
            $owner === null ? [$id] : [$id, $owner]
        );
        if ($row === null || !in_array($row['TrangThai'], $states, true)) {
            throw new DomainException('Phiếu không tồn tại hoặc trạng thái hiện tại không cho phép thao tác này.');
        }

        return $row;
    }

    private static function deviceIds(int $id): array
    {
        return self::query('SELECT MaThietBi FROM chitietphieumuon WHERE MaPhieuMuon = ? ORDER BY MaThietBi FOR UPDATE', [$id])
            ->fetchAll(\PDO::FETCH_COLUMN);
    }

    private static function requireActiveBorrower(int $id): void
    {
        $row = self::one('SELECT TrangThai FROM nguoidung WHERE MaNguoiDung = ? FOR SHARE', [$id]);
        if ($row === null || (int) $row['TrangThai'] !== 1) {
            throw new DomainException('Tài khoản của người mượn không còn hoạt động.');
        }
    }

    private static function matchInspection(array $devices, array $inspection): void
    {
        if (count($devices) !== count($inspection) || array_diff_key($devices, $inspection) !== []) {
            throw new DomainException('Vui lòng ghi nhận đúng và đủ các thiết bị trong phiếu.');
        }
    }

    private static function setEquipmentStatus(int $id, string $status): void
    {
        self::query('UPDATE thietbi SET TinhTrang = ?, NgayCapNhat = CURRENT_TIMESTAMP WHERE MaThietBi = ?', [$status, $id]);
    }

    private static function expectedReturnColumn(): string
    {
        return "(SELECT MAX(p.ThoiGianTraDuKien) FROM chitietphieumuon c JOIN phieumuon p ON p.MaPhieuMuon = c.MaPhieuMuon
                 WHERE c.MaThietBi = t.MaThietBi AND p.TrangThai = 'DA_BAN_GIAO') AS TraDuKien";
    }
}
