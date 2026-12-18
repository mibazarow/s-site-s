<?php
/**
 * Форма страницы (редактор — TinyMCE).
 * @var array|null $page
 */
?>
<h1 class="h3 mb-3"><?= $page ? 'Редактирование страницы' : 'Новая страница' ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 px-3"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="/admin/pages/save" class="card admin-form-card">
    <div class="card-body">
        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
        <?php if (!empty($page['id'])): ?>
            <input type="hidden" name="id" value="<?= (int)$page['id'] ?>">
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="pg-title">Заголовок</label>
                <input type="text" class="form-control" id="pg-title" name="title" value="<?= e($page['title'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="pg-slug">Slug (пусто — из заголовка)</label>
                <input type="text" class="form-control" id="pg-slug" name="slug" value="<?= e($page['slug'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="pg-sort">Сортировка</label>
                <input type="number" class="form-control" id="pg-sort" name="sort" value="<?= e($page['sort'] ?? '0') ?>">
            </div>
            <div class="col-12">
                <label class="form-label" for="content_html">Содержимое</label>
                <textarea class="form-control" name="content_html" id="content_html" rows="14"><?= e($page['content_html'] ?? '') ?></textarea>
            </div>
        </div>

        <button type="submit" class="btn btn-success mt-3">Сохранить</button>
        <a class="btn btn-outline-secondary mt-3" href="/admin/pages">Отмена</a>
    </div>
</form>

<script src="/assets/vendor/tinymce/tinymce.min.js"></script>
<script>
    tinymce.init({
        selector: '#content_html',
        language: 'ru',
        height: 420,
        menubar: false,
        plugins: 'lists link autoresize wordcount',
        toolbar: 'bold italic | bullist numlist | blockquote | link | removeformat | wordcount',
        branding: false,
        promotion: false,
        convert_urls: false,
        entity_encoding: 'raw'
    });
</script>