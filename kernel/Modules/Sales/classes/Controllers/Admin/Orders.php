<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Database;
use Kernel\Core\View;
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
        $order = Order::findById($id);

        if (!$order) {
            http_response_code(404);
            View::renderWithLayout('errors/404', [], 'kernel/Modules/Sales/views', 'kernel/Modules/Main/views');
            return;
        }

        View::renderWithLayout('orders/view', [
            'order' => $order,
            'items' => Order::getItems($id),
        ], 'kernel/Modules/Sales/views', 'kernel/Modules/Main/views');
    }

    /**
     * Карточка заказа без layout — тело модалки CRM (fetch из dashboard).
     */
    public function showFragment(array $params = []): void
    {
        Auth::requireAdmin();

        $id = (int)($_GET['id'] ?? 0);
        $order = Order::findById($id);
        if (!$order) {
            http_response_code(404);
            exit('Заказ не найден');
        }

        View::renderView('orders/card', ['order' => $order, 'items' => Order::getItems($id)], 'kernel/Modules/Sales/views', false);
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
            Order::applyStatus($id, $status);
            // ручный порядок в колонке: карточка встаёт между before и after (или в конец)
            Order::moveOrder($id, $status, (int)($_POST['before'] ?? 0), (int)($_POST['after'] ?? 0));
            $pdo->commit();
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }

        header('Location: /admin/orders/view?id=' . $id);
        exit;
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
            Order::applyStatus($id, $status);
            Order::updateRow($id, $fields);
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
}