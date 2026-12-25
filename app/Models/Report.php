<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Support\LoanTime;
use App\Support\ReportFilters;

final class Report extends InventoryStore
{
    public const OVERDUE = "p.TrangThai = 'DA_BAN_GIAO' AND p.ThoiGianTraThucTe IS NULL AND p.ThoiGianTraDuKien < ?";
    private const DEVICE_JOIN = ' JOIN thietbi t ON t.MaThietBi = c.MaThietBi';
    private const LOAN_LINES = ' FROM phieumuon p JOIN chitietphieumuon c ON c.MaPhieuMuon = p.MaPhieuMuon' . self::DEVICE_JOIN;
    private const REPAIRS = ' FROM phieubaotri b JOIN thietbi t ON t.MaThietBi = b.MaThietBi';
    private const FINISHED = "b.TrangThai IN ('HOAN_THANH','KHONG_THE_SUA')";
    private const INTAKES = ' FROM phieunhap p JOIN chitietphieunhap c ON c.MaPhieuNhap = p.MaPhieuNhap';

    public static function data(string $type, array $filters, array $pages = [], bool $export = false): array
    {
        // A single consistent snapshot for totals, charts and tables on the same request.
        Database::connection()->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
        return self::transaction(static fn () => match ($type) {
            'equipment' => self::equipment($filters, $pages, $export),
            'intakes' => self::intakes($filters, $pages, $export),
            'loans' => self::loans($filters, $pages, $export),
            'overdue' => self::overdue($filters, $pages, $export),
            'maintenance', 'costs' => self::repairs($type, $filters, $pages, $export),
        });
    }

    private static function scope(array $filters, array $columns, ?string $date = null): array
    {
        $where = [];
        $args = [];
        foreach ($columns as $field => $column) {
            if (isset($filters[$field])) {
                $where[] = $column . ' = ?';
                $args[] = $filters[$field];
            }
        }
        if ($date !== null) {
            [$from, $end] = ReportFilters::range($filters);
            foreach ([' >= ?' => $from, ' < ?' => $end] as $operator => $bound) {
                if ($bound === null) {
                    continue;
                }
                $where[] = $date . $operator;
                $args[] = $bound;
            }
        }
        return [$where === [] ? '' : ' AND ' . implode(' AND ', $where), $args];
    }

    private static function table(string $title, array $cols, string $select, string $sql, array $args, string $order, int $page, bool $export): array
    {
        if ($export) {
            $result = ['rows' => self::query($select . $sql . ' ORDER BY ' . $order, $args)->fetchAll()];
        } else {
            // Wrap grouped and ungrouped queries alike so pagination counts result rows.
            $result = self::paginate('FROM (' . $select . $sql . ') report_rows', '*', $order, $args, $page);
        }
        return ['title' => $title, 'columns' => $cols] + $result;
    }

    private static function statusCounts(string $sql, array $args): array
    {
        return array_column(self::query($sql, $args)->fetchAll(), 'n', 'status');
    }

    private static function bars(string $title, array $rows, string $unit = 'Thiết bị'): array
    {
        return ['title' => $title, 'type' => 'bar', 'labels' => array_column($rows, 'label'), 'unit' => $unit,
            'series' => [['label' => $unit, 'data' => array_column($rows, 'n'), 'color' => '#285de0']]];
    }

