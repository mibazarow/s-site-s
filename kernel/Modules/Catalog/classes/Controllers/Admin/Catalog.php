<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Controllers\Admin;

use Kernel\Modules\Main\View\View;
use Kernel\Modules\Catalog\Models\Category;
use Kernel\Modules\Catalog\Models\Product;
use Kernel\Modules\Catalog\Models\Property;

/**
 * Админка Catalog: дерево категорий слева + товары выбранной категории справа.
 */
class Catalog
{
    public function showCatalog(array $params = []): void
    {
        $all = Category::getTreeRows();
        $byParent = [];
        foreach ($all as $row) {
            $byParent[(int)($row['parent_id'] ?? 0)][] = $row;
        }
        $counts = Product::countByCategory();

        $cat = (int)($_GET['cat'] ?? 0);
        $ids = array_map('intval', array_column($all, 'id'));
        if ($cat && !in_array($cat, $ids, true)) {
            $cat = 0;
        }

        $products = $cat
            ? Product::findByConditions(['category_id' => $cat], 'id DESC')
            : Product::findAll('id DESC');

        $catName = null;
        foreach ($all as $row) {
            if ((int)$row['id'] === $cat) {
                $catName = (string)$row['name'];
            }
        }

        View::renderWithLayout('catalog', [
            'tree' => $byParent,
            'flat' => $all,
            'counts' => $counts,
            'cat' => $cat,
            'catName' => $catName,
            'products' => $products,
            'propsDict' => Property::listAll(),
            'cerr' => is_string($_GET['cerr'] ?? null) ? $_GET['cerr'] : '',
        ], 'kernel/Modules/Catalog/views', 'kernel/Modules/Main/views');
    }
}