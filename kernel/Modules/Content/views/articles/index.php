<?php
/**
 * Журнал: дерево категорий статей + статьи. Категории и статьи — модальные окна.
 * Паттерн тот же, что у каталога (SPEC решение 17): одна страница, всё в модалках.
 */
$cat = (int)($cat ?? 0);
$catNames = [];
foreach (($flat ?? []) as $row) {
    $catNames[(int)$row['id']] = $row['name'];
}
$render = function (int $parentId, int $depth) use (&$render, $tree, $counts, $cat): void {
    foreach (($tree[$parentId] ?? []) as $item): ?>
        <div class="d-flex align-items-center gap-1 py-1 border-bottom" style="padding-left: <?= 8 + $depth * 16 ?>px">
            <a class="flex-grow-1 text-decoration-none small <?= $cat === (int)$item['id'] ? 'text-primary fw-semibold' : 'text-reset' ?>"
               href="/admin/articles?cat=<?= (int)$item['id'] ?>"><?= e($item['name']) ?></a>
            <span class="text-bg-light"><?= $counts[(int)$item['id']] ?? 0 ?></span>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" title="Изменить" aria-label="Изменить категорию"
                    data-cat-edit data-id="<?= (int)$item['id'] ?>" data-name="<?= e($item['name']) ?>"
                    data-slug="<?= e($item['slug']) ?>" data-sort="<?= (int)$item['sort'] ?>"
                    data-parent="<?= (int)($item['parent_id'] ?? 0) ?>">&#9998;</button>
            <form method="post" action="/admin/article-cats/delete" class="d-inline"
                  onsubmit="return confirm('Удалить категорию «<?= e($item['name']) ?>»? Статии останутся без категории.')">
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
<div class="admin-page-head d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h3 mb-0">Журнал</h1>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm" id="cat-new">+ Категория</button>
        <button type="button" class="btn btn-primary btn-sm art-new">+ Статья</button>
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
                <a class="d-flex align-items-center gap-1 py-1 border-bottom text-decoration-none small <?= $cat === 0 ? 'text-primary fw-semibold' : 'text-reset' ?>" href="/admin/articles">
                    <span class="flex-grow-1">Все статьи</span>
                </a>
                <?php $render(0, 0); ?>
            </div>
        </div>
    </div>
    <div class="col-lg-9">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="fw-semibold">Статьи<?= $catName !== null ? ': ' . e($catName) : '' ?> <span class="text-bg-light"><?= count($articles ?? []) ?></span></span>
                <button type="button" class="btn btn-outline-secondary btn-sm art-new">+ Добавить статью</button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 admin-table-wide">
                    <thead class="table-light">
                    <tr><th></th><th>Заголовок</th><th>Категория</th><th>Теги</th><th>Статус</th><th>Дата</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach (($articles ?? []) as $a): ?>
                        <tr>
                            <td>
                                <?php if (!empty($a['cover_path'])): ?>
                                    <img src="<?= e($a['cover_path']) ?>" alt="" class="admin-thumb">
                                <?php endif; ?>
                            </td>
                            <td><a href="/stati/<?= e($a['slug']) ?>" target="_blank"><?= e($a['title']) ?></a></td>
                            <td class="small"><?= e($catNames[(int)$a['category_id']] ?? '—') ?></td>
                            <td class="small"><?= e($a['tags_line'] ?? '') ?></td>
                            <td>
                                <?php if ($a['status'] === 'published'): ?>
                                    <span class="text-bg-success">опубл.</span>
                                <?php else: ?>
                                    <span class="text-bg-secondary">черновик</span>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= e(date('d.m.Y', strtotime((string)$a['published_at']))) ?></td>
                            <td class="text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-art-edit data-id="<?= (int)$a['id'] ?>">Изменить</button>
                                    <form method="post" action="/admin/articles/delete" class="d-inline" onsubmit="return confirm('Удалить статью «<?= e($a['title']) ?>»?')">
                                        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                                        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                        <input type="hidden" name="cat" value="<?= (int)$a['category_id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Удалить</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($articles)): ?>
                        <tr><td colspan="7" class="empty-state">Статей пока нет — добавьте первую.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="catModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="/admin/article-cats/save" class="modal-content">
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

<div class="modal fade" id="artModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" action="/admin/articles/save" enctype="multipart/form-data" id="art-form" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="artModalTitle">Статья</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
                <input type="hidden" name="id" id="a-id" value="0">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="a-title">Заголовок</label>
                        <input type="text" class="form-control" id="a-title" name="title" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="a-slug">Slug (пусто — из заголовка)</label>
                        <input type="text" class="form-control" id="a-slug" name="slug">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="a-cat">Категория</label>
                        <select class="form-select" id="a-cat" name="category_id">
                            <option value="">— без категории —</option>
                            <?php foreach (($flat ?? []) as $item): ?>
                                <option value="<?= (int)$item['id'] ?>"><?= $item['parent_id'] ? '— ' : '' ?><?= e($item['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="a-tags">Теги (через запятую)</label>
                        <input type="text" class="form-control" id="a-tags" name="tags" placeholder="Гид, Советы">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="a-status">Статус</label>
                        <select class="form-select" id="a-status" name="status">
                            <option value="published">Опубликована</option>
                            <option value="draft">Черновик</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="a-excerpt">Анонс (для списков и карточек)</label>
                        <textarea class="form-control" id="a-excerpt" name="excerpt" rows="2"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="a-content">Текст статьи</label>
                        <textarea class="form-control" id="a-content" name="content_html" rows="10"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="a-mtitle">Meta title</label>
                        <input type="text" class="form-control" id="a-mtitle" name="meta_title">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="a-mdesc">Meta description</label>
                        <input type="text" class="form-control" id="a-mdesc" name="meta_description">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="a-cover">Обложка (jpg/png/webp/gif, до 5 МБ)</label>
                        <div id="a-cover-prev" class="mb-2"></div>
                        <input type="file" class="form-control" id="a-cover" name="cover" accept="image/*">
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

<script src="/assets/vendor/tinymce/tinymce.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // ---- модалка категории ----
    var catModal = new bootstrap.Modal(document.getElementById('catModal'));
    var cf = {
        id: document.getElementById('cat-id'),
        name: document.getElementById('cat-name'),
        parent: document.getElementById('cat-parent'),
        slug: document.getElementById('cat-slug'),
        sort: document.getElementById('cat-sort')
    };
    var catTitle = document.getElementById('catModalTitle');

    document.querySelectorAll('[data-cat-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            cf.id.value = btn.getAttribute('data-id');
            cf.name.value = btn.getAttribute('data-name');
            cf.slug.value = btn.getAttribute('data-slug');
            cf.sort.value = btn.getAttribute('data-sort');
            cf.parent.value = btn.getAttribute('data-parent') || '0';
            catTitle.textContent = 'Редактирование категории';
            catModal.show();
        });
    });
    document.getElementById('cat-new').addEventListener('click', function () {
        cf.id.value = 0;
        cf.name.value = '';
        cf.slug.value = '';
        cf.sort.value = 0;
        cf.parent.value = '0';
        catTitle.textContent = 'Новая категория';
        catModal.show();
    });

    // ---- модалка статьи ----
    var artModal = new bootstrap.Modal(document.getElementById('artModal'));
    var af = {
        id: document.getElementById('a-id'),
        title: document.getElementById('a-title'),
        slug: document.getElementById('a-slug'),
        cat: document.getElementById('a-cat'),
        tags: document.getElementById('a-tags'),
        status: document.getElementById('a-status'),
        excerpt: document.getElementById('a-excerpt'),
        content: document.getElementById('a-content'),
        mtitle: document.getElementById('a-mtitle'),
        mdesc: document.getElementById('a-mdesc'),
        coverPrev: document.getElementById('a-cover-prev'),
        cover: document.getElementById('a-cover')
    };
    var artTitle = document.getElementById('artModalTitle');
    var editor = null;

    // ---- Автозаполнение метатегов: из заголовка и анонса; руки пользователя главнее ----
    var artMetaDirty = { title: false, desc: false };

    function updateArtMeta() {
        var title = af.title.value.trim();
        if (!artMetaDirty.title) { af.mtitle.value = title; }
        if (!artMetaDirty.desc) {
            var excerpt = af.excerpt.value.trim();
            if (title === '') {
                af.mdesc.value = '';
            } else if (excerpt !== '') {
                af.mdesc.value = excerpt;
            } else {
                var o = af.cat.options[af.cat.selectedIndex];
                var cat = o && o.value ? o.text.replace(/^—\s*/, '') : '';
                af.mdesc.value = title + ' — статья' + (cat !== '' ? ' в разделе «' + cat + '»' : ' в журнале');
            }
        }
    }

    af.mtitle.addEventListener('input', function () { artMetaDirty.title = true; });
    af.mdesc.addEventListener('input', function () { artMetaDirty.desc = true; });
    [af.title, af.excerpt, af.cat].forEach(function (el) {
        el.addEventListener('input', updateArtMeta);
        el.addEventListener('change', updateArtMeta);
    });

    function resetArt() {
        af.id.value = 0;
        af.title.value = '';
        af.slug.value = '';
        af.cat.value = '';
        af.tags.value = '';
        af.status.value = 'published';
        af.excerpt.value = '';
        af.content.value = '';
        af.mtitle.value = '';
        af.mdesc.value = '';
        af.coverPrev.innerHTML = '';
        af.cover.value = '';
        artMetaDirty.title = false;
        artMetaDirty.desc = false;
        updateArtMeta();
        artTitle.textContent = 'Новая статья';
    }

    document.querySelectorAll('.art-new').forEach(function (btn) {
        btn.addEventListener('click', function () {
            resetArt();
            artModal.show();
        });
    });

    document.querySelectorAll('[data-art-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            fetch('/admin/articles/json?id=' + encodeURIComponent(btn.getAttribute('data-id')))
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    var a = d.article;
                    if (!a) { return; }
                    af.id.value = a.id;
                    af.title.value = a.title;
                    af.slug.value = a.slug;
                    af.cat.value = a.category_id || '';
                    af.tags.value = a.tags || '';
                    af.status.value = a.status;
                    af.excerpt.value = a.excerpt || '';
                    af.content.value = a.content_html || '';
                    af.mtitle.value = a.meta_title || '';
                    af.mdesc.value = a.meta_description || '';
                    artMetaDirty.title = (a.meta_title || '') !== '';
                    artMetaDirty.desc = (a.meta_description || '') !== '';
                    updateArtMeta();
                    af.coverPrev.innerHTML = a.cover_path
                        ? '<img src="' + a.cover_path + '" alt="" class="admin-img-80">'
                        : '';
                    af.cover.value = '';
                    artTitle.textContent = 'Редактирование статьи';
                    artModal.show();
                });
        });
    });

    document.getElementById('artModal').addEventListener('shown.bs.modal', function () {
        if (!editor) {
            tinymce.init({
                selector: '#a-content',
                language: 'ru',
                height: 380,
                menubar: false,
                plugins: 'lists link autoresize wordcount',
                toolbar: 'bold italic | bullist numlist | blockquote | link | removeformat | wordcount',
                branding: false,
                promotion: false,
                convert_urls: false,
                entity_encoding: 'raw'
            }).then(function (eds) { editor = eds[0]; });
        } else {
            editor.setContent(af.content.value);
        }
    });

    document.getElementById('art-form').addEventListener('submit', function () {
        if (editor) { editor.save(); }
    });
});
</script>