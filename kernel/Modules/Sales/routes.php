<?php
declare(strict_types=1);

/**
 * Маршруты модуля Sales: витрина (корзина, оформление, заказы кабинета) и админка (CRM, заказы).
 */

use Kernel\Modules\Sales\Controllers;

return [
    // Витрина
    '/korzina'           => [Controllers\Cart::class, 'showCart'],
    '/korzina/add'       => [Controllers\Cart::class, 'addToCart', ['post', 'csrf_json']],
    '/korzina/update'    => [Controllers\Cart::class, 'updateCart', ['post', 'csrf']],
    '/korzina/remove'    => [Controllers\Cart::class, 'removeFromCart', ['post', 'csrf']],
    '/oformlenie'        => [Controllers\Cart::class, 'processCheckout', ['csrf']],
    '/account/orders'    => [Controllers\AccountOrders::class, 'showOrders', ['customer']],
    '/account/reorder'   => [Controllers\AccountOrders::class, 'repeatOrder', ['customer', 'post', 'csrf']],

    // Админка (CRM — главная админки, заказы)
    '/admin'               => [Controllers\Admin\Dashboard::class, 'showDashboard', ['admin']],
    '/admin/orders/view'   => [Controllers\Admin\Orders::class, 'showOrder', ['admin']],
    '/admin/orders/fragment' => [Controllers\Admin\Orders::class, 'showFragment', ['admin']],
    '/admin/orders/status' => [Controllers\Admin\Orders::class, 'updateOrderStatus', ['admin', 'post', 'csrf']],
    '/admin/orders/save'   => [Controllers\Admin\Orders::class, 'saveOrder', ['admin', 'post', 'csrf']],
];