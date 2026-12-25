<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Services;

use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Crm\Models\Customer as CrmCustomer;
use Kernel\Modules\Customers\Models\Customer;
use Kernel\Modules\Sales\Models\Order;

/**
 * Оркестрация операций с персональными данными (SPEC решение 23):
 * Customers (аккаунт, согласия), Sales (контакты в заказах), Crm (заметки, адреса, теги, задачи).
 * Одна транзакция на операцию, чтобы не оставить частично изменённые данные.
 */
final class PrivacyService
{
    /**
     * Покупатели с числом заказов для админ-раздела «Персональные данные».
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listCustomersWithOrderCounts(int $limit = 200): array
    {
        $customers = Customer::listAll($limit);
        $counts = Order::countsByCustomer();
        foreach ($customers as &$customer) {
            $customer['orders_count'] = $counts[(int)$customer['id']] ?? 0;
        }
        unset($customer);
        return $customers;
    }

    public static function anonymizeCustomer(int $customerId): void
    {
        $anonEmail = self::anonymousEmail($customerId);
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            Customer::anonymizeAccount($customerId, $anonEmail);
            Order::anonymizeCustomerContacts($customerId, $anonEmail);
            CrmCustomer::deletePersonalData($customerId);
            $pdo->commit();
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
    }

    public static function purgeCustomer(int $customerId): void
    {
        $anonEmail = self::anonymousEmail($customerId);
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            Order::anonymizeCustomerContacts($customerId, $anonEmail);
            Customer::purgeAccount($customerId);
            $pdo->commit();
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
    }

    private static function anonymousEmail(int $customerId): string
    {
        return 'anon' . $customerId . '@deleted.invalid';
    }
}
