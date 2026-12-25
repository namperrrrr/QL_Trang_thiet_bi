<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\LoanTime;
use App\Support\ReportFilters;
use DateTimeImmutable;

final class ReportDashboard extends InventoryStore
{
    public static function data(?int $owner): array
    {
        $now = LoanTime::now();
        $top = $owner === null ? self::school($now) : self::personal($owner);
        $scope = $owner === null ? '' : ' AND p.MaNguoiMuon = ?';
        $args = $owner === null ? [] : [$owner];
        $loanItems = self::query('SELECT p.MaPhieuMuon, p.SoPhieuMuon, p.ThoiGianTraDuKien, t.MaQuanLy, t.TenThietBi, u.HoTen
            FROM phieumuon p JOIN chitietphieumuon c ON c.MaPhieuMuon = p.MaPhieuMuon
            JOIN thietbi t ON t.MaThietBi = c.MaThietBi JOIN nguoidung u ON u.MaNguoiDung = p.MaNguoiMuon
            WHERE ' . ($owner === null ? Report::OVERDUE : "p.TrangThai = 'DA_BAN_GIAO' AND p.ThoiGianTraThucTe IS NULL") . $scope
            . ' ORDER BY p.ThoiGianTraDuKien, p.MaPhieuMuon, t.MaQuanLy LIMIT 5', $owner === null ? [$now] : $args)->fetchAll();
        return $top + [
            'manager' => $owner === null, 'now' => $now, 'loanItems' => $loanItems, 'maintenanceRecent' => Maintenance::recent($owner),
            'loanRecent' => self::query('SELECT p.MaPhieuMuon, p.SoPhieuMuon, p.NgayDangKy, p.TrangThai, u.HoTen
                FROM phieumuon p JOIN nguoidung u ON u.MaNguoiDung = p.MaNguoiMuon WHERE 1=1' . $scope
                . ' ORDER BY p.NgayDangKy DESC, p.MaPhieuMuon DESC LIMIT 5', $args)->fetchAll(),
        ];
    }

    private static function school(string $now): array
    {
        $date = new DateTimeImmutable($now);
        $filters = ['from' => $date->modify('first day of this month')->modify('-11 months')->format('Y-m-d'), 'to' => $date->format('Y-m-d')];
        [$from, $end] = ReportFilters::range($filters);
        $counts = array_column(Equipment::metrics(), 'count', 'label');
        $states = [];
        foreach (Equipment::STATUSES as $code => $status) {
            $states[$code] = $counts[$status['label']];
        }
        $devices = $counts['Tổng thiết bị'];
        $metrics = ['Tổng thiết bị đã đăng ký' => $devices, 'Đang quản lý' => $devices - $states[Equipment::STOPPED]] + $counts;
        unset($metrics['Tổng thiết bị']);
        $metrics += [
            'Yêu cầu mượn chờ duyệt' => (int) self::query("SELECT COUNT(*) FROM phieumuon WHERE TrangThai = 'CHO_DUYET'")->fetchColumn(),
            'Thiết bị đang quá hạn' => (int) self::query('SELECT COUNT(DISTINCT c.MaThietBi) FROM phieumuon p
                JOIN chitietphieumuon c ON c.MaPhieuMuon = p.MaPhieuMuon WHERE ' . Report::OVERDUE, [$now])->fetchColumn(),
            'Yêu cầu sửa chữa chờ tiếp nhận' => (int) self::query("SELECT COUNT(*) FROM phieubaotri WHERE TrangThai = 'CHO_TIEP_NHAN'")->fetchColumn(),
            'Chi phí sửa chữa trong kỳ' => self::query("SELECT SUM(ChiPhi) FROM phieubaotri WHERE TrangThai IN ('HOAN_THANH','KHONG_THE_SUA')
                AND NgayHoanThanh >= ? AND NgayHoanThanh < ?", [$from, $end])->fetchColumn(),
        ];
        $categories = self::query('SELECT l.TenLoai label, COUNT(*) n FROM thietbi t JOIN loaithietbi l ON l.MaLoai = t.MaLoai
            GROUP BY l.MaLoai, l.TenLoai ORDER BY n DESC, label LIMIT 15')->fetchAll();
        $charts = [Report::equipmentStatusChart($states),
            ['title' => 'Thiết bị theo danh mục', 'type' => 'bar', 'labels' => array_column($categories, 'label'), 'unit' => 'Thiết bị',
                'series' => [['label' => 'Thiết bị', 'data' => array_column($categories, 'n'), 'color' => '#285de0']]],
            Report::loanChart(Report::loanEvents($filters)), Report::costChart($filters)];
        return ['metrics' => $metrics, 'charts' => $charts, 'period' => ReportFilters::period($filters)];
    }

    private static function personal(int $owner): array
    {
        $metrics = [
            'Yêu cầu mượn của tôi' => (int) self::query('SELECT COUNT(*) FROM phieumuon WHERE MaNguoiMuon = ?', [$owner])->fetchColumn(),
            'Yêu cầu mượn chờ duyệt' => (int) self::query("SELECT COUNT(*) FROM phieumuon WHERE MaNguoiMuon = ? AND TrangThai = 'CHO_DUYET'", [$owner])->fetchColumn(),
            'Thiết bị tôi đang mượn' => (int) self::query("SELECT COUNT(DISTINCT c.MaThietBi) FROM phieumuon p
                JOIN chitietphieumuon c ON c.MaPhieuMuon = p.MaPhieuMuon
                WHERE p.MaNguoiMuon = ? AND p.TrangThai = 'DA_BAN_GIAO' AND p.ThoiGianTraThucTe IS NULL", [$owner])->fetchColumn(),
            'Báo hỏng của tôi' => (int) self::query('SELECT COUNT(*) FROM phieubaotri WHERE MaNguoiBaoCao = ?', [$owner])->fetchColumn(),
        ];
        return ['metrics' => $metrics, 'charts' => []];
    }
}
