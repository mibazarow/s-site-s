<?php
/**
 * Таблица маршрутов: URL → [контроллер, действие].
 * Параметр {slug} передаётся действием массивом.
 */

return [
    '/'                    => ['Kernel\Controllers\Home', 'index'],
    '/kategoriya/{slug}'   => ['Kernel\Controllers\Catalog', 'category'],
    '/tovar/{slug}'        => ['Kernel\Controllers\Catalog', 'product'],
    '/poisk'               => ['Kernel\Controllers\Catalog', 'search'],
    '/korzina'             => ['Kernel\Controllers\Cart', 'index'],
    '/korzina/add'         => ['Kernel\Controllers\Cart', 'add'],
    '/korzina/update'      => ['Kernel\Controllers\Cart', 'update'],
    '/korzina/remove'      => ['Kernel\Controllers\Cart', 'remove'],
    '/oformlenie'          => ['Kernel\Controllers\Cart', 'checkout'],
    '/stranica/{slug}'     => ['Kernel\Controllers\Page', 'show'],

    '/register'            => ['Kernel\Controllers\Account', 'registerForm'],
    '/register/post'       => ['Kernel\Controllers\Account', 'register'],
    '/login'               => ['Kernel\Controllers\Account', 'loginForm'],
    '/login/post'          => ['Kernel\Controllers\Account', 'login'],
    '/logout'              => ['Kernel\Controllers\Account', 'logout'],
    '/account'             => ['Kernel\Controllers\Account', 'index'],
    '/account/orders'      => ['Kernel\Controllers\Account', 'orders'],
    '/account/reorder'     => ['Kernel\Controllers\Account', 'reorder'],

    '/forgot'              => ['Kernel\Controllers\Account', 'forgotForm'],
    '/forgot/post'         => ['Kernel\Controllers\Account', 'forgot'],
    '/reset'               => ['Kernel\Controllers\Account', 'resetForm'],
    '/reset/post'          => ['Kernel\Controllers\Account', 'reset'],

    // Раздача загрузок из storage/uploads (медиа, фото товаров, логотип) — отдаёт сама CMS
    '/uploads/{dir}/{file}' => ['Kernel\Controllers\Uploads', 'show'],
];