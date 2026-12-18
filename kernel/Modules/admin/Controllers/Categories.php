<?php
declare(strict_types=1);

namespace Kernel\Modules\admin\Controllers;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Database;
use Kernel\Core\View;

class Categories
{
    public function save(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf'] ?? null)) {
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
            $check = Database::conn()->prepare('SELECT id FROM categories WHERE id = ?');
            $check->execute([$parentId]);
            if ((int)$check->fetchColumn() === $id) {
                header('Location: /admin/catalog?cerr=' . rawurlencode('Родитель не может быть самой категорией'));
                exit;
            }
        }

        $pdo = Database::conn();
        if ($id) {
            $pdo->prepare('UPDATE categories SET parent_id=?, name=?, slug=?, sort=? WHERE id=?')
                ->execute([$parentId, $name, $slug, $sort, $id]);
        } else {
            $pdo->prepare('INSERT INTO categories (parent_id, name, slug, sort) VALUES (?, ?, ?, ?)')
                ->execute([$parentId, $name, $slug, $sort]);
        }

        header('Location: /admin/catalog');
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
        // CASCADE удалит поддерево и товары в нём
        Database::conn()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        header('Location: /admin/catalog');
        exit;
    }
}