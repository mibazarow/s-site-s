<?php
declare(strict_types=1);

/**
 * Маршруты модуля Sales: витрина (корзина, кабинет) и список заказов в админке.
 * Оформление и админ-карточка заказа — в маршрутах Main.
 */

use Kernel\Modules\Sales\Controllers;

return [
    // Витрина
    '/korzina'           => [Controllers\Cart::class, 'showCart'],
    '/korzina/add'       => [Controllers\Cart::class, 'addToCart', ['post', 'csrf_json']],
    '/korzina/update'    => [Controllers\Cart::class, 'updateCart', ['post', 'csrf']],
    '/korzina/remove'    => [Controllers\Cart::class, 'removeFromCart', ['post', 'csrf']],
    '/account/orders'    => [Controllers\AccountOrders::class, 'showOrders', ['customer']],
    '/account/reorder'   => [Controllers\AccountOrders::class, 'repeatOrder', ['customer', 'post', 'csrf']],

    // Админка (CRM — главная админки, заказы)
    '/admin'               => [Controllers\Admin\Dashboard::class, 'showDashboard', ['admin']],
];