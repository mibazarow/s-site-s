<?php
/**
 * Каталог: дерево категорий + товары выбранной категории. Категории — модальное окно.
 */
$cat = (int)($cat ?? 0);
$total = array_sum($counts ?? []);
$render = function (int $parentId, int $depth) use (&$render, &$tree, &$counts, &$cat): void {
    foreach (($tree[$parentId] ?? []) as $item): ?>
        <div class="d-flex align-items-center gap-1 py-1 border-bottom" style="padding-left: <?= 8 + $depth * 16 ?>px">
            <a class="flex-grow-1 text-decoration-none small <?= $cat === (int)$item['id'] ? 'text-primary fw-semibold' : 'text-reset' ?>"
               href="/admin/catalog?cat=<?= (int)$item['id'] ?>"><?= e($item['name']) ?></a>
            <span class="text-bg-light"><?= $counts[(int)$item['id']] ?? 0 ?></span>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" title="Изменить" aria-label="Изменить категорию"
                    data-cat-edit data-id="<?= (int)$item['id'] ?>" data-name="<?= e($item['name']) ?>"
                    data-slug="<?= e($item['slug']) ?>" data-sort="<?= (int)$item['sort'] ?>"
                    data-parent="<?= (int)($item['parent_id'] ?? 0) ?>">&#9998;</button>
            <form method="post" action="/admin/categories/delete" class="d-inline"
                  onsubmit="return confirm('Удалить категорию «<?= e($item['name']) ?>» вместе с подразделами и товарами?')">
                <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1" title="Удалить" aria-label="Удалить категорию">&#10005;</button>
            </form>
        </div>
    <?php
        $render((int)$item['id'], $depth + 1);
    endforeach;
};
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 mb-0">Каталог</h1>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm" id="cat-new">+ Категория</button>
        <button type="button" class="btn btn-primary btn-sm prod-new">+ Товар</button>
    </div>
</div>

<?php if (!empty($cerr)): ?>
    <div class="alert alert-danger py-2 px-3"><?= e($cerr) ?></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-3">
        <div class="card h-100">
            <div class="card-header fw-semibold">Категории</div>
            <div class="card-body p-2" style="max-height: 78vh; overflow-y: auto">
                <a class="d-flex align-items-center gap-1 py-1 border-bottom text-decoration-none small <?= $cat === 0 ? 'text-primary fw-semibold' : 'text-reset' ?>" href="/admin/catalog">
                    <span class="flex-grow-1">Все товары</span>
                    <span class="text-bg-light"><?= $total ?></span>
                </a>
                <?php $render(0, 0); ?>
            </div>
        </div>
    </div>
    <div class="col-lg-9">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="fw-semibold">Товары<?= $catName !== null ? ': ' . e($catName) : '' ?> <span class="text-bg-light"><?= count($products ?? []) ?></span></span>
                <button type="button" class="btn btn-outline-secondary btn-sm prod-new">+ Добавить товар</button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr><th></th><th>Название</th><th>Цена</th><th>Остаток</th><th>Активен</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach (($products ?? []) as $product): ?>
                        <tr>
                            <td>
                                <?php if (!empty($product['image'])): ?>
                                    <img src="<?= e($product['image']) ?>" alt="" class="admin-thumb">
                                <?php endif; ?>
                            </td>
                            <td><a href="/tovar/<?= e($product['slug']) ?>" target="_blank"><?= e($product['name']) ?></a></td>
                            <td><?= money($product['price']) ?></td>
                            <td><?= (int)$product['quantity'] ?></td>
                            <td>
                                <?php if ($product['is_active']): ?>
                                    <span class="text-bg-success">да</span>
                                <?php else: ?>
                                    <span class="text-bg-secondary">нет</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-prod-edit data-id="<?= (int)$product['id'] ?>">Изменить</button>
                                    <form method="post" action="/admin/products/delete" class="d-inline" onsubmit="return confirm('Удалить товар?')">
                                        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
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
                <h5 class="modal-title" id="catModalTitle">Категория</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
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
                <h5 class="modal-title" id="prodModalTitle">Товар</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                <input type="hidden" name="id" id="p-id" value="0">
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

<script>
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
    var currentCatName = <?= json_encode((string)($catName ?? ''), JSON_UNESCAPED_UNICODE) ?>;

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

    function propRow(key, value) {
        var row = document.createElement('div');
        row.className = 'row g-2 mb-2';
        row.innerHTML = '<div class="col-md-6"><input type="text" class="form-control form-control-sm" name="prop_key[]" placeholder="Ключ"></div>'
            + '<div class="col-md-6"><input type="text" class="form-control form-control-sm" name="prop_value[]" placeholder="Значение"></div>';
        row.querySelector('[name="prop_key[]"]').value = key || '';
        row.querySelector('[name="prop_value[]"]').value = value || '';
        return row;
    }

    function fillProps(list) {
        pf.props.innerHTML = '';
        var n = Math.max(3, list.length);
        for (var i = 0; i < n; i++) {
            pf.props.appendChild(propRow(list[i] ? list[i].prop_key : '', list[i] ? list[i].prop_value : ''));
        }
    }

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