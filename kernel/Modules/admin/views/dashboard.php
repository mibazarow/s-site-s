<?php
/**
 * CRM: счётчики магазина + заказы с фильтром по статусу.
 */
$statusLabels = [
    'new' => 'Новый', 'collecting' => 'Собирается', 'shipped' => 'Отправлен',
    'delivered' => 'Доставлен', 'cancelled' => 'Отменён',
];
$badges = [
    'new' => 'text-bg-warning', 'collecting' => 'text-bg-info', 'shipped' => 'text-bg-primary',
    'delivered' => 'text-bg-success', 'cancelled' => 'text-bg-danger',
];
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 mb-0">CRM</h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-success btn-sm" href="/admin/seo/sitemap">&#128506; Обновить sitemap</a>
        <a class="btn btn-outline-success btn-sm" href="/admin/backup">&#11015; Создать бэкап</a>
    </div>
</div>

<?php if (!empty($_GET['sitemap'])): ?>
    <div class="alert alert-success py-2 px-3">Sitemap обновлён: <a href="/sitemap.xml" target="_blank">/sitemap.xml</a></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php foreach (($counts ?? []) as $label => $count): ?>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="card text-center h-100">
                <div class="card-body py-3">
                    <div class="display-6 fw-bold admin-count"><?= (int)$count ?></div>
                    <div class="text-muted small"><?= e($label) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h2 class="h5 mb-0">Заказы</h2>
    <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Фильтр по статусу">
        <a class="btn <?= ($filter ?? '') === '' ? 'btn-warning' : 'btn-outline-secondary' ?>" href="/admin">Все</a>
        <?php foreach (($statuses ?? []) as $key): ?>
            <a class="btn <?= ($filter ?? '') === $key ? 'btn-warning' : 'btn-outline-secondary' ?>" href="/admin?status=<?= e($key) ?>"><?= e($statusLabels[$key] ?? $key) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr><th>№</th><th>Дата</th><th>Клиент</th><th>Телефон</th><th>Сумма</th><th>Статус</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach (($orders ?? []) as $order): ?>
                <tr>
                    <td><?= e($order['number']) ?></td>
                    <td><?= e(date('d.m.Y H:i', strtotime($order['created_at']))) ?></td>
                    <td><?= e($order['customer_name']) ?></td>
                    <td><?= e($order['phone']) ?></td>
                    <td><?= money($order['total']) ?></td>
                    <td><span class="badge <?= $badges[$order['status']] ?? 'text-bg-secondary' ?>"><?= e($statusLabels[$order['status']] ?? $order['status']) ?></span></td>
                    <td><a class="btn btn-outline-secondary btn-sm" href="/admin/orders/view?id=<?= (int)$order['id'] ?>">Открыть</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (empty($orders)): ?>
    <p class="text-muted mt-3">Заказов нет.</p>
<?php endif; ?>