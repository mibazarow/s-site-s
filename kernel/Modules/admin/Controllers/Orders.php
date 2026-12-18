<?php
declare(strict_types=1);

namespace Kernel\Modules\admin\Controllers;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Database;
use Kernel\Core\View;

class Orders
{
    private const STATUSES = ['new', 'collecting', 'shipped', 'delivered', 'cancelled'];

    public function index(array $params = []): void
    {
        Auth::requireAdmin();

        $status = $_GET['status'] ?? '';
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $stmt = Database::conn()->prepare('SELECT * FROM orders WHERE status = ? ORDER BY id DESC LIMIT 200');
            $stmt->execute([$status]);
        } else {
            $stmt = Database::conn()->query('SELECT * FROM orders ORDER BY id DESC LIMIT 200');
        }

        View::render('orders/index', [
            'orders' => $stmt->fetchAll(),
            'statuses' => self::STATUSES,
            'filter' => $status,
        ], 'kernel/Modules/admin/views');
    }

    public function view(array $params = []): void
    {
        Auth::requireAdmin();

        $id = (int)($_GET['id'] ?? 0);
        $stmt = Database::conn()->prepare('SELECT * FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        $order = $stmt->fetch();

        if (!$order) {
            http_response_code(404);
            View::render('errors/404', [], 'kernel/Modules/admin/views');
            return;
        }

        $itemsStmt = Database::conn()->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $itemsStmt->execute([$id]);

        View::render('orders/view', [
            'order' => $order,
            'items' => $itemsStmt->fetchAll(),
            'statuses' => self::STATUSES,
        ], 'kernel/Modules/admin/views');
    }

    public function status(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (!in_array($status, self::STATUSES, true)) {
            header('Location: /admin/orders');
            exit;
        }

        $pdo = Database::conn();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $old = $stmt->fetchColumn();

            // Возврат остатков при отмене (Q12-a), повторный возврат не допускаем
            if ($status === 'cancelled' && $old !== 'cancelled') {
                $itemsStmt = $pdo->prepare('SELECT product_id, qty FROM order_items WHERE order_id = ?');
                $itemsStmt->execute([$id]);
                $returnStmt = $pdo->prepare('UPDATE products SET quantity = quantity + ? WHERE id = ?');
                foreach ($itemsStmt->fetchAll() as $item) {
                    if ($item['product_id']) {
                        $returnStmt->execute([$item['qty'], $item['product_id']]);
                    }
                }
            }

            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
            $pdo->commit();
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }

        header('Location: /admin/orders/view?id=' . $id);
        exit;
    }
}