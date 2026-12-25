<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Controllers;

use Kernel\Modules\Main\Core\Auth;
use Kernel\Modules\Main\Core\View;
use Kernel\Modules\Sales\Models\Cart;
use Kernel\Modules\Sales\Models\Order;

/**
 * Витрина Sales: история заказов покупателя и повтор в один клик.
 * Профиль/вход — модуль Customers; заказы — зона ответственности Sales.
 */
class AccountOrders
{
    public function showOrders(array $params = []): void
    {
        View::renderView('account/orders', ['orders' => Order::getCustomerOrders((int)Auth::getCustomerId())]);
    }

    public function repeatOrder(array $params = []): void
    {
        $orderId = (int)($_POST['order_id'] ?? 0);
        // Защита от IDOR: повторить можно только свой заказ
        if (!Order::isOwnedBy($orderId, (int)Auth::getCustomerId())) {
            http_response_code(403);
            exit('Заказ не найден');
        }

        foreach (Order::getItems($orderId) as $item) {
            if ($item['product_id']) {
                Cart::addProduct((int)$item['product_id'], (int)$item['qty']);
            }
        }

        header('Location: /korzina');
        exit;
    }
}