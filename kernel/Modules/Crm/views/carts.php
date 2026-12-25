<?php
/**
 * CRM: брошенные корзины гостей (crm.md п.3.5).
 *
 * @var array $carts
 * @var string $state
 * @var int $thresholdHours
 */
$tabs = ['abandoned' => 'Брошенные', 'converted' => 'Конвертированные', '' => 'Все'];
?>
<div class="admin-page-head">
    <div>
        <h1 class="h3 mb-0">Корзины</h1>
        <p class="admin-page-lead">Гостевые корзины без заказа: можно вовремя связаться с покупателем и вернуть продажу.</p>
    </div>
    <div class="admin-page-actions">
        <div class="admin-filter-pills" role="group" aria-label="Состояние корзин">
            <?php foreach ($tabs as $key => $title): ?>
                <a class="admin-pill-link <?= $state === $key ? 'is-active' : '' ?>"
                   href="/admin/carts?state=<?= e($key) ?>" <?= $state === $key ? 'aria-current="true"' : '' ?>><?= e($title) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php if ($state === 'abandoned'): ?>
    <div class="admin-callout mb-3">
        В список попадают корзины без заказа, не менявшиеся больше <?= (int)$thresholdHours ?> часов.
        Позиции гостя сохраняются между визитами; после оформления заказа корзина помечается конвертированной.
    </div>
<?php endif; ?>

<div class="card admin-table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 admin-table-wide">
            <caption class="visually-hidden">Гостевые корзины</caption>
            <thead>
            <tr><th>Обновлена</th><th>Контакт</th><th>Содержимое</th><th class="text-end">Сумма</th><th>Статус</th></tr>
            </thead>
            <tbody>
            <?php foreach ($carts as $c): ?>
                <?php
                $sum = 0.0;
                foreach ($c['items'] as $item) {
                    $sum += (float)$item['price'] * (int)$item['qty'];
                }
                ?>
                <tr>
                    <td class="small text-nowrap"><?= e(date('d.m.Y H:i', strtotime((string)$c['updated_at']))) ?></td>
                    <td class="small">
                        <?php if (!empty($c['customer_id'])): ?>
                            <a class="customer-link fw-semibold" data-customer-open="<?= (int)$c['customer_id'] ?>" href="/admin/customers/view?id=<?= (int)$c['customer_id'] ?>"><?= e((string)$c['customer_name']) ?></a>
                            <?php if ($c['email'] !== null && $c['email'] !== ''): ?><div class="text-muted"><?= e($c['email']) ?></div><?php endif; ?>
                        <?php elseif ($c['email'] !== null && $c['email'] !== ''): ?>
                            <?= e($c['email']) ?>
                        <?php else: ?>
                            <span class="text-muted">Гость, email не оставлен</span>
                        <?php endif; ?>
                    </td>
                    <td class="small">
                        <?php if ($c['items'] === []): ?>
                            <span class="text-muted"><?= $c['converted_order_id'] !== null ? 'позиции оформлены заказом' : 'пусто' ?></span>
                        <?php else: ?>
                            <?php foreach ($c['items'] as $item): ?>
                                <div><?= e($item['name']) ?> <span class="text-muted">× <?= (int)$item['qty'] ?></span><?= $item['is_active'] ? '' : ' <span class="badge text-bg-secondary">не активен</span>' ?></div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </td>
                    <td class="text-end fw-semibold"><?= $c['items'] !== [] ? money($sum) : '—' ?></td>
                    <td class="text-nowrap">
                        <?php if ($c['converted_order_id'] !== null): ?>
                            <span class="badge text-bg-success">конвертирована</span>
                            <?php if (!empty($c['order_number'])): ?>
                                <a class="btn btn-outline-secondary btn-sm ms-1" href="/admin/orders/view?id=<?= (int)$c['converted_order_id'] ?>"><?= e($c['order_number']) ?></a>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge text-bg-warning">брошена</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($carts === []): ?>
                <tr><td colspan="5" class="empty-state">
                    <?= $state === 'abandoned' ? 'Брошенных корзин нет — это хорошая новость.' : 'Корзин в этом состоянии нет.' ?>
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
