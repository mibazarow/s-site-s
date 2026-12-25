<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Controllers\Admin;

use Kernel\Modules\Main\Caching\Cache;
use Kernel\Modules\Main\Text\Slug;
use Kernel\Modules\Catalog\Models\Category;

/**
 * Админка Catalog: сохранение и удаление категорий.
 */
class Categories
{
    public function saveCategory(array $params = []): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $parentId = (int)($_POST['parent_id'] ?? 0) ?: null;
        $slug = trim($_POST['slug'] ?? '') !== '' ? Slug::make($_POST['slug']) : Slug::make($name);
        $sort = (int)($_POST['sort'] ?? 0);

        if ($name === '') {
            header('Location: /admin/catalog?cerr=' . rawurlencode('Заполните название категории'));
            exit;
        }

        // Защита от циклов: родитель не может быть самой категорией ни одним из её потомков
        if ($id && $parentId && in_array($parentId, Category::getSubtreeIds($id), true)) {
            header('Location: /admin/catalog?cerr=' . rawurlencode('Родитель не может быть самой категорией или её потомком'));
            exit;
        }

        if ($id) {
            Category::updateRow($id, ['parent_id' => $parentId, 'name' => $name, 'slug' => $slug, 'sort' => $sort]);
        } else {
            $id = Category::insertRow(['parent_id' => $parentId, 'name' => $name, 'slug' => $slug, 'sort' => $sort]);
        }

        // кеш: категория и меню (категории входят в меню)
        Cache::invalidateTags('category:' . $id, 'menu', 'catalog');

        header('Location: /admin/catalog');
        exit;
    }

    public function deleteCategory(array $params = []): void
    {
        $id = (int)($_POST['id'] ?? 0);
        // CASCADE удалит поддерево и товары в нём
        Category::deleteRow($id);
        Cache::invalidateTags('category:' . $id, 'menu', 'catalog');
        header('Location: /admin/catalog');
        exit;
    }
}