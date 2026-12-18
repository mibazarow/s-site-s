<?php
declare(strict_types=1);

namespace Kernel\Core;

use Kernel\Models\Customer;

/**
 * Аутентификация: админ (users) и покупатель (customers).
 */

class Auth
{
    public static function loginAdmin(string $login, string $password): bool
    {
        $stmt = Database::conn()->prepare('SELECT id, password_hash FROM users WHERE login = ?');
        $stmt->execute([$login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$user['id'];
            return true;
        }
        return false;
    }

    public static function isAdmin(): bool
    {
        return !empty($_SESSION['admin_id']);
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

    // ---------- Покупатели ----------

    public static function loginCustomer(string $email, string $password): bool
    {
        $customer = Customer::byEmail($email);
        if ($customer && password_verify($password, $customer['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['customer_id'] = (int)$customer['id'];
            return true;
        }
        return false;
    }

    public static function customerId(): ?int
    {
        return isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : null;
    }

    public static function isCustomer(): bool
    {
        return self::customerId() !== null;
    }

    public static function logoutCustomer(): void
    {
        unset($_SESSION['customer_id']);
    }
}