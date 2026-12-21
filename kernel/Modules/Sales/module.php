<?php
declare(strict_types=1);

/**
 * Манифест модуля «Продажи» (SPEC п.6.3).
 * Корзина, оформление, заказы, статусы, списание/возврат остатков, CRM.
 */
return [
    'name'        => 'Sales',
    'title'       => 'Продажи',
    'version'     => '1.0.0',
    'description' => 'Корзина, оформление заказа, заказы и их статусы, CRM, повтор заказа',
    'requires'    => ['Catalog', 'Customers'],
    'routes'      => require __DIR__ . '/routes.php',
    'admin_menu'  => [
        [
            'title' => 'CRM',
            'url'   => '/admin',
            'sort'  => 10,
            'icon'  => '<path d="M3 3v18h18"/><path d="M7 15v3"/><path d="M11 10v8"/><path d="M15 13v5"/><path d="M19 6v12"/>',
        ],
    ],
];