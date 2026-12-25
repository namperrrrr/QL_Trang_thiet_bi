<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\InventoryPage;
use DomainException;

final class Maintenance extends InventoryStore
{
    public const PENDING = 'CHO_TIEP_NHAN';
    public const ACCEPTED = 'DA_TIEP_NHAN';
    public const REPAIR = 'DANG_SUA_CHUA';
    public const DONE = 'HOAN_THANH';
    public const FAILED = 'KHONG_THE_SUA';
    public const REJECTED = 'TU_CHOI';
    public const STATUSES = [
        self::PENDING => ['label' => 'Chờ tiếp nhận', 'tone' => 'amber'],
        self::ACCEPTED => ['label' => 'Đã tiếp nhận', 'tone' => 'blue'],
        self::REPAIR => ['label' => 'Đang sửa chữa', 'tone' => 'purple'],
        self::DONE => ['label' => 'Hoàn thành', 'tone' => 'green'],
        self::FAILED => ['label' => 'Không thể sửa chữa', 'tone' => 'red'],
        self::REJECTED => ['label' => 'Từ chối', 'tone' => 'gray'],
    ];

    private const JOIN = ' FROM phieubaotri b JOIN thietbi t ON t.MaThietBi = b.MaThietBi
        JOIN phonghoc p ON p.MaPhong = t.MaPhong JOIN nguoidung u ON u.MaNguoiDung = b.MaNguoiBaoCao
        LEFT JOIN nguoidung x ON x.MaNguoiDung = b.MaNguoiXuLy ';
    private const SUMMARY = 'b.MaBaoTri, b.SoYeuCau, b.SoPhieuBaoTri, b.TrangThai, b.NgayBaoCao, b.NoiDungHuHong,
        b.MaThietBi, t.MaQuanLy, t.TenThietBi, t.TinhTrang, p.TenPhong, u.HoTen AS NguoiBaoCao, x.HoTen AS NguoiXuLy';
    private const WORK = ', b.NgayBatDauSua, b.NgayHoanThanh, b.KetQuaSuaChua, b.DonViSuaChua, b.NoiDungXuLy, b.ChiPhi';

    public static function search(string $mode, ?int $owner, array $filters, int $page): array
    {
        $where = [];
        $params = [];
        if ($owner !== null) {
            $where[] = 'b.MaNguoiBaoCao = ?';
            $params[] = $owner;
        }
        if ($mode === 'maintenance-tickets') {
            $where[] = 'b.SoPhieuBaoTri IS NOT NULL';
        } elseif ($mode === 'maintenance-history') {
            $where[] = "b.TrangThai IN ('HOAN_THANH','KHONG_THE_SUA','TU_CHOI')";
        }
        if ($filters['q'] !== '') {
            $where[] = "(b.SoYeuCau LIKE ? ESCAPE '!' OR b.SoPhieuBaoTri LIKE ? ESCAPE '!' OR t.MaQuanLy LIKE ? ESCAPE '!'
                OR t.TenThietBi LIKE ? ESCAPE '!' OR u.HoTen LIKE ? ESCAPE '!')";
            $params = [...$params, ...array_fill(0, 5, self::keyword($filters['q']))];
        }
        foreach (['status' => 'b.TrangThai = ?', 'room' => 't.MaPhong = ?', 'device' => 'b.MaThietBi = ?',
            'from' => 'b.NgayBaoCao >= ?', 'to' => 'b.NgayBaoCao <= ?'] as $key => $condition) {
            $value = $filters[$key] ?? null;
            if ($value !== null && $value !== '') {
                $where[] = $condition;
                $params[] = $key === 'to' ? $value . ' 23:59:59' : $value;
            }
        }
        return self::paginate(self::JOIN . ($where ? ' WHERE ' . implode(' AND ', $where) : ''),
            self::SUMMARY . ($owner === null ? self::WORK : ''), 'b.MaBaoTri DESC', $params, $page);
    }

    public static function find(int $id, ?int $owner): ?array
    {
        $fields = self::SUMMARY . ', b.NguonBaoCao, b.GhiChu, b.NgayTiepNhan, b.NgayBatDauSua, b.NgayHoanThanh,
            b.NgayCapNhat, b.NoiDungXuLy, b.KetQuaSuaChua, b.LyDoTuChoi';
        $joins = self::JOIN;
        if ($owner === null) {
            $fields .= ', b.DonViSuaChua, b.ChiPhi, b.KetQuaKiemTra, b.GhiChuKyThuat,
                z.HoTen AS NguoiXacNhan, m.SoPhieuMuon, m.MaPhieuMuon, c.GhiChuTra, m.ThoiGianTraThucTe, n.HoTen AS NguoiNhanTra';
            $joins .= ' LEFT JOIN nguoidung z ON z.MaNguoiDung = b.MaNguoiXacNhan
                LEFT JOIN chitietphieumuon c ON c.MaChiTiet = b.MaChiTietPhieuMuon
                LEFT JOIN phieumuon m ON m.MaPhieuMuon = c.MaPhieuMuon
                LEFT JOIN nguoidung n ON n.MaNguoiDung = m.MaNguoiNhanTra';
        }
        return self::one('SELECT ' . $fields . $joins . ' WHERE b.MaBaoTri = ?'
            . ($owner === null ? '' : ' AND b.MaNguoiBaoCao = ?'), $owner === null ? [$id] : [$id, $owner]);
    }

    public static function overview(?int $owner): array
    {
        $scope = $owner === null ? '' : ' WHERE b.MaNguoiBaoCao = ?';
        $params = $owner === null ? [] : [$owner];
        $rows = self::query('SELECT b.TrangThai, COUNT(*) n FROM phieubaotri b' . $scope . ' GROUP BY b.TrangThai', $params)->fetchAll();
        $counts = array_column($rows, 'n', 'TrangThai');
        $metrics = [];
        foreach (self::STATUSES as $code => $status) {
            if ($code !== self::REJECTED) {
                $metrics[$code] = $status + ['count' => $counts[$code] ?? 0];
            }
        }
        if ($owner === null) {
            $sum = self::query('SELECT COALESCE(SUM(ChiPhi), 0) FROM phieubaotri')->fetchColumn();
            $metrics['cost'] = ['label' => 'Tổng chi phí đã ghi nhận', 'count' => InventoryPage::money((string) $sum), 'tone' => 'navy'];
        }
        return $metrics;
    }

    public static function recent(?int $owner): array
    {
        return self::query('SELECT ' . self::SUMMARY . self::JOIN . ($owner === null ? '' : ' WHERE b.MaNguoiBaoCao = ?')
            . ' ORDER BY b.MaBaoTri DESC LIMIT 5', $owner === null ? [] : [$owner])->fetchAll();
    }

    /** Called after the physical device rows are locked. */
    public static function guard(array $ids): void
    {
        $row = self::one('SELECT SoYeuCau FROM phieubaotri WHERE ThietBiDangXuLy IN ('
            . LoanSchedule::slots($ids) . ') LIMIT 1 FOR UPDATE', $ids);
        if ($row !== null) {
            throw new DomainException('Thiết bị có yêu cầu bảo trì đang xử lý ' . $row['SoYeuCau'] . '.');
        }
    }
}
