<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Security;

/**
 * CSRF-токен для мутаций (SPEC п.6).
 */

class Csrf
{
    public static function getToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function verifyToken(?string $token = null): bool
    {
        // Пустой токен сессии = формы для неё не рендерилось: отклоняем
        // (иначе hash_equals('', '') вернул бы true и мутация прошла бы без токена)
        if (empty($_SESSION['csrf'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf'], (string)($token ?? ''));
    }
}