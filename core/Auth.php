<?php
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
}