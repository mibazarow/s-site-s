<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Database;
use Kernel\Core\View;
use Kernel\Modules\Catalog\Models\Product;
use Kernel\Modules\Sales\Models\Order;

/**
 * Админка Sales: карточка заказа, смена статуса (с возвратом остатков), правка контактных данных.
 */
class Orders
{
    public const STATUSES = Order::STATUSES;

    public const BADGES = [
        'new' => 'text-bg-warning', 'collecting' => 'text-bg-info', 'shipped' => 'text-bg-primary',
        'delivered' => 'text-bg-success', 'cancelled' => 'text-bg-danger',
    ];

    public function showOrder(array $params = []): void
    {
        Auth::requireAdmin();

        $id = (int)($_GET['id'] ?? 0);
        $order = $this->load($id);

        if (!$order) {
            http_response_code(404);
            View::renderWithLayout('errors/404', [], 'kernel/Modules/Sales/views', 'kernel/Modules/Main/views');
            return;
        }

        $itemsStmt = Database::getConnection()->prepare('SELECT * FROM sales_order_items WHERE order_id = ?');
        $itemsStmt->execute([$id]);

        View::renderWithLayout('orders/view', [
            'order' => $order,
            'items' => $itemsStmt->fetchAll(),
        ], 'kernel/Modules/Sales/views', 'kernel/Modules/Main/views');
    }

    /**
     * Карточка заказа без layout — тело модалки CRM (fetch из dashboard).
     */
    public function fragment(array $params = []): void
    {
        Auth::requireAdmin();

        $id = (int)($_GET['id'] ?? 0);
        $order = $this->load($id);
        if (!$order) {
            http_response_code(404);
            exit('Заказ не найден');
        }
        $itemsStmt = Database::getConnection()->prepare('SELECT * FROM sales_order_items WHERE order_id = ?');
        $itemsStmt->execute([$id]);

        View::render('orders/card', ['order' => $order, 'items' => $itemsStmt->fetchAll()], 'kernel/Modules/Sales/views', false);
    }

    public function updateOrderStatus(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (!in_array($status, self::STATUSES, true)) {
            header('Location: /admin');
            exit;
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $this->applyStatus($pdo, $id, $status);
            // ручный порядок в колонке: карточка встаёт между before и after (или в конец)
            $this->reorder($pdo, $id, $status, (int)($_POST['before'] ?? 0), (int)($_POST['after'] ?? 0));
            $pdo->commit();
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }

        header('Location: /admin/orders/view?id=' . $id);
        exit;
    }

    /**
     * Перестановка карточки в колонке канбана: пересчитывает pos всей колонки
     * с учётом вставленного заказа, чтобы порядок был без разрывов и коллизий.
     */
    private function reorder(\PDO $pdo, int $id, string $status, int $before, int $after): void
    {
        $stmt = $pdo->prepare('SELECT id FROM sales_orders WHERE status = ? AND id != ? ORDER BY pos ASC, id DESC');
        $stmt->execute([$status, $id]);
        $ids = array_map('intval', array_column($stmt->fetchAll(), 'id'));

        $at = false;
        if ($after > 0) {
            // призрак стоит ПОСЛЕ карточки after → вставляем за ней (индекс k+1)
            $k = array_search($after, $ids, true);
            if ($k !== false) { $at = $k + 1; }
        }
        if ($at === false && $before > 0) {
            // призрак стоит ПЕРЕД карточкой before → вставляем перед ней (индекс k)
            $k = array_search($before, $ids, true);
            if ($k !== false) { $at = $k; }
        }
        if ($at === false) { $at = count($ids); }
        array_splice($ids, $at, 0, $id);

        $upd = $pdo->prepare('UPDATE sales_orders SET pos = ? WHERE id = ?');
        foreach ($ids as $i => $oid) {
            $upd->execute([10 * ($i + 1), $oid]);
        }
    }

    public function saveOrder(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (!in_array($status, self::STATUSES, true)) {
            header('Location: /admin/orders/view?id=' . $id);
            exit;
        }

        $fields = [
            'customer_name' => trim((string)($_POST['customer_name'] ?? '')),
            'phone' => trim((string)($_POST['phone'] ?? '')),
            'email' => trim((string)($_POST['email'] ?? '')),
            'address' => trim((string)($_POST['address'] ?? '')),
            'comment' => trim((string)($_POST['comment'] ?? '')),
        ];

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $this->applyStatus($pdo, $id, $status);
            $sets = [];
            $vals = [];
            foreach ($fields as $col => $val) {
                $sets[] = $col . ' = ?';
                $vals[] = $val;
            }
            $vals[] = $id;
            $pdo->prepare('UPDATE sales_orders SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
            $pdo->commit();
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }

        // возврат: в модалку CRM (back — текущий URL админки) или на полную страницу
        $back = (string)($_POST['back'] ?? '');
        if ($back !== '' && str_starts_with($back, '/admin')) {
            header('Location: ' . $back);
        } else {
            header('Location: /admin/orders/view?id=' . $id . '&saved=1');
        }
        exit;
    }

    private function load(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM sales_orders WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    private function applyStatus(\PDO $pdo, int $id, string $status): void
    {
        $stmt = $pdo->prepare('SELECT status FROM sales_orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $old = $stmt->fetchColumn();

        // Возврат остатков при отмене (Q12-a), повторный возврат не допускаем.
        // Остатками владеет Catalog — используем его публичный API.
        if ($status === 'cancelled' && $old !== 'cancelled') {
            $itemsStmt = $pdo->prepare('SELECT product_id, qty FROM sales_order_items WHERE order_id = ?');
            $itemsStmt->execute([$id]);
            $restored = [];
            foreach ($itemsStmt->fetchAll() as $item) {
                if ($item['product_id']) {
                    Product::changeStock((int)$item['product_id'], (int)$item['qty']);
                    $restored[] = 'product:' . $item['product_id'];
                }
            }
            // остатки вернулись — кеш товаров и списков устарел
            \Kernel\Core\Cache::invalidate('catalog', ...$restored);
        }

        $pdo->prepare('UPDATE sales_orders SET status = ? WHERE id = ?')->execute([$status, $id]);
    }
}