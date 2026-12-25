<?php
/**
 * CRM: заказы в двух режимах — таблица (с настройкой колонок) и канбан (колонки = статусы).
 */
use Kernel\Modules\Sales\Support\OrderStatus;

$view = ($_GET['view'] ?? '') === 'kanban' ? 'kanban' : 'table';
$byStatus = [];
foreach (($orders ?? []) as $order) {
    $byStatus[$order['status']][] = $order;
}
// канбан: ручной порядок карточек внутри колонки (pos), затем новые сверху
if ($view === 'kanban') {
    foreach ($byStatus as &$list) {
        usort($list, static fn(array $a, array $b): int =>
            ((int)$a['pos'] <=> (int)$b['pos']) ?: ((int)$b['id'] <=> (int)$a['id']));
    }
    unset($list);
}
$csrf = \Kernel\Modules\Main\Security\Csrf::getToken();
?>
<div class="admin-page-head">
    <div>
        <h1 class="h3 mb-0">Заказы</h1>
        <p class="admin-page-lead">Список заказов и канбан по статусам. Откройте заказ, чтобы изменить контакты, состав или статус.</p>
    </div>
    <div class="admin-page-actions">
        <form method="post" action="/admin/seo/sitemap" class="d-inline">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <button type="submit" class="btn btn-outline-secondary btn-sm">Обновить sitemap</button>
        </form>
        <form method="post" action="/admin/backup" class="d-inline">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <button type="submit" class="btn btn-outline-secondary btn-sm">Создать бэкап</button>
        </form>
    </div>
</div>

<?php if (!empty($_GET['sitemap'])): ?>
    <div class="alert alert-success py-2 px-3">Sitemap обновлён: <a href="/sitemap.xml" target="_blank">/sitemap.xml</a></div>
<?php endif; ?>

<div class="admin-orders-toolbar mb-3">
    <?php if ($view === 'table'): ?>
        <div class="admin-filter-pills" role="group" aria-label="Фильтр по статусу">
            <a class="admin-pill-link <?= ($filter ?? '') === '' ? 'is-active' : '' ?>" href="/admin">Все</a>
            <?php foreach (($statuses ?? []) as $key): ?>
                <a class="admin-pill-link <?= ($filter ?? '') === $key ? 'is-active' : '' ?>" href="/admin?status=<?= e($key) ?>" <?= ($filter ?? '') === $key ? 'aria-current="true"' : '' ?>><?= e(OrderStatus::label($key)) ?></a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <span class="admin-page-lead">Перетаскивайте карточки между колонками — статус сохранится автоматически.</span>
    <?php endif; ?>
    <div class="admin-orders-toolbar-right">
        <?php if ($view === 'table'): ?>
            <div class="dropdown">
                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">Колонки</button>
                <div class="dropdown-menu dropdown-menu-end p-2 admin-columns-menu">
                    <?php foreach (['date' => 'Дата', 'phone' => 'Телефон', 'email' => 'Email', 'address' => 'Адрес', 'comment' => 'Комментарий'] as $col => $label): ?>
                        <div class="form-check">
                            <input class="form-check-input crm-col-check" type="checkbox" id="col-<?= e($col) ?>" data-col="<?= e($col) ?>" checked>
                            <label class="form-check-label" for="col-<?= e($col) ?>"><?= e($label) ?></label>
                        </div>
                    <?php endforeach; ?>
                    <div class="text-muted small px-1 pt-1">№, клиент, сумма, статус и действия — всегда.</div>
                </div>
            </div>
        <?php endif; ?>
        <div class="btn-group btn-group-sm" role="group" aria-label="Режим просмотра">
            <a class="btn btn-outline-secondary <?= $view === 'table' ? 'active' : '' ?>" href="/admin" <?= $view === 'table' ? 'aria-current="true"' : '' ?>>Таблица</a>
            <a class="btn btn-outline-secondary <?= $view === 'kanban' ? 'active' : '' ?>" href="/admin?view=kanban" <?= $view === 'kanban' ? 'aria-current="true"' : '' ?>>Канбан</a>
        </div>
    </div>
