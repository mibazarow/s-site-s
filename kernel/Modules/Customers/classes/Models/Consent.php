<?php
declare(strict_types=1);

namespace Kernel\Modules\Customers\Models;

use Kernel\Modules\Main\Database\Database;

/**
 * Журнал согласий на обработку персональных данных (SPEC решение 23).
 * Каждый факт: оформление заказа или регистрация; храним IP и UA,
 * чтобы по запросу субъекта факт можно было найти и удалить.
 */
class Consent
{
    public static function logConsent(?int $customerId, ?int $orderId, string $kind): void
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO customers_consents (customer_id, order_id, kind, ip, user_agent) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $customerId,
            $orderId,
            $kind,
            (string)($_SERVER['REMOTE_ADDR'] ?? ''),
            substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    }

    /**
     * Журнал с именем/email клиента и номером заказа, свежие сверху.
     */
    public static function findAll(int $limit = 200): array
    {
        return Database::getConnection()->query(
            'SELECT c.*, a.name AS customer_name, a.email AS customer_email, o.number AS order_number
             FROM customers_consents c
             LEFT JOIN customers_accounts a ON a.id = c.customer_id
             LEFT JOIN sales_orders o ON o.id = c.order_id
             ORDER BY c.id DESC LIMIT ' . max(1, $limit)
        )->fetchAll();
    }

    public static function deleteById(int $id): void
    {
        Database::getConnection()->prepare('DELETE FROM customers_consents WHERE id = ?')->execute([$id]);
    }
}