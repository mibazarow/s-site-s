<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Controllers\Admin;

use Kernel\Modules\Main\Core\Auth;
use Kernel\Modules\Main\Core\View;
use Kernel\Modules\Crm\Models\Task;

/**
 * Админка Crm: задачи менеджера (crm.md п.3.6).
 * Создание — из карточки клиента или заказа; здесь список, выполнение и удаление.
 */
class Tasks
{
    private const FILTERS = ['active', 'overdue', 'done', ''];

    public function showList(array $params = []): void
    {
        $filter = (string)($_GET['state'] ?? 'active');
        if (!in_array($filter, self::FILTERS, true)) {
            $filter = 'active';
        }

        View::renderWithLayout('tasks', [
            'tasks' => Task::list($filter),
            'filter' => $filter,
        ], 'kernel/Modules/Crm/views', 'kernel/Modules/Main/views');
    }

    public function addTask(array $params = []): void
    {
        $text = trim((string)($_POST['text'] ?? ''));
        $customerId = (int)($_POST['customer_id'] ?? 0);
        $orderId = (int)($_POST['order_id'] ?? 0);
        $dueRaw = trim((string)($_POST['due_at'] ?? ''));
        $dueAt = null;
        if ($dueRaw !== '') {
            $ts = strtotime(str_replace('T', ' ', $dueRaw));
            $dueAt = $ts === false ? null : date('Y-m-d H:i:s', $ts);
        }

        if ($text !== '' && ($customerId > 0 || $orderId > 0)) {
            Task::add($customerId > 0 ? $customerId : null, $orderId > 0 ? $orderId : null, mb_substr($text, 0, 5000), $dueAt, Auth::getAdminId() ?? 0);
        }
        $this->back();
    }

    public function toggleDone(array $params = []): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            Task::toggleDone($id);
        }
        $this->back();
    }

    public function deleteTask(array $params = []): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            Task::deleteRow($id);
        }
        $this->back();
    }

    /**
     * Возврат на страницу-источник (карточка клиента/заказа или список задач),
     * как у saveOrder: только пути внутри /admin.
     */
    private function back(): void
    {
        if (strcasecmp((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''), 'XMLHttpRequest') === 0) {
            http_response_code(204);
            exit;
        }
        $back = (string)($_POST['back'] ?? '');
        if ($back !== '' && str_starts_with($back, '/admin')) {
            header('Location: ' . $back);
        } else {
            header('Location: /admin/tasks');
        }
        exit;
    }
}
