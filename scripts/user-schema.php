<?php

declare(strict_types=1);

function installUserSchema(PDO $pdo): void
{
    $sql = file_get_contents(dirname(__DIR__) . '/database/ql_trang_thiet_bi.sql');
    // Chỉ chạy phần người dùng trên database đã chọn trong cấu hình migration.
    if ($sql === false || !preg_match('/^-- Người dùng\R(.*?)^-- Trang thiết bị\R/msu', $sql, $section)) {
        throw new RuntimeException('Không tìm thấy phần SQL quản lý người dùng.');
    }
    $statements = preg_split('/;\s*(?:\R|$)/', trim($section[1]), -1, PREG_SPLIT_NO_EMPTY);
    if (count($statements) !== 3) {
        throw new RuntimeException('Phần SQL quản lý người dùng không khớp với lệnh cập nhật.');
    }
    [$createRoles, $createUsers, $seed] = $statements;

    $pdo->exec($createRoles);
    ensureUserColumns($pdo, 'vaitro', 'MaVaiTro', [
        'MaDinhDanh' => 'varchar(20)',
        'TenVaiTro' => 'varchar(100)',
    ], [
        'MoTa' => 'VARCHAR(255) NULL',
    ]);
    ensureUserUnique($pdo, 'vaitro', 'MaDinhDanh', 'uq_vaitro_madinhdanh');

    $pdo->exec($createUsers);
    ensureUserColumns($pdo, 'nguoidung', 'MaNguoiDung', [
        'HoTen' => 'varchar(100)',
        'TenDangNhap' => 'varchar(50)',
        'MatKhau' => 'varchar(255)',
        'MaVaiTro' => 'int',
    ], [
        'Email' => 'VARCHAR(100) NULL',
        'SoDienThoai' => 'VARCHAR(15) NULL',
        'ToChuyenMon' => 'VARCHAR(100) NULL',
        'AnhDaiDien' => 'VARCHAR(255) NULL',
        'TrangThai' => 'TINYINT NOT NULL DEFAULT 1',
        'BatBuocDoiMatKhau' => 'TINYINT NOT NULL DEFAULT 1',
        'NgayTao' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
        'NgayCapNhat' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    ]);
    ensureUserUnique($pdo, 'nguoidung', 'TenDangNhap', 'uq_nguoidung_tendangnhap');
    ensureUserUnique($pdo, 'nguoidung', 'Email', 'uq_nguoidung_email');

    $foreign = schemaRows($pdo, 'SELECT REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME,
        REFERENCED_TABLE_SCHEMA = DATABASE() AS same_schema
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
          AND REFERENCED_TABLE_NAME IS NOT NULL', ['nguoidung', 'MaVaiTro']);

    if ($foreign === []) {
        $pdo->exec('ALTER TABLE nguoidung ADD CONSTRAINT fk_nguoidung_vaitro FOREIGN KEY (MaVaiTro) REFERENCES vaitro (MaVaiTro)');
    } elseif (count($foreign) !== 1 || (int) $foreign[0]['same_schema'] !== 1
        || strcasecmp($foreign[0]['REFERENCED_TABLE_NAME'], 'vaitro') !== 0
        || strcasecmp($foreign[0]['REFERENCED_COLUMN_NAME'], 'MaVaiTro') !== 0) {
        throw new DomainException('Khóa ngoại nguoidung.MaVaiTro hiện có không tương thích.');
    }

    $pdo->exec($seed);
    $roles = schemaRows($pdo, 'SELECT MaDinhDanh FROM vaitro WHERE MaDinhDanh IN (?, ?, ?)', ['ADMIN', 'CANBO', 'GIAOVIEN']);
    if (array_diff(['ADMIN', 'CANBO', 'GIAOVIEN'], array_column($roles, 'MaDinhDanh')) !== []) {
        throw new DomainException('Không thể khởi tạo đủ ba vai trò. Vui lòng kiểm tra ràng buộc hiện có của vaitro.');
    }
}

function ensureUserColumns(PDO $pdo, string $table, string $identity, array $required, array $additions): void
{
    $tables = schemaRows($pdo, 'SELECT ENGINE FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table]);
    if (strcasecmp($tables[0]['ENGINE'] ?? '', 'InnoDB') !== 0) {
        throw new DomainException("Bảng {$table} cần sử dụng InnoDB.");
    }

    $columns = schemaRows($pdo, 'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY, COLUMN_DEFAULT, EXTRA
        FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table]);
    $byName = array_change_key_case(array_column($columns, null, 'COLUMN_NAME'), CASE_LOWER);
    $id = $byName[strtolower($identity)] ?? [];
    $primary = array_filter($columns, static fn (array $column): bool => $column['COLUMN_KEY'] === 'PRI');
    if (count($primary) !== 1 || ($id['COLUMN_KEY'] ?? '') !== 'PRI'
        || ($id['COLUMN_TYPE'] ?? '') !== 'int' || !str_contains($id['EXTRA'] ?? '', 'auto_increment')) {
        throw new DomainException("Khóa chính {$table}.{$identity} cần là INT AUTO_INCREMENT.");
    }

    foreach ($required as $name => $type) {
        $existing = $byName[strtolower($name)] ?? [];
        if (($existing['COLUMN_TYPE'] ?? '') !== $type || ($existing['IS_NULLABLE'] ?? '') !== 'NO') {
            throw new DomainException("Cột {$table}.{$name} cần tương thích với {$type} NOT NULL.");
        }
    }

    $alter = [];
    foreach ($additions as $name => $definition) {
        $existing = $byName[strtolower($name)] ?? null;
        if ($existing === null) {
            $alter[] = "ADD COLUMN {$name} {$definition}";
            continue;
        }

        $parts = explode(' ', $definition, 2);
        $nullable = $parts[1] === 'NULL' ? 'YES' : 'NO';
        if ($existing['COLUMN_TYPE'] !== strtolower($parts[0])
            || ($parts[0] !== 'DATETIME' && $existing['IS_NULLABLE'] !== $nullable)) {
            throw new DomainException("Cột {$table}.{$name} có kiểu hoặc điều kiện NULL không tương thích.");
        }
        if ($parts[0] === 'TINYINT' && (string) $existing['COLUMN_DEFAULT'] !== '1') {
            $alter[] = "ALTER COLUMN {$name} SET DEFAULT 1";
        }
    }

    if ($alter !== []) {
        $pdo->exec("ALTER TABLE {$table} " . implode(', ', $alter));
    }
}

function ensureUserUnique(PDO $pdo, string $table, string $column, string $index): void
{
    $unique = schemaRows($pdo, 'SELECT INDEX_NAME FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND NON_UNIQUE = 0
        GROUP BY INDEX_NAME HAVING COUNT(*) = 1 AND MAX(COLUMN_NAME) = ? AND MAX(SUB_PART) IS NULL', [$table, $column]);
    if ($unique === []) {
        $pdo->exec("ALTER TABLE {$table} ADD UNIQUE INDEX {$index} ({$column})");
    }
}

function schemaRows(PDO $pdo, string $sql, array $values): array
{
    $statement = $pdo->prepare($sql);
    $statement->execute($values);
    return $statement->fetchAll();
}
