<?php
/**
 * CRM: карточка клиента «360°» (crm.md п.3.1–3.3): метрики, теги,
 * вкладки «Заказы», «Лента» (заметки + заказы), «Адреса», «Задачи».
 * Одна вьюха для полной страницы и фрагмента модального окна ($isModal).
 *
 * @var array $customer
 * @var array $orders
 * @var array $feed
 * @var array $addresses
 * @var array $customerTags
 * @var array $tasks
 * @var bool $isModal
 */
use Kernel\Modules\Crm\Models\Segment;
use Kernel\Modules\Crm\Models\Task;
use Kernel\Modules\Sales\Support\OrderStatus;

$id = (int)$customer['id'];
$isModal = !empty($isModal);
$paid = (int)$customer['paid_orders'];
$avg = $paid > 0 ? (float)$customer['ltv'] / $paid : 0.0;
$displayName = ($customer['name'] ?? '') !== '' ? (string)$customer['name'] : 'Клиент №' . $id;
$segBadge = Segment::BADGES[$customer['segment']] ?? 'text-bg-secondary';
$segTitle = Segment::TITLES[$customer['segment']] ?? (string)$customer['segment'];
$metaParts = array_filter([
    (string)($customer['email'] ?? ''),
    (string)($customer['phone'] ?? ''),
    'на сайте с ' . date('d.m.Y', strtotime((string)$customer['created_at'])),
], static fn(string $part): bool => $part !== '');
$subtitle = implode(' · ', $metaParts);
$tagsLine = implode(', ', array_column($customerTags, 'name'));
$cardUrl = '/admin/customers/view?id=' . $id;
$csrf = \Kernel\Modules\Main\Security\Csrf::getToken();
$metricCards = [
    'Заказы' => (int)$customer['orders_count'] . ' (выкуп. ' . $paid . ')',
    'Средний чек' => $paid > 0 ? money($avg) : '—',
    'Первый заказ' => $customer['first_order'] ? date('d.m.Y', strtotime((string)$customer['first_order'])) : '—',
    'Последний заказ' => $customer['last_order'] ? date('d.m.Y', strtotime((string)$customer['last_order'])) : '—',
];
?>
<div class="customer-card<?= $isModal ? ' customer-card--modal' : '' ?>"
     data-customer-title="<?= e($displayName) ?>"
     data-customer-subtitle="<?= e($subtitle) ?>">

    <?php if (!$isModal): ?>
        <div class="admin-page-head">
            <div>
                <a class="admin-back-link" href="/admin/customers"><?= \Kernel\Modules\Main\Ui\Icon::render('chevron-left') ?>К списку клиентов</a>
                <h1 class="h3 mb-0">
                    <?= e($displayName) ?>
                    <span class="badge <?= $segBadge ?>"><?= e($segTitle) ?></span>
                </h1>
                <div class="admin-page-lead admin-customer-meta">
                    <?php foreach ($metaParts as $part): ?><span><?= e($part) ?></span><?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="crm-customer-identity">
            <span class="badge <?= $segBadge ?>"><?= e($segTitle) ?></span>
            <span class="text-muted small"><?= e($subtitle) ?></span>
        </div>
    <?php endif; ?>

    <div class="crm-metrics-grid">
        <div class="crm-metric crm-metric--lead">
            <span class="crm-metric-label">Сумма (LTV)</span>
            <strong class="crm-metric-value"><?= money($customer['ltv']) ?></strong>
        </div>
        <?php foreach ($metricCards as $label => $value): ?>
            <div class="crm-metric">
                <span class="crm-metric-label"><?= e($label) ?></span>
                <strong class="crm-metric-value"><?= e((string)$value) ?></strong>
            </div>
        <?php endforeach; ?>
    </div>

    <form method="post" action="/admin/customers/tags" class="crm-tags-form">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <input type="hidden" name="customer_id" value="<?= $id ?>">
        <div class="crm-tags-field">
            <label class="form-label" for="c-tags">Теги клиента</label>
            <input type="text" class="form-control form-control-sm" id="c-tags" name="tags"
                   value="<?= e($tagsLine) ?>" placeholder="Через запятую: постоянный, корпоративный">
        </div>
        <button type="submit" class="btn btn-outline-secondary btn-sm">Сохранить теги</button>
    </form>

    <ul class="nav nav-tabs crm-tabs" id="custTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="cust-tab-orders" data-bs-toggle="tab" data-bs-target="#tab-orders"
                    type="button" role="tab" aria-controls="tab-orders" aria-selected="true">Заказы <span class="crm-tab-count"><?= count($orders) ?></span></button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="cust-tab-feed" data-bs-toggle="tab" data-bs-target="#tab-feed"
                    type="button" role="tab" aria-controls="tab-feed" aria-selected="false">Лента</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="cust-tab-addresses" data-bs-toggle="tab" data-bs-target="#tab-addresses"
                    type="button" role="tab" aria-controls="tab-addresses" aria-selected="false">Адреса <span class="crm-tab-count"><?= count($addresses) ?></span></button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="cust-tab-tasks" data-bs-toggle="tab" data-bs-target="#tab-tasks"
                    type="button" role="tab" aria-controls="tab-tasks" aria-selected="false">Задачи <span class="crm-tab-count"><?= count($tasks) ?></span></button>
        </li>
    </ul>

    <div class="tab-content crm-tab-content">

        <div class="tab-pane fade show active" id="tab-orders" role="tabpanel" aria-labelledby="cust-tab-orders">
            <div class="card crm-panel">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 admin-table-nowrap">
                        <thead>
                        <tr><th>Номер</th><th>Дата</th><th>Сумма</th><th>Статус</th><th><span class="visually-hidden">Действия</span></th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td><a href="/admin/orders/view?id=<?= (int)$o['id'] ?>"><?= e($o['number']) ?></a></td>
                                <td class="small text-muted"><?= e(date('d.m.Y H:i', strtotime((string)$o['created_at']))) ?></td>
                                <td class="fw-semibold"><?= money($o['total']) ?></td>
                                <td><span class="badge <?= OrderStatus::badge($o['status']) ?>"><?= e(OrderStatus::label($o['status'])) ?></span></td>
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

        <div class="tab-pane fade" id="tab-feed" role="tabpanel" aria-labelledby="cust-tab-feed">
            <form method="post" action="/admin/customers/note" class="admin-inline-form mb-3">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <input type="hidden" name="customer_id" value="<?= $id ?>">
                <div class="admin-inline-form-field">
                    <label class="form-label" for="note-text">Новая заметка</label>
                    <textarea class="form-control form-control-sm" id="note-text" name="text" rows="2" required
                              placeholder="Например: звонил, подтвердил адрес, ждёт оплату до пятницы"></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Добавить заметку</button>
            </form>

            <?php if ($feed === []): ?>
                <div class="empty-state">Пока пусто — добавьте первую заметку о клиенте.</div>
            <?php else: ?>
                <ol class="crm-feed">
                    <?php foreach ($feed as $item): ?>
                        <?php if ($item['type'] === 'order'): $o = $item['data']; ?>
                            <li class="crm-feed-item">
                                <div class="crm-feed-main">
                                    <div class="crm-feed-line">
                                        <span class="badge text-bg-light">Заказ</span>
                                        <a href="/admin/orders/view?id=<?= (int)$o['id'] ?>"><?= e($o['number']) ?></a>
                                        <span class="fw-semibold"><?= money($o['total']) ?></span>
                                        <span class="badge <?= OrderStatus::badge($o['status']) ?>"><?= e(OrderStatus::label($o['status'])) ?></span>
                                    </div>
                                </div>
                                <time class="crm-feed-date" datetime="<?= e($item['ts']) ?>"><?= e(date('d.m.Y H:i', strtotime($item['ts']))) ?></time>
                            </li>
                        <?php else: $n = $item['data']; ?>
                            <li class="crm-feed-item crm-feed-item--note">
                                <div class="crm-feed-main">
                                    <div class="crm-feed-line">
                                        <span class="badge text-bg-info">Заметка</span>
                                        <?php if (!empty($n['author'])): ?><span class="text-muted small"><?= e($n['author']) ?></span><?php endif; ?>
                                    </div>
                                    <div class="crm-feed-text"><?= nl2br(e($n['text'])) ?></div>
                                </div>
                                <div class="crm-feed-side">
                                    <time class="crm-feed-date" datetime="<?= e($item['ts']) ?>"><?= e(date('d.m.Y H:i', strtotime($item['ts']))) ?></time>
                                    <form method="post" action="/admin/customers/note-del" onsubmit="return confirm('Удалить заметку?')">
                                        <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                        <input type="hidden" name="customer_id" value="<?= $id ?>">
                                        <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                        <button type="submit" class="btn btn-icon btn-outline-danger btn-sm" title="Удалить заметку" aria-label="Удалить заметку"><?= \Kernel\Modules\Main\Ui\Icon::render('trash') ?></button>
                                    </form>
                                </div>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="tab-addresses" role="tabpanel" aria-labelledby="cust-tab-addresses">
            <form method="post" action="/admin/customers/address" class="card crm-address-form mb-3" id="addr-form">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <input type="hidden" name="customer_id" value="<?= $id ?>">
                <input type="hidden" name="id" id="addr-id" value="0">
                <div class="card-body">
                    <div class="crm-subhead">
                        <div>
                            <h3 class="h6 mb-1" id="addr-form-title">Новый адрес</h3>
                            <p class="text-muted small mb-0">Заполните город и улицу — остальное по желанию.</p>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm d-none" id="addr-reset">Сбросить</button>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6 col-xl-3">
                            <label class="form-label" for="addr-recipient">Получатель</label>
                            <input type="text" class="form-control form-control-sm" id="addr-recipient" name="recipient" placeholder="Имя и фамилия" autocomplete="off">
                        </div>
                        <div class="col-md-6 col-xl-3">
                            <label class="form-label" for="addr-phone">Телефон</label>
                            <input type="text" class="form-control form-control-sm" id="addr-phone" name="phone" placeholder="+7 900 000-00-00" autocomplete="off">
                        </div>
                        <div class="col-md-6 col-xl-3">
                            <label class="form-label" for="addr-city">Город <span aria-hidden="true">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="addr-city" name="city" placeholder="Москва" required autocomplete="off">
                        </div>
                        <div class="col-md-6 col-xl-3">
                            <label class="form-label" for="addr-postal">Индекс</label>
                            <input type="text" class="form-control form-control-sm" id="addr-postal" name="postal_code" placeholder="000000" autocomplete="off">
                        </div>
                        <div class="col-xl-6">
                            <label class="form-label" for="addr-street">Улица, дом, квартира <span aria-hidden="true">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="addr-street" name="street" placeholder="ул. Примерная, д. 1, кв. 2" required autocomplete="off">
                        </div>
                        <div class="col-md-6 col-xl-3 d-flex align-items-end">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="addr-default" name="is_default" value="1">
                                <label class="form-check-label small" for="addr-default">Адрес по умолчанию</label>
                            </div>
                        </div>
                        <div class="col-md-6 col-xl-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary btn-sm w-100" id="addr-save">Сохранить адрес</button>
                        </div>
                    </div>
                </div>
            </form>

            <?php if ($addresses === []): ?>
                <div class="empty-state">Адресов пока нет — добавьте первый.</div>
            <?php else: ?>
                <div class="crm-address-list">
                    <?php foreach ($addresses as $a): ?>
                        <article class="crm-address-card">
                            <div class="crm-address-head">
                                <div>
                                    <div class="crm-address-title">
                                        <?= $a['recipient'] !== '' ? e($a['recipient']) : 'Получатель не указан' ?>
                                        <?php if ((int)$a['is_default'] === 1): ?><span class="badge text-bg-light">по умолчанию</span><?php endif; ?>
                                    </div>
                                    <?php if ((string)$a['phone'] !== ''): ?>
                                        <div class="small text-muted"><?= e((string)$a['phone']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="crm-inline-actions">
                                    <button type="button" class="btn btn-icon btn-outline-secondary btn-sm addr-edit"
                                            data-id="<?= (int)$a['id'] ?>"
                                            data-recipient="<?= e($a['recipient']) ?>"
                                            data-phone="<?= e((string)$a['phone']) ?>"
                                            data-city="<?= e($a['city']) ?>"
                                            data-street="<?= e($a['street']) ?>"
                                            data-postal="<?= e((string)$a['postal_code']) ?>"
                                            data-default="<?= (int)$a['is_default'] ?>" aria-label="Изменить адрес" title="Изменить"><?= \Kernel\Modules\Main\Ui\Icon::render('edit') ?></button>
                                    <form method="post" action="/admin/customers/address-del" onsubmit="return confirm('Удалить адрес?')">
                                        <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                        <input type="hidden" name="customer_id" value="<?= $id ?>">
                                        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                        <button type="submit" class="btn btn-icon btn-outline-danger btn-sm" aria-label="Удалить адрес" title="Удалить"><?= \Kernel\Modules\Main\Ui\Icon::render('trash') ?></button>
                                    </form>
                                </div>
                            </div>
                            <div class="crm-address-line"><?= e($a['city']) ?>, <?= e($a['street']) ?></div>
                            <?php if ((string)$a['postal_code'] !== ''): ?>
                                <div class="small text-muted">Индекс: <?= e((string)$a['postal_code']) ?></div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="tab-tasks" role="tabpanel" aria-labelledby="cust-tab-tasks">
            <form method="post" action="/admin/tasks/add" class="admin-inline-form mb-3">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <input type="hidden" name="customer_id" value="<?= $id ?>">
                <input type="hidden" name="back" value="<?= e($cardUrl) ?>">
                <div class="admin-inline-form-field">
                    <label class="form-label" for="task-text">Новая задача</label>
                    <input type="text" class="form-control form-control-sm" id="task-text" name="text" required placeholder="Например: перезвонить по заказу">
                </div>
                <div class="crm-task-due">
                    <label class="form-label" for="task-due">Срок</label>
                    <input type="datetime-local" class="form-control form-control-sm" id="task-due" name="due_at">
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Добавить задачу</button>
            </form>

            <?php if ($tasks === []): ?>
                <div class="empty-state">Задач нет — поставьте первую, если нужно вернуться к клиенту.</div>
            <?php else: ?>
                <ul class="crm-feed">
                    <?php foreach ($tasks as $t): ?>
                        <?php
                        $done = $t['done_at'] !== null;
                        $overdue = Task::isOverdue($t);
                        ?>
                        <li class="crm-feed-item crm-task-item<?= $done ? ' is-done' : '' ?>">
                            <div class="crm-feed-main">
                                <div class="crm-task-text"><?= e($t['text']) ?></div>
                                <div class="crm-task-meta">
                                    <?php if ($t['due_at'] !== null): ?>
                                        <span class="badge <?= $overdue ? 'text-bg-danger' : 'text-bg-light' ?>">
                                            <?= $overdue ? 'Просрочена' : 'Срок' ?>: <?= e(date('d.m.Y H:i', strtotime((string)$t['due_at']))) ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($done): ?>
                                        <span class="text-muted small">Выполнена <?= e(date('d.m.Y H:i', strtotime((string)$t['done_at']))) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="crm-inline-actions">
                                <form method="post" action="/admin/tasks/done">
                                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                    <input type="hidden" name="back" value="<?= e($cardUrl) ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary"><?= $done ? 'Вернуть' : 'Готово' ?></button>
                                </form>
                                <form method="post" action="/admin/tasks/del" onsubmit="return confirm('Удалить задачу?')">
                                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                    <input type="hidden" name="back" value="<?= e($cardUrl) ?>">
                                    <button type="submit" class="btn btn-icon btn-outline-danger btn-sm" aria-label="Удалить задачу" title="Удалить"><?= \Kernel\Modules\Main\Ui\Icon::render('trash') ?></button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
