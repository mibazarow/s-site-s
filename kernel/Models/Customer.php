<?php
declare(strict_types=1);

namespace Kernel\Models;

use Kernel\Core\Database;
use Kernel\Core\Model;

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

    /**
     * Создаёт токен сброса пароля (если email зарегистрирован) и возвращает его; иначе null.
     * Токен живёт 1 час (SPEC п.4.7).
     */
    public static function createPasswordReset(string $email): ?string
    {
        $customer = self::byEmail($email);
        if ($customer === null) {
            return null;
        }
        $token = bin2hex(random_bytes(32));
        self::update((int)$customer['id'], [
            'reset_token' => $token,
            'reset_expires' => date('Y-m-d H:i:s', time() + 3600),
        ]);
        return $token;
    }

    /**
     * Покупатель по валидному (не истёкшему) токену сброса; иначе null.
     */
    public static function byResetToken(string $token): ?array
    {
        if ($token === '') {
            return null;
        }
        $customer = self::firstWhere(['reset_token' => $token]);
        if ($customer === null || empty($customer['reset_expires'])) {
            return null;
        }
        if (strtotime((string)$customer['reset_expires']) < time()) {
            return null;
        }
        return $customer;
    }

    public static function updatePassword(int $id, string $password): bool
    {
        return self::update($id, [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'reset_token' => null,
            'reset_expires' => null,
        ]);
    }
}