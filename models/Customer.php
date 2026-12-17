<?php
/**
 * Модель покупателей: регистрация, вход, профиль.
 */

class Customer
{
    public static function byEmail(string $email): ?array
    {
        $stmt = Database::conn()->prepare('SELECT * FROM customers WHERE email = ?');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public static function byId(int $id): ?array
    {
        $stmt = Database::conn()->prepare('SELECT * FROM customers WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(string $email, string $password, string $name = '', string $phone = ''): int
    {
        $stmt = Database::conn()->prepare(
            'INSERT INTO customers (email, password_hash, name, phone) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT), $name, $phone]);
        return (int)Database::conn()->lastInsertId();
    }

    public static function emailExists(string $email): bool
    {
        return self::byEmail($email) !== null;
    }
}