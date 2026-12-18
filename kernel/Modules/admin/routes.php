<?php
/**
 * Маршруты админки. Все действия — под Auth::requireAdmin() + Csrf.
 */

return [
    '/admin'                => ['Kernel\Modules\admin\Controllers\Dashboard', 'index'],
    '/admin/login'          => ['Kernel\Modules\admin\Controllers\Auth', 'loginForm'],
    '/admin/login/post'     => ['Kernel\Modules\admin\Controllers\Auth', 'login'],
    '/admin/logout'        => ['Kernel\Modules\admin\Controllers\Auth', 'logout'],
    '/admin/password'      => ['Kernel\Modules\admin\Controllers\Auth', 'passwordForm'],
    '/admin/password/save' => ['Kernel\Modules\admin\Controllers\Auth', 'changePassword'],

    '/admin/products'       => ['Kernel\Modules\admin\Controllers\Products', 'index'],
    '/admin/products/edit'  => ['Kernel\Modules\admin\Controllers\Products', 'editForm'],
    '/admin/products/save'  => ['Kernel\Modules\admin\Controllers\Products', 'save'],
    '/admin/products/delete' => ['Kernel\Modules\admin\Controllers\Products', 'delete'],

    '/admin/categories'       => ['Kernel\Modules\admin\Controllers\Categories', 'index'],
    '/admin/categories/edit'  => ['Kernel\Modules\admin\Controllers\Categories', 'editForm'],
    '/admin/categories/save'  => ['Kernel\Modules\admin\Controllers\Categories', 'save'],
    '/admin/categories/delete' => ['Kernel\Modules\admin\Controllers\Categories', 'delete'],

    '/admin/orders'        => ['Kernel\Modules\admin\Controllers\Orders', 'index'],
    '/admin/orders/view'   => ['Kernel\Modules\admin\Controllers\Orders', 'view'],
    '/admin/orders/status' => ['Kernel\Modules\admin\Controllers\Orders', 'status'],

    '/admin/pages'        => ['Kernel\Modules\admin\Controllers\Pages', 'index'],
    '/admin/pages/edit'   => ['Kernel\Modules\admin\Controllers\Pages', 'editForm'],
    '/admin/pages/save'   => ['Kernel\Modules\admin\Controllers\Pages', 'save'],

    '/admin/menu'         => ['Kernel\Modules\admin\Controllers\Menu', 'index'],
    '/admin/menu/edit'    => ['Kernel\Modules\admin\Controllers\Menu', 'editForm'],
    '/admin/menu/save'    => ['Kernel\Modules\admin\Controllers\Menu', 'save'],
    '/admin/menu/delete'  => ['Kernel\Modules\admin\Controllers\Menu', 'delete'],

    '/admin/media'         => ['Kernel\Modules\admin\Controllers\Media', 'index'],
    '/admin/media/upload'  => ['Kernel\Modules\admin\Controllers\Media', 'upload'],
    '/admin/media/delete'  => ['Kernel\Modules\admin\Controllers\Media', 'delete'],

    '/admin/settings'     => ['Kernel\Modules\admin\Controllers\Settings', 'index'],
    '/admin/settings/save' => ['Kernel\Modules\admin\Controllers\Settings', 'save'],
    '/admin/settings/test-email' => ['Kernel\Modules\admin\Controllers\Settings', 'testEmail'],

    '/admin/backup'       => ['Kernel\Modules\admin\Controllers\Backup', 'download'],

    '/admin/seo/sitemap'  => ['Kernel\Modules\admin\Controllers\Seo', 'regenerate'],
];