</div>

<?php if ($view === 'table'): ?>
    <div class="card admin-table-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 admin-table-wide">
                <caption class="visually-hidden">Список заказов</caption>
                <thead>
                <tr>
                    <th>№</th>
                    <th data-col="date">Дата</th>
                    <th>Клиент</th>
                    <th data-col="phone">Телефон</th>
                    <th data-col="email">Email</th>
                    <th data-col="address">Адрес</th>
                    <th data-col="comment">Комментарий</th>
                    <th>Сумма</th>
                    <th>Статус</th>
                    <th class="admin-col-actions"><span class="visually-hidden">Действия</span></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach (($orders ?? []) as $order): ?>
                    <tr class="crm-row" data-order-open="<?= (int)$order['id'] ?>">
                        <td><a class="fw-semibold" href="/admin/orders/view?id=<?= (int)$order['id'] ?>"><?= e($order['number']) ?></a></td>
                        <td data-col="date"><?= e(date('d.m.Y H:i', strtotime($order['created_at']))) ?></td>
                        <td>
                            <?php if (!empty($order['customer_id'])): ?>
                                <a class="customer-link" data-customer-open="<?= (int)$order['customer_id'] ?>" href="/admin/customers/view?id=<?= (int)$order['customer_id'] ?>"><?= e($order['customer_name']) ?></a>
                            <?php else: ?>
                                <?= e($order['customer_name']) ?>
                            <?php endif; ?>
                        </td>
                        <td data-col="phone"><?= e($order['phone']) ?></td>
                        <td data-col="email"><?= e($order['email']) ?></td>
                        <td data-col="address"><?= e($order['address']) ?></td>
                        <td data-col="comment"><?= e($order['comment']) ?></td>
                        <td class="fw-semibold"><?= money($order['total']) ?></td>
                        <td><span class="badge <?= OrderStatus::badge($order['status']) ?>"><?= e(OrderStatus::label($order['status'])) ?></span></td>
                        <td class="text-end admin-col-actions"><a class="btn btn-outline-secondary btn-sm" href="/admin/orders/view?id=<?= (int)$order['id'] ?>">Открыть</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="10" class="empty-state">Заказов пока нет — они появятся после оформления на сайте.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="crm-kanban d-flex gap-3 overflow-auto pb-2">
        <?php foreach (($statuses ?? []) as $key): ?>
            <div class="crm-col" data-status="<?= e($key) ?>">
                <div class="crm-col-head">
                    <span><?= e(OrderStatus::label($key)) ?></span>
                    <span class="badge text-bg-light"><?= count($byStatus[$key] ?? []) ?></span>
                </div>
                <div class="crm-col-body">
                    <?php foreach (($byStatus[$key] ?? []) as $order): ?>
                        <div class="card crm-card mb-2" data-id="<?= (int)$order['id'] ?>" data-order-open="<?= (int)$order['id'] ?>">
                            <div class="card-body py-2 px-3">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <strong><?= e($order['number']) ?></strong>
                                    <span class="text-muted small"><?= e(date('d.m', strtotime($order['created_at']))) ?></span>
                                </div>
                                <div class="small mt-1">
                                    <?php if (!empty($order['customer_id'])): ?>
                                        <a class="customer-link" data-customer-open="<?= (int)$order['customer_id'] ?>" href="/admin/customers/view?id=<?= (int)$order['customer_id'] ?>"><?= e($order['customer_name']) ?></a>
                                    <?php else: ?>
                                        <?= e($order['customer_name']) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <span class="small fw-semibold"><?= money($order['total']) ?></span>
                                    <a class="small" href="/admin/orders/view?id=<?= (int)$order['id'] ?>">Открыть</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($byStatus[$key])): ?>
                        <div class="text-muted small text-center py-3 crm-col-empty">Нет заказов</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($view === 'table'): ?>
