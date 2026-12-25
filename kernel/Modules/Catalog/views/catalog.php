<?php
/**
 * Каталог: дерево категорий + товары выбранной категории. Категории — модальное окно.
 */
$cat = (int)($cat ?? 0);
$total = array_sum($counts ?? []);
$render = function (int $parentId, int $depth) use (&$render, &$tree, &$counts, &$cat): void {
    foreach (($tree[$parentId] ?? []) as $item): ?>
        <div class="admin-tree-row<?= $cat === (int)$item['id'] ? ' is-active' : '' ?>" style="--tree-depth: <?= (int)$depth ?>">
            <a class="admin-tree-link"
               href="/admin/catalog?cat=<?= (int)$item['id'] ?>"><?= e($item['name']) ?></a>
            <span class="badge text-bg-light"><?= $counts[(int)$item['id']] ?? 0 ?></span>
            <button type="button" class="btn btn-icon btn-outline-secondary btn-sm" title="Изменить" aria-label="Изменить категорию"
                    data-cat-edit data-id="<?= (int)$item['id'] ?>" data-name="<?= e($item['name']) ?>"
                    data-slug="<?= e($item['slug']) ?>" data-sort="<?= (int)$item['sort'] ?>"
                    data-parent="<?= (int)($item['parent_id'] ?? 0) ?>"><?= \Kernel\Modules\Main\Ui\Icon::render('edit') ?></button>
            <form method="post" action="/admin/categories/delete" class="admin-tree-action-form"
                  data-confirm="Удалить категорию «<?= e($item['name']) ?>» вместе с подразделами и товарами?">
                <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                <button type="submit" class="btn btn-icon btn-outline-danger btn-sm" title="Удалить" aria-label="Удалить категорию"><?= \Kernel\Modules\Main\Ui\Icon::render('trash') ?></button>
            </form>
        </div>
    <?php
        $render((int)$item['id'], $depth + 1);
    endforeach;
};
?>
<div class="admin-page-head">
    <div>
        <h1 class="h3 mb-0">Каталог</h1>
        <p class="admin-page-lead">Дерево категорий и товары выбранного раздела. Нажмите на категорию, чтобы отфильтровать список.</p>
    </div>
    <div class="admin-page-actions">
        <button type="button" class="btn btn-outline-secondary btn-sm" id="cat-new"><?= \Kernel\Modules\Main\Ui\Icon::render('plus') ?>Категория</button>
        <button type="button" class="btn btn-primary btn-sm prod-new"><?= \Kernel\Modules\Main\Ui\Icon::render('plus') ?>Товар</button>
    </div>
</div>

