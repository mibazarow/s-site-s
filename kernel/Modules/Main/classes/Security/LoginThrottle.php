<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Security;

/**
 * Защита форм входа от перебора: не более MAX неудачных попыток
 * за окно WINDOW секунд с одного IP и не более MAX_ACCOUNT с одного логина.
 * Хранение — атомарные JSON-счётчики в storage/rate_limit (вне webroot).
 */
class LoginThrottle
{
    private const WINDOW = 900; // 15 минут
    private const MAX = 5;      // не более 5 неудачных попыток с IP за окно
    private const MAX_ACCOUNT = 10; // не более 10 неудачных попыток на логин за окно

    public static function isBlocked(string $scope, string $ip, string $login = ''): bool
    {
        if (RateLimiter::isLimited('login:' . $scope . ':ip', $ip, self::MAX, self::WINDOW)) {
            return true;
        }
        return $login !== '' && RateLimiter::isLimited(
            'login:' . $scope . ':account',
            mb_strtolower(trim($login)),
            self::MAX_ACCOUNT,
            self::WINDOW
        );
    }

    public static function recordFailure(string $scope, string $ip, string $login = ''): void
    {
        RateLimiter::hit('login:' . $scope . ':ip', $ip, self::WINDOW);
        if ($login !== '') {
            RateLimiter::hit('login:' . $scope . ':account', mb_strtolower(trim($login)), self::WINDOW);
        }
    }

    public static function reset(string $scope, string $ip, string $login = ''): void
    {
        RateLimiter::clear('login:' . $scope . ':ip', $ip);
        if ($login !== '') {
            RateLimiter::clear('login:' . $scope . ':account', mb_strtolower(trim($login)));
        }
    }
}
