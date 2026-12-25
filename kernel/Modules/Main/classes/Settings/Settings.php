<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Settings;

use Kernel\Modules\Main\Database\Database;

/**
 * Настройки сайта из БД с кешем в файл.
 */

class Settings
{
    private const CACHE_TTL = 300; // кеш настроек живёт 5 минут
    private const UPSERT_SQL = 'INSERT INTO main_settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)';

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
        self::writeCacheFile($file, self::$cache);
        return self::$cache;
    }

    public static function getSetting(string $key, string $default = ''): string
    {
        return (string)(self::getAll()[$key] ?? $default);
    }

    public static function clearCache(): void
    {
        self::$cache = null;
        $file = APP_ROOT . '/storage/cache/settings.php';
        if (is_file($file) && !unlink($file)) {
            error_log('[Settings] не удалось удалить файл кеша: ' . $file);
        }
    }

    private static function writeCacheFile(string $file, array $settings): void
    {
        $dir = dirname($file);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            error_log('[Settings] не удалось создать каталог кеша: ' . $dir);
            return;
        }
        $tmp = $file . '.' . getmypid() . '.tmp';
        $contents = '<?php return ' . var_export($settings, true) . ';';
        if (file_put_contents($tmp, $contents, LOCK_EX) === false) {
            error_log('[Settings] не удалось записать кеш настроек: ' . $tmp);
            return;
        }
        if (!rename($tmp, $file)) {
            unlink($tmp);
            error_log('[Settings] не удалось обновить кеш настроек: ' . $file);
            return;
        }
        // group-write: кеш обновляют и web (www-data), и CLI (si-te-s)
        if (!chmod($file, 0664)) {
            error_log('[Settings] не удалось выставить права на кеш настроек: ' . $file);
        }
    }

    /**
     * Записать пару настройка→значение (upsert), без сброса кеша.
     */
    public static function saveValue(string $key, string $value): void
    {
        Database::getConnection()->prepare(self::UPSERT_SQL)->execute([$key, $value]);
    }

    /**
     * Записать много настроек разом (upsert), без сброса кеша.
     */
    public static function saveAll(array $pairs): void
    {
        $stmt = Database::getConnection()->prepare(self::UPSERT_SQL);
        foreach ($pairs as $key => $value) {
            $stmt->execute([(string)$key, (string)$value]);
        }
    }
}