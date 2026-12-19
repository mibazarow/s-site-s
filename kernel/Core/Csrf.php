<?php
declare(strict_types=1);

namespace Kernel\Core;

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
        return hash_equals($_SESSION['csrf'] ?? '', (string)($token ?? ''));
    }
}