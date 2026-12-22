<?php
declare(strict_types=1);

/**
 * Манифест модуля «Каталог» (SPEC п.6.3).
 * Ассортимент: товары, категории, цены, остатки, фото, свойства, теги, поиск.
 */
return [
    'name'        => 'Catalog',
    'title'       => 'Каталог',
    'version'     => '1.0.0',
    'description' => 'Товары, категории, цены, остатки, фото товаров, поиск по каталогу',
    'requires'    => [],
    'routes'      => require __DIR__ . '/routes.php',
    'admin_menu'  => [
        [
            'title' => 'Каталог',
            'url'   => '/admin/catalog',
            'group' => 'content',
            'sort'  => 20,
            'icon'  => '<path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
        ],
    ],
];