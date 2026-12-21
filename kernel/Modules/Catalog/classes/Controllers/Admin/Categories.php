<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Database;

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
            $check = Database::getConnection()->prepare('SELECT id FROM catalog_categories WHERE id = ?');
            $check->execute([$parentId]);
            if ((int)$check->fetchColumn() === $id) {
                header('Location: /admin/catalog?cerr=' . rawurlencode('Родитель не может быть самой категорией'));
                exit;
            }
        }

        $pdo = Database::getConnection();
        if ($id) {
            $pdo->prepare('UPDATE catalog_categories SET parent_id=?, name=?, slug=?, sort=? WHERE id=?')
                ->execute([$parentId, $name, $slug, $sort, $id]);
        } else {
            $pdo->prepare('INSERT INTO catalog_categories (parent_id, name, slug, sort) VALUES (?, ?, ?, ?)')
                ->execute([$parentId, $name, $slug, $sort]);
        }

        // кеш: категория и меню (категории входят в меню)
        \Kernel\Core\Cache::invalidate('category:' . $id, 'menu', 'catalog');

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
        Database::getConnection()->prepare('DELETE FROM catalog_categories WHERE id = ?')->execute([$id]);
        \Kernel\Core\Cache::invalidate('category:' . $id, 'menu', 'catalog');
        header('Location: /admin/catalog');
        exit;
    }
}