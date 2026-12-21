<?php
declare(strict_types=1);

/**
 * Маршруты модуля Sales: витрина (корзина, оформление, заказы кабинета) и админка (CRM, заказы).
 */

use Kernel\Modules\Sales\Controllers;

return [
    // Витрина
    '/korzina'           => [Controllers\Cart::class, 'showCart'],
    '/korzina/add'       => [Controllers\Cart::class, 'addToCart'],
    '/korzina/update'    => [Controllers\Cart::class, 'updateCart'],
    '/korzina/remove'    => [Controllers\Cart::class, 'removeFromCart'],
    '/oformlenie'        => [Controllers\Cart::class, 'processCheckout'],
    '/account/orders'    => [Controllers\AccountOrders::class, 'showOrders'],
    '/account/reorder'   => [Controllers\AccountOrders::class, 'repeatOrder'],

    // Админка (CRM — главная админки, заказы)
    '/admin'               => [Controllers\Admin\Dashboard::class, 'showDashboard'],
    '/admin/orders/view'   => [Controllers\Admin\Orders::class, 'showOrder'],
    '/admin/orders/fragment' => [Controllers\Admin\Orders::class, 'showFragment'],
    '/admin/orders/status' => [Controllers\Admin\Orders::class, 'updateOrderStatus'],
    '/admin/orders/save'   => [Controllers\Admin\Orders::class, 'saveOrder'],
];