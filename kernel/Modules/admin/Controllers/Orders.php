<?php
declare(strict_types=1);

namespace Kernel\Modules\admin\Controllers;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Database;
use Kernel\Core\View;
use Kernel\Models\Order;

class Orders
{
    public const STATUSES = Order::STATUSES;

    public const BADGES = [
        'new' => 'text-bg-warning', 'collecting' => 'text-bg-info', 'shipped' => 'text-bg-primary',
        'delivered' => 'text-bg-success', 'cancelled' => 'text-bg-danger',
    ];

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
            header('Location: /admin');
            exit;
        }

        $pdo = Database::conn();
        $pdo->beginTransaction();
        try {
            $this->applyStatus($pdo, $id, $status);
            $pdo->commit();
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }

        header('Location: /admin/orders/view?id=' . $id);
        exit;
    }

    public function save(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf'] ?? null)) {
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

        $pdo = Database::conn();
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
            $pdo->prepare('UPDATE orders SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
            $pdo->commit();
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }

        header('Location: /admin/orders/view?id=' . $id . '&saved=1');
        exit;
    }

    private function applyStatus(\PDO $pdo, int $id, string $status): void
    {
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
    }
}