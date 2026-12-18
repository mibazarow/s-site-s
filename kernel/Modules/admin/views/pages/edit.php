<?php
/**
 * Форма страницы. TinyMCE подключим на этапе вендоров; пока textarea.
 * @var array|null $page
 */
?>
<h1><?= $page ? 'Редактирование страницы' : 'Новая страница' ?></h1>

<?php if (!empty($error)): ?>
    <p class="admin-error"><?= e($error) ?></p>
<?php endif; ?>

<form method="post" action="/admin/pages/save" class="admin-form">
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
    <?php if (!empty($page['id'])): ?>
        <input type="hidden" name="id" value="<?= (int)$page['id'] ?>">
    <?php endif; ?>

    <label>Заголовок <input type="text" name="title" value="<?= e($page['title'] ?? '') ?>" required></label>
    <label>Slug (пусто — из заголовка) <input type="text" name="slug" value="<?= e($page['slug'] ?? '') ?>"></label>
    <label>Сортировка <input type="number" name="sort" value="<?= e($page['sort'] ?? '0') ?>"></label>
    <label>Содержимое
        <textarea name="content_html" id="content_html" rows="14"><?= e($page['content_html'] ?? '') ?></textarea>
    </label>

    <button type="submit" class="btn">Сохранить</button>
    <a class="btn btn-ghost" href="/admin/pages">Отмена</a>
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