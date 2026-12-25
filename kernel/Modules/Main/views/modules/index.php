<?php
/**
 * Реестр модулей: список, версии, вкл/выкл, накатка install.sql.
 */
use Kernel\Modules\Main\Security\Csrf;
?>
<div class="admin-page-head">
    <div>
        <h1 class="h3 mb-0">Модули</h1>
        <p class="admin-page-lead">Новый модуль — папка в <code>kernel/Modules/&lt;Name&gt;/</code> с манифестом <code>module.php</code>. Он появится здесь автоматически.</p>
    </div>
</div>

<div class="card admin-table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 admin-table-wide">
            <caption class="visually-hidden">Реестр модулей системы</caption>
            <thead>
            <tr>
                <th>Модуль</th>
                <th>Описание</th>
                <th>Версия</th>
                <th>Зависимости</th>
                <th>Статус</th>
                <th class="text-end admin-col-actions">Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($modules as $m): ?>
                <tr>
                    <td><strong><?= e($m['title']) ?></strong><br><code class="small"><?= e($m['name']) ?></code></td>
                    <td class="small text-muted"><?= e($m['description']) ?></td>
                    <td><?= e($m['version']) ?></td>
                    <td class="small"><?= $m['requires'] ? e(implode(', ', $m['requires'])) : '—' ?></td>
                    <td>
                        <?php if ($m['name'] === 'Main'): ?>
                            <span class="badge text-bg-secondary">ядро</span>
                        <?php elseif ($m['enabled']): ?>
                            <span class="badge text-bg-success">включён</span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary">выключен</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end admin-col-actions">
                        <div class="crm-inline-actions justify-content-end">
                            <?php if ($m['has_install']): ?>
                                <form method="post" action="/admin/modules/install">
                                    <input type="hidden" name="csrf" value="<?= Csrf::getToken() ?>">
                                    <input type="hidden" name="module" value="<?= e($m['name']) ?>">
                                    <button class="btn btn-outline-primary btn-sm" title="Создать таблицы модуля (install.sql)">Таблицы</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($m['name'] !== 'Main'): ?>
                                <form method="post" action="/admin/modules/toggle">
                                    <input type="hidden" name="csrf" value="<?= Csrf::getToken() ?>">
                                    <input type="hidden" name="module" value="<?= e($m['name']) ?>">
                                    <button class="btn btn-outline-secondary btn-sm"><?= $m['enabled'] ? 'Выключить' : 'Включить' ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
