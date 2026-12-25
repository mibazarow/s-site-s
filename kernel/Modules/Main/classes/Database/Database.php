<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Database;

use InvalidArgumentException;
use PDO;
use Throwable;

/**
 * Подключение к БД через PDO (singleton) и низкоуровневые операции Main\Database.
 */

class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            $cfg = require APP_ROOT . '/config/config.php';
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=utf8mb4',
                $cfg['db']['host'],
                $cfg['db']['name']
            );
            self::$pdo = new PDO($dsn, $cfg['db']['user'], $cfg['db']['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        return self::$pdo;
    }

    /**
     * Выполнить колбэк в транзакции; при исключении откатить и пробросить дальше.
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::getConnection();
        $pdo->beginTransaction();
        try {
            $result = $callback();
            $pdo->commit();
            return $result;
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
    }

    /**
     * Выполнить готовый SQL-скрипт (install.sql модуля, DDL-миграции); возвращает число затронутых строк.
     */
    public static function executeSql(string $sql): int
    {
        return (int)self::getConnection()->exec($sql);
    }

    /**
     * Переименовать таблицу (миграция модульной структуры).
     */
    public static function renameTable(string $from, string $to): void
    {
        $from = self::safeIdentifier($from);
        $to = self::safeIdentifier($to);
        self::getConnection()->exec('RENAME TABLE `' . $from . '` TO `' . $to . '`');
    }

    /**
     * Текущее время БД (NOW()) строкой Y-m-d H:i:s: единый источник для меток времени.
     */
    public static function now(): string
    {
        return (string)self::getConnection()->query('SELECT NOW()')->fetchColumn();
    }

    // ---------- Служебные операции бэкапа (только Main\Database) ----------

    /**
     * @return string[]
     */
    public static function tableNames(): array
    {
        return self::getConnection()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function createTableSql(string $table): string
    {
        $table = self::safeIdentifier($table);
        $row = self::getConnection()->query('SHOW CREATE TABLE `' . $table . '`')->fetch();
        return (string)($row['Create Table'] ?? '');
    }

    public static function selectAllRows(string $table): array
    {
        $table = self::safeIdentifier($table);
        return self::getConnection()->query('SELECT * FROM `' . $table . '`')->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function quote(string $value): string
    {
        return (string)self::getConnection()->quote($value);
    }

    /**
     * SQL-дамп всех таблиц: DROP + CREATE + INSERT (своим кодом, без mysqldump).
     */
    public static function dumpSql(): string
    {
        $sql = '-- Бэкап ' . date('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach (self::tableNames() as $table) {
            $table = self::safeIdentifier($table);
            $create = self::createTableSql($table);
            $sql .= "DROP TABLE IF EXISTS `$table`;\n" . $create . ";\n\n";

            foreach (self::selectAllRows($table) as $row) {
                $cols = '`' . implode('`, `', array_keys($row)) . '`';
                $values = [];
                foreach ($row as $value) {
                    $values[] = $value === null ? 'NULL' : self::quote((string)$value);
                }
                $sql .= "INSERT INTO `$table` ($cols) VALUES (" . implode(', ', $values) . ");\n";
            }
            $sql .= "\n";
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
        return $sql;
    }

    private static function safeIdentifier(string $name): string
    {
        if (preg_match('/^[A-Za-z0-9_]+$/', $name) !== 1) {
            throw new InvalidArgumentException('Недопустимое имя таблицы: ' . $name);
        }
        return $name;
    }
}
