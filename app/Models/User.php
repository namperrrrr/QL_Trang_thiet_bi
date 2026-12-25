<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use PDO;
use PDOException;
use Throwable;

final class User
{
    public const ADMIN = 'ADMIN';
    public const ROLES = [self::ADMIN, 'CANBO', 'GIAOVIEN'];
    public const PAGE_SIZE = 10;

    private const USER_SELECT = 'SELECT u.*, r.MaDinhDanh, r.TenVaiTro
        FROM nguoidung AS u JOIN vaitro AS r ON r.MaVaiTro = u.MaVaiTro';

    public static function find(int $id): ?array
    {
        return self::one(self::USER_SELECT . ' WHERE u.MaNguoiDung = ?', [$id]);
    }

    public static function byUsername(string $username): ?array
    {
        return self::one(self::USER_SELECT . ' WHERE u.TenDangNhap = ?', [$username]);
    }

    public static function canSignIn(array $user): bool
    {
        return (int) $user['TrangThai'] === 1 && in_array($user['MaDinhDanh'], self::ROLES, true);
    }

    public static function roles(): array
    {
        return self::query(
            'SELECT MaVaiTro, MaDinhDanh, TenVaiTro FROM vaitro
             WHERE MaDinhDanh IN (?, ?, ?) ORDER BY MaDinhDanh',
            self::ROLES
        )->fetchAll();
    }

    public static function statistics(): array
    {
        return self::one(
            'SELECT COUNT(*) AS total, COUNT(CASE WHEN TrangThai = 1 THEN 1 END) AS active
             FROM nguoidung'
        );
    }

