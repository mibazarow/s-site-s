<?php
/**
 * Админ-раздел «Персональные данные»: журнал согласий и операции по запросам субъектов.
 */
$csrf = \Kernel\Modules\Main\Security\Csrf::getToken();
?>
<div class="admin-page-head">
    <div>
        <h1 class="h3 mb-0">Персональные данные</h1>
        <p class="admin-page-lead">Журнал согласий и обработка запросов субъекта данных: обезличивание или удаление аккаунта.</p>
    </div>
</div>

<?php if (!empty($notice)): ?>
    <div class="alert alert-success py-2 px-3" role="status"><?= e($notice) ?></div>
<?php endif; ?>

<div class="admin-callout mb-4">
    Поступил запрос субъекта? Найдите клиента по email или телефону и нажмите «Обезличить» (аккаунт остаётся,
    контакты и идентификаторы снимаются) или «Удалить» (аккаунт и журнал его согласий удаляются).
    Заказы остаются как хоззапись, но их контакты обезличиваются. Операции необратимы.
</div>

<div class="d-flex align-items-center gap-2 mb-2">
    <h2 class="h5 mb-0">Клиенты</h2>
    <span class="admin-count-pill"><?= count($customers ?? []) ?></span>
</div>
<div class="card admin-table-card mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 admin-table-wide admin-table-nowrap">
            <caption class="visually-hidden">Клиенты для операций по персональным данным</caption>
            <thead>
            <tr>
                <th>#</th>
                <th>Имя</th>
                <th>Email</th>
                <th>Телефон</th>
                <th>Заказов</th>
                <th>Регистрация</th>
                <th class="text-end admin-col-actions">Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach (($customers ?? []) as $c): ?>
                <?php $clientLabel = (string)($c['name'] ?: ('#' . $c['id'])); ?>
                <tr>
                    <td><?= (int)$c['id'] ?></td>
                    <td>
                        <a class="customer-link fw-semibold" data-customer-open="<?= (int)$c['id'] ?>" href="/admin/customers/view?id=<?= (int)$c['id'] ?>"><?= e((string)($c['name'] ?? '')) !== '' ? e((string)$c['name']) : 'Клиент №' . (int)$c['id'] ?></a>
                    </td>
                    <td><?= e((string)($c['email'] ?? '')) ?></td>
                    <td><?= e((string)($c['phone'] ?? '')) !== '' ? e((string)$c['phone']) : '—' ?></td>
                    <td><?= (int)$c['orders_count'] ?></td>
                    <td class="small"><?= e(date('d.m.Y H:i', strtotime((string)$c['created_at']))) ?></td>
                    <td class="text-end admin-col-actions">
                        <div class="crm-inline-actions justify-content-end">
                            <form method="post" action="/admin/privacy/anonymize"
                                  onsubmit="return confirm('Обезличить клиента #<?= (int)$c['id'] ?>? Контакты и идентификаторы будут сняты, аккаунт заблокирован.')">
                                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                <button type="submit" class="btn btn-outline-warning btn-sm" aria-label="Обезличить: <?= e($clientLabel) ?>">Обезличить</button>
                            </form>
                            <form method="post" action="/admin/privacy/purge"
                                  onsubmit="return confirm('Удалить аккаунт #<?= (int)$c['id'] ?> и журнал его согласий? Заказы останутся, но без контактов. Это необратимо.')">
                                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Удалить: <?= e($clientLabel) ?>">Удалить</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($customers)): ?>
                <tr><td colspan="7" class="empty-state">Покупателей пока нет.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="d-flex align-items-center gap-2 mb-2">
    <h2 class="h5 mb-0">Журнал согласий</h2>
    <span class="admin-count-pill"><?= count($consents ?? []) ?></span>
</div>
<div class="card admin-table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 admin-table-wide admin-table-nowrap">
            <caption class="visually-hidden">Журнал фактов согласия на обработку персональных данных</caption>
            <thead>
            <tr>
                <th>#</th>
                <th>Когда</th>
                <th>Тип</th>
                <th>Клиент</th>
                <th>Заказ</th>
                <th>IP</th>
                <th>Устройство</th>
                <th class="text-end admin-col-actions"><span class="visually-hidden">Действия</span></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach (($consents ?? []) as $s): ?>
                <?php
                $ua = (string)($s['user_agent'] ?? '');
                $uaShort = mb_strlen($ua) > 40 ? mb_substr($ua, 0, 40) . '…' : $ua;
                ?>
                <tr>
                    <td><?= (int)$s['id'] ?></td>
                    <td class="small"><?= e(date('d.m.Y H:i', strtotime((string)$s['created_at']))) ?></td>
                    <td><span class="badge text-bg-light"><?= $s['kind'] === 'registration' ? 'Регистрация' : 'Оформление заказа' ?></span></td>
                    <td>
                        <?php if (!empty($s['customer_id'])): ?>
                            <a class="customer-link" data-customer-open="<?= (int)$s['customer_id'] ?>" href="/admin/customers/view?id=<?= (int)$s['customer_id'] ?>"><?= e(trim(($s['customer_name'] ?? '') . ' ' . ($s['customer_email'] ?? ''))) ?></a>
                        <?php elseif (!empty($s['customer_name']) || !empty($s['customer_email'])): ?>
                            <?= e(trim(($s['customer_name'] ?? '') . ' ' . ($s['customer_email'] ?? ''))) ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($s['order_number'])): ?>
                            <?php if (!empty($s['order_id'])): ?>
                                <a href="/admin/orders/view?id=<?= (int)$s['order_id'] ?>"><?= e((string)$s['order_number']) ?></a>
                            <?php else: ?>
                                <?= e((string)$s['order_number']) ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= e((string)($s['ip'] ?? '')) !== '' ? e((string)$s['ip']) : '—' ?></td>
                    <td class="text-muted small" title="<?= e($ua) ?>"><?= e($uaShort) !== '' ? e($uaShort) : '—' ?></td>
                    <td class="text-end admin-col-actions">
                        <form method="post" action="/admin/privacy/consent"
                              onsubmit="return confirm('Удалить запись согласия #<?= (int)$s['id'] ?>?')">
                            <input type="hidden" name="csrf" value="<?= $csrf ?>">
                            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Удалить запись согласия №<?= (int)$s['id'] ?>">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($consents)): ?>
                <tr><td colspan="8" class="empty-state">Согласий пока нет: они появятся с первым заказом или регистрацией.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
