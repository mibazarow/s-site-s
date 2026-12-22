<?php
declare(strict_types=1);

/**
 * Манифест модуля «Клиенты» (SPEC п.6.3).
 * Регистрация и вход покупателей, сброс пароля, личный кабинет.
 */
return [
    'name'        => 'Customers',
    'title'       => 'Клиенты',
    'version'     => '1.0.0',
    'description' => 'Аккаунты покупателей: регистрация, вход, сброс пароля, профиль',
    'requires'    => ['Sales'], // при входе мигрирует гостевая корзина (Sales\Cart)
    'routes'      => require __DIR__ . '/routes.php',
    'admin_menu'  => [
        [
            'title' => 'Персональные данные',
            'url'   => '/admin/privacy',
            'group' => 'crm',
            'sort'  => 40,
            'icon'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/>',
        ],
    ],
];