<?php
declare(strict_types=1);

namespace Kernel\Controllers;

use Kernel\Core\View;

class Cart
{
    public function add(array $params = []): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!\Kernel\Core\Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['error' => 'csrf']);
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        $product = \Kernel\Models\Product::byId($id);
        if (!$product || (int)$product['quantity'] <= 0) {
            http_response_code(404);
            echo json_encode(['error' => 'not_found']);
            return;
        }

        \Kernel\Core\Cart::add($id, 1);
        echo json_encode(['count' => \Kernel\Core\Cart::count()]);
    }

    public function index(array $params = []): void
    {
        View::render('cart', [
            'menu' => \Kernel\Models\Category::menu(),
            'items' => \Kernel\Core\Cart::items(),
            'cart_count' => \Kernel\Core\Cart::count(),
        ]);
    }

    public function update(array $params = []): void
    {
        if (!\Kernel\Core\Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        $qty = (int)($_POST['qty'] ?? 0);
        if ($id > 0) {
            \Kernel\Core\Cart::update($id, $qty);
        }

        header('Location: /korzina');
        exit;
    }

    public function remove(array $params = []): void
    {
        if (!\Kernel\Core\Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            \Kernel\Core\Cart::remove($id);
        }

        header('Location: /korzina');
        exit;
    }

    public function checkout(array $params = []): void
    {
        $items = \Kernel\Core\Cart::items();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!\Kernel\Core\Csrf::check($_POST['csrf'] ?? null)) {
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

            if ($errors) {
                View::render('checkout', [
                    'menu' => \Kernel\Models\Category::menu(),
                    'items' => $items,
                    'cart_count' => \Kernel\Core\Cart::count(),
                    'delivery_price' => \Kernel\Core\Settings::get('delivery_price', '0'),
                    'errors' => $errors,
                    'form' => $data,
                ]);
                return;
            }

            try {
                $orderId = \Kernel\Models\Order::create($data, array_map(
                    fn($item) => ['product' => $item, 'qty' => $item['qty']],
                    $items
                ));
                $_SESSION['cart'] = [];
                $order = \Kernel\Models\Order::byNumber('ЕЛ-' . str_pad((string)$orderId, 6, '0', STR_PAD_LEFT));
                $orderItems = \Kernel\Models\Order::items($orderId);
                \Kernel\Core\Mailer::notifyOrder($order, $orderItems);
                View::render('order-success', [
                    'menu' => \Kernel\Models\Category::menu(),
                    'order' => $order,
                    'items' => $orderItems,
                ]);
            } catch (\RuntimeException $ex) {
                View::render('checkout', [
                    'menu' => \Kernel\Models\Category::menu(),
                    'items' => $items,
                    'cart_count' => \Kernel\Core\Cart::count(),
                    'delivery_price' => \Kernel\Core\Settings::get('delivery_price', '0'),
                    'errors' => [$ex->getMessage()],
                    'form' => $data,
                ]);
            }
            return;
        }

        View::render('checkout', [
            'menu' => \Kernel\Models\Category::menu(),
            'items' => $items,
            'cart_count' => \Kernel\Core\Cart::count(),
            'delivery_price' => \Kernel\Core\Settings::get('delivery_price', '0'),
        ]);
    }
}