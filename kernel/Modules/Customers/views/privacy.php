<?php
/**
 * Админ-раздел «Персональные данные»: журнал согласий и операции по запросам субъектов.
 * Разметка — стоковые компоненты Bootstrap (как остальные страницы админки).
 */
?>
<div class="admin-page-head d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h3 mb-0">Персональные данные</h1>
</div>

<div class="alert alert-secondary py-2 px-3 small">
    Поступил запрос субъекта данных? Найдите клиента по email/телефону и выполните «Обезличить» (аккаунт остаётся,
    контакты и идентификаторы снимаются) или «Удалить» (аккаунт и журнал его согласий удаляются).
    Заказы остаются как хоззапись, но их контакты обезличиваются. Операции необратимы.
</div>

<?php if (!empty($notice)): ?>
    <div class="alert alert-success py-2 px-3"><?= e($notice) ?></div>
<?php endif; ?>

<h2 class="h5 mb-2">Клиенты</h2>
<div class="table-responsive mb-4">
    <table class="table table-sm align-middle bg-body admin-table-wide admin-table-nowrap">
        <thead>
        <tr>
            <th>#</th>
            <th>Имя</th>
            <th>Email</th>
            <th>Телефон</th>
            <th>Заказов</th>
            <th>Регистрация</th>
            <th class="text-end">Действия</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach (($customers ?? []) as $c): ?>
            <tr>
                <td><?= (int)$c['id'] ?></td>
                <td>
                    <a class="customer-link" data-customer-open="<?= (int)$c['id'] ?>" href="/admin/customers/view?id=<?= (int)$c['id'] ?>"><?= e($c['name'] ?? '') ?></a>
                </td>
                <td><?= e($c['email'] ?? '') ?></td>
                <td><?= e($c['phone'] ?? '') ?></td>
                <td><?= (int)$c['orders_count'] ?></td>
                <td><?= e($c['created_at'] ?? '') ?></td>
                <td class="text-end">
                    <form method="post" action="/admin/privacy/anonymize" class="d-inline"
                          onsubmit="return confirm('Обезличить клиента #<?= (int)$c['id'] ?>? Контакты и идентификаторы будут сняты, аккаунт заблокирован.')">
                        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <button type="submit" class="btn btn-outline-warning btn-sm">Обезличить</button>
                    </form>
                    <form method="post" action="/admin/privacy/purge" class="d-inline"
                          onsubmit="return confirm('Удалить аккаунт #<?= (int)$c['id'] ?> и журнал его согласий? Заказы останутся, но без контактов. Это необратимо.')">
                        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm">Удалить</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($customers)): ?>
            <tr><td colspan="7" class="text-body-secondary">Покупателей пока нет</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<h2 class="h5 mb-2">Журнал согласий</h2>
<div class="table-responsive">
    <table class="table table-sm align-middle bg-body admin-table-wide admin-table-nowrap">
        <thead>
        <tr>
            <th>#</th>
            <th>Когда</th>
            <th>Тип</th>
            <th>Клиент</th>
            <th>Заказ</th>
            <th>IP</th>
            <th>Устройство</th>
            <th class="text-end"></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach (($consents ?? []) as $s): ?>
            <tr>
                <td><?= (int)$s['id'] ?></td>
                <td><?= e($s['created_at'] ?? '') ?></td>
                <td><?= $s['kind'] === 'registration' ? 'Регистрация' : 'Оформление заказа' ?></td>
                <td>
                    <?php if (!empty($s['customer_id'])): ?>
                        <a class="customer-link" data-customer-open="<?= (int)$s['customer_id'] ?>" href="/admin/customers/view?id=<?= (int)$s['customer_id'] ?>"><?= e($s['customer_name'] ?? '') ?> <?= e($s['customer_email'] ?? '') ?></a>
                    <?php elseif (!empty($s['customer_name']) || !empty($s['customer_email'])): ?>
                        <?= e($s['customer_name'] ?? '') ?> <?= e($s['customer_email'] ?? '') ?>
                    <?php else: ?>
                        <span class="text-body-secondary">—</span>
                    <?php endif; ?>
                </td>
                <td><?= e($s['order_number'] ?? '') ?: '<span class="text-body-secondary">—</span>' ?></td>
                <td><?= e($s['ip'] ?? '') ?></td>
                <td class="text-body-secondary small" title="<?= e($s['user_agent'] ?? '') ?>"><?= e(mb_substr((string)$s['user_agent'], 0, 40)) ?>…</td>
                <td class="text-end">
                    <form method="post" action="/admin/privacy/consent" class="d-inline"
                          onsubmit="return confirm('Удалить запись согласия #<?= (int)$s['id'] ?>?')">
                        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                        <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                        <button type="submit" class="btn btn-outline-secondary btn-sm">Удалить</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($consents)): ?>
            <tr><td colspan="8" class="text-body-secondary">Согласий пока нет: появятся с первым заказом или регистрацией</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>