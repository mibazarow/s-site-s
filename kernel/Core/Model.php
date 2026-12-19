<?php
declare(strict_types=1);

namespace Kernel\Core;

/**
 * Микро-ORM (SPEC п.6.4): базовый CRUD таблиц, свой, без зависимостей.
 * Строки возвращаются ассоциативными массивами — вьюхи не зависят от формата хранения.
 * Имена колонок и порядок сортировки передаются только из кода, не из пользовательского ввода.
 */

abstract class Model
{
    protected static string $table = '';

    public static function all(string $orderBy = 'id'): array
    {
        return Database::getConnection()
            ->query('SELECT * FROM `' . static::$table . '`' . self::orderSql($orderBy))
            ->fetchAll();
    }

    /**
     * Строки по условиям равенства [колонка => значение].
     */
    public static function where(array $conditions, string $orderBy = 'id', int $limit = 0): array
    {
        [$whereSql, $params] = self::whereSql($conditions);
        $sql = 'SELECT * FROM `' . static::$table . '` WHERE ' . $whereSql . self::orderSql($orderBy);
        if ($limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function firstWhere(array $conditions): ?array
    {
        $rows = self::where($conditions, '', 1);
        return $rows[0] ?? null;
    }

    public static function find(int $id): ?array
    {
        return self::firstWhere(['id' => $id]);
    }

    public static function insert(array $data): int
    {
        $cols = '`' . implode('`, `', array_keys($data)) . '`';
        $ph = implode(', ', array_fill(0, count($data), '?'));
        Database::getConnection()
            ->prepare('INSERT INTO `' . static::$table . '` (' . $cols . ') VALUES (' . $ph . ')')
            ->execute(array_values($data));
        return (int)Database::getConnection()->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        if ($data === []) {
            return false;
        }
        $sets = [];
        foreach (array_keys($data) as $col) {
            $sets[] = '`' . $col . '` = ?';
        }
        $params = array_values($data);
        $params[] = $id;
        return Database::getConnection()
            ->prepare('UPDATE `' . static::$table . '` SET ' . implode(', ', $sets) . ' WHERE id = ?')
            ->execute($params);
    }

    public static function delete(int $id): bool
    {
        return Database::getConnection()
            ->prepare('DELETE FROM `' . static::$table . '` WHERE id = ?')
            ->execute([$id]);
    }

    public static function countWhere(array $conditions = []): int
    {
        $pdo = Database::getConnection();
        if ($conditions === []) {
            return (int)$pdo->query('SELECT COUNT(*) FROM `' . static::$table . '`')->fetchColumn();
        }
        [$whereSql, $params] = self::whereSql($conditions);
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM `' . static::$table . '` WHERE ' . $whereSql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    private static function whereSql(array $conditions): array
    {
        $parts = [];
        $params = [];
        foreach ($conditions as $col => $value) {
            $parts[] = '`' . $col . '` = ?';
            $params[] = $value;
        }
        return [implode(' AND ', $parts), $params];
    }

    private static function orderSql(string $orderBy): string
    {
        return $orderBy !== '' ? ' ORDER BY ' . $orderBy : '';
    }
}