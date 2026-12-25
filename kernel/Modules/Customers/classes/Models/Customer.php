<?php
declare(strict_types=1);

namespace Kernel\Modules\Customers\Models;

use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Main\Database\Model;

/**
 * Модель покупателей (модуль Customers): регистрация, вход, профиль, сброс пароля.
 * Операции с ПДн, затрагивающие другие модули, оркестрирует Main\Services\PrivacyService.
 */
class Customer extends Model
{
    protected static string $table = 'customers_accounts';
    private const RESET_TTL = 3600; // токен сброса пароля живёт 1 час (SPEC п.4.7)

    public static function getByEmail(string $email): ?array
    {
        return self::findFirst(['email' => $email]);
    }

    public static function registerCustomer(string $email, string $password, string $name = '', string $phone = ''): int
    {
        return self::insertRow([
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'name' => $name,
            'phone' => $phone,
        ]);
    }

    public static function hasEmail(string $email): bool
    {
        return self::getByEmail($email) !== null;
    }

    /**
     * Покупатели для админ-раздела «Персональные данные» (свежие сверху).
     */
    public static function listAll(int $limit = 200): array
    {
        $stmt = Database::getConnection()->query(
            'SELECT id, name, email, phone, created_at FROM customers_accounts ORDER BY id DESC LIMIT ' . max(1, $limit)
        );
        return $stmt->fetchAll();
    }

    /**
     * Обезличить собственные данные покупателя: контакты-заглушки, случайный пароль,
     * снятие идентификаторов из журнала согласий. Заказы и CRM чистит PrivacyService.
     */
    public static function anonymizeAccount(int $id, string $anonEmail): void
    {
        $pdo = Database::getConnection();
        $pdo->prepare(
            'UPDATE customers_accounts SET name = ?, email = ?, phone = ?, password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?'
        )->execute(['Аноним', $anonEmail, '', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $id]);
        $pdo->prepare('UPDATE customers_consents SET customer_id = NULL, ip = ?, user_agent = ? WHERE customer_id = ?')
            ->execute(['', '', $id]);
    }

    /**
     * Удалить аккаунт и его записи журнала согласий. CRM-данные удаляются каскадом FK.
     */
    public static function purgeAccount(int $id): void
    {
        $pdo = Database::getConnection();
        $pdo->prepare('DELETE FROM customers_consents WHERE customer_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM customers_accounts WHERE id = ?')->execute([$id]);
    }

    /**
     * Проверка учётных данных: возвращает строку покупателя при успехе, иначе null.
     * Сессию поднимает контроллер (Auth::setCustomer).
     */
    public static function verifyPassword(string $email, string $password): ?array
    {
        $customer = self::getByEmail($email);
        if ($customer && password_verify($password, $customer['password_hash'])) {
            return $customer;
        }
        return null;
    }

    /**
     * Создаёт токен сброса пароля (если email зарегистрирован) и возвращает его; иначе null.
     * Токен живёт 1 час (SPEC п.4.7).
     */
    public static function createPasswordReset(string $email): ?string
    {
        $customer = self::getByEmail($email);
        if ($customer === null) {
            return null;
        }
        $token = bin2hex(random_bytes(32));
        self::updateRow((int)$customer['id'], [
            'reset_token' => $token,
            'reset_expires' => date('Y-m-d H:i:s', time() + self::RESET_TTL),
        ]);
        return $token;
    }

    /**
     * Покупатель по валидному (не истёкшему) токену сброса; иначе null.
     */
    public static function getByResetToken(string $token): ?array
    {
        if ($token === '') {
            return null;
        }
        $customer = self::findFirst(['reset_token' => $token]);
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
        return self::updateRow($id, [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'reset_token' => null,
            'reset_expires' => null,
        ]);
    }
}