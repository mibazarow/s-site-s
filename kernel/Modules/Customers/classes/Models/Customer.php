<?php
declare(strict_types=1);

namespace Kernel\Modules\Customers\Models;

use Kernel\Modules\Main\Core\Database;
use Kernel\Modules\Main\Core\Model;
use Kernel\Modules\Crm\Models\Customer as CrmCustomer;

/**
 * Модель покупателей (модуль Customers): регистрация, вход, профиль, сброс пароля.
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
     * Покупатели с числом заказов — для админ-раздела «Персональные данные».
     */
    public static function listWithOrders(int $limit = 200): array
    {
        return Database::getConnection()->query(
            'SELECT a.id, a.name, a.email, a.phone, a.created_at, COUNT(o.id) AS orders_count
             FROM customers_accounts a
             LEFT JOIN sales_orders o ON o.customer_id = a.id
             GROUP BY a.id, a.name, a.email, a.phone, a.created_at
             ORDER BY a.id DESC LIMIT ' . max(1, $limit)
        )->fetchAll();
    }

    /**
     * Обезличивание по запросу субъекта (SPEC решение 23): контакты заменяются заглушкой,
     * аккаунт блокируется (пароль — случайная строка), из журнала согласий снимаются идентификаторы.
     * Заказы остаются как хоззапись, но без контактов клиента.
     */
    public static function anonymizeCustomer(int $id): void
    {
        $anonEmail = 'anon' . $id . '@deleted.invalid';
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'UPDATE customers_accounts SET name = ?, email = ?, phone = ?, password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?'
            )->execute(['Аноним', $anonEmail, '', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $id]);
            self::anonymizeOrderContacts($id, $anonEmail);
            $pdo->prepare('UPDATE customers_consents SET customer_id = NULL, ip = ?, user_agent = ? WHERE customer_id = ?')
                ->execute(['', '', $id]);
            // персональные данные CRM: адреса, заметки, теги, задачи (crm.md п.4)
            CrmCustomer::deletePersonalData($id);
            $pdo->commit();
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
    }

    /**
     * Полное удаление: аккаунт и его записи журнала согласий удаляются; заказы остаются
     * (FK на customer_id обнулится), но их контакты обезличиваются тем же способом.
     */
    public static function purgeCustomer(int $id): void
    {
        $anonEmail = 'anon' . $id . '@deleted.invalid';
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            self::anonymizeOrderContacts($id, $anonEmail);
            $pdo->prepare('DELETE FROM customers_consents WHERE customer_id = ?')->execute([$id]);
            // CRM-данные (адреса, заметки, теги, задачи) удалятся каскадом FK вместе с аккаунтом
            $pdo->prepare('DELETE FROM customers_accounts WHERE id = ?')->execute([$id]);
            $pdo->commit();
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
    }

    /**
     * Обезличивание контактов клиента в его заказах (общая часть anonymize/purge).
     */
    private static function anonymizeOrderContacts(int $id, string $anonEmail): void
    {
        Database::getConnection()->prepare(
            'UPDATE sales_orders SET customer_name = ?, phone = ?, email = ?, address = ?, comment = NULL WHERE customer_id = ?'
        )->execute(['Аноним', '', $anonEmail, '', $id]);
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