<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Models;

use Kernel\Modules\Main\Database\Model;

/**
 * Позиции заказа (модуль Sales): снимки названия и цены на момент оформления.
 */
class OrderItem extends Model
{
    protected static string $table = 'sales_order_items';

    public static function getByOrderId(int $orderId): array
    {
        return self::findByConditions(['order_id' => $orderId]);
    }
}