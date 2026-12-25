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
use Kernel\Modules\Crm\Models\Segment;

$tagNames = [];
foreach (($tags ?? []) as $t) {
    $tagNames[(int)$t['id']] = (string)$t['name'];
}
$hasFilters = $search !== '' || $segment !== '' || $tagId > 0;
?>
<div class="admin-page-head">
    <div>
        <h1 class="h3 mb-0">Клиенты</h1>
        <p class="admin-page-lead">Заказы, сумма покупок, сегмент и теги — всё для работы с клиентом в одном списке.</p>
    </div>
    <div class="admin-page-actions">
        <span class="admin-count-pill">Показано <?= (int)$result['shown'] ?> из <?= (int)$result['total'] ?></span>
    </div>
</div>

<form method="get" action="/admin/customers" class="admin-filter-bar" aria-label="Фильтр клиентов">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-lg-5">
            <label class="form-label" for="f-q">Поиск</label>
            <input type="text" class="form-control form-control-sm" id="f-q" name="q" value="<?= e($search) ?>" placeholder="Имя, email или телефон">
        </div>
        <div class="col-md-6 col-lg-3">
            <label class="form-label" for="f-segment">Сегмент</label>
            <select class="form-select form-select-sm" id="f-segment" name="segment">
                <option value="">Все сегменты</option>
                <?php foreach (Segment::TITLES as $key => $title): ?>
                    <option value="<?= e($key) ?>" <?= $segment === $key ? 'selected' : '' ?>><?= e($title) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6 col-lg-2">
            <label class="form-label" for="f-tag">Тег</label>
            <select class="form-select form-select-sm" id="f-tag" name="tag">
                <option value="0">Все теги</option>
                <?php foreach ($tags as $t): ?>
                    <option value="<?= (int)$t['id'] ?>" <?= $tagId === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-lg-2">
            <div class="admin-filter-actions">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Применить</button>
                <?php if ($hasFilters): ?>
                    <a class="btn btn-outline-secondary btn-sm" href="/admin/customers">Сбросить</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</form>

<div class="card admin-table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 admin-table-wide admin-table-nowrap">
            <caption class="visually-hidden">Список клиентов магазина</caption>
            <thead>
            <tr>
                <th>Имя</th>
                <th>Email</th>
                <th>Телефон</th>
                <th>Заказы</th>
                <th>Сумма (LTV)</th>
                <th>Средний чек</th>
                <th>Последний заказ</th>
                <th>Сегмент</th>
                <th>Теги</th>
                <th class="admin-col-actions"><span class="visually-hidden">Действия</span></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($result['items'] as $c): ?>
                <?php
                $paid = (int)$c['paid_orders'];
                $avg = $paid > 0 ? (float)$c['ltv'] / $paid : 0.0;
                $badge = Segment::BADGES[$c['segment']] ?? 'text-bg-secondary';
                ?>
                <tr>
                    <td>
                        <?php if ($c['name'] !== '' && $c['name'] !== null): ?>
                            <a class="customer-link fw-semibold" data-customer-open="<?= (int)$c['id'] ?>" href="/admin/customers/view?id=<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a>
                        <?php else: ?>
                            <span class="text-muted">Клиент №<?= (int)$c['id'] ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= e((string)$c['email']) ?></td>
                    <td class="small"><?= e((string)($c['phone'] ?? '')) !== '' ? e((string)$c['phone']) : '—' ?></td>
                    <td><?= (int)$c['orders_count'] ?> <span class="text-muted small">(выкуп. <?= $paid ?>)</span></td>
                    <td class="fw-semibold"><?= money($c['ltv']) ?></td>
                    <td><?= $paid > 0 ? money($avg) : '—' ?></td>
                    <td class="small"><?= $c['last_order'] ? e(date('d.m.Y', strtotime((string)$c['last_order']))) : '—' ?></td>
                    <td><span class="badge <?= $badge ?>"><?= e(Segment::TITLES[$c['segment']] ?? (string)$c['segment']) ?></span></td>
                    <td class="small">
                        <?php foreach ($c['tags'] as $tagIdItem): ?>
                            <span class="badge text-bg-light"><?= e($tagNames[$tagIdItem] ?? '') ?></span>
                        <?php endforeach; ?>
                        <?php if ($c['tags'] === []): ?><span class="text-muted">—</span><?php endif; ?>
                    </td>
                    <td class="text-end admin-col-actions">
                        <a class="btn btn-outline-secondary btn-sm" href="/admin/customers/view?id=<?= (int)$c['id'] ?>">Карточка</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($result['items'] === []): ?>
                <tr><td colspan="10" class="empty-state">
                    <?= $hasFilters ? 'По этим фильтрам клиентов не найдено. Попробуйте изменить условия или сбросить фильтр.' : 'Клиентов пока нет — они появятся после регистрации на сайте.' ?>
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
