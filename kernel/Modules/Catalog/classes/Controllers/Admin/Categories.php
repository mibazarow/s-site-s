<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Modules\Catalog\Models\Category;

/**
 * Админка Catalog: сохранение и удаление категорий.
 */
class Categories
{
    public function saveCategory(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $parentId = (int)($_POST['parent_id'] ?? 0) ?: null;
        $slug = trim($_POST['slug'] ?? '') !== '' ? translit($_POST['slug']) : translit($name);
        $sort = (int)($_POST['sort'] ?? 0);

        if ($name === '') {
            header('Location: /admin/catalog?cerr=' . rawurlencode('Заполните название категории'));
            exit;
        }

        // Защита от циклов: нельзя сделать родителем самого себя или потомка
        if ($id && $parentId) {
            $check = Category::findById($parentId);
            if ($check && (int)$check['id'] === $id) {
                header('Location: /admin/catalog?cerr=' . rawurlencode('Родитель не может быть самой категорией'));
                exit;
            }
        }

        if ($id) {
            Category::updateRow($id, ['parent_id' => $parentId, 'name' => $name, 'slug' => $slug, 'sort' => $sort]);
        } else {
            $id = Category::insertRow(['parent_id' => $parentId, 'name' => $name, 'slug' => $slug, 'sort' => $sort]);
        }

        // кеш: категория и меню (категории входят в меню)
        \Kernel\Core\Cache::invalidateTags('category:' . $id, 'menu', 'catalog');

        header('Location: /admin/catalog');
        exit;
    }

    public function deleteCategory(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        // CASCADE удалит поддерево и товары в нём
        Category::deleteRow($id);
        \Kernel\Core\Cache::invalidateTags('category:' . $id, 'menu', 'catalog');
        header('Location: /admin/catalog');
        exit;
    }
}