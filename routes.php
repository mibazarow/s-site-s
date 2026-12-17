<?php
/**
 * Таблица маршрутов: URL → [контроллер, действие].
 * Параметр {slug} передаётся действием массивом.
 */

return [
    '/'                    => ['Controllers\Home', 'index'],
    '/kategoriya/{slug}'   => ['Controllers\Catalog', 'category'],
    '/tovar/{slug}'        => ['Controllers\Catalog', 'product'],
    '/poisk'               => ['Controllers\Catalog', 'search'],
    '/korzina'             => ['Controllers\Cart', 'index'],
    '/korzina/add'         => ['Controllers\Cart', 'add'],
    '/korzina/update'      => ['Controllers\Cart', 'update'],
    '/korzina/remove'      => ['Controllers\Cart', 'remove'],
    '/oformlenie'          => ['Controllers\Cart', 'checkout'],
    '/stranica/{slug}'     => ['Controllers\Page', 'show'],

    '/register'            => ['Controllers\Account', 'registerForm'],
    '/register/post'       => ['Controllers\Account', 'register'],
    '/login'               => ['Controllers\Account', 'loginForm'],
    '/login/post'          => ['Controllers\Account', 'login'],
    '/logout'              => ['Controllers\Account', 'logout'],
    '/account'             => ['Controllers\Account', 'index'],
    '/account/orders'      => ['Controllers\Account', 'orders'],
    '/account/reorder'     => ['Controllers\Account', 'reorder'],

    '/forgot'              => ['Controllers\Account', 'forgotForm'],
    '/forgot/post'         => ['Controllers\Account', 'forgot'],
    '/reset'               => ['Controllers\Account', 'resetForm'],
    '/reset/post'          => ['Controllers\Account', 'reset'],
];