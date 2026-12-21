<?php
declare(strict_types=1);

/**
 * Маршруты модуля Customers: регистрация, вход, сброс пароля, личный кабинет.
 */

use Kernel\Modules\Customers\Controllers;

return [
    '/register'      => [Controllers\Account::class, 'showRegisterForm'],
    '/register/post' => [Controllers\Account::class, 'registerCustomer'],
    '/login'         => [Controllers\Account::class, 'showLoginForm'],
    '/login/post'    => [Controllers\Account::class, 'loginCustomer'],
    '/logout'        => [Controllers\Account::class, 'logoutCustomer'],
    '/account'       => [Controllers\Account::class, 'showAccount'],

    '/forgot'        => [Controllers\Account::class, 'showForgotForm'],
    '/forgot/post'   => [Controllers\Account::class, 'requestReset'],
    '/reset'         => [Controllers\Account::class, 'showResetForm'],
    '/reset/post'    => [Controllers\Account::class, 'resetPassword'],

    // Админка: персональные данные — журнал согласий и операции удаления/обезличивания
    '/admin/privacy'             => [Controllers\Admin\Privacy::class, 'showPrivacy'],
    '/admin/privacy/consent'     => [Controllers\Admin\Privacy::class, 'deleteConsent'],
    '/admin/privacy/anonymize'   => [Controllers\Admin\Privacy::class, 'anonymize'],
    '/admin/privacy/purge'       => [Controllers\Admin\Privacy::class, 'purge'],
];