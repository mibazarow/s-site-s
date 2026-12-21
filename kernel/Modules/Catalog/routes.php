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
    '/admin/catalog'          => [Controllers\Admin\Catalog::class, 'showCatalog'],
    '/admin/products/json'    => [Controllers\Admin\Products::class, 'getProductData'],
    '/admin/products/save'    => [Controllers\Admin\Products::class, 'saveProduct'],
    '/admin/products/delete'  => [Controllers\Admin\Products::class, 'deleteProduct'],
    '/admin/categories/save'  => [Controllers\Admin\Categories::class, 'saveCategory'],
    '/admin/categories/delete'=> [Controllers\Admin\Categories::class, 'deleteCategory'],
];