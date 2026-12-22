<?php
declare(strict_types=1);

/**
 * Маршруты модуля Main: системная раздача загрузок и бэк-офис (auth, настройки, бэкап, модули).
 */

use Kernel\Modules\Main\Controllers;

return [
    // Системное: раздача загруженных файлов из storage/uploads
    '/uploads/{dir}/{file}' => [Controllers\Uploads::class, 'showFile'],

    // Бэк-офис: аутентификация админа
    '/admin/login'         => [Controllers\Admin\Auth::class, 'showLoginForm'],
    '/admin/login/post'    => [Controllers\Admin\Auth::class, 'loginAdmin', ['post', 'csrf']],
    '/admin/logout'        => [Controllers\Admin\Auth::class, 'logoutAdmin', ['admin', 'post', 'csrf']],
    '/admin/password'      => [Controllers\Admin\Auth::class, 'showPasswordForm', ['admin']],
    '/admin/password/save' => [Controllers\Admin\Auth::class, 'changePassword', ['admin', 'post', 'csrf']],

    // Бэк-офис: настройки
    '/admin/settings'           => [Controllers\Admin\Settings::class, 'showSettings', ['admin']],
    '/admin/settings/smtp'      => [Controllers\Admin\Settings::class, 'showSmtpSettings', ['admin']],
    '/admin/settings/crm'       => [Controllers\Admin\Settings::class, 'showCrmSettings', ['admin']],
    '/admin/settings/save'      => [Controllers\Admin\Settings::class, 'saveSettings', ['admin', 'post', 'csrf']],
    '/admin/settings/test-email'=> [Controllers\Admin\Settings::class, 'sendTestEmail', ['admin', 'post', 'csrf']],

    // Бэк-офис: бэкап и модули
    '/admin/backup'          => [Controllers\Admin\Backup::class, 'downloadBackup', ['admin', 'post', 'csrf']],
    '/admin/modules'         => [Controllers\Admin\Modules::class, 'showModules', ['admin']],
    '/admin/modules/install' => [Controllers\Admin\Modules::class, 'installModule', ['admin', 'post', 'csrf']],
    '/admin/modules/toggle'  => [Controllers\Admin\Modules::class, 'toggleModule', ['admin', 'post', 'csrf']],
];