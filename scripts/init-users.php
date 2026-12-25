<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\User;
use App\Support\AccountInput;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $command = $argv[1] ?? '';

    if ($command === 'migrate' && count($argv) <= 3) {
        require __DIR__ . '/user-schema.php';
        $pdo = isset($argv[2]) ? Database::connectFrom($argv[2]) : Database::connection();
        installUserSchema($pdo);
        fwrite(STDOUT, "Đã cập nhật cấu trúc và tạo các vai trò còn thiếu.\n");
        exit;
    }

    if ($command === 'demo' && count($argv) === 2) {
        $accounts = [
            ['username' => 'demo_admin', 'name' => 'Quản trị viên mẫu', 'code' => 'ADMIN'],
            ['username' => 'demo_canbo', 'name' => 'Cán bộ thiết bị mẫu', 'code' => 'CANBO'],
            ['username' => 'demo_giaovien', 'name' => 'Giáo viên mẫu', 'code' => 'GIAOVIEN'],
        ];
    } elseif ($command === 'admin' && count($argv) === 3 && AccountInput::usernameIsValid($argv[2])) {
        $accounts = [['username' => strtolower($argv[2]), 'name' => 'Quản trị viên', 'code' => 'ADMIN']];
    } else {
        fwrite(STDERR, "Cách dùng: php scripts/init-users.php migrate [tệp-cấu-hình] | demo | admin <tên-đăng-nhập>\n");
        exit(1);
    }

    $created = User::transaction(static function () use ($accounts, $command): array {
        $adminRole = User::lockAdminRole();
        if ($command === 'admin' && User::activeAdminCount($adminRole) > 0) {
            throw new DomainException('Đã có Admin đang hoạt động. Hãy tạo tài khoản qua trang quản trị.');
        }

        $roles = array_column(User::roles(), 'MaVaiTro', 'MaDinhDanh');
        $credentials = [];
        foreach ($accounts as $account) {
            if (User::byUsername($account['username']) !== null) {
                if ($command === 'admin') {
                    throw new DomainException('Tên đăng nhập đã tồn tại. Vui lòng chọn tên khác.');
                }
                continue;
            }
            if (!isset($roles[$account['code']])) {
                throw new DomainException('Thiếu vai trò. Vui lòng chạy lệnh migrate trước.');
            }

            $password = AccountInput::temporaryPassword();
            User::create($account + [
                'email' => null,
                'phone' => null,
                'group' => null,
                'role' => (int) $roles[$account['code']],
            ], password_hash($password, PASSWORD_DEFAULT));
            $credentials[$account['username']] = $password;
        }

        return $credentials;
    });

    if ($created === []) {
        fwrite(STDOUT, "Các tài khoản mẫu đã tồn tại. Dữ liệu được giữ nguyên.\n");
    }
    foreach ($created as $username => $password) {
        fwrite(STDOUT, "{$username}\t{$password}\n");
    }
    if ($created !== []) {
        fwrite(STDOUT, "Mật khẩu tạm thời chỉ in trong lần này. Đổi mật khẩu sau khi đăng nhập lần đầu.\n");
    }
} catch (PDOException $error) {
    $code = $error->errorInfo[1] ?? $error->getCode();
    fwrite(STDERR, "MySQL không thể hoàn tất thao tác (mã {$code}). Kiểm tra quyền và dữ liệu hiện có.\n");
    exit(1);
} catch (DomainException | RuntimeException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
