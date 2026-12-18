<?php
/**
 * Список страниц.
 */
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 mb-0">Страницы</h1>
    <a class="btn btn-success btn-sm" href="/admin/pages/edit">+ Добавить страницу</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr><th>Заголовок</th><th>Slug</th><th>Сорт.</th><th>Видима</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach (($pages ?? []) as $page): ?>
                <tr>
                    <td><a href="/stranica/<?= e($page['slug']) ?>" target="_blank"><?= e($page['title']) ?></a></td>
                    <td><?= e($page['slug']) ?></td>
                    <td><?= (int)$page['sort'] ?></td>
                    <td>
                        <?php if ($page['is_visible']): ?>
                            <span class="badge text-bg-success">да</span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary">нет</span>
                        <?php endif; ?>
                    </td>
                    <td><a class="btn btn-outline-secondary btn-sm" href="/admin/pages/edit?id=<?= (int)$page['id'] ?>">Изменить</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>