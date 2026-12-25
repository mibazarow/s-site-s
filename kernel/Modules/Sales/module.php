<?php
declare(strict_types=1);

/**
 * Манифест модуля «Продажи» (SPEC п.6.3).
 * Корзина, заказы, статусы, списание/возврат остатков, повтор заказа.
 * Оформление и админ-карточку заказа оркестрирует Main; CRM вынесена в Crm (решение 28).
 */
return [
    'name'        => 'Sales',
    'title'       => 'Продажи',
    'version'     => '1.0.0',
    'description' => 'Корзина, заказы и статусы, списание/возврат остатков, повтор заказа',
    'requires'    => ['Catalog', 'Customers'], // FK заказов/корзины на customers_accounts и catalog_products
    'routes'      => require __DIR__ . '/routes.php',
    'admin_menu'  => [
        [
            'title' => 'Заказы',
            'url'   => '/admin',
            'group' => 'crm',
            'sort'  => 10,
            'icon'  => '<path d="M3 3v18h18"/><path d="M7 15v3"/><path d="M11 10v8"/><path d="M15 13v5"/><path d="M19 6v12"/>',
        ],
    ],
];