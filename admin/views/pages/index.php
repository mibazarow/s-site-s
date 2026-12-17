<?php
/**
 * Список страниц.
 */
?>
<div class="page-head">
    <h1>Страницы</h1>
    <a class="btn" href="/admin/pages/edit">+ Добавить страницу</a>
</div>

<table class="admin-table">
    <tr><th>Заголовок</th><th>Slug</th><th>Сорт.</th><th>Видима</th><th></th></tr>
    <?php foreach (($pages ?? []) as $page): ?>
        <tr>
            <td><a href="/stranica/<?= e($page['slug']) ?>" target="_blank"><?= e($page['title']) ?></a></td>
            <td><?= e($page['slug']) ?></td>
            <td><?= (int)$page['sort'] ?></td>
            <td><?= $page['is_visible'] ? '✓' : '—' ?></td>
            <td><a class="btn btn-small" href="/admin/pages/edit?id=<?= (int)$page['id'] ?>">Изменить</a></td>
        </tr>
    <?php endforeach; ?>
</table>