<?php
declare(strict_types=1);

namespace Kernel\Modules\Crm\Models;

use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Database\Query;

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
        $query = Query::table('crm_tasks', 't')
            ->leftJoin('customers_accounts', 'a', 'a.id', 't.customer_id')
            ->leftJoin('sales_orders', 'o', 'o.id', 't.order_id')
            ->leftJoin('main_users', 'u', 'u.id', 't.created_by')
            ->select([
                't.id', 't.text', 't.due_at', 't.done_at', 't.created_at', 't.customer_id', 't.order_id',
                'customer_name' => 'a.name',
                'customer_email' => 'a.email',
                'order_number' => 'o.number',
                'author' => 'u.login',
            ]);
        match ($filter) {
            'active' => $query->whereNull('t.done_at'),
            'overdue' => $query
                ->whereNull('t.done_at')
                ->whereNotNull('t.due_at')
                ->where('t.due_at', '<', self::now()),
            'done' => $query->whereNotNull('t.done_at'),
            default => null,
        };
        return $query
            ->orderBy('t.id', 'DESC')
            ->limit(max(1, $limit))
            ->get();
    }

    public static function forCustomer(int $customerId): array
    {
        return self::query()
            ->where('customer_id', $customerId)
            ->orderByNullsFirst('done_at')
            ->orderByNullsLast('due_at')
            ->orderBy('id', 'DESC')
            ->get();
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
        self::transaction(static function () use ($id): void {
            $task = self::query()->where('id', $id)->lockForUpdate()->first();
            if ($task === null) {
                return;
            }
            self::updateRow($id, ['done_at' => $task['done_at'] === null ? self::now() : null]);
        });
    }
}
