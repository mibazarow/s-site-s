<?php
declare(strict_types=1);

namespace Kernel\Modules\Sales\Controllers\Admin;

use Kernel\Modules\Main\Core\Database;
use Kernel\Modules\Main\Core\Mailer;
use Kernel\Modules\Main\Core\View;
use Kernel\Modules\Crm\Models\Note;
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
            'customerNotes' => self::customerNotes($order),
        ], 'kernel/Modules/Sales/views', 'kernel/Modules/Main/views');
    }

    /**
     * Карточка заказа без layout — тело модалки CRM (fetch из dashboard).
     */
    public function showFragment(array $params = []): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $order = Order::findById($id);
        if (!$order) {
            http_response_code(404);
            exit('Заказ не найден');
        }

        View::renderView('orders/card', [
            'order' => $order,
            'items' => Order::getItems($id),
            'customerNotes' => self::customerNotes($order),
            'isFragment' => true,
        ], 'kernel/Modules/Sales/views', false);
    }

    /**
     * Последние заметки клиента заказа для карточки (crm.md п.3.2); пусто для гостевых заказов.
     */
    private static function customerNotes(array $order): array
    {
        $customerId = (int)($order['customer_id'] ?? 0);
        return $customerId > 0 ? Note::forCustomer($customerId, 3) : [];
    }

    public function updateOrderStatus(array $params = []): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (!in_array($status, self::STATUSES, true)) {
            header('Location: /admin');
            exit;
        }

        $order = Order::findById($id);
        $statusChanged = $order !== null && $order['status'] !== $status;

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

        // письмо о смене статуса — после commit, ошибки почты статус не меняют (crm.md п.3.7)
        if ($statusChanged && Mailer::ENABLED && $order !== null) {
            Mailer::notifyStatusChange($order, $status);
        }

        header('Location: /admin/orders/view?id=' . $id);
        exit;
    }

    public function saveOrder(array $params = []): void
    {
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

        $order = Order::findById($id);
        $statusChanged = $order !== null && $order['status'] !== $status;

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

        // письмо о смене статуса — с уже обновлёнными контактами (crm.md п.3.7)
        if ($statusChanged && Mailer::ENABLED && $order !== null) {
            Mailer::notifyStatusChange(array_merge($order, $fields), $status);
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