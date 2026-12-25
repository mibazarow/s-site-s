<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Models;

use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Main\Database\Model;

/**
 * Задачи менеджера (crm.md п.3.6): текст, дедлайн, привязка к клиенту и/или заказу.
 */
class Task extends Model
{
    protected static string $table = 'crm_tasks';

    /**
     * Список задач с фильтрами: '' — все, 'active' — открытые, 'overdue' — просроченные,
     * 'done' — выполненные. Свежие сверху, лимит.
     */
    public static function list(string $filter, int $limit = 200): array
    {
        $where = match ($filter) {
            'active' => 't.done_at IS NULL',
            'overdue' => 't.done_at IS NULL AND t.due_at IS NOT NULL AND t.due_at < NOW()',
            'done' => 't.done_at IS NOT NULL',
            default => '1',
        };
        return Database::getConnection()->query(
            "SELECT t.id, t.text, t.due_at, t.done_at, t.created_at, t.customer_id, t.order_id,
                    a.name AS customer_name, a.email AS customer_email, o.number AS order_number,
                    u.login AS author
             FROM crm_tasks t
             LEFT JOIN customers_accounts a ON a.id = t.customer_id
             LEFT JOIN sales_orders o ON o.id = t.order_id
             LEFT JOIN main_users u ON u.id = t.created_by
             WHERE $where
             ORDER BY t.id DESC
             LIMIT " . max(1, $limit)
        )->fetchAll() ?: [];
    }

    public static function forCustomer(int $customerId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM crm_tasks WHERE customer_id = ? ORDER BY done_at IS NOT NULL, due_at IS NULL, id DESC'
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Просрочена ли задача: срок прошёл, отметки «готово» нет.
     */
    public static function isOverdue(array $task): bool
    {
        if (($task['done_at'] ?? null) !== null || empty($task['due_at'])) {
            return false;
        }
        $due = strtotime((string)$task['due_at']);
        return $due !== false && $due < time();
    }

    public static function add(?int $customerId, ?int $orderId, string $text, ?string $dueAt, int $authorId): void
    {
        self::insertRow([
            'customer_id' => $customerId,
            'order_id' => $orderId,
            'text' => $text,
            'due_at' => $dueAt,
            'created_by' => $authorId,
        ]);
    }

    /**
     * Переключить «сделано»: снять отметку или поставить с текущим временем.
     */
    public static function toggleDone(int $id): void
    {
        Database::getConnection()->prepare(
            'UPDATE crm_tasks SET done_at = IF(done_at IS NULL, NOW(), NULL) WHERE id = ?'
        )->execute([$id]);
    }
}
