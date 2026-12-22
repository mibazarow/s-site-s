<?php
/**
 * CRM: карточка клиента «360°» (crm.md п.3.1–3.3): метрики, теги,
 * вкладки «Заказы», «Лента» (заметки + заказы), «Адреса», «Задачи».
 *
 * @var array $customer
 * @var array $orders
 * @var array $feed
 * @var array $addresses
 * @var array $customerTags
 * @var array $tasks
 */
use \Kernel\Modules\Crm\Models\Segment;
use \Kernel\Modules\Sales\Controllers\Admin\Orders as SalesOrders;

$id = (int)$customer['id'];
$paid = (int)$customer['paid_orders'];
$avg = $paid > 0 ? (float)$customer['ltv'] / $paid : 0.0;
$segBadges = [
    'vip' => 'text-bg-warning', 'regular' => 'text-bg-success', 'new' => 'text-bg-info',
    'dormant' => 'text-bg-secondary', 'one_time' => 'text-bg-light', 'none' => 'text-bg-light',
];
$tagsLine = implode(', ', array_column($customerTags, 'name'));
$cardUrl = '/admin/customers/view?id=' . $id;
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <a class="btn btn-outline-secondary btn-sm" href="/admin/customers">← К списку клиентов</a>
    </div>
</div>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1">
            <?= $customer['name'] ? e($customer['name']) : 'Клиент №' . $id ?>
            <span class="badge <?= $segBadges[$customer['segment']] ?? 'text-bg-secondary' ?>"><?= e(Segment::TITLES[$customer['segment']] ?? $customer['segment']) ?></span>
        </h1>
        <div class="text-muted small admin-customer-meta">
            <span><?= e($customer['email']) ?></span>
            <?php if ($customer['phone']): ?><span><?= e($customer['phone']) ?></span><?php endif; ?>
            <span>на сайте с <?= e(date('d.m.Y', strtotime((string)$customer['created_at']))) ?></span>
        </div>
    </div>
</div>

<div class="row g-3 admin-metrics mb-4">
    <?php
    $cards = [
        'Сумма (LTV)' => money($customer['ltv']),
        'Заказы' => (int)$customer['orders_count'] . ' (выкуп. ' . $paid . ')',
        'Средний чек' => $paid > 0 ? money($avg) : '—',
        'Первый заказ' => $customer['first_order'] ? date('d.m.Y', strtotime((string)$customer['first_order'])) : '—',
        'Последний заказ' => $customer['last_order'] ? date('d.m.Y', strtotime((string)$customer['last_order'])) : '—',
    ];
    foreach ($cards as $label => $value): ?>
        <div class="col-6 col-md">
            <div class="card h-100 admin-metric-card">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small admin-metric-label"><?= e($label) ?></div>
                    <div class="fw-semibold admin-metric-value"><?= e((string)$value) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<form method="post" action="/admin/customers/tags" class="row g-2 align-items-end mb-3">
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
    <input type="hidden" name="customer_id" value="<?= $id ?>">
    <div class="col-md-8">
        <label class="form-label small mb-1" for="c-tags">Теги (через запятую)</label>
        <input type="text" class="form-control form-control-sm" id="c-tags" name="tags" value="<?= e($tagsLine) ?>" placeholder="Постоянный клиент, Корпоративные">
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-outline-secondary btn-sm w-100">Сохранить теги</button>
    </div>
</form>

