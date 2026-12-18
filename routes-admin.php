<?php
/**
 * Маршруты админки. Все действия — под Auth::requireAdmin() + Csrf.
 */

return [
    '/admin'                => ['Kernel\Controllers\Admin\Dashboard', 'index'],
    '/admin/login'          => ['Kernel\Controllers\Admin\Auth', 'loginForm'],
    '/admin/login/post'     => ['Kernel\Controllers\Admin\Auth', 'login'],
    '/admin/logout'        => ['Kernel\Controllers\Admin\Auth', 'logout'],
    '/admin/password'      => ['Kernel\Controllers\Admin\Auth', 'passwordForm'],
    '/admin/password/save' => ['Kernel\Controllers\Admin\Auth', 'changePassword'],

    '/admin/products'       => ['Kernel\Controllers\Admin\Products', 'index'],
    '/admin/products/edit'  => ['Kernel\Controllers\Admin\Products', 'editForm'],
    '/admin/products/save'  => ['Kernel\Controllers\Admin\Products', 'save'],
    '/admin/products/delete' => ['Kernel\Controllers\Admin\Products', 'delete'],

    '/admin/categories'       => ['Kernel\Controllers\Admin\Categories', 'index'],
    '/admin/categories/edit'  => ['Kernel\Controllers\Admin\Categories', 'editForm'],
    '/admin/categories/save'  => ['Kernel\Controllers\Admin\Categories', 'save'],
    '/admin/categories/delete' => ['Kernel\Controllers\Admin\Categories', 'delete'],

    '/admin/orders'        => ['Kernel\Controllers\Admin\Orders', 'index'],
    '/admin/orders/view'   => ['Kernel\Controllers\Admin\Orders', 'view'],
    '/admin/orders/status' => ['Kernel\Controllers\Admin\Orders', 'status'],

    '/admin/pages'        => ['Kernel\Controllers\Admin\Pages', 'index'],
    '/admin/pages/edit'   => ['Kernel\Controllers\Admin\Pages', 'editForm'],
    '/admin/pages/save'   => ['Kernel\Controllers\Admin\Pages', 'save'],

    '/admin/menu'         => ['Kernel\Controllers\Admin\Menu', 'index'],
    '/admin/menu/edit'    => ['Kernel\Controllers\Admin\Menu', 'editForm'],
    '/admin/menu/save'    => ['Kernel\Controllers\Admin\Menu', 'save'],
    '/admin/menu/delete'  => ['Kernel\Controllers\Admin\Menu', 'delete'],

    '/admin/media'         => ['Kernel\Controllers\Admin\Media', 'index'],
    '/admin/media/upload'  => ['Kernel\Controllers\Admin\Media', 'upload'],
    '/admin/media/delete'  => ['Kernel\Controllers\Admin\Media', 'delete'],

    '/admin/settings'     => ['Kernel\Controllers\Admin\Settings', 'index'],
    '/admin/settings/save' => ['Kernel\Controllers\Admin\Settings', 'save'],
    '/admin/settings/test-email' => ['Kernel\Controllers\Admin\Settings', 'testEmail'],

    '/admin/backup'       => ['Kernel\Controllers\Admin\Backup', 'download'],

    '/admin/seo/sitemap'  => ['Kernel\Controllers\Admin\Seo', 'regenerate'],
];