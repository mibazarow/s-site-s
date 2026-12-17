<?php

namespace Controllers;

use View;

class Cart
{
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