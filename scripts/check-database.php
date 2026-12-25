<?php

declare(strict_types=1);

use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

if (!extension_loaded('pdo_mysql')) {
    fwrite(STDERR, "Hãy bật pdo_mysql trong php.ini của PHP CLI.\n");
    exit(1);
}

try {
    $pdo = Database::connection();
    $statement = $pdo->prepare('SELECT :probe AS connection_test');
    $statement->bindValue(':probe', 1, PDO::PARAM_INT);
    $statement->execute();

    if ((int) $statement->fetchColumn() !== 1) {
        throw new RuntimeException('Kết quả truy vấn kiểm tra không hợp lệ.');
    }

    fwrite(STDOUT, "Kết nối MySQL qua PDO và chạy prepared statement thành công.\n");
} catch (PDOException $error) {
    fwrite(STDERR, "Kết nối hoặc truy vấn MySQL thất bại (mã: {$error->getCode()}).\n");
    fwrite(STDERR, "Hãy kiểm tra dịch vụ MySQL, cơ sở dữ liệu và config/database.local.php.\n");
    exit(1);
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
