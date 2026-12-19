<?php
declare(strict_types=1);

namespace Kernel\Core;

/**
 * Аутентификация: только сессия и идентичность (админ, покупатель).
 * Проверку учётных данных делают модули: админ — Main, покупатель — Customers.
 */
class Auth
{
    public static function isAdmin(): bool
    {
        return !empty($_SESSION['admin_id']);
    }

    public static function getAdminId(): ?int
    {
        return isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;
    }

    public static function setAdmin(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $id;
    }

    public static function logoutAdmin(): void
    {
        unset($_SESSION['admin_id']);
    }

    public static function requireAdmin(): void
    {
        if (!self::isAdmin()) {
            header('Location: /admin/login');
            exit;
        }
    }

    public static function getCustomerId(): ?int
    {
        return isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : null;
    }

    public static function isCustomer(): bool
    {
        return self::getCustomerId() !== null;
    }

    public static function setCustomer(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['customer_id'] = $id;
    }

    public static function logoutCustomer(): void
    {
        unset($_SESSION['customer_id']);
    }
}