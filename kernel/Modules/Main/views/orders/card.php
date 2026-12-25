<?php
/**
 * Карточка заказа: контакты, состав, форма правки.
 * Общая для полной страницы (/admin/orders/view) и модалки CRM (fragment).
 *
 * @var array $order
 * @var array $items
 * @var bool $isFragment
 */
use Kernel\Modules\Sales\Support\OrderStatus;

$isFragment = !empty($isFragment);
$error = $isFragment ? '' : (is_string($_GET['err'] ?? null) ? (string)$_GET['err'] : '');
$createdAt = date('d.m.Y H:i', strtotime($order['created_at']));
$statusBadge = OrderStatus::badge($order['status']);
$statusTitle = OrderStatus::label($order['status']);
?>
<div class="order-card"
     data-order-title="Заказ <?= e($order['number']) ?>"
     data-order-subtitle="<?= e('Создан ' . $createdAt . ' · ' . $statusTitle) ?>">
    <?php if (!$isFragment && $error !== ''): ?>
        <div class="alert alert-danger py-2 px-3" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if (!$isFragment): ?>
        <div class="admin-page-head">
            <div>
                <a class="admin-back-link" href="/admin"><?= \Kernel\Modules\Main\Ui\Icon::render('chevron-left') ?>К списку заказов</a>
                <h1 class="h3 mb-0">
                    Заказ <?= e($order['number']) ?>
                    <span class="badge <?= $statusBadge ?>"><?= e($statusTitle) ?></span>
                </h1>
                <div class="admin-page-lead">Создан: <?= e($createdAt) ?></div>
            </div>
        </div>
    <?php endif; ?>

<div class="card mb-3">
    <div class="card-body py-3">
        <div class="row g-2 small">
            <div class="col-md-6"><strong>Клиент:</strong>
                <?php if (!empty($order['customer_id'])): ?>
                    <a class="customer-link" data-customer-open="<?= (int)$order['customer_id'] ?>" href="/admin/customers/view?id=<?= (int)$order['customer_id'] ?>"><?= e($order['customer_name']) ?></a>
                <?php else: ?>
                    <?= e($order['customer_name']) ?> <span class="text-muted">(гость)</span>
                <?php endif; ?>
            </div>
            <div class="col-md-6"><strong>Телефон:</strong> <?= e($order['phone']) ?></div>
            <div class="col-md-6"><strong>Email:</strong> <?= e($order['email']) ?></div>
            <div class="col-12"><strong>Адрес:</strong> <?= e($order['address']) ?></div>
            <?php if (!empty($order['comment'])): ?>
                <div class="col-12"><strong>Комментарий:</strong> <?= e($order['comment']) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!empty($order['customer_id'])): ?>
    <?php
    $custId = (int)$order['customer_id'];
    $backUrl = '/admin/orders/view?id=' . (int)$order['id'];
    ?>
    <div class="card mb-3">
        <div class="card-body py-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <span class="fw-semibold small">Заметки клиента</span>
                <a class="small customer-link" data-customer-open="<?= $custId ?>" href="/admin/customers/view?id=<?= $custId ?>">Карточка клиента →</a>
            </div>
            <?php if (!empty($customerNotes)): ?>
                <ul class="list-group list-group-flush mb-2">
                    <?php foreach ($customerNotes as $n): ?>
                        <li class="list-group-item px-0 py-1 small">
                            <?= nl2br(e($n['text'])) ?>
                            <span class="text-muted">— <?= e(date('d.m.Y H:i', strtotime((string)$n['created_at']))) ?><?= !empty($n['author']) ? ', ' . e($n['author']) : '' ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="text-muted small mb-2">Заметок пока нет.</p>
            <?php endif; ?>
            <form method="post" action="/admin/customers/note" class="row g-2 mb-2">
                <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                <input type="hidden" name="customer_id" value="<?= $custId ?>">
                <input type="hidden" name="back" value="<?= e($backUrl) ?>">
                <div class="col-md-9">
                    <label class="visually-hidden" for="order-note-text">Быстрая заметка о клиенте</label>
                    <input type="text" class="form-control form-control-sm" id="order-note-text" name="text" placeholder="Быстрая заметка о клиенте" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">Добавить заметку</button>
                </div>
            </form>
            <form method="post" action="/admin/tasks/add" class="row g-2">
                <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                <input type="hidden" name="customer_id" value="<?= $custId ?>">
                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <input type="hidden" name="back" value="<?= e($backUrl) ?>">
                <div class="col-md-5">
                    <label class="visually-hidden" for="order-task-text">Задача по заказу</label>
                    <input type="text" class="form-control form-control-sm" id="order-task-text" name="text" placeholder="Задача: перезвонить, проверить оплату…" required>
                </div>
                <div class="col-md-4">
                    <label class="visually-hidden" for="order-task-due">Срок задачи</label>
                    <input type="datetime-local" class="form-control form-control-sm" id="order-task-due" name="due_at">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">Поставить задачу</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<h3 class="h6 mb-2">Состав</h3>
<div class="card mb-3">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
            <tr><th>Товар</th><th>Цена</th><th>Кол-во</th><th class="text-end">Сумма</th></tr>
            </thead>
            <tbody>
            <?php foreach (($items ?? []) as $item): ?>
                <tr>
                    <td><?= e($item['name_snapshot']) ?></td>
                    <td><?= money($item['price_snapshot']) ?></td>
                    <td><?= (int)$item['qty'] ?></td>
                    <td class="text-end"><?= money((float)$item['price_snapshot'] * (int)$item['qty']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light">
            <tr><th colspan="3">Доставка</th><th class="text-end"><?= money($order['delivery_price']) ?></th></tr>
            <tr><th colspan="3">Итого</th><th class="text-end"><?= money($order['total']) ?></th></tr>
            </tfoot>
        </table>
    </div>
</div>

<form method="post" action="/admin/orders/save" class="card">
    <div class="card-body py-3">
        <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
        <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
        <input type="hidden" name="back" value="">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="ord-status">Статус</label>
                <select class="form-select" id="ord-status" name="status">
                    <?php foreach (OrderStatus::ALL as $key): ?>
                        <option value="<?= e($key) ?>" <?= $order['status'] === $key ? 'selected' : '' ?>><?= e(OrderStatus::label($key)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="ord-name">Клиент</label>
                <input type="text" class="form-control" id="ord-name" name="customer_name" value="<?= e($order['customer_name']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="ord-phone">Телефон</label>
                <input type="text" class="form-control" id="ord-phone" name="phone" value="<?= e($order['phone']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="ord-email">Email</label>
                <input type="email" class="form-control" id="ord-email" name="email" value="<?= e($order['email']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label" for="ord-address">Адрес</label>
                <input type="text" class="form-control" id="ord-address" name="address" value="<?= e($order['address']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label" for="ord-comment">Комментарий</label>
                <textarea class="form-control" id="ord-comment" name="comment" rows="2"><?= e($order['comment']) ?></textarea>
            </div>
        </div>
        <p class="text-muted small mb-0 mt-3">При отмене заказа остатки товаров возвращаются на склад.</p>
    </div>
    <div class="card-footer d-flex justify-content-end">
        <button type="submit" class="btn btn-primary btn-sm">Сохранить</button>
    </div>
</form>
</div>