    private static function equipment(array $filters, array $pages, bool $export): array
    {
        [$scope, $args] = self::scope($filters, ['category' => 't.MaLoai', 'room' => 't.MaPhong', 'status' => 't.TinhTrang']);
        $sql = ' FROM thietbi t WHERE 1=1' . $scope;
        $base = self::one("SELECT COUNT(*) n, SUM(t.TinhTrang <> 'NGUNG_SU_DUNG') active, SUM(t.NguyenGia) money" . $sql, $args);
        $counts = self::statusCounts('SELECT t.TinhTrang status, COUNT(*) n' . $sql . ' GROUP BY t.TinhTrang', $args);
        $metrics = ['Tổng số thiết bị' => (int) $base['n'], 'Chưa ngừng sử dụng' => (int) $base['active']];
        $columns = ['code' => 'Mã', 'label' => 'Tên', 'n' => 'Tổng số'];
        $select = ' COUNT(*) n';
        foreach (Equipment::STATUSES as $code => $status) {
            $metrics[$status['label']] = (int) ($counts[$code] ?? 0);
            $columns[$code] = $status['label'];
            $select .= ", SUM(t.TinhTrang = '$code') $code";
        }
        $metrics['Nguyên giá đã ghi nhận'] = $base['money'];
        $columns['money'] = 'Tổng nguyên giá (VNĐ)';
        $tables = [];
        $charts = [self::equipmentStatusChart($counts)];
        foreach ([
            'categories' => ['Thiết bị theo danh mục', 'loaithietbi', 'MaLoai', 'd.MaLoai', 'd.TenLoai'],
            'rooms' => ['Thiết bị theo phòng', 'phonghoc', 'MaPhong', 'd.KyHieuPhong', 'd.TenPhong'],
        ] as $id => [$title, $table, $ref, $code, $label]) {
            $group = " FROM thietbi t JOIN $table d ON d.$ref = t.$ref WHERE 1=1$scope GROUP BY d.$ref, $code, $label";
            $tables[$id] = self::table($title, $columns, "SELECT $code code, $label label,$select, SUM(t.NguyenGia) money",
                $group, $args, 'label, code', $pages[$id] ?? 1, $export);
            $charts[] = self::bars($title, self::query("SELECT $label label, COUNT(*) n" . $group . ' ORDER BY n DESC, label LIMIT 15', $args)->fetchAll());
        }
        return compact('metrics', 'tables', 'charts');
    }

    public static function equipmentStatusChart(array $counts): array
    {
        $colors = ['#0d8b6f', '#eb8a27', '#ba3749', '#783bb5', '#64748b'];
        $values = [];
        foreach (Equipment::STATUSES as $code => $status) {
            $values[] = (int) ($counts[$code] ?? 0);
        }
        return ['title' => 'Tình trạng vật lý thiết bị', 'type' => 'doughnut', 'labels' => array_column(Equipment::STATUSES, 'label'),
            'unit' => 'Thiết bị', 'series' => [['label' => 'Thiết bị', 'data' => $values, 'color' => $colors]]];
    }

