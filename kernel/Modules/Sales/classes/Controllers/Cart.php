<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Controllers;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Mailer;
use Kernel\Core\Settings;
use Kernel\Core\View;
use Kernel\Modules\Catalog\Models\Product;
use Kernel\Modules\Customers\Models\Consent;
use Kernel\Modules\Sales\Models\Cart as CartModel;
use Kernel\Modules\Sales\Models\Order;

/**
 * Витрина Sales: корзина и оформление заказа.
 */
class Cart
{
    public function addToCart(array $params = []): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['error' => 'csrf']);
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        $product = Product::getById($id);
        if (!$product || (int)$product['quantity'] <= 0) {
            http_response_code(404);
            echo json_encode(['error' => 'not_found']);
            return;
        }

        CartModel::addProduct($id, 1);
        echo json_encode(['count' => CartModel::getCount()]);
    }

    public function showCart(array $params = []): void
    {
        View::renderView('cart/index', [
            'items' => CartModel::getItems(),
        ]);
    }

    public function updateCart(array $params = []): void
    {
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        $qty = (int)($_POST['qty'] ?? 0);
        if ($id > 0) {
            CartModel::updateQuantity($id, $qty);
        }

        header('Location: /korzina');
        exit;
    }

    public function removeFromCart(array $params = []): void
    {
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            CartModel::removeProduct($id);
        }

        header('Location: /korzina');
        exit;
    }

    public function processCheckout(array $params = []): void
    {
        $items = CartModel::getItems();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
                http_response_code(403);
                exit('Неверный CSRF-токен');
            }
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
                $_SESSION['cart'] = [];
                $order = Order::getByNumber('ЕЛ-' . str_pad((string)$orderId, 6, '0', STR_PAD_LEFT));
                $orderItems = Order::getItems($orderId);
                Mailer::notifyOrder($order, $orderItems);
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