<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Controllers;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Database;
use Kernel\Core\View;
use Kernel\Modules\Sales\Models\Cart;

/**
 * Витрина Sales: история заказов покупателя и повтор в один клик.
 * Профиль/вход — модуль Customers; заказы — зона ответственности Sales.
 */
class AccountOrders
{
    public function showOrders(array $params = []): void
    {
        if (!Auth::isCustomer()) {
            header('Location: /login');
            exit;
        }

        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM sales_orders WHERE customer_id = ? ORDER BY id DESC'
        );
        $stmt->execute([Auth::getCustomerId()]);

        View::render('account/orders', ['orders' => $stmt->fetchAll()]);
    }

    public function repeatOrder(array $params = []): void
    {
        if (!Auth::isCustomer()) {
            header('Location: /login');
            exit;
        }
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $orderId = (int)($_POST['order_id'] ?? 0);
        // Защита от IDOR: повторить можно только свой заказ
        $check = Database::getConnection()->prepare('SELECT id FROM sales_orders WHERE id = ? AND customer_id = ?');
        $check->execute([$orderId, Auth::getCustomerId()]);
        if (!$check->fetch()) {
            http_response_code(403);
            exit('Заказ не найден');
        }

        $stmt = Database::getConnection()->prepare('SELECT * FROM sales_order_items WHERE order_id = ?');
        $stmt->execute([$orderId]);

        foreach ($stmt->fetchAll() as $item) {
            if ($item['product_id']) {
                Cart::add((int)$item['product_id'], (int)$item['qty']);
            }
        }

        header('Location: /korzina');
        exit;
    }
}