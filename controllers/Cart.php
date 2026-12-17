<?php
declare(strict_types=1);

namespace Controllers;

use View;

class Cart
{
    public function add(array $params = []): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!\Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['error' => 'csrf']);
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        $product = \Product::byId($id);
        if (!$product || (int)$product['quantity'] <= 0) {
            http_response_code(404);
            echo json_encode(['error' => 'not_found']);
            return;
        }

        \Cart::add($id, 1);
        echo json_encode(['count' => \Cart::count()]);
    }

    public function index(array $params = []): void
    {
        View::render('cart', [
            'menu' => \Category::menu(),
            'items' => \Cart::items(),
            'cart_count' => \Cart::count(),
        ]);
    }

    public function update(array $params = []): void
    {
        if (!\Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        $qty = (int)($_POST['qty'] ?? 0);
        if ($id > 0) {
            \Cart::update($id, $qty);
        }

        header('Location: /korzina');
        exit;
    }

    public function remove(array $params = []): void
    {
        if (!\Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            \Cart::remove($id);
        }

        header('Location: /korzina');
        exit;
    }

    public function checkout(array $params = []): void
    {
        $items = \Cart::items();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!\Csrf::check($_POST['csrf'] ?? null)) {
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
                    'menu' => \Category::menu(),
                    'items' => $items,
                    'cart_count' => \Cart::count(),
                    'delivery_price' => \Settings::get('delivery_price', '0'),
                    'errors' => $errors,
                    'form' => $data,
                ]);
                return;
            }

            try {
                $orderId = \Order::create($data, array_map(
                    fn($item) => ['product' => $item, 'qty' => $item['qty']],
                    $items
                ));
                $_SESSION['cart'] = [];
                $order = \Order::byNumber('ЕЛ-' . str_pad((string)$orderId, 6, '0', STR_PAD_LEFT));
                $orderItems = \Order::items($orderId);
                \Mailer::notifyOrder($order, $orderItems);
                View::render('order-success', [
                    'menu' => \Category::menu(),
                    'order' => $order,
                    'items' => $orderItems,
                ]);
            } catch (\RuntimeException $ex) {
                View::render('checkout', [
                    'menu' => \Category::menu(),
                    'items' => $items,
                    'cart_count' => \Cart::count(),
                    'delivery_price' => \Settings::get('delivery_price', '0'),
                    'errors' => [$ex->getMessage()],
                    'form' => $data,
                ]);
            }
            return;
        }

        View::render('checkout', [
            'menu' => \Category::menu(),
            'items' => $items,
            'cart_count' => \Cart::count(),
            'delivery_price' => \Settings::get('delivery_price', '0'),
        ]);
    }
}