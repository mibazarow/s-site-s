<?php
declare(strict_types=1);

/**
 * Маршруты модуля Catalog: витрина (главная, категория, товар, поиск) и админка каталога.
 */

use Kernel\Modules\Catalog\Controllers;

return [
    // Витрина
    '/'                       => [Controllers\Home::class, 'showHome'],
    '/kategoriya/{slug}'      => [Controllers\Catalog::class, 'showCategory'],
    '/tovar/{slug}'           => [Controllers\Catalog::class, 'showProduct'],
    '/poisk'                  => [Controllers\Catalog::class, 'searchProducts'],

    // Админка
    '/admin/catalog'          => [Controllers\Admin\Catalog::class, 'showCatalog', ['admin']],
    '/admin/products/json'    => [Controllers\Admin\Products::class, 'getProductData', ['admin']],
    '/admin/products/save'    => [Controllers\Admin\Products::class, 'saveProduct', ['admin', 'post', 'csrf']],
    '/admin/products/delete'  => [Controllers\Admin\Products::class, 'deleteProduct', ['admin', 'post', 'csrf']],
    '/admin/categories/save'  => [Controllers\Admin\Categories::class, 'saveCategory', ['admin', 'post', 'csrf']],
    '/admin/categories/delete'=> [Controllers\Admin\Categories::class, 'deleteCategory', ['admin', 'post', 'csrf']],
    '/admin/properties/create'=> [Controllers\Admin\Properties::class, 'create', ['admin', 'post', 'csrf_json']],
];