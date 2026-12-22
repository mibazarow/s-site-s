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
<div class="admin-page-head d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h3 mb-0">Корзины</h1>
    <div class="btn-group btn-group-sm" role="group" aria-label="Состояние">
        <?php foreach ($tabs as $key => $title): ?>
            <a class="btn btn-outline-secondary <?= $state === $key ? 'active' : '' ?>" href="/admin/carts?state=<?= e($key) ?>"><?= e($title) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($state === 'abandoned'): ?>
    <div class="alert alert-light border py-2 px-3 small">
        В список попадают корзины без заказа, не менявшиеся больше <?= (int)$thresholdHours ?> часов.
        Позиции гостя сохраняются между визитами; после оформления заказа корзина помечается конвертированной.
    </div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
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
                            <a class="customer-link" data-customer-open="<?= (int)$c['customer_id'] ?>" href="/admin/customers/view?id=<?= (int)$c['customer_id'] ?>"><?= e((string)$c['customer_name']) ?></a>
                            <?php if ($c['email'] !== null && $c['email'] !== ''): ?><div class="text-muted"><?= e($c['email']) ?></div><?php endif; ?>
                        <?php elseif ($c['email'] !== null && $c['email'] !== ''): ?>
                            <?= e($c['email']) ?>
                        <?php else: ?>
                            <span class="text-muted">гость (email не оставлен)</span>
                        <?php endif; ?>
                    </td>
                    <td class="small">
                        <?php if ($c['items'] === []): ?>
                            <span class="text-muted"><?= $c['converted_order_id'] !== null ? 'позиции оформлены заказом' : 'пусто' ?></span>
                        <?php else: ?>
                            <?php foreach ($c['items'] as $item): ?>
                                <div><?= e($item['name']) ?> × <?= (int)$item['qty'] ?><?= $item['is_active'] ? '' : ' <span class="badge text-bg-secondary">не активен</span>' ?></div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </td>
                    <td class="text-end"><?= $c['items'] !== [] ? money($sum) : '—' ?></td>
                    <td class="text-nowrap">
                        <?php if ($c['converted_order_id'] !== null): ?>
                            <span class="badge text-bg-success">конвертирована</span>
                            <?php if (!empty($c['order_number'])): ?>
                                <a class="btn btn-outline-secondary btn-sm" href="/admin/orders/view?id=<?= (int)$c['converted_order_id'] ?>"><?= e($c['order_number']) ?></a>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge text-bg-warning">брошена</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($carts === []): ?>
                <tr><td colspan="5" class="empty-state">
                    <?= $state === 'abandoned' ? 'Брошенных корзин нет — это хорошая новость.' : 'Пусто.' ?>
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
