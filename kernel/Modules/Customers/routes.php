<?php
declare(strict_types=1);

/**
 * Маршруты модуля Customers: регистрация, вход, сброс пароля, личный кабинет.
 */

use Kernel\Modules\Customers\Controllers;

return [
    '/register'      => [Controllers\Account::class, 'showRegisterForm'],
    '/register/post' => [Controllers\Account::class, 'registerCustomer', ['post', 'csrf']],
    '/login'         => [Controllers\Account::class, 'showLoginForm'],
    '/login/post'    => [Controllers\Account::class, 'loginCustomer', ['post', 'csrf']],
    '/logout'        => [Controllers\Account::class, 'logoutCustomer', ['post', 'csrf']],
    '/account'       => [Controllers\Account::class, 'showAccount', ['customer']],

    '/forgot'        => [Controllers\Account::class, 'showForgotForm'],
    '/forgot/post'   => [Controllers\Account::class, 'requestReset', ['post', 'csrf']],
    '/reset'         => [Controllers\Account::class, 'showResetForm'],
    '/reset/post'    => [Controllers\Account::class, 'resetPassword', ['post', 'csrf']],

    // Админка: персональные данные — журнал согласий и операции удаления/обезличивания
    '/admin/privacy'             => [Controllers\Admin\Privacy::class, 'showPrivacy', ['admin']],
    '/admin/privacy/consent'     => [Controllers\Admin\Privacy::class, 'deleteConsent', ['admin', 'post', 'csrf']],
    '/admin/privacy/anonymize'   => [Controllers\Admin\Privacy::class, 'anonymizeCustomer', ['admin', 'post', 'csrf']],
    '/admin/privacy/purge'       => [Controllers\Admin\Privacy::class, 'purgeCustomer', ['admin', 'post', 'csrf']],
];