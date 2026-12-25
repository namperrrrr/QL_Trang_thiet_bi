<?php

declare(strict_types=1);

namespace App\Models;

use DomainException;

final class Equipment extends InventoryStore
{
    public const READY = 'SAN_SANG';
    public const BORROWED = 'DANG_MUON';
    public const DAMAGED = 'HU_HONG';
    public const REPAIRING = 'DANG_SUA_CHUA';
    public const STOPPED = 'NGUNG_SU_DUNG';
    public const MANUAL_STATUSES = [self::READY, self::DAMAGED];
    public const STATUSES = [
        self::READY => ['label' => 'Sẵn sàng', 'tone' => 'green', 'color' => '#0d8b6f', 'icon' => 'bi-check-circle'],
        self::BORROWED => ['label' => 'Đang mượn', 'tone' => 'blue', 'color' => '#285de0', 'icon' => 'bi-arrow-left-right'],
        self::DAMAGED => ['label' => 'Hư hỏng', 'tone' => 'red', 'color' => '#ba3749', 'icon' => 'bi-exclamation-circle'],
        self::REPAIRING => ['label' => 'Đang sửa chữa', 'tone' => 'amber', 'color' => '#bd6b10', 'icon' => 'bi-tools'],
        self::STOPPED => ['label' => 'Ngừng sử dụng', 'tone' => 'gray', 'color' => '#64748b', 'icon' => 'bi-slash-circle'],
    ];

    private const JOIN = 'FROM thietbi t JOIN loaithietbi l ON l.MaLoai = t.MaLoai JOIN phonghoc p ON p.MaPhong = t.MaPhong';
    private const SUMMARY = 't.MaThietBi, t.MaQuanLy, t.TenThietBi, t.TinhTrang, t.HinhAnh, l.TenLoai, p.KyHieuPhong, p.TenPhong';

