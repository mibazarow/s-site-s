<?php
declare(strict_types=1);

/**
 * Модель покупателей: регистрация, вход, профиль.
 */

class Customer extends Model
{
    protected static string $table = 'customers';
    public static function byEmail(string $email): ?array
    {
        return self::firstWhere(['email' => $email]);
    }

    public static function byId(int $id): ?array
    {
        return self::find($id);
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