<?php

declare(strict_types=1);

namespace App\Models;

use DomainException;

final class InventoryDirectory extends InventoryStore
{
    public const ROOM_TYPES = [
        'HOC' => 'Phòng học',
        'TIN_HOC' => 'Phòng tin học',
        'THI_NGHIEM' => 'Phòng thí nghiệm',
        'THU_VIEN' => 'Phòng thư viện',
        'THIET_BI' => 'Phòng thiết bị',
        'CHUC_NANG' => 'Phòng chức năng',
    ];

    public static function search(bool $room, string $keyword, string $type, int $page): array
    {
        $where = [];
        $params = [];
        if ($keyword !== '') {
            $pattern = self::keyword($keyword);
            $where[] = $room ? "(TenPhong LIKE ? ESCAPE '!' OR KyHieuPhong LIKE ? ESCAPE '!')" : "TenLoai LIKE ? ESCAPE '!'";
            $params = $room ? [$pattern, $pattern] : [$pattern];
        }
        if ($room && $type !== '') {
            $where[] = 'LoaiPhong = ?';
            $params[] = $type;
        }
        [$table, $key] = self::table($room);
        $query = 'FROM ' . $table . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where));

        return self::paginate($query, '*', $key . ' DESC', $params, $page);
    }

    public static function options(bool $room): array
    {
        $sql = $room
            ? "SELECT MaPhong AS id, CONCAT(KyHieuPhong, ' · ', TenPhong) AS name, TrangThai FROM phonghoc ORDER BY KyHieuPhong"
            : 'SELECT MaLoai AS id, TenLoai AS name, TrangThai FROM loaithietbi ORDER BY TenLoai';

        return self::query($sql)->fetchAll();
    }

    public static function find(bool $room, int $id): ?array
    {
        [$table, $key] = self::table($room);

        return self::one("SELECT * FROM {$table} WHERE {$key} = ?", [$id]);
    }

    public static function save(bool $room, ?int $id, array $data): void
    {
        if ($room) {
            $values = [$data['code'], $data['name'], $data['type'], $data['location'], $data['notes']];
            $sql = $id === null
                ? 'INSERT INTO phonghoc (KyHieuPhong, TenPhong, LoaiPhong, ViTri, GhiChu) VALUES (?, ?, ?, ?, ?)'
                : 'UPDATE phonghoc SET KyHieuPhong = ?, TenPhong = ?, LoaiPhong = ?, ViTri = ?, GhiChu = ? WHERE MaPhong = ?';
        } else {
            $values = [$data['name'], $data['notes']];
            $sql = $id === null
                ? 'INSERT INTO loaithietbi (TenLoai, MoTa) VALUES (?, ?)'
                : 'UPDATE loaithietbi SET TenLoai = ?, MoTa = ? WHERE MaLoai = ?';
        }

        self::query($sql, $id === null ? $values : [...$values, $id]);
    }

    public static function setStatus(bool $room, int $id, int $active): void
    {
        self::transaction(static function () use ($room, $id, $active): void {
            [$table, $key] = self::table($room);
            if (self::one("SELECT {$key} FROM {$table} WHERE {$key} = ? FOR UPDATE", [$id]) === null) {
                throw new DomainException('Không tìm thấy bản ghi.');
            }
            if ($active === 0 && self::one(
                "SELECT MaThietBi FROM thietbi WHERE {$key} = ? AND TinhTrang <> ? LIMIT 1",
                [$id, Equipment::STOPPED]
            ) !== null) {
                throw new DomainException('Không thể ngừng sử dụng khi vẫn còn thiết bị đang được quản lý tại đây.');
            }

            self::query("UPDATE {$table} SET TrangThai = ? WHERE {$key} = ?", [$active, $id]);
        });
    }

    public static function requireActive(array $categoryIds, array $roomIds): void
    {
        self::lockActive(false, $categoryIds);
        self::lockActive(true, $roomIds);
    }

    private static function lockActive(bool $room, array $ids): void
    {
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return;
        }
        [$table, $key] = self::table($room);
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $rows = self::query(
            "SELECT TrangThai FROM {$table} WHERE {$key} IN ({$placeholders}) ORDER BY {$key} FOR UPDATE",
            $ids
        )->fetchAll();
        if (count($rows) !== count($ids) || in_array(0, array_map('intval', array_column($rows, 'TrangThai')), true)) {
            throw new DomainException($room
                ? 'Phòng được chọn không tồn tại hoặc đã ngừng sử dụng.'
                : 'Danh mục được chọn không tồn tại hoặc đã ngừng sử dụng.');
        }
    }

    private static function table(bool $room): array
    {
        return $room ? ['phonghoc', 'MaPhong'] : ['loaithietbi', 'MaLoai'];
    }
}
