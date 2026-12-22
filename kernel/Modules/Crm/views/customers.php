<?php
/**
 * CRM: список клиентов с метриками заказов и фильтрами (crm.md п.3.1).
 *
 * @var array $result ['items' => ..., 'total' => ..., 'shown' => ...]
 * @var string $search
 * @var string $segment
 * @var int $tagId
 * @var array $tags
 */
use \Kernel\Modules\Crm\Models\Segment;

$segBadges = [
    'vip' => 'text-bg-warning', 'regular' => 'text-bg-success', 'new' => 'text-bg-info',
    'dormant' => 'text-bg-secondary', 'one_time' => 'text-bg-light', 'none' => 'text-bg-light',
];
$tagNames = [];
foreach (($tags ?? []) as $t) {
    $tagNames[(int)$t['id']] = (string)$t['name'];
}
?>
<div class="admin-page-head d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h3 mb-0">Клиенты</h1>
    <span class="text-muted small">Показано <?= (int)$result['shown'] ?> из <?= (int)$result['total'] ?></span>
</div>

<form method="get" class="row g-2 align-items-end mb-3">
    <div class="col-md-4">
        <label class="form-label small mb-1" for="f-q">Поиск</label>
        <input type="text" class="form-control form-control-sm" id="f-q" name="q" value="<?= e($search) ?>" placeholder="Имя, email, телефон">
    </div>
    <div class="col-md-3">
        <label class="form-label small mb-1" for="f-segment">Сегмент</label>
        <select class="form-select form-select-sm" id="f-segment" name="segment">
            <option value="">— все —</option>
            <?php foreach (Segment::TITLES as $key => $title): ?>
                <option value="<?= e($key) ?>" <?= $segment === $key ? 'selected' : '' ?>><?= e($title) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label small mb-1" for="f-tag">Тег</label>
        <select class="form-select form-select-sm" id="f-tag" name="tag">
            <option value="0">— все —</option>
            <?php foreach ($tags as $t): ?>
                <option value="<?= (int)$t['id'] ?>" <?= $tagId === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-outline-secondary btn-sm w-100">Применить</button>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 admin-table-wide admin-table-nowrap">
            <thead class="table-light">
            <tr>
                <th>Имя</th><th>Email</th><th>Телефон</th><th>Заказы</th>
                <th>Сумма (LTV)</th><th>Средний чек</th><th>Последний заказ</th><th>Сегмент</th><th>Теги</th><th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($result['items'] as $c): ?>
                <?php
                $paid = (int)$c['paid_orders'];
                $avg = $paid > 0 ? (float)$c['ltv'] / $paid : 0.0;
                ?>
                <tr>
                    <td>
                        <?php if ($c['name'] !== '' && $c['name'] !== null): ?>
                            <a class="customer-link" data-customer-open="<?= (int)$c['id'] ?>" href="/admin/customers/view?id=<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= e($c['email']) ?></td>
                    <td class="small"><?= e((string)$c['phone']) ?></td>
                    <td><?= (int)$c['orders_count'] ?> <span class="text-muted small">(выкуп. <?= $paid ?>)</span></td>
                    <td><?= money($c['ltv']) ?></td>
                    <td><?= $paid > 0 ? money($avg) : '—' ?></td>
                    <td class="small"><?= $c['last_order'] ? e(date('d.m.Y', strtotime((string)$c['last_order']))) : '—' ?></td>
                    <td><span class="badge <?= $segBadges[$c['segment']] ?? 'text-bg-secondary' ?>"><?= e(Segment::TITLES[$c['segment']] ?? $c['segment']) ?></span></td>
                    <td class="small">
                        <?php foreach ($c['tags'] as $tagIdItem): ?>
                            <span class="badge text-bg-light"><?= e($tagNames[$tagIdItem] ?? '') ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td class="text-nowrap">
                        <a class="btn btn-outline-secondary btn-sm" href="/admin/customers/view?id=<?= (int)$c['id'] ?>">Карточка</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($result['items'] === []): ?>
                <tr><td colspan="10" class="empty-state">Клиентов не найдено.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
