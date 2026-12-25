<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Security;

/**
 * Файловый счётчик попыток с атомарной записью под flock.
 * Используется для логина и публичных форм (регистрация, сброс, заказ).
 * Каталог storage/rate_limit находится вне webroot и в .gitignore.
 */
final class RateLimiter
{
    public static function isLimited(string $bucket, string $key, int $max, int $window): bool
    {
        return count(self::recent(self::file($bucket, $key), $window)) >= $max;
    }

    private static int $hits = 0;

    public static function hit(string $bucket, string $key, int $window): void
    {
        $file = self::file($bucket, $key);
        $dir = dirname($file);
        if (++self::$hits % 100 === 0) {
            self::cleanup($dir);
        }
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            error_log('[RateLimiter] не удалось создать каталог: ' . $dir);
            return;
        }
        $fp = fopen($file, 'c+');
        if ($fp === false) {
            error_log('[RateLimiter] не удалось открыть файл: ' . $file);
            return;
        }
        try {
            if (!flock($fp, LOCK_EX)) {
                return;
            }
            $raw = stream_get_contents($fp);
            $data = $raw !== false ? json_decode($raw, true) : null;
            $times = array_values(array_filter((array)($data['times'] ?? []), static fn($t): bool => is_int($t)));
            $min = time() - $window;
            $times = array_values(array_filter($times, static fn(int $t): bool => $t >= $min));
            $times[] = time();
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, (string)json_encode(['times' => $times]));
            fflush($fp);
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }
    }

    public static function clear(string $bucket, string $key): void
    {
        $file = self::file($bucket, $key);
        if (is_file($file) && !unlink($file)) {
            error_log('[RateLimiter] не удалось удалить счётчик: ' . $file);
        }
    }

    /**
     * @return int[] метки времени попыток в окне
     */
    private static function recent(string $file, int $window): array
    {
        if (!is_file($file)) {
            return [];
        }
        $data = json_decode((string)file_get_contents($file), true);
        $times = array_filter((array)($data['times'] ?? []), 'is_int');
        return array_values(array_filter($times, static fn(int $t): bool => $t >= time() - $window));
    }

    private static function file(string $bucket, string $key): string
    {
        return APP_ROOT . '/storage/rate_limit/' . sha1($bucket . '|' . $key) . '.json';
    }

    /**
     * Редкая уборка старых счётчиков (старше 7 дней), чтобы каталог не рос бесконечно.
     */
    private static function cleanup(string $dir): void
    {
        foreach (glob($dir . '/*.json') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < time() - 7 * 86400 && !unlink($file)) {
                error_log('[RateLimiter] не удалось удалить старый счётчик: ' . $file);
            }
        }
    }
}
