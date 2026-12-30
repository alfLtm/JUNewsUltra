<?php
declare(strict_types=1);

namespace Redakce;

use PDO;
use PDOStatement;

final class Db
{
    public readonly PDO $pdo;

    public function __construct(string $dsn, string $user, string $password)
    {
        $this->pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $this->pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
    }

    public function migrate(): void
    {
        foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(__DIR__ . '/schema.sql') . "\n"))) as $sql) {
            // The collation ignores case and diacritics, so searching "urad" finds "úřad".
            $this->pdo->exec($sql . ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        }
    }

    public function run(string $sql, array $args = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        foreach (array_values($args) as $i => $value) {
            $type = match (true) {
                $value === null => PDO::PARAM_NULL,
                is_int($value), is_bool($value) => PDO::PARAM_INT,
                default => PDO::PARAM_STR,
            };
            $stmt->bindValue($i + 1, is_bool($value) ? (int) $value : $value, $type);
        }
        $stmt->execute();

        return $stmt;
    }

    public function all(string $sql, array $args = []): array
    {
        return $this->run($sql, $args)->fetchAll();
    }

    public function one(string $sql, array $args = []): ?array
    {
        return $this->run($sql, $args)->fetch() ?: null;
    }

    public function value(string $sql, array $args = []): mixed
    {
        return $this->run($sql, $args)->fetchColumn();
    }

    public function insert(string $table, array $data): int
    {
        $cols = implode(',', array_keys($data));
        $marks = implode(',', array_fill(0, count($data), '?'));
        $this->run("INSERT INTO $table ($cols) VALUES ($marks)", array_values($data));

        return (int) $this->pdo->lastInsertId();
    }

    public function update(string $table, int $id, array $data): void
    {
        $set = implode(',', array_map(static fn ($c) => "$c = ?", array_keys($data)));
        $this->run("UPDATE $table SET $set WHERE id = ?", [...array_values($data), $id]);
    }

    public function transaction(callable $fn): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $fn();
        }
        $this->pdo->beginTransaction();
        try {
            $result = $fn();
            $this->pdo->commit();

            return $result;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
