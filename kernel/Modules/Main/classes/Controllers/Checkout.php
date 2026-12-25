<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Controllers;

use Kernel\Modules\Main\Auth\Auth;
use Kernel\Modules\Main\Settings\Settings;
use Kernel\Modules\Main\View\View;
use Kernel\Modules\Customers\Models\Consent;
use Kernel\Modules\Sales\Models\Cart as CartModel;
use Kernel\Modules\Sales\Models\Order;
use Kernel\Modules\Sales\Services\OrderMailer;

/**
 * Оформление заказа: оркестрация Sales (заказ, корзина), Customers (согласие ПДн) и уведомлений.
 * Вынесено в Main, чтобы Sales не зависел от Customers.
 */
class Checkout
{
    public function processCheckout(array $params = []): void
    {
        $items = CartModel::getItems();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (empty($items)) {
                header('Location: /korzina');
                exit;
            }

            $data = [
                'customer_name' => trim($_POST['customer_name'] ?? ''),
                'phone' => trim($_POST['phone'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'address' => trim($_POST['address'] ?? ''),
                'comment' => trim($_POST['comment'] ?? ''),
            ];

            $errors = [];
            if ($data['customer_name'] === '') $errors[] = 'Укажите имя';
            if ($data['phone'] === '') $errors[] = 'Укажите телефон';
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Укажите корректный email';
            if ($data['address'] === '') $errors[] = 'Укажите адрес доставки';
            // согласие на обработку ПДн обязательно и по умолчанию не проставлено (SPEC решение 23)
            if (empty($_POST['consent'])) $errors[] = 'Нужно согласие на обработку персональных данных';

            if ($errors) {
                View::renderView('cart/checkout', [
                    'items' => $items,
                    'delivery_price' => Settings::getSetting('delivery_price', '0'),
                    'errors' => $errors,
                    'form' => $data,
                ]);
                return;
            }

            try {
                $orderId = Order::placeOrder($data, array_map(
                    fn($item) => ['product' => $item, 'qty' => $item['qty']],
                    $items
                ));
                // фиксируем факт согласия на обработку ПДн (SPEC решение 23)
                Consent::logConsent(Auth::getCustomerId(), $orderId, 'checkout');
                // гостевая корзина помечается конвертированной (crm.md п.3.5)
                CartModel::clearCart($orderId);
                $order = Order::getByNumber('ЕЛ-' . str_pad((string)$orderId, 6, '0', STR_PAD_LEFT));
                $orderItems = Order::getItems($orderId);
                OrderMailer::notifyOrder($order, $orderItems);
                View::renderView('cart/success', [
                    'order' => $order,
                    'items' => $orderItems,
                ]);
            } catch (\RuntimeException $ex) {
                View::renderView('cart/checkout', [
                    'items' => $items,
                    'delivery_price' => Settings::getSetting('delivery_price', '0'),
                    'errors' => [$ex->getMessage()],
                    'form' => $data,
                ]);
            }
            return;
        }

        View::renderView('cart/checkout', [
            'items' => $items,
            'delivery_price' => Settings::getSetting('delivery_price', '0'),
        ]);
    }
}
