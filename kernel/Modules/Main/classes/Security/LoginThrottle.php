<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Security;

/**
 * Защита форм входа от перебора паролей: не более MAX неудачных попыток
 * за окно WINDOW секунд с одного IP. Хранение — JSON-файлы в storage/rate_limit
 * (каталог вне git, содержит только хеши IP).
 */
class LoginThrottle
{
    private const WINDOW = 900; // 15 минут
    private const MAX = 5;      // не более 5 неудачных попыток за окно

    public static function isBlocked(string $scope, string $ip): bool
    {
        return count(self::recent($scope, $ip)) >= self::MAX;
    }

    public static function recordFailure(string $scope, string $ip): void
    {
        $times = self::recent($scope, $ip);
        $times[] = time();
        self::save($scope, $ip, $times);
    }

    public static function reset(string $scope, string $ip): void
    {
        $file = self::file($scope, $ip);
        if (is_file($file) && !unlink($file)) {
            error_log('[LoginThrottle] не удалось сбросить счётчик: ' . $file);
        }
    }

    /**
     * @return int[] метки времени неудачных попыток, попавшие в текущее окно
     */
    private static function recent(string $scope, string $ip): array
    {
        $file = self::file($scope, $ip);
        if (!is_file($file)) {
            return [];
        }
        $data = json_decode((string)file_get_contents($file), true);
        $times = array_filter((array)($data['times'] ?? []), 'is_int');
        return array_values(array_filter($times, static fn(int $t): bool => $t >= time() - self::WINDOW));
    }

    private static function save(string $scope, string $ip, array $times): void
    {
        $dir = APP_ROOT . '/storage/rate_limit';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $ok = file_put_contents(self::file($scope, $ip), (string)json_encode(['times' => $times]), LOCK_EX);
        if ($ok === false) {
            error_log('[LoginThrottle] не удалось записать счётчик для ' . $scope . ' — проверьте права storage/rate_limit');
        }
    }

    private static function file(string $scope, string $ip): string
    {
        return APP_ROOT . '/storage/rate_limit/' . $scope . '_' . sha1($ip) . '.json';
    }
}
