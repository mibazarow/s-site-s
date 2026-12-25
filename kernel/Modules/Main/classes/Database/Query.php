<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Database;

use InvalidArgumentException;

/**
 * Мини-построитель запросов для микро-ORM (Main\Database).
 * SQL собирается только здесь; модели описывают выборку методами ORM.
 * Имена таблиц/колонок и направления сортировки валидируются, значения идут через плейсхолдеры.
 */
final class Query
{
    private const OPERATORS = ['=', '<>', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE'];
    private const DIRECTIONS = ['ASC', 'DESC'];
    private const INTERVAL_UNITS = ['HOUR', 'DAY', 'MINUTE'];

    private string $table;
    private string $alias;
    /** @var array<int, array{sql: string, params: array}> */
    private array $selects = [];
    /** @var array<int, string> */
    private array $joins = [];
    /** @var array<int, array{sql: string, params: array}> */
    private array $wheres = [];
    /** @var array<int, string> */
    private array $groups = [];
    /** @var array<int, string> */
    private array $orders = [];
    private int $limit = 0;
    private int $offset = 0;
    private bool $distinct = false;
    private bool $lockForUpdate = false;

    private function __construct(string $table, string $alias = '')
    {
        $this->table = self::quoteIdentifier($table);
        $this->alias = $alias === '' ? '' : self::quoteIdentifier($alias);
    }

    public static function table(string $table, string $alias = ''): self
    {
        return new self($table, $alias);
    }

    /**
     * Список колонок; можно задать алиасы: ['author' => 'u.login'].
     */
    public function select(array $columns = ['*']): self
    {
        $this->selects = [];
        foreach ($columns as $key => $column) {
            $alias = is_int($key) ? null : (string)$key;
            $this->addSelect((string)$column, $alias);
        }
        return $this;
    }

    public function addSelect(string $column, ?string $alias = null): self
    {
        $sql = self::quoteIdentifier($column);
        if ($alias !== null) {
            $sql .= ' AS ' . self::quoteIdentifier($alias);
        }
        $this->selects[] = ['sql' => $sql, 'params' => []];
        return $this;
    }

    public function selectCount(string $alias = 'count', string $column = '*'): self
    {
        $this->selects[] = [
            'sql' => 'COUNT(' . self::quoteIdentifier($column) . ') AS ' . self::quoteIdentifier($alias),
            'params' => [],
        ];
        return $this;
    }

    public function selectSum(string $column, string $alias): self
    {
        $this->selects[] = [
            'sql' => 'SUM(' . self::quoteIdentifier($column) . ') AS ' . self::quoteIdentifier($alias),
            'params' => [],
        ];
        return $this;
    }

    public function selectMin(string $column, string $alias): self
    {
        $this->selects[] = [
            'sql' => 'MIN(' . self::quoteIdentifier($column) . ') AS ' . self::quoteIdentifier($alias),
            'params' => [],
        ];
        return $this;
    }

    public function selectMax(string $column, string $alias): self
    {
        $this->selects[] = [
            'sql' => 'MAX(' . self::quoteIdentifier($column) . ') AS ' . self::quoteIdentifier($alias),
            'params' => [],
        ];
        return $this;
    }

    /**
     * COALESCE(SUM(CASE WHEN условие THEN колонка END), 0) AS alias.
     * Условие: [колонка, оператор, значение].
     */
    public function selectSumWhere(string $column, array $condition, string $alias): self
    {
        [$condSql, $params] = $this->compileCondition($condition);
        $this->selects[] = [
            'sql' => 'COALESCE(SUM(CASE WHEN ' . $condSql . ' THEN ' . self::quoteIdentifier($column) . ' END), 0) AS ' . self::quoteIdentifier($alias),
            'params' => $params,
        ];
        return $this;
    }

    /**
     * COALESCE(SUM(CASE WHEN условие THEN 1 ELSE 0 END), 0) AS alias.
     */
    public function selectCountWhere(array $condition, string $alias): self
    {
        [$condSql, $params] = $this->compileCondition($condition);
        $this->selects[] = [
            'sql' => 'COALESCE(SUM(CASE WHEN ' . $condSql . ' THEN 1 ELSE 0 END), 0) AS ' . self::quoteIdentifier($alias),
            'params' => $params,
        ];
        return $this;
    }

    /**
     * Период даты для группировки: day => DATE(col), month => DATE_FORMAT(col, '%Y-%m').
     */
    public function selectDatePeriod(string $column, string $granularity, string $alias = 'period'): self
    {
        $this->selects[] = [
            'sql' => $this->periodExpression($column, $granularity) . ' AS ' . self::quoteIdentifier($alias),
            'params' => [],
        ];
        return $this;
    }

    public function groupByDatePeriod(string $column, string $granularity): self
    {
        $this->groups[] = $this->periodExpression($column, $granularity);
        return $this;
    }

    public function join(string $table, string $alias, string $left, string $right, string $operator = '='): self
    {
        return $this->addJoin('JOIN', $table, $alias, $left, $right, $operator);
    }

    public function leftJoin(string $table, string $alias, string $left, string $right, string $operator = '='): self
    {
        return $this->addJoin('LEFT JOIN', $table, $alias, $left, $right, $operator);
    }

    private function addJoin(string $type, string $table, string $alias, string $left, string $right, string $operator): self
    {
        $operator = strtoupper(trim($operator));
        if (!in_array($operator, ['=', '<>', '!=', '>', '>=', '<', '<='], true)) {
            throw new InvalidArgumentException('Недопустимый оператор JOIN: ' . $operator);
        }
        $sql = $type . ' ' . self::quoteIdentifier($table);
        if ($alias !== '') {
            $sql .= ' ' . self::quoteIdentifier($alias);
        }
        $sql .= ' ON ' . self::quoteIdentifier($left) . ' ' . $operator . ' ' . self::quoteIdentifier($right);
        $this->joins[] = $sql;
        return $this;
    }

    public function where(string $column, mixed $operatorOrValue, mixed $value = null): self
    {
        if (func_num_args() === 2) {
            $operator = '=';
            $value = $operatorOrValue;
        } else {
            $operator = (string)$operatorOrValue;
        }
        $operator = $this->normalizeOperator($operator);
        $this->wheres[] = [
            'sql' => self::quoteIdentifier($column) . ' ' . $operator . ' ?',
            'params' => [$value],
        ];
        return $this;
    }

    /**
     * Группа OR по колонкам с одним оператором и значением: (a LIKE ? OR b LIKE ?).
     */
    public function whereAny(array $columns, string $operator, mixed $value): self
    {
        $operator = $this->normalizeOperator($operator);
        $parts = [];
        $params = [];
        foreach ($columns as $column) {
            $parts[] = self::quoteIdentifier((string)$column) . ' ' . $operator . ' ?';
            $params[] = $value;
        }
        $this->wheres[] = [
            'sql' => '(' . implode(' OR ', $parts) . ')',
            'params' => $params,
        ];
        return $this;
    }

    public function whereIn(string $column, array $values): self
    {
        if ($values === []) {
            $this->wheres[] = ['sql' => '1 = 0', 'params' => []];
            return $this;
        }
        $values = array_values($values);
        $this->wheres[] = [
            'sql' => self::quoteIdentifier($column) . ' IN (' . implode(', ', array_fill(0, count($values), '?')) . ')',
            'params' => $values,
        ];
        return $this;
    }

    public function whereNotIn(string $column, array $values): self
    {
        if ($values === []) {
            $this->wheres[] = ['sql' => '1 = 1', 'params' => []];
            return $this;
        }
        $values = array_values($values);
        $this->wheres[] = [
            'sql' => self::quoteIdentifier($column) . ' NOT IN (' . implode(', ', array_fill(0, count($values), '?')) . ')',
            'params' => $values,
        ];
        return $this;
    }

    public function whereInSubquery(string $column, Query $subquery): self
    {
        [$sql, $params] = $subquery->buildSelect();
        $this->wheres[] = [
            'sql' => self::quoteIdentifier($column) . ' IN (' . $sql . ')',
            'params' => $params,
        ];
        return $this;
    }

    public function whereNull(string $column): self
    {
        $this->wheres[] = ['sql' => self::quoteIdentifier($column) . ' IS NULL', 'params' => []];
        return $this;
    }

    public function whereNotNull(string $column): self
    {
        $this->wheres[] = ['sql' => self::quoteIdentifier($column) . ' IS NOT NULL', 'params' => []];
        return $this;
    }

    /**
     * FULLTEXT-поиск в булевом режиме: MATCH(col1, col2) AGAINST (? IN BOOLEAN MODE).
     */
    public function whereFulltext(array $columns, string $query): self
    {
        $cols = array_map([self::class, 'quoteIdentifier'], $columns);
        $this->wheres[] = [
            'sql' => 'MATCH(' . implode(', ', $cols) . ') AGAINST (? IN BOOLEAN MODE)',
            'params' => [$query],
        ];
        return $this;
    }

    /**
     * Колонка старше текущего момента БД на N единиц (NOW() из БД, чтобы не зависеть от TZ PHP).
     */
    public function whereOlderThan(string $column, int $amount, string $unit = 'HOUR'): self
    {
        $unit = strtoupper($unit);
        if (!in_array($unit, self::INTERVAL_UNITS, true)) {
            throw new InvalidArgumentException('Недопустимая единица интервала: ' . $unit);
        }
        $amount = max(0, $amount);
        $this->wheres[] = [
            'sql' => self::quoteIdentifier($column) . ' < DATE_SUB(NOW(), INTERVAL ' . $amount . ' ' . $unit . ')',
            'params' => [],
        ];
        return $this;
    }

    public function groupBy(string ...$columns): self
    {
        foreach ($columns as $column) {
            $this->groups[] = self::quoteIdentifier($column);
        }
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $direction = strtoupper(trim($direction));
        if (!in_array($direction, self::DIRECTIONS, true)) {
            throw new InvalidArgumentException('Недопустимое направление сортировки: ' . $direction);
        }
        $this->orders[] = self::quoteIdentifier($column) . ' ' . $direction;
        return $this;
    }

    public function orderByNullsFirst(string $column): self
    {
        $this->orders[] = '(' . self::quoteIdentifier($column) . ' IS NULL) DESC';
        return $this;
    }

    public function orderByNullsLast(string $column): self
    {
        $this->orders[] = '(' . self::quoteIdentifier($column) . ' IS NULL) ASC';
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = max(0, $limit);
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = max(0, $offset);
        return $this;
    }

    public function distinct(): self
    {
        $this->distinct = true;
        return $this;
    }

    public function lockForUpdate(): self
    {
        $this->lockForUpdate = true;
        return $this;
    }

    public function get(): array
    {
        [$sql, $params] = $this->buildSelect();
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function first(): ?array
    {
        $query = clone $this;
        $query->limit(1);
        $rows = $query->get();
        return $rows[0] ?? null;
    }

    public function value(string $column): mixed
    {
        $key = self::lastSegment($column);
        $query = clone $this;
        $query->select([$column]);
        $row = $query->first();
        return $row[$key] ?? null;
    }

    /**
     * Значения одной колонки плоским списком.
     */
    public function pluck(string $column): array
    {
        $key = self::lastSegment($column);
        $query = clone $this;
        $query->select([$column]);
        $values = [];
        foreach ($query->get() as $row) {
            $values[] = $row[$key] ?? null;
        }
        return $values;
    }

    public function count(): int
    {
        $query = clone $this;
        $query->selects = [];
        $query->selectCount('__count');
        $row = $query->first();
        return (int)($row['__count'] ?? 0);
    }

    public function sum(string $column): float
    {
        $query = clone $this;
        $query->selects = [];
        $query->selectSum($column, '__sum');
        $row = $query->first();
        return (float)($row['__sum'] ?? 0);
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    /**
     * Вставка строки, возвращает lastInsertId.
     */
    public function insert(array $data): int
    {
        [$sql, $params] = $this->buildInsert($data, false);
        Database::getConnection()->prepare($sql)->execute($params);
        return (int)Database::getConnection()->lastInsertId();
    }

    /**
     * INSERT IGNORE (для связующих таблиц с уникальным ключом); возвращает число вставленных строк.
     */
    public function insertIgnore(array $data): int
    {
        [$sql, $params] = $this->buildInsert($data, true);
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * UPSERT: при дубликате ключа обновить перечисленные колонки через VALUES().
     */
    public function upsertValues(array $data, array $updateColumns): void
    {
        $set = [];
        foreach ($updateColumns as $column) {
            $quoted = self::quoteIdentifier((string)$column);
            $set[] = $quoted . ' = VALUES(' . $quoted . ')';
        }
        [$sql, $params] = $this->buildInsert($data, false, $set);
        Database::getConnection()->prepare($sql)->execute($params);
    }

    /**
     * Вставить строку или увеличить существующую колонку: col = col + VALUES(col).
     */
    public function insertOrIncrement(array $data, string $incrementColumn): void
    {
        $quoted = self::quoteIdentifier($incrementColumn);
        $sql = $this->buildInsert($data, false, [$quoted . ' = ' . $quoted . ' + VALUES(' . $quoted . ')']);
        Database::getConnection()->prepare($sql[0])->execute($sql[1]);
    }

    /**
     * UPDATE по текущим WHERE; возвращает число затронутых строк.
     */
    public function update(array $data): int
    {
        if ($data === []) {
            return 0;
        }
        $sets = [];
        $params = [];
        foreach ($data as $column => $value) {
            $sets[] = self::quoteIdentifier((string)$column) . ' = ?';
            $params[] = $value;
        }
        [$whereSql, $whereParams] = $this->compileWhere();
        $sql = 'UPDATE ' . $this->table . ' SET ' . implode(', ', $sets) . $whereSql;
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute(array_merge($params, $whereParams));
        return $stmt->rowCount();
    }

    /**
     * UPDATE col = col + ? по текущим WHERE.
     */
    public function increment(string $column, int|float $delta): int
    {
        [$whereSql, $whereParams] = $this->compileWhere();
        $quoted = self::quoteIdentifier($column);
        $sql = 'UPDATE ' . $this->table . ' SET ' . $quoted . ' = ' . $quoted . ' + ?' . $whereSql;
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute(array_merge([$delta], $whereParams));
        return $stmt->rowCount();
    }

    public function delete(): int
    {
        [$whereSql, $whereParams] = $this->compileWhere();
        $stmt = Database::getConnection()->prepare('DELETE FROM ' . $this->table . $whereSql);
        $stmt->execute($whereParams);
        return $stmt->rowCount();
    }

    /**
     * SQL и параметры SELECT (для отладки/юнит-тестов; в рантайме не нужен).
     *
     * @return array{0: string, 1: array}
     */
    public function toSql(): string
    {
        return $this->buildSelect()[0];
    }

    public function bindings(): array
    {
        return $this->buildSelect()[1];
    }

    /**
     * @return array{0: string, 1: array}
     */
    private function buildSelect(): array
    {
        $sql = 'SELECT ' . ($this->distinct ? 'DISTINCT ' : '');
        $selectSql = [];
        $params = [];
        foreach ($this->selects as $item) {
            $selectSql[] = $item['sql'];
            foreach ($item['params'] as $param) {
                $params[] = $param;
            }
        }
        if ($selectSql === []) {
            $selectSql[] = '*';
        }
        $sql .= implode(', ', $selectSql);
        $sql .= ' FROM ' . $this->table;
        if ($this->alias !== '') {
            $sql .= ' ' . $this->alias;
        }
        if ($this->joins !== []) {
            $sql .= ' ' . implode(' ', $this->joins);
        }
        [$whereSql, $whereParams] = $this->compileWhere();
        $sql .= $whereSql;
        $params = array_merge($params, $whereParams);
        if ($this->groups !== []) {
            $sql .= ' GROUP BY ' . implode(', ', $this->groups);
        }
        if ($this->orders !== []) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        }
        if ($this->limit > 0) {
            $sql .= ' LIMIT ' . $this->limit;
        }
        if ($this->offset > 0) {
            $sql .= ' OFFSET ' . $this->offset;
        }
        if ($this->lockForUpdate) {
            $sql .= ' FOR UPDATE';
        }
        return [$sql, $params];
    }

    /**
     * @return array{0: string, 1: array}
     */
    private function compileWhere(): array
    {
        if ($this->wheres === []) {
            return ['', []];
        }
        $parts = [];
        $params = [];
        foreach ($this->wheres as $where) {
            $parts[] = $where['sql'];
            foreach ($where['params'] as $param) {
                $params[] = $param;
            }
        }
        return [' WHERE ' . implode(' AND ', $parts), $params];
    }

    /**
     * @param array<int, string> $onDuplicate
     * @return array{0: string, 1: array}
     */
    private function buildInsert(array $data, bool $ignore, array $onDuplicate = []): array
    {
        if ($data === []) {
            throw new InvalidArgumentException('Пустой набор данных для вставки');
        }
        $columns = [];
        $placeholders = [];
        foreach (array_keys($data) as $column) {
            $columns[] = self::quoteIdentifier((string)$column);
            $placeholders[] = '?';
        }
        $sql = 'INSERT ' . ($ignore ? 'IGNORE ' : '') . 'INTO ' . $this->table
            . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
        if ($onDuplicate !== []) {
            $sql .= ' ON DUPLICATE KEY UPDATE ' . implode(', ', $onDuplicate);
        }
        return [$sql, array_values($data)];
    }

    /**
     * @return array{0: string, 1: array}
     */
    private function compileCondition(array $condition): array
    {
        if (count($condition) !== 3) {
            throw new InvalidArgumentException('Условие должно быть [колонка, оператор, значение]');
        }
        [$column, $operator, $value] = array_values($condition);
        $operator = $this->normalizeOperator((string)$operator);
        return [self::quoteIdentifier((string)$column) . ' ' . $operator . ' ?', [$value]];
    }

    private function normalizeOperator(string $operator): string
    {
        $operator = strtoupper(trim($operator));
        if (!in_array($operator, self::OPERATORS, true)) {
            throw new InvalidArgumentException('Недопустимый оператор: ' . $operator);
        }
        return $operator === '!=' ? '<>' : $operator;
    }

    private function periodExpression(string $column, string $granularity): string
    {
        $col = self::quoteIdentifier($column);
        return match ($granularity) {
            'month' => "DATE_FORMAT($col, '%Y-%m')",
            'day' => "DATE($col)",
            default => throw new InvalidArgumentException('Недопустимая гранулярность периода: ' . $granularity),
        };
    }

    private static function quoteIdentifier(string $name): string
    {
        $name = trim($name);
        if ($name === '*' || $name === '') {
            return $name === '' ? throw new InvalidArgumentException('Пустое имя колонки') : '*';
        }
        $parts = explode('.', $name);
        $quoted = [];
        foreach ($parts as $part) {
            if ($part === '*') {
                $quoted[] = '*';
                continue;
            }
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $part) !== 1) {
                throw new InvalidArgumentException('Недопустимый идентификатор: ' . $name);
            }
            $quoted[] = '`' . $part . '`';
        }
        return implode('.', $quoted);
    }

    private static function lastSegment(string $column): string
    {
        $pos = strrpos($column, '.');
        return $pos === false ? $column : substr($column, $pos + 1);
    }
}
