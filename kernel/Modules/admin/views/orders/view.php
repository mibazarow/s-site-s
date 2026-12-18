<?php
/**
 * Карточка заказа: состав, смена статуса.
 */
$statuses = [
    'new' => 'Новый', 'collecting' => 'Собирается', 'shipped' => 'Отправлен',
    'delivered' => 'Доставлен', 'cancelled' => 'Отменён',
];
$badges = [
    'new' => 'text-bg-warning', 'collecting' => 'text-bg-info', 'shipped' => 'text-bg-primary',
    'delivered' => 'text-bg-success', 'cancelled' => 'text-bg-danger',
];
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 mb-0">Заказ <?= e($order['number']) ?> <span class="badge <?= $badges[$order['status']] ?? 'text-bg-secondary' ?>"><?= e($statuses[$order['status']] ?? $order['status']) ?></span></h1>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#orderModal">Редактировать заказ</button>
        <a class="btn btn-outline-secondary btn-sm" href="/admin">← К списку</a>
    </div>
</div>

<?php if (!empty($_GET['saved'])): ?>
    <div class="alert alert-success py-2 px-3">Заказ сохранён.</div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-body py-3">
        <div class="row g-2 small">
            <div class="col-md-6"><strong>Клиент:</strong> <?= e($order['customer_name']) ?></div>
            <div class="col-md-6"><strong>Телефон:</strong> <?= e($order['phone']) ?></div>
            <div class="col-md-6"><strong>Email:</strong> <?= e($order['email']) ?></div>
            <div class="col-md-6"><strong>Создан:</strong> <?= e(date('d.m.Y H:i', strtotime($order['created_at']))) ?></div>
            <div class="col-12"><strong>Адрес:</strong> <?= e($order['address']) ?></div>
            <?php if (!empty($order['comment'])): ?>
                <div class="col-12"><strong>Комментарий:</strong> <?= e($order['comment']) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<h2 class="h5 mb-2">Состав</h2>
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

<div class="modal fade" id="orderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="/admin/orders/save" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Редактирование заказа <?= e($order['number']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
                <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="ord-status">Статус</label>
                        <select class="form-select" id="ord-status" name="status">
                            <?php foreach ($statuses as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $order['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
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
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Отмена</button>
                <button type="submit" class="btn btn-primary">Сохранить</button>
            </div>
        </form>
    </div>
</div>