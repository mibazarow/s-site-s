<?php
declare(strict_types=1);

/**
 * Манифест модуля «CRM» (SPEC п.6.3, решение 28).
 * Клиенты «360°»: сегменты, теги, заметки, адресная книга, задачи, аналитика,
 * брошенные корзины. Классово зависит от Sales; Customers/Catalog читает в отчётных выборках.
 */
return [
    'name'        => 'Crm',
    'title'       => 'CRM',
    'version'     => '1.0.0',
    'description' => 'Клиенты: карточки, сегменты, теги, заметки, адреса, задачи, аналитика, брошенные корзины',
    'requires'    => ['Sales', 'Customers', 'Catalog'],
    'routes'      => require __DIR__ . '/routes.php',
    'admin_menu'  => [
        [
            'title' => 'Клиенты',
            'url'   => '/admin/customers',
            'group' => 'crm',
            'sort'  => 11,
            'icon'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
        ],
        [
            'title' => 'Аналитика',
            'url'   => '/admin/analytics',
            'group' => 'crm',
            'sort'  => 12,
            'icon'  => '<path d="M3 3v18h18"/><path d="M7 14l4-4 3 3 5-6"/>',
        ],
        [
            'title' => 'Корзины',
            'url'   => '/admin/carts',
            'group' => 'crm',
            'sort'  => 13,
            'icon'  => '<circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/><path d="M3 4h2l2.4 12.2a1 1 0 0 0 1 .8h8.7a1 1 0 0 0 1-.8L20 8H6"/>',
        ],
        [
            'title' => 'Задачи',
            'url'   => '/admin/tasks',
            'group' => 'crm',
            'sort'  => 14,
            'icon'  => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/>',
        ],
    ],
];
