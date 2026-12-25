<?php
declare(strict_types=1);

namespace Kernel\Modules\Customers\Models;

use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Database\Query;

/**
 * Журнал согласий на обработку персональных данных (SPEC решение 23).
 * Каждый факт: оформление заказа или регистрация; храним IP и UA,
 * чтобы по запросу субъекта факт можно было найти и удалить.
 */
class Consent extends Model
{
    protected static string $table = 'customers_consents';

    public static function logConsent(?int $customerId, ?int $orderId, string $kind): void
    {
        self::insertRow([
            'customer_id' => $customerId,
            'order_id' => $orderId,
            'kind' => $kind,
            'ip' => (string)($_SERVER['REMOTE_ADDR'] ?? ''),
            'user_agent' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255, 'UTF-8'),
        ]);
    }

    /**
     * Журнал с именем/email клиента и номером заказа, свежие сверху.
     */
    public static function journal(int $limit = 200): array
    {
        return Query::table('customers_consents', 'c')
            ->leftJoin('customers_accounts', 'a', 'a.id', 'c.customer_id')
            ->leftJoin('sales_orders', 'o', 'o.id', 'c.order_id')
            ->select([
                'c.*',
                'customer_name' => 'a.name',
                'customer_email' => 'a.email',
                'order_number' => 'o.number',
            ])
            ->orderBy('c.id', 'DESC')
            ->limit(max(1, $limit))
            ->get();
    }

    public static function deleteById(int $id): void
    {
        self::deleteRow($id);
    }
}
