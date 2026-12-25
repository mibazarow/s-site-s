<?php
declare(strict_types=1);

/**
 * Маршруты модуля Customers: регистрация, вход, сброс пароля, личный кабинет.
 * Админ-раздел персональных данных — в маршрутах Main.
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

    // Админка персональных данных перенесена в Main (оркестрация Customers + Sales + Crm).
];