<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\LoanTime;
use DomainException;

final class MaintenanceWorkflow extends InventoryStore
{
    public static function report(int $deviceId, int $actor, string $damage, ?string $note): int
    {
        return self::transaction(static function () use ($deviceId, $actor, $damage, $note): int {
            $device = LoanSchedule::lockDevices([$deviceId])[$deviceId];
            if ($device['TinhTrang'] === Equipment::STOPPED) {
                throw new DomainException('Thiết bị đã ngừng sử dụng.');
            }
            Maintenance::guard([$deviceId]);
            return self::create($deviceId, $actor, $damage, $note, null);
        });
    }

    /** Called inside the return transaction, after locking its detail and equipment rows. */
    public static function damagedReturn(int $loan, int $device, int $actor, string $damage): void
    {
        $line = (int) self::query('SELECT MaChiTiet FROM chitietphieumuon WHERE MaPhieuMuon = ? AND MaThietBi = ?',
            [$loan, $device])->fetchColumn();
        $active = self::one('SELECT MaBaoTri, MaChiTietPhieuMuon FROM phieubaotri WHERE ThietBiDangXuLy = ? FOR UPDATE', [$device]);
        if ($active === null) {
            self::create($device, $actor, $damage, null, $line);
        } elseif ($active['MaChiTietPhieuMuon'] === null) {
            self::query('UPDATE phieubaotri SET MaChiTietPhieuMuon = ? WHERE MaBaoTri = ?', [$line, $active['MaBaoTri']]);
        } elseif ((int) $active['MaChiTietPhieuMuon'] !== $line) {
            throw new DomainException('Yêu cầu hiện có đã liên kết với một lần trả khác. Vui lòng kiểm tra lịch sử thiết bị.');
        }
    }

    private static function create(int $device, int $actor, string $damage, ?string $note, ?int $line): int
    {
        return self::insert('INSERT INTO phieubaotri
            (SoYeuCau, MaThietBi, MaNguoiBaoCao, NoiDungHuHong, GhiChu, MaChiTietPhieuMuon, NguonBaoCao)
            VALUES (?, ?, ?, ?, ?, ?, ?)',
            [self::number('YC'), $device, $actor, $damage, $note, $line, $line === null ? 'TRUC_TIEP' : 'TRA_MUON']);
    }

    private static function number(string $prefix): string
    {
        return $prefix . '-' . substr(str_replace('-', '', LoanTime::now()), 0, 8) . '-' . strtoupper(bin2hex(random_bytes(8)));
    }

    public static function process(int $id, int $deviceId, int $actor, string $action, array $data): void
    {
        self::transaction(static function () use ($id, $deviceId, $actor, $action, $data): void {
            $device = LoanSchedule::lockDevices([$deviceId])[$deviceId];
            $row = self::one('SELECT * FROM phieubaotri WHERE MaBaoTri = ? AND MaThietBi = ? FOR UPDATE', [$id, $deviceId]);
            $required = match ($action) {
                'accept', 'reject' => Maintenance::PENDING,
                'start' => Maintenance::ACCEPTED,
                'progress', 'finish' => Maintenance::REPAIR,
            };
            if (($row['TrangThai'] ?? null) !== $required) {
                throw new DomainException('Trạng thái hiện tại của yêu cầu không cho phép thao tác này.');
            }
            $now = LoanTime::now();
            if ($action === 'reject') {
                self::query('UPDATE phieubaotri SET TrangThai = ?, MaNguoiXuLy = ?, LyDoTuChoi = ? WHERE MaBaoTri = ?',
                    [Maintenance::REJECTED, $actor, $data['reason'], $id]);
                return;
            }
            if (in_array($action, ['accept', 'start'], true) && self::one(
                'SELECT p.SoPhieuMuon FROM chitietphieumuon c JOIN phieumuon p ON p.MaPhieuMuon = c.MaPhieuMuon
                 WHERE c.MaThietBi = ? AND p.TrangThai = ? LIMIT 1', [$deviceId, Loan::HANDED]
            ) !== null) {
                throw new DomainException('Thiết bị đang được mượn. Cần xác nhận trả trước khi tiếp nhận hoặc bắt đầu sửa.');
            }
            if ($action === 'accept') {
                if (!in_array($device['TinhTrang'], Equipment::MANUAL_STATUSES, true)) {
                    throw new DomainException('Chỉ có thể tiếp nhận khi thiết bị đã ở trường và còn sử dụng.');
                }
                self::query('UPDATE phieubaotri SET TrangThai = ?, MaNguoiXuLy = ?, NgayTiepNhan = ? WHERE MaBaoTri = ?',
                    [Maintenance::ACCEPTED, $actor, $now, $id]);
                self::setStatus($deviceId, Equipment::DAMAGED);
                return;
            }
            if ($action === 'start') {
                if ($device['TinhTrang'] !== Equipment::DAMAGED) {
                    throw new DomainException('Thiết bị phải ở trạng thái hư hỏng trước khi lập phiếu.');
                }
                $start = self::eventTime($data['time'], $row['NgayTiepNhan'], $now);
                self::query('UPDATE phieubaotri SET TrangThai = ?, SoPhieuBaoTri = ?, NgayBatDauSua = ?,
                    DonViSuaChua = ?, ChiPhi = ?, GhiChuKyThuat = ? WHERE MaBaoTri = ?',
                    [Maintenance::REPAIR, self::number('BT'), $start, $data['vendor'], $data['cost'], $data['technical'], $id]);
                self::setStatus($deviceId, Equipment::REPAIRING);
                return;
            }
            if ($device['TinhTrang'] !== Equipment::REPAIRING) {
                throw new DomainException('Tình trạng thiết bị không khớp với phiếu sửa chữa.');
            }
            if ($action === 'progress') {
                self::query('UPDATE phieubaotri SET NoiDungXuLy = ?, DonViSuaChua = ?, ChiPhi = ?,
                    GhiChuKyThuat = ?, KetQuaKiemTra = ? WHERE MaBaoTri = ?',
                    [$data['progress'], $data['vendor'], $data['cost'], $data['technical'], $data['inspection'], $id]);
                return;
            }
            $end = self::eventTime($data['time'], $row['NgayBatDauSua'], $now);
            self::query('UPDATE phieubaotri SET TrangThai = ?, KetQuaSuaChua = ?, ChiPhi = ?, NgayHoanThanh = ?,
                MaNguoiXacNhan = ? WHERE MaBaoTri = ?', [$data['outcome'], $data['result'], $data['cost'], $end, $actor, $id]);
            self::setStatus($deviceId, $data['outcome'] === Maintenance::DONE ? Equipment::READY : Equipment::DAMAGED);
        });
    }

    private static function eventTime(?string $time, string $earliest, string $now): string
    {
        $time ??= $now;
        if ($time < $earliest || $time > $now) {
            throw new DomainException('Thời gian phải từ bước xử lý trước đến thời điểm hiện tại.');
        }
        return $time;
    }

    private static function setStatus(int $id, string $status): void
    {
        self::query('UPDATE thietbi SET TinhTrang = ? WHERE MaThietBi = ?', [$status, $id]);
    }
}
