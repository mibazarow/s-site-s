<?php
declare(strict_types=1);

/**
 * Маршруты Main: витрина (главная, оформление), раздача загрузок и бэк-офис
 * (auth, настройки, заказы, персональные данные, бэкап, модули).
 */

use Kernel\Modules\Main\Controllers;

return [
    // Витрина: главная страница — композиция Catalog + Content (оркестрация в Main)
    '/' => [Controllers\Home::class, 'showHome'],
    // Витрина: оформление заказа — оркестрация Sales + Customers + уведомлений
    '/oformlenie' => [Controllers\Checkout::class, 'processCheckout', ['csrf']],

    // Системное: раздача загруженных файлов из storage/uploads
    '/uploads/{dir}/{file}' => [Controllers\Uploads::class, 'showFile'],

    // Бэк-офис: аутентификация админа
    '/admin/login'         => [Controllers\Admin\Auth::class, 'showLoginForm'],
    '/admin/login/post'    => [Controllers\Admin\Auth::class, 'loginAdmin', ['post', 'csrf']],
    '/admin/logout'        => [Controllers\Admin\Auth::class, 'logoutAdmin', ['admin', 'post', 'csrf']],
    '/admin/password'      => [Controllers\Admin\Auth::class, 'showPasswordForm', ['admin']],
    '/admin/password/save' => [Controllers\Admin\Auth::class, 'changePassword', ['admin', 'post', 'csrf']],

    // Бэк-офис: встроенная документация (Markdown-файлы в /docs)
    '/admin/docs'                  => [Controllers\Admin\Docs::class, 'showUser', ['admin']],
    '/admin/docs/user/{section}'   => [Controllers\Admin\Docs::class, 'showUser', ['admin']],
    '/admin/docs/developer'        => [Controllers\Admin\Docs::class, 'showDeveloper', ['admin']],
    '/admin/docs/developer/{section}' => [Controllers\Admin\Docs::class, 'showDeveloper', ['admin']],

    // Бэк-офис: настройки
    '/admin/settings'           => [Controllers\Admin\Settings::class, 'showSettings', ['admin']],
    '/admin/settings/smtp'      => [Controllers\Admin\Settings::class, 'showSmtpSettings', ['admin']],
    '/admin/settings/crm'       => [Controllers\Admin\Settings::class, 'showCrmSettings', ['admin']],
    '/admin/settings/save'      => [Controllers\Admin\Settings::class, 'saveSettings', ['admin', 'post', 'csrf']],
    '/admin/settings/test-email'=> [Controllers\Admin\Settings::class, 'sendTestEmail', ['admin', 'post', 'csrf']],

    // Бэк-офис: персональные данные (Customers + Sales + Crm — оркестрация в Main)
    '/admin/privacy'           => [Controllers\Admin\Privacy::class, 'showPrivacy', ['admin']],
    '/admin/privacy/consent'   => [Controllers\Admin\Privacy::class, 'deleteConsent', ['admin', 'post', 'csrf']],
    '/admin/privacy/anonymize' => [Controllers\Admin\Privacy::class, 'anonymizeCustomer', ['admin', 'post', 'csrf']],
    '/admin/privacy/purge'     => [Controllers\Admin\Privacy::class, 'purgeCustomer', ['admin', 'post', 'csrf']],

    // Бэк-офис: заказы (Sales + Crm — оркестрация в Main)
    '/admin/orders/view'     => [Controllers\Admin\Orders::class, 'showOrder', ['admin']],
    '/admin/orders/fragment' => [Controllers\Admin\Orders::class, 'showFragment', ['admin']],
    '/admin/orders/status'   => [Controllers\Admin\Orders::class, 'updateOrderStatus', ['admin', 'post', 'csrf']],
    '/admin/orders/save'     => [Controllers\Admin\Orders::class, 'saveOrder', ['admin', 'post', 'csrf']],

    // Бэк-офис: бэкап и модули
    '/admin/backup'          => [Controllers\Admin\Backup::class, 'downloadBackup', ['admin', 'post', 'csrf']],
    '/admin/modules'         => [Controllers\Admin\Modules::class, 'showModules', ['admin']],
    '/admin/modules/install' => [Controllers\Admin\Modules::class, 'installModule', ['admin', 'post', 'csrf']],
    '/admin/modules/toggle'  => [Controllers\Admin\Modules::class, 'toggleModule', ['admin', 'post', 'csrf']],
];