    public static function search(array $filters, int $page): array
    {
        $where = [];
        $params = [];
        if ($filters['q'] !== '') {
            $where[] = "(t.TenThietBi LIKE ? ESCAPE '!' OR t.MaQuanLy LIKE ? ESCAPE '!'
                OR t.ThuongHieu LIKE ? ESCAPE '!' OR t.SoSerial LIKE ? ESCAPE '!')";
            $params = array_fill(0, 4, self::keyword($filters['q']));
        }
        foreach (['category' => 'MaLoai', 'room' => 'MaPhong', 'status' => 'TinhTrang'] as $name => $column) {
            if ($filters[$name] !== null && $filters[$name] !== '') {
                $where[] = 't.' . $column . ' = ?';
                $params[] = $filters[$name];
            }
        }
        $sql = self::JOIN . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where));

        return self::paginate($sql, self::SUMMARY, 't.MaThietBi DESC', $params, $page);
    }

    public static function find(int $id, bool $includeInternal): ?array
    {
        $columns = self::SUMMARY . ', t.MaLoai, t.MaPhong, t.ThuongHieu, t.Model, t.SoSerial, t.ChoPhepMuon';
        if ($includeInternal) {
            $columns .= ', t.NgayNhap, t.NguyenGia, t.NguonKinhPhi, t.GhiChu';
        }

        return self::one('SELECT ' . $columns . ' ' . self::JOIN . ' WHERE t.MaThietBi = ?', [$id]);
    }

    public static function imageName(int $id): ?string
    {
        return self::one('SELECT HinhAnh FROM thietbi WHERE MaThietBi = ?', [$id])['HinhAnh'] ?? null;
    }

    public static function metrics(): array
    {
        $counts = self::query('SELECT TinhTrang, COUNT(*) n FROM thietbi GROUP BY TinhTrang')->fetchAll();
        $counts = array_column($counts, 'n', 'TinhTrang');
        $metrics = [];
        foreach (self::STATUSES as $code => $status) {
            $metrics[] = $status + ['count' => (int) ($counts[$code] ?? 0)];
        }

        return [
            ['label' => 'Tổng thiết bị', 'count' => array_sum($counts), 'tone' => 'navy', 'icon' => 'bi-box-seam'],
            ...$metrics,
        ];
    }

    public static function dashboardData(): array
    {
        return [
            'metrics' => self::metrics(),
            'categories' => self::query(
                'SELECT l.TenLoai, COUNT(*) n FROM thietbi t JOIN loaithietbi l ON l.MaLoai = t.MaLoai
                 GROUP BY l.MaLoai, l.TenLoai ORDER BY n DESC, l.TenLoai LIMIT 8'
            )->fetchAll(),
            'recent' => self::query('SELECT ' . self::SUMMARY . ' ' . self::JOIN . ' ORDER BY t.MaThietBi DESC LIMIT 5')->fetchAll(),
        ];
    }

    public static function register(array $data, ?string $image): int
    {
        return self::transaction(static function () use ($data, $image): int {
            InventoryDirectory::requireActive([$data['category']], [$data['room']]);

            return self::insertDevice($data, $image);
        });
    }

    public static function edit(int $id, array $data, ?string $image): ?string
    {
        return self::transaction(static function () use ($id, $data, $image): ?string {
            $device = self::lock($id);
            $current = $device['TinhTrang'];
            $status = $data['status'] ?? $current;
            if ($status !== $current) {
                Maintenance::guard([$id]);
            }
            if ($status !== $current && (!in_array($current, self::MANUAL_STATUSES, true)
                || !in_array($status, self::MANUAL_STATUSES, true))) {
                throw new DomainException('Không thể sửa thủ công tình trạng hiện tại của thiết bị.');
            }
            $protectedChange = $status !== $current
                || (int) $device['MaLoai'] !== $data['category'] || (int) $device['MaPhong'] !== $data['room']
                || (int) $device['ChoPhepMuon'] !== $data['loanable'] || $device['MaQuanLy'] !== $data['code']
                || $device['TenThietBi'] !== $data['name'] || $device['ThuongHieu'] !== $data['brand']
                || $device['Model'] !== $data['model'] || $device['SoSerial'] !== $data['serial'];
            if ($protectedChange && $current !== self::STOPPED) {
                if ($current === self::BORROWED) {
                    throw new DomainException('Không thể thay đổi thông tin mượn của thiết bị đang mượn.');
                }
                LoanSchedule::guardEquipment($id);
            }
            InventoryDirectory::requireActive(
                $current === self::STOPPED && (int) $device['MaLoai'] === $data['category'] ? [] : [$data['category']],
                $current === self::STOPPED && (int) $device['MaPhong'] === $data['room'] ? [] : [$data['room']]
            );

            $data['status'] = $status;
            if ($current === self::STOPPED) {
                $data['loanable'] = 0;
            }
            self::query(
                'UPDATE thietbi SET MaQuanLy = ?, TenThietBi = ?, MaLoai = ?, MaPhong = ?, ThuongHieu = ?,
                    Model = ?, SoSerial = ?, NgayNhap = ?, NguyenGia = ?, NguonKinhPhi = ?, TinhTrang = ?,
                    ChoPhepMuon = ?, HinhAnh = COALESCE(?, HinhAnh), GhiChu = ?, NgayCapNhat = CURRENT_TIMESTAMP
                 WHERE MaThietBi = ?',
                [...self::values($data, $image), $id]
            );

            return $image === null ? null : $device['HinhAnh'];
        });
    }

    public static function stop(int $id): void
    {
        self::transaction(static function () use ($id): void {
            $device = self::lock($id);
            if (in_array($device['TinhTrang'], [self::BORROWED, self::REPAIRING], true)) {
                throw new DomainException('Không thể ngừng sử dụng thiết bị đang mượn hoặc đang sửa chữa.');
            }
            if ($device['TinhTrang'] === self::STOPPED) {
                throw new DomainException('Thiết bị đã ngừng sử dụng.');
            }
            Maintenance::guard([$id]);
            LoanSchedule::guardEquipment($id);

            self::query(
                'UPDATE thietbi SET TinhTrang = ?, ChoPhepMuon = 0, NgayCapNhat = CURRENT_TIMESTAMP WHERE MaThietBi = ?',
                [self::STOPPED, $id]
            );
        });
    }

    public static function assertUnused(array $codes): void
    {
        if ($codes === []) {
            return;
        }
        $slots = implode(', ', array_fill(0, count($codes), '?'));
        $found = self::one("SELECT MaQuanLy FROM thietbi WHERE MaQuanLy IN ({$slots}) LIMIT 1", $codes);
        if ($found !== null) {
            throw new DomainException('Mã quản lý ' . $found['MaQuanLy'] . ' đã có trong danh sách thiết bị.');
        }
    }

    /** Called by receipt confirmation inside its transaction after validating and locking the references. */
    public static function insertDevice(array $data, ?string $image = null): int
    {
        return self::insert(
            'INSERT INTO thietbi (MaQuanLy, TenThietBi, MaLoai, MaPhong, ThuongHieu, Model, SoSerial,
                 NgayNhap, NguyenGia, NguonKinhPhi, TinhTrang, ChoPhepMuon, HinhAnh, GhiChu)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            self::values($data, $image)
        );
    }

    public static function formValues(array $row, bool $line = false): array
    {
        return [
            'code' => $row['MaQuanLy'],
            'name' => $row['TenThietBi'],
            'category' => (int) $row['MaLoai'],
            'room' => (int) $row['MaPhong'],
            'brand' => $row['ThuongHieu'],
            'model' => $row['Model'],
            'serial' => $row['SoSerial'],
            'price' => $line ? $row['DonGia'] : $row['NguyenGia'],
            'loanable' => (int) $row['ChoPhepMuon'],
            'notes' => $row['GhiChu'],
        ];
    }

    private static function values(array $data, ?string $image): array
    {
        return [
            $data['code'], $data['name'], $data['category'], $data['room'], $data['brand'], $data['model'],
            $data['serial'], $data['date'], $data['price'], $data['funding'], $data['status'],
            $data['loanable'], $image, $data['notes'],
        ];
    }

    private static function lock(int $id): array
    {
        return self::one('SELECT * FROM thietbi WHERE MaThietBi = ? FOR UPDATE', [$id])
            ?? throw new DomainException('Không tìm thấy thiết bị.');
    }
}