<?php if (!empty($cerr)): ?>
    <div class="alert alert-danger py-2 px-3" role="alert"><?= e($cerr) ?></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-3">
        <div class="card h-100">
            <div class="card-header fw-semibold">Категории</div>
            <div class="card-body p-2 admin-tree-body">
                <a class="admin-tree-row admin-tree-root<?= $cat === 0 ? ' is-active' : '' ?>" href="/admin/catalog">
                    <span class="admin-tree-link">Все товары</span>
                    <span class="badge text-bg-light"><?= $total ?></span>
                </a>
                <?php $render(0, 0); ?>
            </div>
        </div>
    </div>
    <div class="col-lg-9">
        <div class="card admin-table-card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="fw-semibold">Товары<?= $catName !== null ? ': ' . e($catName) : '' ?> <span class="badge text-bg-light"><?= count($products ?? []) ?></span></span>
                <button type="button" class="btn btn-outline-secondary btn-sm prod-new"><?= \Kernel\Modules\Main\Ui\Icon::render('plus') ?>Добавить товар</button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <caption class="visually-hidden">Товары выбранной категории</caption>
                    <thead>
                    <tr><th><span class="visually-hidden">Фото</span></th><th>Название</th><th>Цена</th><th>Остаток</th><th>Активен</th><th class="admin-col-actions"><span class="visually-hidden">Действия</span></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach (($products ?? []) as $product): ?>
                        <tr>
                            <td>
                                <?php if (!empty($product['image'])): ?>
                                    <img src="<?= e($product['image']) ?>" alt="" class="admin-thumb">
                                <?php endif; ?>
                            </td>
                            <td><a href="/tovar/<?= e($product['slug']) ?>" target="_blank" rel="noopener"><?= e($product['name']) ?></a></td>
                            <td class="fw-semibold"><?= money($product['price']) ?></td>
                            <td><?= (int)$product['quantity'] ?></td>
                            <td>
                                <span class="badge <?= $product['is_active'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $product['is_active'] ? 'да' : 'нет' ?></span>
                            </td>
                            <td class="text-end text-nowrap admin-col-actions">
                                <div class="crm-inline-actions justify-content-end">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-prod-edit data-id="<?= (int)$product['id'] ?>">Изменить</button>
                                    <form method="post" action="/admin/products/delete" data-confirm="Удалить товар?">
                                        <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                                        <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Удалить</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($products)): ?>
                        <tr><td colspan="6" class="empty-state">В этой категории пока нет товаров — добавьте первый.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="catModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="/admin/categories/save" class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="catModalTitle">Категория</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                <input type="hidden" name="id" id="cat-id" value="0">
                <div class="mb-3">
                    <label class="form-label" for="cat-name">Название</label>
                    <input type="text" class="form-control" id="cat-name" name="name" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="cat-parent">Родитель</label>
                    <select class="form-select" id="cat-parent" name="parent_id">
                        <option value="0">— нет (корень) —</option>
                        <?php foreach (($flat ?? []) as $item): ?>
                            <option value="<?= (int)$item['id'] ?>"><?= $item['parent_id'] ? '— ' : '' ?><?= e($item['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label" for="cat-slug">Slug (пусто — из названия)</label>
                        <input type="text" class="form-control" id="cat-slug" name="slug">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="cat-sort">Сортировка</label>
                        <input type="number" class="form-control" id="cat-sort" name="sort" value="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Отмена</button>
                <button type="submit" class="btn btn-primary">Сохранить</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="prodModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" action="/admin/products/save" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="prodModalTitle">Товар</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                <input type="hidden" name="id" id="p-id" value="0">
                <input type="hidden" name="props_json" id="p-props-json" value="">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="p-name">Название</label>
                        <input type="text" class="form-control" id="p-name" name="name" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="p-slug">Slug (пусто — из названия)</label>
                        <input type="text" class="form-control" id="p-slug" name="slug">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="p-cat">Категория</label>
                        <select class="form-select" id="p-cat" name="category_id" required>
                            <option value="">— выберите —</option>
                            <?php foreach (($flat ?? []) as $item): ?>
                                <option value="<?= (int)$item['id'] ?>"><?= $item['parent_id'] ? '— ' : '' ?><?= e($item['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="p-price">Цена, ₽</label>
                        <input type="text" class="form-control" id="p-price" name="price" value="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="p-qty">Остаток, шт</label>
                        <input type="number" class="form-control" id="p-qty" name="quantity" value="0">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="p-dshort">Краткое описание</label>
                        <textarea class="form-control" id="p-dshort" name="description_short" rows="2"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="p-dfull">Полное описание</label>
                        <textarea class="form-control" id="p-dfull" name="description_full" rows="5"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="p-mtitle">Meta title</label>
                        <input type="text" class="form-control" id="p-mtitle" name="meta_title">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="p-mdesc">Meta description</label>
                        <input type="text" class="form-control" id="p-mdesc" name="meta_description">
                    </div>
                    <div class="col-12 d-flex gap-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="p-tree" name="show_on_tree" value="1">
                            <label class="form-check-label" for="p-tree">Показывать на ёлке</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="p-active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="p-active">Активен</label>
                        </div>
                    </div>
                </div>
                <h6 class="mt-3 mb-2">Характеристики</h6>
                <div id="p-props"></div>
                <div class="row g-2 align-items-end border-top pt-2 mt-2">
                    <div class="col-md-9">
                        <label class="form-label small mb-1" for="p-newprop-name">Новое свойство</label>
                        <input type="text" class="form-control form-control-sm" id="p-newprop-name" placeholder="Название, например «Высота»">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1" for="p-newprop-type">Тип</label>
                        <select class="form-select form-select-sm" id="p-newprop-type">
                            <option value="string">Текст</option>
                            <option value="number">Число</option>
                            <option value="checkbox">Список (несколько)</option>
                        </select>
                    </div>
                    <div class="col-12 d-none" id="p-newprop-opts-col">
                        <label class="form-label small mb-1" for="p-newprop-opts">Значения списка (через запятую)</label>
                        <input type="text" class="form-control form-control-sm" id="p-newprop-opts" placeholder="Хит, Новинка, Распродажа">
                    </div>
                    <div class="col-12">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="p-newprop-btn">+ Создать свойство</button>
                        <span class="small text-muted ms-2">станет доступно всем товарам каталога</span>
                    </div>
                </div>
                <h6 class="mt-3 mb-2">Фото (jpg/png/webp/gif, до 5 МБ)</h6>
                <div id="p-imgs" class="d-flex gap-2 flex-wrap mb-2"></div>
                <input type="file" class="form-control" id="p-file" name="images[]" multiple accept="image/*">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Отмена</button>
                <button type="submit" class="btn btn-primary">Сохранить</button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?= e(CSP_NONCE) ?>">
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('catModal');
    var modal = new bootstrap.Modal(modalEl);
    var f = {
        id: document.getElementById('cat-id'),
        name: document.getElementById('cat-name'),
        parent: document.getElementById('cat-parent'),
        slug: document.getElementById('cat-slug'),
        sort: document.getElementById('cat-sort')
    };
    var title = document.getElementById('catModalTitle');
    var currentCat = <?= (int)$cat ?>;
    var currentCatName = <?= json_encode((string)($catName ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    document.querySelectorAll('[data-cat-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            f.id.value = btn.getAttribute('data-id');
            f.name.value = btn.getAttribute('data-name');
            f.slug.value = btn.getAttribute('data-slug');
            f.sort.value = btn.getAttribute('data-sort');
            f.parent.value = btn.getAttribute('data-parent') || '0';
            title.textContent = 'Редактирование категории';
            modal.show();
        });
    });

    document.getElementById('cat-new').addEventListener('click', function () {
        f.id.value = 0;
        f.name.value = '';
        f.slug.value = '';
        f.sort.value = 0;
        f.parent.value = currentCat || 0;
        title.textContent = currentCatName ? 'Новая категория (в «' + currentCatName + '»)' : 'Новая категория';
        modal.show();
    });

    // ---- Модалка товара ----
    var pmodal = new bootstrap.Modal(document.getElementById('prodModal'));
    var pf = {
        id: document.getElementById('p-id'), name: document.getElementById('p-name'),
        slug: document.getElementById('p-slug'), cat: document.getElementById('p-cat'),
        price: document.getElementById('p-price'), qty: document.getElementById('p-qty'),
        dshort: document.getElementById('p-dshort'), dfull: document.getElementById('p-dfull'),
        mtitle: document.getElementById('p-mtitle'), mdesc: document.getElementById('p-mdesc'),
        tree: document.getElementById('p-tree'), active: document.getElementById('p-active'),
        props: document.getElementById('p-props'), imgs: document.getElementById('p-imgs'),
        file: document.getElementById('p-file')
    };
    var ptitle = document.getElementById('prodModalTitle');

    // ---- Свойства: селект из справочника, значения по типу, создание на месте ----
    var PROPS = <?= json_encode($propsDict ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    var ICON_TRASH = <?= json_encode(\Kernel\Modules\Main\Ui\Icon::render('trash'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    var csrfToken = document.querySelector('#prodModal input[name="csrf"]').value;

    function escAttr(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function ensureProp(key) {
        // ключа нет в справочнике (старые данные) — считаем строкой, чтобы значение не потерялось
        if (key && !PROPS[key]) {
            PROPS[key] = { type: 'string', options: [] };
            pf.props.querySelectorAll('select').forEach(function (s) { s.add(new Option(key, key)); });
        }
    }

    function propRow(key) {
        ensureProp(key);
        var row = document.createElement('div');
        row.className = 'row g-2 mb-2 align-items-start prop-row';
        var opts = '<option value="">— выберите —</option>';
        Object.keys(PROPS).forEach(function (k) {
            opts += '<option value="' + escAttr(k) + '"' + (k === key ? ' selected' : '') + '>' + escAttr(k) + '</option>';
        });
        row.innerHTML = '<div class="col-md-5"><select class="form-select form-select-sm">' + opts + '</select></div>'
            + '<div class="col-md-6 prop-val"></div>'
            + '<div class="col-md-1 text-end"><button type="button" class="btn btn-icon btn-outline-danger btn-sm" title="Убрать" aria-label="Убрать свойство">' + ICON_TRASH + '</button></div>';
        var sel = row.querySelector('select');
        var valBox = row.querySelector('.prop-val');

        function renderValue() {
            var p = PROPS[sel.value];
            if (!p) { valBox.innerHTML = ''; return; }
            if (p.type === 'checkbox') {
                valBox.innerHTML = p.options.map(function (opt) {
                    return '<label class="form-check form-check-inline mb-0"><input class="form-check-input prop-check" type="checkbox" value="' + escAttr(opt) + '">'
                        + '<span class="form-check-label small">' + escAttr(opt) + '</span></label>';
                }).join('') || '<span class="small text-muted">У свойства пока нет значений</span>';
            } else {
                valBox.innerHTML = '<input type="' + (p.type === 'number' ? 'number' : 'text') + '" step="any" class="form-control form-control-sm prop-val-input">';
            }
        }
        sel.addEventListener('change', renderValue);
        row.querySelector('button').addEventListener('click', function () { row.remove(); });
        row.setValue = function (values) {
            var p = PROPS[sel.value];
            if (p && p.type === 'checkbox') {
                row.querySelectorAll('.prop-check').forEach(function (cb) { cb.checked = values.indexOf(cb.value) !== -1; });
            } else {
                var inp = row.querySelector('.prop-val-input');
                if (inp) { inp.value = values[0] || ''; }
            }
        };
        renderValue();
        return row;
    }

    function fillProps(list) {
        pf.props.innerHTML = '';
        var order = [], byKey = {};
        (list || []).forEach(function (r) {
            var k = r.prop_key;
            if (!(k in byKey)) { byKey[k] = []; order.push(k); }
            byKey[k].push(r.prop_value);
        });
        order.forEach(function (k) {
            var row = propRow(k);
            pf.props.appendChild(row);
            row.setValue(byKey[k]);
        });
        pf.props.appendChild(propRow(''));
        pf.props.appendChild(propRow(''));
    }

    // Сбор строк в props_json перед отправкой формы
    document.querySelector('#prodModal form').addEventListener('submit', function () {
        var entries = [];
        pf.props.querySelectorAll('.prop-row').forEach(function (row) {
            var key = row.querySelector('select').value;
            if (key === '') { return; }
            var values = [];
            row.querySelectorAll('.prop-check:checked').forEach(function (cb) { values.push(cb.value); });
            var inp = row.querySelector('.prop-val-input');
            if (inp && inp.value.trim() !== '') { values.push(inp.value.trim()); }
            entries.push({ key: key, values: values });
        });
        document.getElementById('p-props-json').value = JSON.stringify(entries);
    });

    // «Создать свойство»: новое имя сразу доступно всем товарам каталога
    var npName = document.getElementById('p-newprop-name');
    var npType = document.getElementById('p-newprop-type');
    var npOptsCol = document.getElementById('p-newprop-opts-col');
    var npOpts = document.getElementById('p-newprop-opts');
    npType.addEventListener('change', function () {
        npOptsCol.classList.toggle('d-none', npType.value !== 'checkbox');
    });
    document.getElementById('p-newprop-btn').addEventListener('click', function () {
        var name = npName.value.trim();
        if (name === '') { npName.focus(); return; }
        var body = 'name=' + encodeURIComponent(name) + '&type=' + encodeURIComponent(npType.value)
            + '&options=' + encodeURIComponent(npOpts.value) + '&csrf=' + encodeURIComponent(csrfToken);
        fetch('/admin/properties/create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body
        }).then(function (r) {
            return r.json().then(function (d) { return { ok: r.ok, d: d }; });
        }).then(function (res) {
            if (!res.ok || res.d.error) { alert(res.d.error || 'Не удалось создать свойство'); return; }
            PROPS[res.d.prop_key] = { type: res.d.prop_type, options: res.d.options || [] };
            npName.value = '';
            npOpts.value = '';
            npType.value = 'string';
            npOptsCol.classList.add('d-none');
            pf.props.querySelectorAll('select').forEach(function (s) { s.add(new Option(res.d.prop_key, res.d.prop_key)); });
            var row = propRow(res.d.prop_key);
            var anchor = null;
            pf.props.querySelectorAll('.prop-row').forEach(function (r) {
                if (anchor === null && r.querySelector('select').value === '') { anchor = r; }
            });
            if (anchor) { pf.props.insertBefore(row, anchor); } else { pf.props.appendChild(row); }
        });
    });

    // ---- Автозаполнение метатегов: из названия, цены и категории; руки пользователя главнее ----
    var metaDirty = { title: false, desc: false };

    function metaPrice() {
        var v = parseFloat(String(pf.price.value).replace(',', '.').replace(/\s/g, ''));
        return isFinite(v) && v > 0 ? v.toLocaleString('ru-RU') + ' ₽' : '';
    }

    function metaCat() {
        var o = pf.cat.options[pf.cat.selectedIndex];
        return o && o.value ? o.text.replace(/^—\s*/, '') : '';
    }

    function updateMeta() {
        var name = pf.name.value.trim();
        var price = metaPrice();
        var cat = metaCat();
        if (!metaDirty.title) {
            pf.mtitle.value = name === '' ? '' : 'Купить ' + name + (price !== '' ? ' за ' + price : '') + (cat !== '' ? ' — ' + cat : '');
        }
        if (!metaDirty.desc) {
            pf.mdesc.value = '';
            if (name !== '') {
                var short = pf.dshort.value.trim();
                pf.mdesc.value = 'Купить ' + name + (price !== '' ? ' за ' + price : '')
                    + (cat !== '' ? ' в разделе «' + cat + '»' : '') + '.'
                    + (short !== '' ? ' ' + short : '');
            }
        }
    }

    pf.mtitle.addEventListener('input', function () { metaDirty.title = true; });
    pf.mdesc.addEventListener('input', function () { metaDirty.desc = true; });
    [pf.name, pf.price, pf.cat, pf.dshort].forEach(function (el) {
        el.addEventListener('input', updateMeta);
        el.addEventListener('change', updateMeta);
    });

    function resetProd() {
        pf.id.value = 0;
        pf.name.value = '';
        pf.slug.value = '';
        pf.cat.value = currentCat ? String(currentCat) : '';
        pf.price.value = '0';
        pf.qty.value = '0';
        pf.dshort.value = '';
        pf.dfull.value = '';
        pf.mtitle.value = '';
        pf.mdesc.value = '';
        pf.tree.checked = false;
        pf.active.checked = true;
        fillProps([]);
        pf.imgs.innerHTML = '';
        pf.file.value = '';
        metaDirty.title = false;
        metaDirty.desc = false;
        updateMeta();
        ptitle.textContent = 'Новый товар';
    }

    document.querySelectorAll('.prod-new').forEach(function (btn) {
        btn.addEventListener('click', function () {
            resetProd();
            pmodal.show();
        });
    });

    document.querySelectorAll('[data-prod-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            fetch('/admin/products/json?id=' + encodeURIComponent(btn.getAttribute('data-id')))
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    var p = d.product;
                    if (!p) { return; }
                    pf.id.value = p.id;
                    pf.name.value = p.name;
                    pf.slug.value = p.slug;
                    pf.cat.value = p.category_id;
                    pf.price.value = p.price;
                    pf.qty.value = p.quantity;
                    pf.dshort.value = p.description_short || '';
                    pf.dfull.value = p.description_full || '';
                    pf.mtitle.value = p.meta_title || '';
                    pf.mdesc.value = p.meta_description || '';
                    pf.tree.checked = Number(p.show_on_tree) === 1;
                    pf.active.checked = Number(p.is_active) === 1;
                    fillProps(d.properties || []);
                    metaDirty.title = (p.meta_title || '') !== '';
                    metaDirty.desc = (p.meta_description || '') !== '';
                    updateMeta();
                    pf.imgs.innerHTML = '';
                    (d.images || []).forEach(function (src) {
                        var img = document.createElement('img');
                        img.src = src;
                        img.className = 'admin-img-80';
                        pf.imgs.appendChild(img);
                    });
                    ptitle.textContent = 'Редактирование товара';
                    pmodal.show();
                });
        });
    });
});
</script>