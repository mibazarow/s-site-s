<?php
declare(strict_types=1);

namespace Kernel\Modules\admin\Controllers;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Database;
use Kernel\Core\View;

/**
 * Управление пунктами меню (SPEC п.4.5, 5): категория / страница / произвольная ссылка.
 * Модель-справочник — глобальный \Menu (имя класса контроллера совпадает, поэтому без use).
 */
class Menu
{
    private const TYPES = ['category', 'page', 'link'];

    public function index(array $params = []): void
    {
        Auth::requireAdmin();

        $items = Database::conn()->query('SELECT * FROM menu_items ORDER BY sort, id')->fetchAll();
        View::render('menu/index', ['items' => $items], 'kernel/Modules/admin/views');
    }

    public function editForm(array $params = []): void
    {
        Auth::requireAdmin();

        $id = (int)($_GET['id'] ?? 0);
        $item = $id ? (\Kernel\Models\Menu::find($id) ?? null) : null;

        View::render('menu/edit', [
            'item' => $item,
            'categories' => Database::conn()->query('SELECT name, slug FROM categories ORDER BY parent_id, sort')->fetchAll(),
            'pages' => Database::conn()->query('SELECT title, slug FROM pages ORDER BY sort')->fetchAll(),
            'error' => '',
        ], 'kernel/Modules/admin/views');
    }

    public function save(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        $type = (string)($_POST['type'] ?? 'category');
        if (!in_array($type, self::TYPES, true)) {
            $type = 'category';
        }
        $slug = trim((string)($_POST['slug'] ?? ''));
        $url = trim((string)($_POST['url'] ?? ''));
        $title = trim((string)($_POST['title'] ?? ''));
        $sort = (int)($_POST['sort'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $error = '';
        if ($type === 'link' && $url === '') {
            $error = 'Для типа «Ссылка» укажите URL';
        } elseif ($type !== 'link' && $slug === '') {
            $error = 'Выберите категорию или страницу';
        }

        if ($error !== '') {
            View::render('menu/edit', [
                'item' => ['id' => $id, 'type' => $type, 'slug' => $slug, 'url' => $url, 'title' => $title, 'sort' => $sort, 'is_active' => $isActive],
                'categories' => Database::conn()->query('SELECT name, slug FROM categories ORDER BY parent_id, sort')->fetchAll(),
                'pages' => Database::conn()->query('SELECT title, slug FROM pages ORDER BY sort')->fetchAll(),
                'error' => $error,
            ], 'kernel/Modules/admin/views');
            return;
        }

        $data = [
            'title' => $type === 'link' ? $title : null,
            'type' => $type,
            'slug' => $type === 'link' ? null : $slug,
            'url' => $type === 'link' ? $url : null,
            'sort' => $sort,
            'is_active' => $isActive,
        ];

        if ($id) {
            \Kernel\Models\Menu::update($id, $data);
        } else {
            \Kernel\Models\Menu::insert($data);
        }

        header('Location: /admin/menu');
        exit;
    }

    public function delete(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            \Kernel\Models\Menu::delete($id);
        }
        header('Location: /admin/menu');
        exit;
    }
}