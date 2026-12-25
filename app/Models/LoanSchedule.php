<?php

declare(strict_types=1);

namespace App\Models;

use DomainException;

final class LoanSchedule extends InventoryStore
{
    /** All workflows that grant, use or retire a reservation lock the device rows first. */
    public static function lockDevices(array $ids): array
    {
        if ($ids === []) {
            throw new DomainException('Phiếu phải có ít nhất một thiết bị.');
        }
        $devices = self::query(
            'SELECT MaThietBi, MaQuanLy, TinhTrang, ChoPhepMuon FROM thietbi
             WHERE MaThietBi IN (' . self::slots($ids) . ') ORDER BY MaThietBi FOR UPDATE',
            $ids
        )->fetchAll();
        if (count($devices) !== count($ids)) {
            throw new DomainException('Có thiết bị bị trùng hoặc không còn tồn tại.');
        }

        return array_column($devices, null, 'MaThietBi');
    }

    public static function checkEligibility(array $devices, string $start, string $now): void
    {
        $handovers = self::openHandovers(array_keys($devices));
        foreach ($devices as $id => $device) {
            $code = $device['MaQuanLy'];
            $status = $device['TinhTrang'];
            if ((int) $device['ChoPhepMuon'] !== 1 || !in_array($status, [Equipment::READY, Equipment::BORROWED], true)) {
                throw new DomainException("Thiết bị {$code} không đủ điều kiện mượn.");
            }

            $active = $handovers[$id] ?? [];
            if ($status === Equipment::READY && $active === []) {
                continue;
            }
            if ($status !== Equipment::BORROWED || count($active) !== 1) {
                throw new DomainException("Tình trạng thiết bị {$code} không khớp với phiếu đang bàn giao.");
            }
            if ($active[0]['ThoiGianTraDuKien'] < $now) {
                throw new DomainException("Thiết bị {$code} đang mượn quá hạn.");
            }
            if ($start < $active[0]['ThoiGianTraDuKien']) {
                throw new DomainException("Thời gian mượn thiết bị {$code} phải từ thời điểm trả dự kiến của phiếu hiện tại.");
            }
        }
    }

    public static function checkOverlap(array $ids, array $request): void
    {
        $match = self::one(
            'SELECT t.MaQuanLy, p.SoPhieuMuon FROM chitietphieumuon c
             JOIN phieumuon p ON p.MaPhieuMuon = c.MaPhieuMuon JOIN thietbi t ON t.MaThietBi = c.MaThietBi
             WHERE c.MaThietBi IN (' . self::slots($ids) . ')
               AND p.TrangThai IN (?, ?) AND p.MaPhieuMuon <> ?
               AND p.ThoiGianMuon < ? AND p.ThoiGianTraDuKien > ?
             LIMIT 1',
            [...$ids, Loan::APPROVED, Loan::HANDED, (int) $request['MaPhieuMuon'],
                $request['ThoiGianTraDuKien'], $request['ThoiGianMuon']]
        );
        if ($match !== null) {
            throw new DomainException('Thiết bị ' . $match['MaQuanLy'] . ' trùng lịch với phiếu ' . $match['SoPhieuMuon'] . '.');
        }
    }

    public static function checkHandover(array $devices): void
    {
        $handovers = self::openHandovers(array_keys($devices));
        foreach ($devices as $id => $device) {
            if ($device['TinhTrang'] !== Equipment::READY || (int) $device['ChoPhepMuon'] !== 1 || isset($handovers[$id])) {
                throw new DomainException('Thiết bị ' . $device['MaQuanLy'] . ' chưa thực sự sẵn sàng để bàn giao.');
            }
        }
    }

    public static function checkReturn(array $devices, int $loanId): void
    {
        $handovers = self::openHandovers(array_keys($devices));
        foreach ($devices as $id => $device) {
            $active = $handovers[$id] ?? [];
            if ($device['TinhTrang'] !== Equipment::BORROWED || count($active) !== 1 || (int) $active[0]['MaPhieuMuon'] !== $loanId) {
                throw new DomainException('Thiết bị ' . $device['MaQuanLy'] . ' không khớp với hồ sơ bàn giao của phiếu này.');
            }
        }
    }

    /** Used by equipment management after locking the equipment row. */
    public static function guardEquipment(int $id): void
    {
        $reserved = self::one(
            'SELECT p.SoPhieuMuon FROM chitietphieumuon c JOIN phieumuon p ON p.MaPhieuMuon = c.MaPhieuMuon
             WHERE c.MaThietBi = ? AND (p.TrangThai = ? OR (p.TrangThai = ? AND p.ThoiGianTraDuKien > CURRENT_TIMESTAMP))
             LIMIT 1',
            [$id, Loan::HANDED, Loan::APPROVED]
        );
        if ($reserved !== null) {
            throw new DomainException('Thiết bị đang được giữ cho phiếu ' . $reserved['SoPhieuMuon'] . '. Hãy xử lý phiếu trước khi đổi thông tin mượn hoặc ngừng sử dụng.');
        }
    }

    public static function slots(array $ids): string
    {
        return implode(', ', array_fill(0, count($ids), '?'));
    }

    private static function openHandovers(array $ids): array
    {
        $rows = self::query(
            'SELECT c.MaThietBi, p.MaPhieuMuon, p.ThoiGianTraDuKien FROM chitietphieumuon c
             JOIN phieumuon p ON p.MaPhieuMuon = c.MaPhieuMuon
             WHERE c.MaThietBi IN (' . self::slots($ids) . ') AND p.TrangThai = ?',
            [...$ids, Loan::HANDED]
        )->fetchAll();
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['MaThietBi']][] = $row;
        }

        return $grouped;
    }
}