<script nonce="<?= e(CSP_NONCE) ?>">
(function () {
    var KEY = 'crmCols';
    var hidden = null;
    try { hidden = JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) { hidden = null; }
    if (!Array.isArray(hidden)) { hidden = ['email', 'address', 'comment']; }
    var checks = document.querySelectorAll('.crm-col-check');
    function apply() {
        document.querySelectorAll('[data-col]').forEach(function (el) {
            el.classList.toggle('d-none', hidden.indexOf(el.getAttribute('data-col')) !== -1);
        });
    }
    checks.forEach(function (box) {
        var col = box.getAttribute('data-col');
        box.checked = hidden.indexOf(col) === -1;
        box.addEventListener('change', function () {
            hidden = Array.prototype.filter.call(checks, function (c) { return !c.checked; })
                .map(function (c) { return c.getAttribute('data-col'); });
            localStorage.setItem(KEY, JSON.stringify(hidden));
            apply();
        });
    });
    apply();
})();
</script>
<?php else: ?>
<script nonce="<?= e(CSP_NONCE) ?>">
(function () {
    var csrf = document.querySelector('meta[name="csrf"]').content;
    document.querySelectorAll('.crm-card').forEach(function (card) {
        card.addEventListener('pointerdown', function (e) {
            if (e.button !== 0 || e.pointerType === 'touch') return;
            if (e.target.closest('a')) return;
            e.preventDefault();
            var startX = e.clientX, startY = e.clientY;
            var rect = card.getBoundingClientRect();
            var offX = startX - rect.left, offY = startY - rect.top;
            var moved = false;
            var parent = card.parentNode, next = card.nextSibling;
            var ghost = null;

            function overCol(x, y) {
                var el = document.elementFromPoint(x, y);
                return el && el.closest ? el.closest('.crm-col') : null;
            }
            // подъём: карточку из потока колонки в body с position fixed —
            // иначе её обрезает overflow колонки и доски при переносе за границы
            function lift(x, y) {
                moved = true;
                card.dataset.dragged = '1';
                document.body.appendChild(card);
                card.classList.add('crm-card-grab');
                card.style.width = rect.width + 'px';
                card.style.left = (x - offX) + 'px';
                card.style.top = (y - offY) + 'px';
                ghost = document.createElement('div');
                ghost.className = 'crm-ghost';
                ghost.style.height = rect.height + 'px';
            }
            function place(x, y) {
                card.style.left = (x - offX) + 'px';
                card.style.top = (y - offY) + 'px';
            }
            // призрак: полупрозрачный слот, куда карточка ляжет в колонке под курсором
            function ghostAt(x, y) {
                document.querySelectorAll('.crm-col-over').forEach(function (c) { c.classList.remove('crm-col-over'); });
                var col = overCol(x, y);
                if (!col) return null;
                col.classList.add('crm-col-over');
                var body = col.querySelector('.crm-col-body');
                var cards = Array.prototype.filter.call(body.querySelectorAll('.crm-card'), function (c) { return c !== card; });
                var ref = null;
                for (var i = 0; i < cards.length; i++) {
                    var r = cards[i].getBoundingClientRect();
                    if (y < r.top + r.height / 2) { ref = cards[i]; break; }
                }
                if (ghost.parentNode !== body || ghost.nextSibling !== ref) {
                    body.insertBefore(ghost, ref);
                }
                return col;
            }
            // куда ляжет карточка: id соседних карточек для серверной перестановки
            function dropInfo() {
                if (!ghost || !ghost.parentNode) return null;
                var b = ghost.nextElementSibling;
                while (b && !b.classList.contains('crm-card')) b = b.nextElementSibling;
                var a = ghost.previousElementSibling;
                while (a && !a.classList.contains('crm-card')) a = a.previousElementSibling;
                return {
                    before: b ? b.getAttribute('data-id') : '',
                    after: a ? a.getAttribute('data-id') : ''
                };
            }
            function move(ev) {
                if (!moved) {
                    if (Math.abs(ev.clientX - startX) + Math.abs(ev.clientY - startY) < 5) return;
                    lift(ev.clientX, ev.clientY);
                }
                place(ev.clientX, ev.clientY);
                ghostAt(ev.clientX, ev.clientY);
            }
            function release() {
                document.removeEventListener('pointermove', move);
                document.removeEventListener('pointerup', up);
                document.removeEventListener('pointercancel', up);
                document.querySelectorAll('.crm-col-over').forEach(function (c) { c.classList.remove('crm-col-over'); });
                if (ghost) { ghost.remove(); ghost = null; }
                if (!moved) return;
                card.classList.remove('crm-card-grab');
                card.style.cssText = '';
                parent.insertBefore(card, next);
            }
            function up(ev) {
                var wasMoved = moved;
                var col = wasMoved ? overCol(ev.clientX, ev.clientY) : null;
                var info = (wasMoved && col) ? dropInfo() : null;
                release();
                if (!wasMoved || !col) return;
                var body = 'csrf=' + encodeURIComponent(csrf) + '&id=' + encodeURIComponent(card.getAttribute('data-id')) + '&status=' + encodeURIComponent(col.getAttribute('data-status'));
                if (info) {
                    body += '&before=' + encodeURIComponent(info.before) + '&after=' + encodeURIComponent(info.after);
                }
                fetch('/admin/orders/status', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body
                }).then(function (r) {
                    if (r.ok) { location.reload(); } else { alert('Не удалось сменить статус'); }
                });
            }
            document.addEventListener('pointermove', move);
            document.addEventListener('pointerup', up);
            document.addEventListener('pointercancel', up);
        });
    });
})();
</script>
<?php endif; ?>

