<?php
declare(strict_types=1);

/**
 * Манифест модуля «Контент» (SPEC п.6.3).
 * Страницы, меню, медиа-библиотека, SEO (sitemap, canonical).
 */
return [
    'name'        => 'Content',
    'title'       => 'Контент',
    'version'     => '1.0.0',
    'description' => 'Статичные страницы, автосборка меню, медиа-библиотека, генерация sitemap',
    'requires'    => ['Catalog'], // меню и sitemap используют категории/товары Catalog
    'routes'      => require __DIR__ . '/routes.php',
    'admin_menu'  => [
        [
            'title' => 'Страницы',
            'url'   => '/admin/pages',
            'group' => 'content',
            'sort'  => 30,
            'icon'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/>',
        ],
        [
            'title' => 'Блог',
            'url'   => '/admin/articles',
            'group' => 'content',
            'sort'  => 35,
            'icon'  => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        ],
        [
            'title' => 'Медиа',
            'url'   => '/admin/media',
            'group' => 'content',
            'sort'  => 40,
            'icon'  => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/>',
        ],
    ],
];