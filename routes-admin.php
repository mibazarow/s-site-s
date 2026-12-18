<?php
/**
 * Маршруты админки. Все действия — под Auth::requireAdmin() + Csrf.
 */

return [
    '/admin'                => ['Controllers\Admin\Dashboard', 'index'],
    '/admin/login'          => ['Controllers\Admin\Auth', 'loginForm'],
    '/admin/login/post'     => ['Controllers\Admin\Auth', 'login'],
    '/admin/logout'        => ['Controllers\Admin\Auth', 'logout'],
    '/admin/password'      => ['Controllers\Admin\Auth', 'passwordForm'],
    '/admin/password/save' => ['Controllers\Admin\Auth', 'changePassword'],

    '/admin/products'       => ['Controllers\Admin\Products', 'index'],
    '/admin/products/edit'  => ['Controllers\Admin\Products', 'editForm'],
    '/admin/products/save'  => ['Controllers\Admin\Products', 'save'],
    '/admin/products/delete' => ['Controllers\Admin\Products', 'delete'],

    '/admin/categories'       => ['Controllers\Admin\Categories', 'index'],
    '/admin/categories/edit'  => ['Controllers\Admin\Categories', 'editForm'],
    '/admin/categories/save'  => ['Controllers\Admin\Categories', 'save'],
    '/admin/categories/delete' => ['Controllers\Admin\Categories', 'delete'],

    '/admin/orders'        => ['Controllers\Admin\Orders', 'index'],
    '/admin/orders/view'   => ['Controllers\Admin\Orders', 'view'],
    '/admin/orders/status' => ['Controllers\Admin\Orders', 'status'],

    '/admin/pages'        => ['Controllers\Admin\Pages', 'index'],
    '/admin/pages/edit'   => ['Controllers\Admin\Pages', 'editForm'],
    '/admin/pages/save'   => ['Controllers\Admin\Pages', 'save'],

    '/admin/menu'         => ['Controllers\Admin\Menu', 'index'],
    '/admin/menu/edit'    => ['Controllers\Admin\Menu', 'editForm'],
    '/admin/menu/save'    => ['Controllers\Admin\Menu', 'save'],
    '/admin/menu/delete'  => ['Controllers\Admin\Menu', 'delete'],

    '/admin/media'         => ['Controllers\Admin\Media', 'index'],
    '/admin/media/upload'  => ['Controllers\Admin\Media', 'upload'],
    '/admin/media/delete'  => ['Controllers\Admin\Media', 'delete'],

    '/admin/settings'     => ['Controllers\Admin\Settings', 'index'],
    '/admin/settings/save' => ['Controllers\Admin\Settings', 'save'],
    '/admin/settings/test-email' => ['Controllers\Admin\Settings', 'testEmail'],

    '/admin/backup'       => ['Controllers\Admin\Backup', 'download'],

    '/admin/seo/sitemap'  => ['Controllers\Admin\Seo', 'regenerate'],
];