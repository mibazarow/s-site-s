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
    <a class="btn btn-outline-secondary btn-sm" href="/admin/orders">← К списку</a>
</div>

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

<h2 class="h5 mb-2">Сменить статус</h2>
<form method="post" action="/admin/orders/status" class="card admin-form-card">
    <div class="card-body">
        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
        <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
        <div class="input-group" style="max-width: 420px">
            <select class="form-select" name="status" aria-label="Статус">
                <?php foreach ($statuses as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $order['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-success">Применить</button>
        </div>
        <p class="text-muted small mb-0 mt-2">При отмене заказа остатки товаров возвращаются на склад.</p>
    </div>
</form>