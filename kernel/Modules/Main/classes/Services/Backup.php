<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Services;

use FilesystemIterator;
use PDO;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

use Kernel\Modules\Main\Database\Database;

/**
 * Бэкап (модуль Main): SQL-дамп всей БД своим кодом + ZIP с загрузки­ми (SPEC п.5).
 */
class Backup
{
    /**
     * Собирает ZIP (database.sql + storage/uploads) и возвращает путь к нему.
     */
    public static function createBackup(): string
    {
        $dir = APP_ROOT . '/storage/backups';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Не удалось создать каталог для бэкапов: ' . $dir);
        }
        $name = 'backup-' . date('Ymd-His') . '.zip';
        $path = $dir . '/' . $name;

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Не удалось создать ZIP-архив');
        }

        $zip->addFromString('database.sql', self::dumpSql());

        $uploads = APP_ROOT . '/storage/uploads';
        if (is_dir($uploads)) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($uploads, FilesystemIterator::SKIP_DOTS)
            );
            foreach ($files as $file) {
                if ($file->isFile()) {
                    $relative = 'uploads/' . substr($file->getPathname(), strlen($uploads) + 1);
                    $zip->addFile($file->getPathname(), $relative);
                }
            }
        }

        $zip->close();
        return $path;
    }

    /**
     * Дамп всех таблиц: DROP + CREATE + INSERT (своим кодом, без mysqldump).
     */
    private static function dumpSql(): string
    {
        $pdo = Database::getConnection();
        $sql = '-- Бэкап ' . date('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";

        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
            $sql .= "DROP TABLE IF EXISTS `$table`;\n" . $create['Create Table'] . ";\n\n";

            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $cols = '`' . implode('`, `', array_keys($row)) . '`';
                $values = [];
                foreach ($row as $value) {
                    $values[] = $value === null ? 'NULL' : $pdo->quote((string)$value);
                }
                $sql .= "INSERT INTO `$table` ($cols) VALUES (" . implode(', ', $values) . ");\n";
            }
            $sql .= "\n";
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
        return $sql;
    }
}