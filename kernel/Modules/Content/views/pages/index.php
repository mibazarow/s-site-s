<?php
/**
 * Страницы: список + модалка создания/редактирования (Editor42, совместимый API tinymce).
 * Видимые страницы автоматически попадают в меню сайта.
 */
?>
<div class="admin-page-head">
    <div>
        <h1 class="h3 mb-0">Страницы</h1>
        <p class="admin-page-lead">Статичные страницы с WYSIWYG-редактором. Видимые страницы автоматически попадают в меню сайта.</p>
    </div>
    <div class="admin-page-actions">
        <button type="button" class="btn btn-primary btn-sm page-new"><?= \Kernel\Modules\Main\Ui\Icon::render('plus') ?>Добавить страницу</button>
    </div>
</div>

<?php if (!empty($cerr)): ?>
    <div class="alert alert-danger py-2 px-3" role="alert"><?= e($cerr) ?></div>
<?php endif; ?>

<div class="card admin-table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <caption class="visually-hidden">Статичные страницы сайта</caption>
            <thead>
            <tr><th>Заголовок</th><th>Slug</th><th>Сорт.</th><th>В меню</th><th><span class="visually-hidden">Действия</span></th></tr>
            </thead>
            <tbody>
            <?php foreach (($pages ?? []) as $page): ?>
                <tr>
                    <td><a href="/stranica/<?= e($page['slug']) ?>" target="_blank" rel="noopener"><?= e($page['title']) ?></a></td>
                    <td class="small text-muted">/stranica/<?= e($page['slug']) ?></td>
                    <td><?= (int)$page['sort'] ?></td>
                    <td>
                        <span class="badge <?= $page['is_visible'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $page['is_visible'] ? 'показывать' : 'скрыта' ?></span>
                    </td>
                    <td class="text-end text-nowrap"><button type="button" class="btn btn-outline-secondary btn-sm" data-page-edit data-id="<?= (int)$page['id'] ?>">Изменить</button></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($pages)): ?>
                <tr><td colspan="5" class="empty-state">Страниц пока нет — добавьте первую.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="pageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" action="/admin/pages/save" class="modal-content" id="page-form">
            <div class="modal-header">
                <h2 class="modal-title" id="pageModalTitle">Страница</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                <input type="hidden" name="id" id="pg-id" value="0">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="pg-title">Заголовок</label>
                        <input type="text" class="form-control" id="pg-title" name="title" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="pg-slug">Slug (пусто — из заголовка)</label>
                        <input type="text" class="form-control" id="pg-slug" name="slug">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="pg-sort">Сортировка</label>
                        <input type="number" class="form-control" id="pg-sort" name="sort" value="0">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="pg-visible" name="is_visible" value="1" checked>
                            <label class="form-check-label" for="pg-visible">Показывать в меню сайта</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="page_html">Содержимое</label>
                        <textarea class="form-control" name="content_html" id="page_html" rows="12"></textarea>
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

<script src="/assets/vendor/editor42/editor42.min.js"></script>
<script nonce="<?= e(CSP_NONCE) ?>">
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('pageModal');
    var modal = new bootstrap.Modal(modalEl);
    var f = {
        id: document.getElementById('pg-id'),
        title: document.getElementById('pg-title'),
        slug: document.getElementById('pg-slug'),
        sort: document.getElementById('pg-sort'),
        visible: document.getElementById('pg-visible'),
        content: document.getElementById('page_html')
    };
    var ptitle = document.getElementById('pageModalTitle');
    var editor = null;

    function resetPage() {
        f.id.value = 0;
        f.title.value = '';
        f.slug.value = '';
        f.sort.value = 0;
        f.visible.checked = true;
        f.content.value = '';
        if (editor) { editor.setValue(''); }
        ptitle.textContent = 'Новая страница';
    }

    document.querySelectorAll('.page-new').forEach(function (btn) {
        btn.addEventListener('click', function () {
            resetPage();
            modal.show();
        });
    });

    document.querySelectorAll('[data-page-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            fetch('/admin/pages/json?id=' + encodeURIComponent(btn.getAttribute('data-id')))
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    var p = d.page;
                    if (!p) { return; }
                    f.id.value = p.id;
                    f.title.value = p.title;
                    f.slug.value = p.slug;
                    f.sort.value = p.sort;
                    f.visible.checked = Number(p.is_visible) === 1;
                    f.content.value = p.content_html || '';
                    if (editor) { editor.setValue(f.content.value); }
                    ptitle.textContent = 'Редактирование страницы';
                    modal.show();
                });
        });
    });

    modalEl.addEventListener('shown.bs.modal', function () {
        if (!editor) {
            tinymce.init({
                selector: '#page_html',
                language: 'ru',
                height: 380,
                menubar: false,
                plugins: 'lists link autoresize wordcount',
                toolbar: 'bold italic | bullist numlist | blockquote | link | removeformat | wordcount',
                branding: false,
                promotion: false,
                convert_urls: false,
                entity_encoding: 'raw'
            });
        } else {
            editor.setValue(f.content.value);
        }
    });

    document.getElementById('page-form').addEventListener('submit', function () {
        if (editor) { tinymce.triggerSave(); }
    });
});
</script>