    public static function search(string $keyword, ?int $role, ?int $status, int $page): array
    {
        $where = [];
        $values = [];

        if ($keyword !== '') {
            $pattern = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $where[] = "(u.HoTen LIKE ? ESCAPE '!' OR u.TenDangNhap LIKE ? ESCAPE '!' OR u.Email LIKE ? ESCAPE '!')";
            array_push($values, $pattern, $pattern, $pattern);
        }
        if ($role !== null) {
            $where[] = 'u.MaVaiTro = ?';
            $values[] = $role;
        }
        if ($status !== null) {
            $where[] = 'u.TrangThai = ?';
            $values[] = $status;
        }

        $filter = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int) self::query('SELECT COUNT(*) FROM nguoidung AS u' . $filter, $values)->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $pages);
        $listSql = 'SELECT u.MaNguoiDung, u.HoTen, u.TenDangNhap, u.Email, u.SoDienThoai,
                        u.ToChuyenMon, u.MaVaiTro, r.TenVaiTro, u.TrangThai
                    FROM nguoidung AS u JOIN vaitro AS r ON r.MaVaiTro = u.MaVaiTro'
            . $filter . ' ORDER BY u.MaNguoiDung DESC LIMIT ? OFFSET ?';
        $rows = self::query(
            $listSql,
            [...$values, self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE]
        )->fetchAll();

        return ['rows' => $rows, 'page' => $page, 'pages' => $pages, 'total' => $total];
    }

    public static function create(array $data, string $hash): int
    {
        self::query(
            'INSERT INTO nguoidung (HoTen, TenDangNhap, MatKhau, Email, SoDienThoai, ToChuyenMon, MaVaiTro,
                                    TrangThai, BatBuocDoiMatKhau, NgayTao, NgayCapNhat)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)',
            [$data['name'], $data['username'], $hash, $data['email'], $data['phone'], $data['group'], $data['role']]
        );

        return (int) Database::connection()->lastInsertId();
    }

    public static function adminAction(array $actor, callable $action): mixed
    {
        return self::transaction(static function () use ($actor, $action): mixed {
            $adminRole = self::lockAdminRole();
            $current = self::lockedUser((int) $actor['MaNguoiDung']);

            if (!$current || (int) $current['MaVaiTro'] !== $adminRole || (int) $current['TrangThai'] !== 1
                || (int) $current['BatBuocDoiMatKhau'] !== 0 || !hash_equals($current['MatKhau'], $actor['MatKhau'])) {
                throw new DomainException('Phiên quản trị đã thay đổi. Vui lòng đăng nhập lại.');
            }

            return $action($adminRole);
        });
    }

    public static function edit(int $id, array $data, int $adminRole): void
    {
        $target = self::requireLockedUser($id);
        self::protectLastAdmin($target, $adminRole, (int) $data['role'], (int) $target['TrangThai']);
        self::query(
            'UPDATE nguoidung SET HoTen = ?, TenDangNhap = ?, Email = ?, SoDienThoai = ?,
                                 ToChuyenMon = ?, MaVaiTro = ?, NgayCapNhat = CURRENT_TIMESTAMP WHERE MaNguoiDung = ?',
            [$data['name'], $data['username'], $data['email'], $data['phone'], $data['group'], $data['role'], $id]
        );
    }

    public static function setStatus(int $id, int $status, int $adminRole): void
    {
        $target = self::requireLockedUser($id);
        self::protectLastAdmin($target, $adminRole, (int) $target['MaVaiTro'], $status);
        self::query('UPDATE nguoidung SET TrangThai = ?, NgayCapNhat = CURRENT_TIMESTAMP WHERE MaNguoiDung = ?', [$status, $id]);
    }

    public static function resetPassword(int $id, string $hash): array
    {
        $target = self::requireLockedUser($id);
        self::query(
            'UPDATE nguoidung SET MatKhau = ?, BatBuocDoiMatKhau = 1, NgayCapNhat = CURRENT_TIMESTAMP WHERE MaNguoiDung = ?',
            [$hash, $id]
        );

        return $target;
    }

    public static function updateProfile(array $user, array $data, ?string $avatar): ?string
    {
        return self::transaction(static function () use ($user, $data, $avatar): ?string {
            $id = (int) $user['MaNguoiDung'];
            $current = self::requireLockedUser($id);

            if ((int) $current['TrangThai'] !== 1 || (int) $current['BatBuocDoiMatKhau'] !== 0
                || !hash_equals($current['MatKhau'], $user['MatKhau'])) {
                throw new DomainException('Phiên làm việc đã thay đổi. Vui lòng đăng nhập lại.');
            }

            self::query(
                'UPDATE nguoidung SET HoTen = ?, Email = ?, SoDienThoai = ?, AnhDaiDien = COALESCE(?, AnhDaiDien),
                                      NgayCapNhat = CURRENT_TIMESTAMP
                 WHERE MaNguoiDung = ?',
                [$data['name'], $data['email'], $data['phone'], $avatar, $id]
            );

            return $avatar === null ? null : $current['AnhDaiDien'];
        });
    }

    public static function changePassword(array $user, string $hash): bool
    {
        return self::query(
            'UPDATE nguoidung SET MatKhau = ?, BatBuocDoiMatKhau = 0, NgayCapNhat = CURRENT_TIMESTAMP
             WHERE MaNguoiDung = ? AND TrangThai = 1 AND CAST(MatKhau AS BINARY) = CAST(? AS BINARY)',
            [$hash, (int) $user['MaNguoiDung'], $user['MatKhau']]
        )->rowCount() === 1;
    }

    public static function duplicateMessage(PDOException $error): ?string
    {
        if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
            return null;
        }

        return 'Tên đăng nhập hoặc email đã được sử dụng. Vui lòng kiểm tra lại.';
    }

    public static function lockAdminRole(): int
    {
        $role = self::one('SELECT MaVaiTro FROM vaitro WHERE MaDinhDanh = ? FOR UPDATE', [self::ADMIN]);
        if ($role === null) {
            throw new DomainException('Chưa có vai trò ADMIN. Vui lòng chạy lệnh khởi tạo.');
        }

        return (int) $role['MaVaiTro'];
    }

    public static function activeAdminCount(int $adminRole): int
    {
        return (int) self::query(
            'SELECT COUNT(*) FROM nguoidung WHERE MaVaiTro = ? AND TrangThai = 1',
            [$adminRole]
        )->fetchColumn();
    }

    public static function transaction(callable $action): mixed
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $result = $action();
            $pdo->commit();
            return $result;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }

    private static function protectLastAdmin(array $target, int $adminRole, int $newRole, int $newStatus): void
    {
        if ((int) $target['MaVaiTro'] === $adminRole && (int) $target['TrangThai'] === 1
            && ($newRole !== $adminRole || $newStatus !== 1) && self::activeAdminCount($adminRole) <= 1) {
            throw new DomainException('Không thể khóa hoặc hạ quyền quản trị viên cuối cùng đang hoạt động.');
        }
    }

    private static function requireLockedUser(int $id): array
    {
        return self::lockedUser($id) ?? throw new DomainException('Không tìm thấy tài khoản.');
    }

    private static function lockedUser(int $id): ?array
    {
        return self::one('SELECT * FROM nguoidung WHERE MaNguoiDung = ? FOR UPDATE', [$id]);
    }

    private static function one(string $sql, array $values = []): ?array
    {
        return self::query($sql, $values)->fetch() ?: null;
    }

    private static function query(string $sql, array $values = []): \PDOStatement
    {
        $statement = Database::connection()->prepare($sql);
        foreach ($values as $index => $value) {
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $statement->bindValue($index + 1, $value, $type);
        }
        $statement->execute();

        return $statement;
    }
}
