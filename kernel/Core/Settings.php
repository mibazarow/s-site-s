<?php
declare(strict_types=1);

namespace Kernel\Core;

/**
 * Настройки сайта из БД с кешем в файл.
 */

class Settings
{
    private const CACHE_TTL = 300; // кеш настроек живёт 5 минут

    private static ?array $cache = null;

    public static function getAll(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $file = APP_ROOT . '/storage/cache/settings.php';
        if (is_file($file) && filemtime($file) > time() - self::CACHE_TTL) {
            self::$cache = require $file;
            return self::$cache;
        }
        self::$cache = [];
        foreach (Database::getConnection()->query('SELECT `key`, `value` FROM main_settings') as $row) {
            self::$cache[$row['key']] = $row['value'];
        }
        @mkdir(dirname($file), 0775, true);
        file_put_contents($file, '<?php return ' . var_export(self::$cache, true) . ';');
        @chmod($file, 0664); // group-write: кеш обновляют и web (www-data), и CLI (si-te-s)
        return self::$cache;
    }

    public static function getSetting(string $key, string $default = ''): string
    {
        return (string)(self::getAll()[$key] ?? $default);
    }

    public static function clearCache(): void
    {
        self::$cache = null;
        @unlink(APP_ROOT . '/storage/cache/settings.php');
    }

    /**
     * Записать пару настройка→значение (upsert), без сброса кеша.
     */
    public static function saveValue(string $key, string $value): void
    {
        Database::getConnection()
            ->prepare('INSERT INTO main_settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)')
            ->execute([$key, $value]);
    }

    /**
     * Записать много настроек разом (upsert), без сброса кеша.
     */
    public static function saveAll(array $pairs): void
    {
        $stmt = Database::getConnection()
            ->prepare('INSERT INTO main_settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
        foreach ($pairs as $key => $value) {
            $stmt->execute([(string)$key, (string)$value]);
        }
    }
}