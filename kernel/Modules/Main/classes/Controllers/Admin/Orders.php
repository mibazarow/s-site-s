<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Controllers\Admin;

use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Text\Input;
use Kernel\Modules\Main\View\View;
use Kernel\Modules\Crm\Models\Note;
use Kernel\Modules\Sales\Models\Order;
use Kernel\Modules\Sales\Services\OrderMailer;

/**
 * Бэк-офис Main: карточка заказа, смена статуса (с возвратом остатков), правка контактов.
 * Оркестрирует Sales (заказ, остатки, почта) и Crm (заметки клиента).
 */
class Orders
{
    public function showOrder(array $params = []): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $order = Order::findById($id);

        if (!$order) {
            http_response_code(404);
            View::renderWithLayout('errors/404', [], 'kernel/Modules/Main/views', 'kernel/Modules/Main/views');
            return;
        }

        View::renderWithLayout('orders/view', [
            'order' => $order,
            'items' => Order::getItems($id),
            'customerNotes' => self::customerNotes($order),
        ], 'kernel/Modules/Main/views', 'kernel/Modules/Main/views');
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
        ], 'kernel/Modules/Main/views', false);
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
        if (!in_array($status, Order::STATUSES, true)) {
            header('Location: /admin');
            exit;
        }

        $order = Order::findById($id);
        if ($order === null) {
            header('Location: /admin');
            exit;
        }
        $statusChanged = $order['status'] !== $status;

        try {
            Model::transaction(static function () use ($id, $status): void {
                Order::applyStatus($id, $status);
                // ручный порядок в колонке: карточка встаёт между before и after (или в конец)
                Order::moveOrder($id, $status, (int)($_POST['before'] ?? 0), (int)($_POST['after'] ?? 0));
            });
        } catch (\PDOException $ex) {
            error_log('[Orders] ошибка смены статуса: ' . $ex->getMessage());
            header('Location: /admin/orders/view?id=' . $id . '&err=' . rawurlencode('Не удалось изменить статус заказа'));
            exit;
        } catch (\RuntimeException $ex) {
            header('Location: /admin/orders/view?id=' . $id . '&err=' . rawurlencode($ex->getMessage()));
            exit;
        }

        // письмо о смене статуса — после commit, ошибки почты статус не меняют (crm.md п.3.7)
        if ($statusChanged && $order !== null) {
            OrderMailer::notifyStatusChange($order, $status);
        }

        header('Location: /admin/orders/view?id=' . $id);
        exit;
    }

    public function saveOrder(array $params = []): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (!in_array($status, Order::STATUSES, true)) {
            header('Location: /admin/orders/view?id=' . $id);
            exit;
        }

        $fields = [
            'customer_name' => Input::str($_POST['customer_name'] ?? '', 255),
            'phone' => Input::str($_POST['phone'] ?? '', 50),
            'email' => Input::str($_POST['email'] ?? '', 255),
            'address' => Input::str($_POST['address'] ?? '', 500),
            'comment' => Input::str($_POST['comment'] ?? '', 5000),
        ];
        $invalid = $fields['customer_name'] === null || $fields['customer_name'] === ''
            || $fields['phone'] === null || $fields['phone'] === ''
            || $fields['email'] === null || $fields['email'] === ''
            || !filter_var($fields['email'], FILTER_VALIDATE_EMAIL)
            || $fields['address'] === null || $fields['address'] === ''
            || $fields['comment'] === null;
        if ($invalid) {
            header('Location: /admin/orders/view?id=' . $id . '&err=' . rawurlencode('Проверьте заполнение контактов и длину полей'));
            exit;
        }

        $order = Order::findById($id);
        if ($order === null) {
            header('Location: /admin');
            exit;
        }
        $statusChanged = $order['status'] !== $status;

        try {
            Model::transaction(static function () use ($id, $status, $fields): void {
                Order::applyStatus($id, $status);
                Order::updateRow($id, $fields);
            });
        } catch (\PDOException $ex) {
            error_log('[Orders] ошибка сохранения заказа: ' . $ex->getMessage());
            header('Location: /admin/orders/view?id=' . $id . '&err=' . rawurlencode('Не удалось сохранить заказ'));
            exit;
        } catch (\RuntimeException $ex) {
            header('Location: /admin/orders/view?id=' . $id . '&err=' . rawurlencode($ex->getMessage()));
            exit;
        }

        // письмо о смене статуса — с уже обновлёнными контактами (crm.md п.3.7)
        if ($statusChanged && $order !== null) {
            OrderMailer::notifyStatusChange(array_merge($order, $fields), $status);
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