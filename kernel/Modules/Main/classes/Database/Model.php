<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Database;

/**
 * Микро-ORM (SPEC п.6.4): базовый CRUD таблиц и построитель запросов Query.
 * Строки возвращаются ассоциативными массивами: вьюхи не зависят от формата хранения.
 * Прямой SQL живёт только в Main\Database; модели описывают запросы методами ORM.
 */

abstract class Model
{
    protected static string $table = '';

    /**
     * Построитель запросов к таблице (по умолчанию текущей модели).
     */
    public static function query(?string $table = null, string $alias = ''): Query
    {
        return Query::table($table ?? static::$table, $alias);
    }

    /**
     * Транзакция БД: колбэк выполняется в begin/commit, при исключении rollback.
     */
    public static function transaction(callable $callback): mixed
    {
        return Database::transaction($callback);
    }

    /**
     * Текущее время БД (NOW()) строкой Y-m-d H:i:s.
     */
    public static function now(): string
    {
        return Database::now();
    }

    public static function findAll(string $orderBy = 'id', int $limit = 0): array
    {
        $query = static::query();
        self::applyOrderBy($query, $orderBy);
        if ($limit > 0) {
            $query->limit($limit);
        }
        return $query->get();
    }

    /**
     * Строки по условиям равенства [колонка => значение].
     */
    public static function findByConditions(array $conditions, string $orderBy = 'id', int $limit = 0): array
    {
        $query = static::query();
        foreach ($conditions as $column => $value) {
            $query->where((string)$column, $value);
        }
        self::applyOrderBy($query, $orderBy);
        if ($limit > 0) {
            $query->limit($limit);
        }
        return $query->get();
    }

    public static function findFirst(array $conditions): ?array
    {
        $rows = self::findByConditions($conditions, '', 1);
        return $rows[0] ?? null;
    }

    public static function findById(int $id): ?array
    {
        return self::findFirst(['id' => $id]);
    }

    public static function insertRow(array $data): int
    {
        return static::query()->insert($data);
    }

    public static function updateRow(int $id, array $data): bool
    {
        if ($data === []) {
            return false;
        }
        static::query()->where('id', $id)->update($data);
        return true;
    }

    public static function deleteRow(int $id): bool
    {
        static::query()->where('id', $id)->delete();
        return true;
    }

    public static function countByConditions(array $conditions = []): int
    {
        $query = static::query();
        foreach ($conditions as $column => $value) {
            $query->where((string)$column, $value);
        }
        return $query->count();
    }

    /**
     * Разбор строки сортировки вида "sort, id" или "id DESC" (только имена колонок из кода).
     */
    private static function applyOrderBy(Query $query, string $orderBy): void
    {
        foreach (array_filter(array_map('trim', explode(',', $orderBy))) as $part) {
            $pieces = preg_split('/\s+/', $part, 2);
            $column = (string)($pieces[0] ?? '');
            $direction = (string)($pieces[1] ?? 'ASC');
            if ($column === '') {
                continue;
            }
            $query->orderBy($column, $direction);
        }
    }
}
