<?php
/**
 * CRM: задачи менеджера (crm.md п.3.6). Создание — из карточки клиента или заказа.
 *
 * @var array $tasks
 * @var string $filter
 */
use Kernel\Modules\Crm\Models\Task;

$tabs = ['active' => 'Активные', 'overdue' => 'Просроченные', 'done' => 'Выполненные', '' => 'Все'];
$csrf = \Kernel\Modules\Main\Security\Csrf::getToken();
?>
<div class="admin-page-head">
    <div>
        <h1 class="h3 mb-0">Задачи</h1>
        <p class="admin-page-lead">Напоминания по клиентам и заказам. Новые задачи создаются в карточке клиента или заказа.</p>
    </div>
    <div class="admin-page-actions">
        <div class="admin-filter-pills" role="group" aria-label="Фильтр задач">
            <?php foreach ($tabs as $key => $title): ?>
                <a class="admin-pill-link <?= $filter === $key ? 'is-active' : '' ?>"
                   href="/admin/tasks?state=<?= e($key) ?>" <?= $filter === $key ? 'aria-current="true"' : '' ?>><?= e($title) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="admin-callout mb-3">
    Просроченные — открытые задачи с прошедшим сроком. Выполненные остаются в архиве и могут быть возвращены в работу.
</div>

<div class="card admin-table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 admin-table-wide admin-table-nowrap">
            <caption class="visually-hidden">Задачи менеджера</caption>
            <thead>
            <tr><th>Задача</th><th>Клиент</th><th>Заказ</th><th>Срок</th><th>Автор</th><th>Создана</th><th class="admin-col-actions"><span class="visually-hidden">Действия</span></th></tr>
            </thead>
            <tbody>
            <?php foreach ($tasks as $t): ?>
                <?php
                $overdue = Task::isOverdue($t);
                $done = $t['done_at'] !== null;
                $backUrl = '/admin/tasks?state=' . $filter;
                ?>
                <tr class="<?= $done ? 'text-muted' : '' ?>">
                    <td class="<?= $done ? 'crm-task-done' : '' ?>"><?= e($t['text']) ?></td>
                    <td class="small">
                        <?php if ($t['customer_id']): ?>
                            <a class="customer-link" data-customer-open="<?= (int)$t['customer_id'] ?>" href="/admin/customers/view?id=<?= (int)$t['customer_id'] ?>"><?= e((string)($t['customer_name'] ?: $t['customer_email'] ?: '№' . $t['customer_id'])) ?></a>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td class="small">
                        <?php if ($t['order_id']): ?>
                            <a href="/admin/orders/view?id=<?= (int)$t['order_id'] ?>"><?= e((string)$t['order_number']) ?></a>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td class="small text-nowrap">
                        <?php if ($t['due_at'] !== null): ?>
                            <span class="badge <?= $overdue ? 'text-bg-danger' : 'text-bg-light' ?>"><?= e(date('d.m.Y H:i', strtotime((string)$t['due_at']))) ?></span>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td class="small"><?= e((string)($t['author'] ?? '')) !== '' ? e((string)$t['author']) : '—' ?></td>
                    <td class="small text-nowrap"><?= e(date('d.m.Y', strtotime((string)$t['created_at']))) ?></td>
                    <td class="text-end admin-col-actions">
                        <div class="crm-inline-actions justify-content-end">
                            <form method="post" action="/admin/tasks/done">
                                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <input type="hidden" name="back" value="<?= e($backUrl) ?>">
                                <button type="submit" class="btn btn-sm btn-outline-secondary"><?= $done ? 'Вернуть' : 'Готово' ?></button>
                            </form>
                            <form method="post" action="/admin/tasks/del" onsubmit="return confirm('Удалить задачу?')">
                                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <input type="hidden" name="back" value="<?= e($backUrl) ?>">
                                <button type="submit" class="btn btn-icon btn-outline-danger btn-sm" aria-label="Удалить задачу" title="Удалить"><?= \Kernel\Modules\Main\Ui\Icon::render('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($tasks === []): ?>
                <tr><td colspan="7" class="empty-state">
                    <?= $filter === 'overdue' ? 'Просроченных задач нет.' : 'Задач в этом списке нет.' ?>
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
