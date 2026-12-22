<?php
/**
 * CRM: задачи менеджера (crm.md п.3.6). Создание — из карточки клиента или заказа.
 *
 * @var array $tasks
 * @var string $filter
 */
$tabs = ['active' => 'Активные', 'overdue' => 'Просроченные', 'done' => 'Выполненные', '' => 'Все'];
?>
<div class="admin-page-head d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h3 mb-0">Задачи</h1>
    <div class="btn-group btn-group-sm" role="group" aria-label="Фильтр">
        <?php foreach ($tabs as $key => $title): ?>
            <a class="btn btn-outline-secondary <?= $filter === $key ? 'active' : '' ?>" href="/admin/tasks?state=<?= e($key) ?>"><?= e($title) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="alert alert-light border py-2 px-3 small">
    Задачи создаются в карточке клиента или заказа. Просроченные — с прошедшим сроком и без отметки «готово».
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr><th>Задача</th><th>Клиент</th><th>Заказ</th><th>Срок</th><th>Автор</th><th>Создана</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($tasks as $t): ?>
                <?php
                $overdue = $t['done_at'] === null && $t['due_at'] !== null && strtotime((string)$t['due_at']) < time();
                $done = $t['done_at'] !== null;
                ?>
                <tr class="<?= $done ? 'text-muted' : '' ?>">
                    <td><?= $done ? '<s>' : '' ?><?= e($t['text']) ?><?= $done ? '</s>' : '' ?></td>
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
                    <td class="small"><?= e((string)($t['author'] ?? '')) ?></td>
                    <td class="small text-nowrap"><?= e(date('d.m.Y', strtotime((string)$t['created_at']))) ?></td>
                    <td class="text-nowrap">
                        <div class="d-inline-flex gap-1">
                            <form method="post" action="/admin/tasks/done">
                                <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <input type="hidden" name="back" value="/admin/tasks?state=<?= e($filter) ?>">
                                <button type="submit" class="btn btn-sm btn-outline-secondary"><?= $done ? 'Вернуть' : 'Готово' ?></button>
                            </form>
                            <form method="post" action="/admin/tasks/del" onsubmit="return confirm('Удалить задачу?')">
                                <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <input type="hidden" name="back" value="/admin/tasks?state=<?= e($filter) ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Удалить задачу" title="Удалить">&#10005;</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($tasks === []): ?>
                <tr><td colspan="7" class="empty-state">Задач нет.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
