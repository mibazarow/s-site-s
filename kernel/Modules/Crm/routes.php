<?php
declare(strict_types=1);

/**
 * Маршруты модуля Crm: админка — карточки клиентов, аналитика, брошенные корзины, задачи.
 */

use Kernel\Modules\Crm\Controllers;

return [
    // Клиенты: список, карточка, адресная книга, заметки, теги
    '/admin/customers'             => [Controllers\Admin\Customers::class, 'showList', ['admin']],
    '/admin/customers/view'        => [Controllers\Admin\Customers::class, 'showCard', ['admin']],
    '/admin/customers/address'     => [Controllers\Admin\Customers::class, 'saveAddress', ['admin', 'post', 'csrf']],
    '/admin/customers/address-del' => [Controllers\Admin\Customers::class, 'deleteAddress', ['admin', 'post', 'csrf']],
    '/admin/customers/note'        => [Controllers\Admin\Customers::class, 'addNote', ['admin', 'post', 'csrf']],
    '/admin/customers/note-del'    => [Controllers\Admin\Customers::class, 'deleteNote', ['admin', 'post', 'csrf']],
    '/admin/customers/tags'        => [Controllers\Admin\Customers::class, 'saveTags', ['admin', 'post', 'csrf']],

    // Аналитика
    '/admin/analytics' => [Controllers\Admin\Analytics::class, 'showReport', ['admin']],

    // Брошенные корзины
    '/admin/carts' => [Controllers\Admin\Carts::class, 'showList', ['admin']],

    // Задачи
    '/admin/tasks'      => [Controllers\Admin\Tasks::class, 'showList', ['admin']],
    '/admin/tasks/add'  => [Controllers\Admin\Tasks::class, 'addTask', ['admin', 'post', 'csrf']],
    '/admin/tasks/done' => [Controllers\Admin\Tasks::class, 'toggleDone', ['admin', 'post', 'csrf']],
    '/admin/tasks/del'  => [Controllers\Admin\Tasks::class, 'deleteTask', ['admin', 'post', 'csrf']],
];
