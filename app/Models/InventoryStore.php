<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use PDOException;
use PDOStatement;
use Throwable;

abstract class InventoryStore
{
    protected static function query(string $sql, array $params = []): PDOStatement
    {
        $statement = Database::connection()->prepare($sql);
        foreach ($params as $index => $value) {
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

    protected static function one(string $sql, array $params = []): ?array
    {
        return self::query($sql, $params)->fetch() ?: null;
    }

    protected static function insert(string $sql, array $params): int
    {
        self::query($sql, $params);

        return (int) Database::connection()->lastInsertId();
    }

    protected static function transaction(callable $action): mixed
    {
        $connection = Database::connection();
        $connection->beginTransaction();
        try {
            $result = $action();
            $connection->commit();
            return $result;
        } catch (Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }

    protected static function keyword(string $keyword): string
    {
        return '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }

    protected static function paginate(string $query, string $select, string $order, array $params, int $page): array
    {
        $total = (int) self::query('SELECT COUNT(*) ' . $query, $params)->fetchColumn();
        $limit = 10;
        $pages = max(1, (int) ceil($total / $limit));
        $page = min($pages, $page);
        $rows = self::query(
            'SELECT ' . $select . ' ' . $query . ' ORDER BY ' . $order . ' LIMIT ? OFFSET ?',
            [...$params, $limit, ($page - 1) * $limit]
        )->fetchAll();

        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public static function duplicate(PDOException $error): bool
    {
        return (int) ($error->errorInfo[1] ?? 0) === 1062;
    }
}
