<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Database;
use Kernel\Core\View;

/**
 * Админка Catalog: дерево категорий слева + товары выбранной категории справа.
 */
class Catalog
{
    public function showCatalog(array $params = []): void
    {
        Auth::requireAdmin();

        $pdo = Database::getConnection();
        $all = $pdo->query('SELECT * FROM catalog_categories ORDER BY parent_id, sort, id')->fetchAll();
        $byParent = [];
        foreach ($all as $row) {
            $byParent[(int)($row['parent_id'] ?? 0)][] = $row;
        }

        $counts = [];
        foreach ($pdo->query('SELECT category_id, COUNT(*) AS c FROM catalog_products GROUP BY category_id') as $row) {
            $counts[(int)$row['category_id']] = (int)$row['c'];
        }

        $cat = (int)($_GET['cat'] ?? 0);
        $ids = array_map('intval', array_column($all, 'id'));
        if ($cat && !in_array($cat, $ids, true)) {
            $cat = 0;
        }

        if ($cat) {
            $stmt = $pdo->prepare('SELECT * FROM catalog_products WHERE category_id = ? ORDER BY id DESC');
            $stmt->execute([$cat]);
        } else {
            $stmt = $pdo->query('SELECT * FROM catalog_products ORDER BY id DESC');
        }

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
            'products' => $stmt->fetchAll(),
            'cerr' => (string)($_GET['cerr'] ?? ''),
        ], 'kernel/Modules/Catalog/views', 'kernel/Modules/Main/views');
    }
}