<!-- Модалка заказа: карточка подгружается HTML-фрагментом, без iframe и перехода на страницу -->
<div class="modal fade" id="orderModal" tabindex="-1" aria-labelledby="orderModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable admin-modal-dialog">
        <div class="modal-content">
            <div class="modal-header admin-modal-header">
                <div class="admin-modal-heading">
                    <h2 class="modal-title" id="orderModalTitle">Карточка заказа</h2>
                    <div class="admin-modal-subtitle" id="orderModalSubtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body" id="orderModalBody"></div>
            <div class="modal-footer admin-modal-footer">
                <a class="btn btn-sm btn-outline-secondary" id="orderModalFullLink" href="/admin">Открыть отдельной страницей</a>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Закрыть</button>
            </div>
        </div>
    </div>
</div>
<script nonce="<?= e(CSP_NONCE) ?>">
// Бандл bootstrap в layout подключается после контента, поэтому вешаем слушатели
// только на DOMContentLoaded — иначе window.bootstrap ещё не определён
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('orderModal');
    var body = document.getElementById('orderModalBody');
    var title = document.getElementById('orderModalTitle');
    var subtitle = document.getElementById('orderModalSubtitle');
    var fullLink = document.getElementById('orderModalFullLink');
    if (!modalEl || !body || !window.bootstrap) { return; }
    var modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);

    function open(id) {
        fetch('/admin/orders/fragment?id=' + encodeURIComponent(id))
            .then(function (r) {
                if (!r.ok) { throw new Error('fragment'); }
                return r.text();
            })
            .then(function (html) {
                body.innerHTML = html;
                var card = body.querySelector('.order-card');
                title.textContent = (card && card.getAttribute('data-order-title')) || 'Карточка заказа';
                subtitle.textContent = (card && card.getAttribute('data-order-subtitle')) || '';
                fullLink.href = '/admin/orders/view?id=' + encodeURIComponent(id);
                // форма правки знает, куда вернуться после сохранения
                var back = body.querySelector('input[name="back"]');
                if (back) { back.value = location.pathname + location.search; }
                modal.show();
            })
            .catch(function () { alert('Не удалось загрузить заказ'); });
    }

    document.querySelectorAll('[data-order-open]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            // ссылка на клиента не должна открывать модалку заказа
            if (e.target.closest('a.customer-link')) { return; }
            // карточка канбана: перетаскивание не должно открывать модалку
            if (el.dataset.dragged) { el.dataset.dragged = ''; return; }
            e.preventDefault();
            open(el.getAttribute('data-order-open'));
        });
    });

    var preselect = new URLSearchParams(location.search).get('modal');
    if (preselect) { open(preselect); }
});
</script>
