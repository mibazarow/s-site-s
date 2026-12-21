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
    '/admin/login/post'    => [Controllers\Admin\Auth::class, 'loginAdmin'],
    '/admin/logout'        => [Controllers\Admin\Auth::class, 'logoutAdmin'],
    '/admin/password'      => [Controllers\Admin\Auth::class, 'showPasswordForm'],
    '/admin/password/save' => [Controllers\Admin\Auth::class, 'changePassword'],

    // Бэк-офис: настройки
    '/admin/settings'           => [Controllers\Admin\Settings::class, 'showSettings'],
    '/admin/settings/save'      => [Controllers\Admin\Settings::class, 'saveSettings'],
    '/admin/settings/test-email'=> [Controllers\Admin\Settings::class, 'sendTestEmail'],

    // Бэк-офис: бэкап и модули
    '/admin/backup'          => [Controllers\Admin\Backup::class, 'downloadBackup'],
    '/admin/modules'         => [Controllers\Admin\Modules::class, 'showModules'],
    '/admin/modules/install' => [Controllers\Admin\Modules::class, 'installModule'],
    '/admin/modules/toggle'  => [Controllers\Admin\Modules::class, 'toggleModule'],
];