    public static function funding(): array
    {
        return self::query("SELECT DISTINCT NguonKinhPhi FROM phieunhap WHERE TrangThai = 'DA_XAC_NHAN'
            AND NguonKinhPhi IS NOT NULL AND NguonKinhPhi <> '' ORDER BY NguonKinhPhi")->fetchAll(\PDO::FETCH_COLUMN);
    }

    private static function intakes(array $filters, array $pages, bool $export): array
    {
        [$scope, $args] = self::scope($filters, ['category' => 'c.MaLoai', 'funding' => 'p.NguonKinhPhi'], 'p.NgayNhap');
        $where = " WHERE p.TrangThai = 'DA_XAC_NHAN' AND c.MaThietBi IS NOT NULL" . $scope;
        $sql = self::INTAKES . $where;
        $base = self::one('SELECT COUNT(DISTINCT p.MaPhieuNhap) tickets, COUNT(*) n, SUM(c.DonGia) money' . $sql, $args);
        $metrics = ['Phiếu nhập đã xác nhận' => (int) $base['tickets'], 'Thiết bị nhập qua phiếu' => (int) $base['n'],
            'Tổng giá trị nhập' => $base['money']];
        $details = self::INTAKES . ' JOIN nguoidung u ON u.MaNguoiDung = p.MaNguoiLap' . $where
            . ' GROUP BY p.MaPhieuNhap, p.SoPhieu, p.NgayNhap, u.HoTen, p.NhaCungCap, p.NguonKinhPhi';
        $tables['receipts'] = self::table('Phiếu nhập đã xác nhận',
            ['code' => 'Số phiếu', 'date' => 'Ngày nhập', 'person' => 'Người lập', 'supplier' => 'Nhà cung cấp',
                'funding' => 'Nguồn kinh phí', 'n' => 'Thiết bị', 'money' => 'Giá trị (VNĐ)'],
            'SELECT p.SoPhieu code, p.NgayNhap date, u.HoTen person, p.NhaCungCap supplier, p.NguonKinhPhi funding, COUNT(*) n, SUM(c.DonGia) money',
            $details, $args, 'date DESC, code DESC', $pages['receipts'] ?? 1, $export);
        $groups = [
            'categories' => ['Thiết bị nhập theo danh mục', 'l.TenLoai', self::INTAKES . ' JOIN loaithietbi l ON l.MaLoai = c.MaLoai' . $where, 'l.MaLoai, l.TenLoai'],
            'funds' => ['Nhập theo nguồn kinh phí', "COALESCE(NULLIF(p.NguonKinhPhi, ''), 'Chưa ghi nhận')", $sql, 'p.NguonKinhPhi'],
            'months' => ['Giá trị nhập theo tháng', "DATE_FORMAT(p.NgayNhap, '%Y-%m')", $sql, 'label'],
        ];
        foreach ($groups as $id => [$title, $label, $source, $group]) {
            $select = "SELECT $label label, COUNT(*) n, SUM(c.DonGia) money";
            $source .= ' GROUP BY ' . $group;
            $tables[$id] = self::table($title, ['label' => 'Nhóm', 'n' => 'Thiết bị', 'money' => 'Giá trị (VNĐ)'],
                $select, $source, $args, 'label', $pages[$id] ?? 1, $export);
        }
        $charts = [self::bars('Thiết bị nhập theo danh mục', self::query('SELECT l.TenLoai label, COUNT(*) n' . $groups['categories'][2]
            . ' GROUP BY l.MaLoai, l.TenLoai ORDER BY n DESC, label LIMIT 15', $args)->fetchAll()),
            self::bars('Giá trị nhập theo tháng', self::query("SELECT DATE_FORMAT(p.NgayNhap, '%Y-%m') label, SUM(c.DonGia) n"
                . $sql . ' GROUP BY label ORDER BY label', $args)->fetchAll(), 'VNĐ')];
        return compact('metrics', 'charts', 'tables');
    }

    private static function loans(array $filters, array $pages, bool $export): array
    {
        $now = LoanTime::now();
        $deviceColumns = ['category' => 't.MaLoai', 'room' => 't.MaPhong'];
        [$devices, $deviceArgs] = self::scope($filters, $deviceColumns);
        [$scope, $args] = self::scope($filters, ['status' => 'p.TrangThai'], 'p.NgayDangKy');
        if ($devices !== '') {
            $scope .= ' AND EXISTS (SELECT 1 FROM chitietphieumuon c' . self::DEVICE_JOIN . ' WHERE c.MaPhieuMuon = p.MaPhieuMuon' . $devices . ')';
            $args = [...$args, ...$deviceArgs];
        }
        $sql = ' FROM phieumuon p WHERE 1=1' . $scope;
        $counts = self::statusCounts('SELECT p.TrangThai status, COUNT(*) n' . $sql . ' GROUP BY p.TrangThai', $args);
        $metrics = ['Tổng yêu cầu đăng ký' => array_sum($counts)];
        foreach (Loan::STATUSES as $code => $status) {
            $metrics[$status['label']] = (int) ($counts[$code] ?? 0);
        }
        $metrics['Phiếu đang quá hạn trong nhóm đăng ký'] = (int) self::query('SELECT COUNT(*)' . $sql . ' AND ' . self::OVERDUE,
            [...$args, $now])->fetchColumn();
        $events = self::loanEvents($filters);
        $metrics['Lượt thiết bị bàn giao'] = array_sum(array_column($events, 'handed'));
        $metrics['Lượt thiết bị trả'] = array_sum(array_column($events, 'returned'));
        $metrics['Phiếu trả muộn theo ngày trả'] = array_sum(array_column($events, 'late'));
        $tables = [];
        // Unit per row is a loan slip. The matched device count honors category and room together.
        $select = 'SELECT p.SoPhieuMuon code, u.HoTen person, p.NgayDangKy date, p.ThoiGianBanGiao handed_at,
            p.ThoiGianTraThucTe returned_at, p.ThoiGianTraDuKien due_at, p.TrangThai status,
            (SELECT COUNT(*) FROM chitietphieumuon c' . self::DEVICE_JOIN . ' WHERE c.MaPhieuMuon = p.MaPhieuMuon' . $devices . ') n';
        $tables['requests'] = self::table('Yêu cầu theo ngày đăng ký',
            ['code' => 'Số phiếu', 'person' => 'Giáo viên', 'date' => 'Ngày đăng ký', 'n' => 'Thiết bị trong phạm vi',
                'handed_at' => 'Bàn giao', 'returned_at' => 'Trả thực tế', 'due_at' => 'Hạn trả', 'status' => 'Trạng thái'],
            $select, ' FROM phieumuon p JOIN nguoidung u ON u.MaNguoiDung = p.MaNguoiMuon WHERE 1=1' . $scope,
            [...$deviceArgs, ...$args], 'date DESC, code DESC', $pages['requests'] ?? 1, $export);
        $eventPage = min($pages['events'] ?? 1, max(1, (int) ceil(count($events) / 10)));
        $tables['events'] = ['title' => 'Hoạt động thực tế theo tháng',
            'columns' => ['label' => 'Tháng', 'handed' => 'Lượt bàn giao', 'returned' => 'Lượt trả', 'late' => 'Phiếu trả muộn'],
            'rows' => $export ? $events : array_slice($events, ($eventPage - 1) * 10, 10),
            'total' => count($events), 'page' => $eventPage, 'pages' => max(1, (int) ceil(count($events) / 10))];
        [$eventScope, $eventArgs] = self::scope($filters, $deviceColumns + ['status' => 'p.TrangThai'], 'p.ThoiGianBanGiao');
        foreach ([
            'devices' => ['Thiết bị có nhiều lượt bàn giao', 't.MaQuanLy', 't.TenThietBi', '', 't.MaThietBi, t.MaQuanLy, t.TenThietBi'],
            'teachers' => ['Lượt bàn giao theo giáo viên', 'u.TenDangNhap', 'u.HoTen',
                ' JOIN nguoidung u ON u.MaNguoiDung = p.MaNguoiMuon', 'u.MaNguoiDung, u.TenDangNhap, u.HoTen'],
            'categories' => ['Lượt bàn giao theo danh mục', 'l.MaLoai', 'l.TenLoai',
                ' JOIN loaithietbi l ON l.MaLoai = t.MaLoai', 'l.MaLoai, l.TenLoai'],
        ] as $id => [$title, $code, $label, $join, $group]) {
            $tables[$id] = self::table($title, ['code' => 'Mã / tài khoản', 'label' => 'Tên', 'n' => 'Lượt thiết bị'],
                "SELECT $code code, $label label, COUNT(*) n", self::LOAN_LINES . $join . ' WHERE p.ThoiGianBanGiao IS NOT NULL'
                . $eventScope . ' GROUP BY ' . $group, $eventArgs, 'n DESC, code', $pages[$id] ?? 1, $export);
        }
        $charts = [self::loanChart($events)];
        return compact('metrics', 'tables', 'charts');
    }

    public static function loanEvents(array $filters): array
    {
        $parts = [];
        $args = [];
        foreach (['ThoiGianBanGiao' => ['COUNT(*)', '0', '0'], 'ThoiGianTraThucTe' =>
            ['0', 'COUNT(*)', 'COUNT(DISTINCT CASE WHEN p.ThoiGianTraThucTe > p.ThoiGianTraDuKien THEN p.MaPhieuMuon END)']] as $event => [$handed, $returned, $late]) {
            [$scope, $params] = self::scope($filters, ['category' => 't.MaLoai', 'room' => 't.MaPhong', 'status' => 'p.TrangThai'], 'p.' . $event);
            $parts[] = "SELECT DATE_FORMAT(p.$event, '%Y-%m') label, $handed handed, $returned returned, $late late"
                . self::LOAN_LINES . " WHERE p.$event IS NOT NULL" . $scope . ' GROUP BY label';
            $args = [...$args, ...$params];
        }
        return self::query('SELECT label, SUM(handed) handed, SUM(returned) returned, SUM(late) late FROM (' .
            implode(' UNION ALL ', $parts) . ') events GROUP BY label ORDER BY label', $args)->fetchAll();
    }

    public static function loanChart(array $rows): array
    {
        return ['title' => 'Bàn giao và trả thiết bị theo tháng', 'type' => 'line', 'unit' => 'Lượt thiết bị',
            'labels' => array_column($rows, 'label'), 'series' => [
                ['label' => 'Bàn giao', 'data' => array_column($rows, 'handed'), 'color' => '#285de0'],
                ['label' => 'Trả', 'data' => array_column($rows, 'returned'), 'color' => '#0d8b6f'],
            ]];
    }

    private static function overdue(array $filters, array $pages, bool $export): array
    {
        [$scope, $args] = self::scope($filters, ['category' => 't.MaLoai', 'room' => 't.MaPhong']);
        $now = LoanTime::now();
        $args = [$now, ...$args];
        $sql = self::LOAN_LINES . ' JOIN nguoidung u ON u.MaNguoiDung = p.MaNguoiMuon WHERE ' . self::OVERDUE . $scope;
        $counts = self::one('SELECT COUNT(DISTINCT p.MaPhieuMuon) tickets, COUNT(DISTINCT t.MaThietBi) devices' . $sql, $args);
        $metrics = ['Phiếu đang quá hạn' => (int) $counts['tickets'], 'Thiết bị đang quá hạn' => (int) $counts['devices']];
        $tables['items'] = self::table('Thiết bị đang quá hạn', ['code' => 'Số phiếu', 'person' => 'Người mượn', 'group_name' => 'Tổ chuyên môn',
            'device' => 'Mã thiết bị', 'label' => 'Tên thiết bị', 'handed_at' => 'Bàn giao', 'due_at' => 'Hạn trả', 'delay' => 'Thời gian quá hạn', 'status' => 'Trạng thái'],
            "SELECT p.SoPhieuMuon code, u.HoTen person, u.ToChuyenMon group_name, t.MaQuanLy device, t.TenThietBi label, p.ThoiGianBanGiao handed_at,
                p.ThoiGianTraDuKien due_at, TIMESTAMPDIFF(MINUTE, p.ThoiGianTraDuKien, ?) delay, 'Quá hạn' status",
            $sql, [$now, ...$args], 'due_at, code, device', $pages['items'] ?? 1, $export);
        $charts = [self::bars('Thiết bị quá hạn theo phòng', self::query('SELECT r.TenPhong label, COUNT(DISTINCT t.MaThietBi) n'
            . self::LOAN_LINES . ' JOIN phonghoc r ON r.MaPhong = t.MaPhong WHERE ' . self::OVERDUE . $scope
            . ' GROUP BY r.MaPhong, r.TenPhong ORDER BY n DESC, label LIMIT 15', $args)->fetchAll())];
        return compact('metrics', 'tables', 'charts');
    }

    private static function repairs(string $type, array $filters, array $pages, bool $export): array
    {
        $dimensions = ['category' => 't.MaLoai', 'room' => 't.MaPhong', 'status' => 'b.TrangThai'];
        [$reported, $reportArgs] = self::scope($filters, $dimensions, 'b.NgayBaoCao');
        [$ended, $costArgs] = self::scope($filters, $dimensions, 'b.NgayHoanThanh');
        [$all, $allArgs] = self::scope($filters, $dimensions);
        $completed = ' WHERE ' . self::FINISHED . ' AND b.NgayHoanThanh IS NOT NULL' . $ended;
        $reports = ' WHERE 1=1' . $reported;
        $costs = self::one('SELECT COUNT(*) n, SUM(b.ChiPhi) money, COUNT(*) - COUNT(b.ChiPhi) unknown'
            . self::REPAIRS . $completed, $costArgs);
        $missing = (int) self::query('SELECT COUNT(*)' . self::REPAIRS . ' WHERE ' . self::FINISHED . ' AND b.NgayHoanThanh IS NULL' . $all,
            $allArgs)->fetchColumn();
        $metrics = [];
        if ($type === 'maintenance') {
            $counts = self::statusCounts('SELECT b.TrangThai status, COUNT(*) n' . self::REPAIRS . $reports . ' GROUP BY b.TrangThai', $reportArgs);
            $metrics['Tổng yêu cầu báo hỏng'] = array_sum($counts);
            foreach (Maintenance::STATUSES as $code => $status) {
                $metrics[$status['label']] = (int) ($counts[$code] ?? 0);
            }
        }
        $metrics += ['Phiếu kết thúc trong kỳ' => (int) $costs['n'], 'Tổng chi phí đã ghi nhận' => $costs['money'],
            'Phiếu chưa xác định chi phí' => (int) $costs['unknown'], 'Phiếu thiếu ngày kết thúc (mọi kỳ)' => $missing];
        $tables = [];
        $columns = ['request' => 'Mã yêu cầu', 'code' => 'Số phiếu BT', 'device' => 'Mã thiết bị', 'label' => 'Tên thiết bị',
            'damage' => 'Hư hỏng', 'date' => 'Ngày báo cáo', 'started_at' => 'Bắt đầu sửa', 'finished_at' => 'Kết thúc',
            'vendor' => 'Đơn vị', 'money' => 'Chi phí (VNĐ)', 'result' => 'Kết quả', 'status' => 'Trạng thái'];
        $select = 'SELECT b.SoYeuCau request, b.SoPhieuBaoTri code, t.MaQuanLy device, t.TenThietBi label, b.NoiDungHuHong damage,
            b.NgayBaoCao date, b.NgayBatDauSua started_at, b.NgayHoanThanh finished_at, b.DonViSuaChua vendor,
            b.ChiPhi money, b.KetQuaSuaChua result, b.TrangThai status';
        $tables['tickets'] = self::table($type === 'costs' ? 'Phiếu kết thúc có ngày xác nhận' : 'Yêu cầu theo ngày báo cáo',
            $columns, $select, self::REPAIRS . ($type === 'costs' ? $completed : $reports), $type === 'costs' ? $costArgs : $reportArgs,
            ($type === 'costs' ? 'finished_at' : 'date') . ' DESC, request', $pages['tickets'] ?? 1, $export);
        if ($type === 'costs' && $missing > 0) {
            $tables['missing'] = self::table('Hồ sơ thiếu ngày kết thúc (mọi kỳ)', $columns, $select, self::REPAIRS
                . ' WHERE ' . self::FINISHED . ' AND b.NgayHoanThanh IS NULL' . $all, $allArgs, 'date DESC, request', $pages['missing'] ?? 1, $export);
        }
        if ($type === 'maintenance') {
            $tables['frequency'] = self::table('Số lần lập phiếu sửa chữa theo thiết bị',
                ['code' => 'Mã thiết bị', 'label' => 'Tên thiết bị', 'n' => 'Số lần sửa'],
                'SELECT t.MaQuanLy code, t.TenThietBi label, COUNT(*) n',
                self::REPAIRS . $reports . ' AND b.SoPhieuBaoTri IS NOT NULL GROUP BY t.MaThietBi, t.MaQuanLy, t.TenThietBi',
                $reportArgs, 'n DESC, code', $pages['frequency'] ?? 1, $export);
        }
        foreach ([
            'devices' => ['Chi phí theo thiết bị', 't.MaQuanLy', 't.TenThietBi', '', 't.MaThietBi, t.MaQuanLy, t.TenThietBi'],
            'categories' => ['Chi phí theo danh mục', 'l.MaLoai', 'l.TenLoai', ' JOIN loaithietbi l ON l.MaLoai = t.MaLoai', 'l.MaLoai, l.TenLoai'],
            'rooms' => ['Chi phí theo phòng', 'r.KyHieuPhong', 'r.TenPhong', ' JOIN phonghoc r ON r.MaPhong = t.MaPhong', 'r.MaPhong, r.KyHieuPhong, r.TenPhong'],
        ] as $id => [$title, $code, $label, $join, $group]) {
            $tables[$id] = self::table($title, ['code' => 'Mã', 'label' => 'Tên', 'n' => 'Phiếu', 'unknown' => 'Chưa xác định', 'money' => 'Chi phí (VNĐ)'],
                "SELECT $code code, $label label, COUNT(*) n, COUNT(*) - COUNT(b.ChiPhi) unknown, SUM(b.ChiPhi) money",
                self::REPAIRS . $join . $completed . ' GROUP BY ' . $group, $costArgs, 'money DESC, code', $pages[$id] ?? 1, $export);
        }
        $charts = [self::costChart($filters)];
        return compact('metrics', 'tables', 'charts');
    }

    public static function costChart(array $filters): array
    {
        [$scope, $args] = self::scope($filters, ['category' => 't.MaLoai', 'room' => 't.MaPhong', 'status' => 'b.TrangThai'], 'b.NgayHoanThanh');
        $rows = self::query("SELECT DATE_FORMAT(b.NgayHoanThanh, '%Y-%m') label, SUM(b.ChiPhi) n" . self::REPAIRS
            . ' WHERE ' . self::FINISHED . ' AND b.NgayHoanThanh IS NOT NULL AND b.ChiPhi IS NOT NULL' . $scope
            . ' GROUP BY label ORDER BY label', $args)->fetchAll();
        return self::bars('Chi phí sửa chữa theo tháng kết thúc', $rows, 'VNĐ');
    }
}
