<?php
declare(strict_types=1);

/**
 * Манифест модуля «Main» — ядро CMS: платформа (Http, Auth, Security, Text, Mail, Database,
 * View, Caching, Settings, Storage, Modules), оркестратор и бэк-офис. Выключить нельзя.
 */
return [
    'name'        => 'Main',
    'title'       => 'Главный модуль',
    'version'     => '1.2.0',
    'description' => 'Ядро CMS: платформа по назначениям, оркестрация модулей, админ-оболочка, настройки, заказы, персональные данные, бэкап',
    'requires'    => [],
    'routes'      => require __DIR__ . '/routes.php',
    'admin_menu_groups' => [
        'crm' => [
            'title' => 'CRM',
            'sort'  => 10,
            'icon'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
        ],
        'content' => [
            'title' => 'Контент',
            'sort'  => 20,
            'icon'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/>',
        ],
        'settings' => [
            'title' => 'Настройки',
            'sort'  => 80,
            'icon'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09A1.65 1.65 0 0 0 19.4 15z"/>',
        ],
    ],
    'admin_menu'  => [
        [
            'title' => 'Персональные данные',
            'url'   => '/admin/privacy',
            'group' => 'crm',
            'sort'  => 40,
            'icon'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/>',
        ],
        [
            'title' => 'Основные настройки',
            'url'   => '/admin/settings',
            'group' => 'settings',
            'sort'  => 80,
            'icon'  => '<path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="7" cy="18" r="2"/>',
        ],
        [
            'title' => 'SMTP',
            'url'   => '/admin/settings/smtp',
            'group' => 'settings',
            'sort'  => 81,
            'icon'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        ],
        [
            'title' => 'CRM',
            'url'   => '/admin/settings/crm',
            'group' => 'settings',
            'sort'  => 82,
            'icon'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
        ],
        [
            'title' => 'Модули',
            'url'   => '/admin/modules',
            'group' => 'settings',
            'sort'  => 90,
            'icon'  => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>',
        ],
    ],
];
