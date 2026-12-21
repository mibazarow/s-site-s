<?php
/**
 * Маршруты модуля Customers: регистрация, вход, сброс пароля, личный кабинет.
 */

use Kernel\Modules\Customers\Controllers;

return [
    '/register'      => [Controllers\Account::class, 'showRegisterForm'],
    '/register/post' => [Controllers\Account::class, 'register'],
    '/login'         => [Controllers\Account::class, 'showLoginForm'],
    '/login/post'    => [Controllers\Account::class, 'login'],
    '/logout'        => [Controllers\Account::class, 'logout'],
    '/account'       => [Controllers\Account::class, 'showAccount'],

    '/forgot'        => [Controllers\Account::class, 'showForgotForm'],
    '/forgot/post'   => [Controllers\Account::class, 'requestReset'],
    '/reset'         => [Controllers\Account::class, 'showResetForm'],
    '/reset/post'    => [Controllers\Account::class, 'resetPassword'],

    // Админка: персональные данные — журнал согласий и операции удаления/обезличивания
    '/admin/privacy'             => [Controllers\Admin\Privacy::class, 'page'],
    '/admin/privacy/consent'     => [Controllers\Admin\Privacy::class, 'deleteConsent'],
    '/admin/privacy/anonymize'   => [Controllers\Admin\Privacy::class, 'anonymize'],
    '/admin/privacy/purge'       => [Controllers\Admin\Privacy::class, 'purge'],
];