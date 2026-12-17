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
    '/oformlenie'          => ['Controllers\Cart', 'checkout'],
    '/stranica/{slug}'     => ['Controllers\Page', 'show'],
];