<ul class="nav nav-tabs" id="custTabs" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-orders" type="button">Заказы (<?= count($orders) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-feed" type="button">Лента</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-addresses" type="button">Адреса (<?= count($addresses) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-tasks" type="button">Задачи (<?= count($tasks) ?>)</button></li>
</ul>
<div class="tab-content pt-3">

    <div class="tab-pane fade show active" id="tab-orders">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr><th>Номер</th><th>Дата</th><th>Сумма</th><th>Статус</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><?= e($o['number']) ?></td>
                            <td class="small"><?= e(date('d.m.Y H:i', strtotime((string)$o['created_at']))) ?></td>
                            <td><?= money($o['total']) ?></td>
                            <td><span class="badge <?= SalesOrders::BADGES[$o['status']] ?? 'text-bg-secondary' ?>"><?= e(order_status($o['status'])) ?></span></td>
                            <td class="text-end"><a class="btn btn-outline-secondary btn-sm" href="/admin/orders/view?id=<?= (int)$o['id'] ?>">Открыть</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($orders === []): ?>
                        <tr><td colspan="5" class="empty-state">Заказов ещё не было.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-feed">
        <form method="post" action="/admin/customers/note" class="mb-3">
            <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
            <input type="hidden" name="customer_id" value="<?= $id ?>">
            <div class="row g-2">
                <div class="col-md-9">
                    <label class="form-label small mb-1" for="note-text">Заметка о клиенте</label>
                    <textarea class="form-control form-control-sm" id="note-text" name="text" rows="2" required placeholder="Например: звонил, подтвердил адрес, ждёт оплату до пятницы"></textarea>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Добавить заметку</button>
                </div>
            </div>
        </form>

        <ul class="list-group">
            <?php foreach ($feed as $item): ?>
                <?php if ($item['type'] === 'order'): $o = $item['data']; ?>
                    <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
                        <span>
                            <a href="/admin/orders/view?id=<?= (int)$o['id'] ?>">Заказ <?= e($o['number']) ?></a>
                            — <?= money($o['total']) ?>
                            <span class="badge <?= SalesOrders::BADGES[$o['status']] ?? 'text-bg-secondary' ?>"><?= e(order_status($o['status'])) ?></span>
                        </span>
                        <span class="text-muted small text-nowrap"><?= e(date('d.m.Y H:i', strtotime($item['ts']))) ?></span>
                    </li>
                <?php else: $n = $item['data']; ?>
                    <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
                        <span>
                            <span class="badge text-bg-info">Заметка<?= !empty($n['author']) ? ' · ' . e($n['author']) : '' ?></span>
                            <?= nl2br(e($n['text'])) ?>
                        </span>
                        <span class="d-flex align-items-center gap-2 text-nowrap">
                            <span class="text-muted small"><?= e(date('d.m.Y H:i', strtotime($item['ts']))) ?></span>
                            <form method="post" action="/admin/customers/note-del" onsubmit="return confirm('Удалить заметку?')">
                                <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                                <input type="hidden" name="customer_id" value="<?= $id ?>">
                                <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1" title="Удалить" aria-label="Удалить заметку">&#10005;</button>
                            </form>
                        </span>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($feed === []): ?>
                <li class="list-group-item empty-state">Пока пусто — добавьте первую заметку.</li>
            <?php endif; ?>
        </ul>
    </div>

    <div class="tab-pane fade" id="tab-addresses">
        <form method="post" action="/admin/customers/address" class="card mb-3" id="addr-form">
            <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
            <input type="hidden" name="customer_id" value="<?= $id ?>">
            <input type="hidden" name="id" id="addr-id" value="0">
            <div class="card-body py-3">
                <div class="fw-semibold small mb-2" id="addr-form-title">Новый адрес</div>
                <div class="row g-2">
                    <div class="col-md-3"><input type="text" class="form-control form-control-sm" id="addr-recipient" name="recipient" placeholder="Получатель"></div>
                    <div class="col-md-3"><input type="text" class="form-control form-control-sm" id="addr-phone" name="phone" placeholder="Телефон"></div>
                    <div class="col-md-3"><input type="text" class="form-control form-control-sm" id="addr-city" name="city" placeholder="Город" required></div>
                    <div class="col-md-3"><input type="text" class="form-control form-control-sm" id="addr-postal" name="postal_code" placeholder="Индекс"></div>
                    <div class="col-md-8"><input type="text" class="form-control form-control-sm" id="addr-street" name="street" placeholder="Улица, дом, квартира" required></div>
                    <div class="col-md-4 d-flex align-items-center gap-3">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="addr-default" name="is_default" value="1">
                            <label class="form-check-label small" for="addr-default">По умолчанию</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm" id="addr-save">Сохранить</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm d-none" id="addr-reset">Новый</button>
                    </div>
                </div>
            </div>
        </form>

        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr><th>Получатель</th><th>Адрес</th><th>Телефон</th><th>Индекс</th><th></th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($addresses as $a): ?>
                        <tr>
                            <td><?= $a['recipient'] !== '' ? e($a['recipient']) : '—' ?>
                                <?php if ((int)$a['is_default'] === 1): ?><span class="badge text-bg-light">по умолч.</span><?php endif; ?>
                            </td>
                            <td class="small"><?= e($a['city']) ?>, <?= e($a['street']) ?></td>
                            <td class="small"><?= e((string)$a['phone']) ?></td>
                            <td class="small"><?= e((string)$a['postal_code']) ?></td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-outline-secondary btn-sm addr-edit"
                                    data-id="<?= (int)$a['id'] ?>"
                                    data-recipient="<?= e($a['recipient']) ?>"
                                    data-phone="<?= e((string)$a['phone']) ?>"
                                    data-city="<?= e($a['city']) ?>"
                                    data-street="<?= e($a['street']) ?>"
                                    data-postal="<?= e((string)$a['postal_code']) ?>"
                                    data-default="<?= (int)$a['is_default'] ?>" aria-label="Изменить адрес" title="Изменить">&#9998;</button>
                            </td>
                            <td class="text-nowrap">
                                <form method="post" action="/admin/customers/address-del" class="d-inline" onsubmit="return confirm('Удалить адрес?')">
                                    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                                    <input type="hidden" name="customer_id" value="<?= $id ?>">
                                    <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Удалить адрес" title="Удалить">&#10005;</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($addresses === []): ?>
                        <tr><td colspan="6" class="empty-state">Адресов пока нет.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-tasks">
        <form method="post" action="/admin/tasks/add" class="mb-3">
            <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
            <input type="hidden" name="customer_id" value="<?= $id ?>">
            <input type="hidden" name="back" value="<?= e($cardUrl) ?>">
            <div class="row g-2">
                <div class="col-md-6">
                    <label class="form-label small mb-1" for="task-text">Задача</label>
                    <input type="text" class="form-control form-control-sm" id="task-text" name="text" required placeholder="Например: перезвонить по заказу">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1" for="task-due">Срок</label>
                    <input type="datetime-local" class="form-control form-control-sm" id="task-due" name="due_at">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Добавить задачу</button>
                </div>
            </div>
        </form>

        <ul class="list-group">
            <?php foreach ($tasks as $t): ?>
                <?php
                $overdue = $t['done_at'] === null && $t['due_at'] !== null && strtotime((string)$t['due_at']) < time();
                ?>
                <li class="list-group-item d-flex justify-content-between align-items-start gap-2 <?= $t['done_at'] !== null ? 'text-muted' : '' ?>">
                    <span>
                        <?= $t['done_at'] !== null ? '<s>' : '' ?><?= e($t['text']) ?><?= $t['done_at'] !== null ? '</s>' : '' ?>
                        <?php if ($t['due_at'] !== null): ?>
                            <span class="badge <?= $overdue ? 'text-bg-danger' : 'text-bg-light' ?>"><?= $overdue ? 'просрочена' : 'до' ?> <?= e(date('d.m.Y H:i', strtotime((string)$t['due_at']))) ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="d-flex align-items-center gap-2 text-nowrap">
                        <form method="post" action="/admin/tasks/done">
                            <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                            <input type="hidden" name="back" value="<?= e($cardUrl) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-secondary"><?= $t['done_at'] !== null ? 'Вернуть' : 'Готово' ?></button>
                        </form>
                        <form method="post" action="/admin/tasks/del" onsubmit="return confirm('Удалить задачу?')">
                            <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                            <input type="hidden" name="back" value="<?= e($cardUrl) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1" aria-label="Удалить задачу" title="Удалить">&#10005;</button>
                        </form>
                    </span>
                </li>
            <?php endforeach; ?>
            <?php if ($tasks === []): ?>
                <li class="list-group-item empty-state">Задач нет.</li>
            <?php endif; ?>
        </ul>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('addr-form');
    var title = document.getElementById('addr-form-title');
    var reset = document.getElementById('addr-reset');
    var fields = {
        id: document.getElementById('addr-id'),
        recipient: document.getElementById('addr-recipient'),
        phone: document.getElementById('addr-phone'),
        city: document.getElementById('addr-city'),
        street: document.getElementById('addr-street'),
        postal: document.getElementById('addr-postal'),
        def: document.getElementById('addr-default')
    };
    function resetForm() {
        fields.id.value = '0';
        fields.recipient.value = '';
        fields.phone.value = '';
        fields.city.value = '';
        fields.street.value = '';
        fields.postal.value = '';
        fields.def.checked = false;
        title.textContent = 'Новый адрес';
        reset.classList.add('d-none');
    }
    reset.addEventListener('click', resetForm);
    document.querySelectorAll('.addr-edit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            fields.id.value = btn.getAttribute('data-id');
            fields.recipient.value = btn.getAttribute('data-recipient');
            fields.phone.value = btn.getAttribute('data-phone');
            fields.city.value = btn.getAttribute('data-city');
            fields.street.value = btn.getAttribute('data-street');
            fields.postal.value = btn.getAttribute('data-postal');
            fields.def.checked = btn.getAttribute('data-default') === '1';
            title.textContent = 'Редактирование адреса';
            reset.classList.remove('d-none');
            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });
});
</script>
