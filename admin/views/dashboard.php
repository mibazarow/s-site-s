<?php
/**
 * Сводка админки.
 */
?>
<div class="page-head">
    <h1>Сводка</h1>
    <div class="filters">
        <a class="btn" href="/admin/seo/sitemap">🗺 Обновить sitemap</a>
        <a class="btn" href="/admin/backup">⬇ Создать бэкап</a>
    </div>
</div>

<?php if (!empty($_GET['sitemap'])): ?>
    <p class="admin-success">Sitemap обновлён: <a href="/sitemap.xml" target="_blank">/sitemap.xml</a></p>
<?php endif; ?>

<div class="cards">
    <?php foreach (($counts ?? []) as $label => $count): ?>
        <div class="card">
            <div class="card-count"><?= (int)$count ?></div>
            <div class="card-label"><?= e($label) ?></div>
        </div>
    <?php endforeach; ?>
</div>

<h2>Последние заказы</h2>
<table class="admin-table">
    <tr><th>№</th><th>Клиент</th><th>Сумма</th><th>Статус</th><th>Дата</th></tr>
    <?php foreach (($recent_orders ?? []) as $order): ?>
        <tr>
            <td><a href="/admin/orders/view?id=<?= (int)$order['id'] ?>"><?= e($order['number']) ?></a></td>
            <td><?= e($order['customer_name']) ?></td>
            <td><?= money($order['total']) ?></td>
            <td><?= e($order['status']) ?></td>
            <td><?= e($order['created_at']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>