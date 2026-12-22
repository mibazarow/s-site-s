<?php
/**
 * CRM: заказы в двух режимах — таблица (с настройкой колонок) и канбан (колонки = статусы).
 */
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
?>
<div class="admin-page-head d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h3 mb-0">Заказы</h1>
    <div class="d-flex gap-2">
        <form method="post" action="/admin/seo/sitemap" class="d-inline">
            <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
            <button type="submit" class="btn btn-outline-secondary btn-sm">Обновить sitemap</button>
        </form>
        <form method="post" action="/admin/backup" class="d-inline">
            <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
            <button type="submit" class="btn btn-outline-secondary btn-sm">Создать бэкап</button>
        </form>
    </div>
</div>

<?php if (!empty($_GET['sitemap'])): ?>
    <div class="alert alert-success py-2 px-3">Sitemap обновлён: <a href="/sitemap.xml" target="_blank">/sitemap.xml</a></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h2 class="h5 mb-0">Список заказов</h2>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <?php if ($view === 'table'): ?>
            <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Фильтр по статусу">
                <a class="btn <?= ($filter ?? '') === '' ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="/admin">Все</a>
                <?php foreach (($statuses ?? []) as $key): ?>
                    <a class="btn <?= ($filter ?? '') === $key ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="/admin?status=<?= e($key) ?>"><?= e(order_status($key)) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="dropdown">
                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Колонки</button>
                <div class="dropdown-menu dropdown-menu-end p-2" style="min-width: 210px">
                    <?php foreach (['date' => 'Дата', 'phone' => 'Телефон', 'email' => 'Email', 'address' => 'Адрес', 'comment' => 'Комментарий'] as $col => $label): ?>
                        <div class="form-check">
                            <input class="form-check-input crm-col-check" type="checkbox" id="col-<?= e($col) ?>" data-col="<?= e($col) ?>" checked>
                            <label class="form-check-label" for="col-<?= e($col) ?>"><?= e($label) ?></label>
                        </div>
                    <?php endforeach; ?>
                    <div class="text-muted small px-1 pt-1">№, сумма, статус и действия — всегда.</div>
                </div>
            </div>
        <?php endif; ?>
        <div class="btn-group btn-group-sm" role="group" aria-label="Режим просмотра">
            <a class="btn <?= $view === 'table' ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="/admin">Таблица</a>
            <a class="btn <?= $view === 'kanban' ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="/admin?view=kanban">Канбан</a>
        </div>
    </div>
</div>

<?php if ($view === 'table'): ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 admin-table-wide">
                <thead class="table-light">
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
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach (($orders ?? []) as $order): ?>
                    <tr class="crm-row" data-order-open="<?= (int)$order['id'] ?>">
                        <td><?= e($order['number']) ?></td>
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
                        <td><?= money($order['total']) ?></td>
                        <td><span class="badge <?= \Kernel\Modules\Sales\Controllers\Admin\Orders::BADGES[$order['status']] ?? 'text-bg-secondary' ?>"><?= e(order_status($order['status'])) ?></span></td>
                        <td><a class="btn btn-outline-secondary btn-sm" href="/admin/orders/view?id=<?= (int)$order['id'] ?>">Открыть</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if (empty($orders)): ?>
        <div class="empty-state">Заказов пока нет — они появятся после оформления на сайте.</div>
    <?php endif; ?>
<?php else: ?>
    <div class="crm-kanban d-flex gap-3 overflow-auto pb-2">
        <?php foreach (($statuses ?? []) as $key): ?>
            <div class="crm-col" data-status="<?= e($key) ?>">
                <div class="crm-col-head">
                    <span><?= e(order_status($key)) ?></span>
                    <span class="text-bg-secondary"><?= count($byStatus[$key] ?? []) ?></span>
                </div>
                <div class="crm-col-body">
                    <?php foreach (($byStatus[$key] ?? []) as $order): ?>
                        <div class="card crm-card mb-2" data-id="<?= (int)$order['id'] ?>" data-order-open="<?= (int)$order['id'] ?>">
                            <div class="card-body py-2 px-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong><?= e($order['number']) ?></strong>
                                    <span class="text-muted small"><?= e(date('d.m', strtotime($order['created_at']))) ?></span>
                                </div>
                                <div class="small">
                                    <?php if (!empty($order['customer_id'])): ?>
                                        <a class="customer-link" data-customer-open="<?= (int)$order['customer_id'] ?>" href="/admin/customers/view?id=<?= (int)$order['customer_id'] ?>"><?= e($order['customer_name']) ?></a>
                                    <?php else: ?>
                                        <?= e($order['customer_name']) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-1">
                                    <span class="small fw-semibold"><?= money($order['total']) ?></span>
                                    <a class="small" href="/admin/orders/view?id=<?= (int)$order['id'] ?>">открыть →</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($byStatus[$key])): ?>
                        <div class="text-muted small text-center py-3 crm-col-empty">пусто</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="text-muted small mt-2">Перетаскивай карточки между колонками и внутри них — статус и порядок обновятся.</p>
<?php endif; ?>

<?php if ($view === 'table'): ?>
<script>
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
<script>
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

<!-- Модалка заказа: карточка подгружается fragment'ом, без перехода на страницу -->
<div class="modal fade" id="orderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content" id="orderModalBody"></div>
    </div>
</div>
<script>
// Бандл bootstrap в layout подключается после контента, поэтому вешаем слушатели
// только на DOMContentLoaded — иначе window.bootstrap ещё не определён
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('orderModal');
    var body = document.getElementById('orderModalBody');
    if (!modalEl || !body || !window.bootstrap) { return; }

    function open(id) {
        fetch('/admin/orders/fragment?id=' + encodeURIComponent(id))
            .then(function (r) {
                if (!r.ok) { throw new Error('fragment'); }
                return r.text();
            })
            .then(function (html) {
                // fragment — голая карточка, обёртку modal-body даёт Bootstrap
                body.innerHTML = '<div class="modal-body">' + html + '</div>';
                // форма правки знает, куда вернуться после сохранения
                var back = body.querySelector('input[name="back"]');
                if (back) { back.value = location.pathname + location.search; }
                window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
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