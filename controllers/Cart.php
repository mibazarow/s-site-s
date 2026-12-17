<?php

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

    public function checkout(array $params = []): void
    {
        View::render('checkout', [
            'menu' => \Category::menu(),
            'items' => \Cart::items(),
            'cart_count' => \Cart::count(),
            'delivery_price' => \Settings::get('delivery_price', '0'),
        ]);
    }
}