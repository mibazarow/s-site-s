<?php
/**
 * Медиа-библиотека (SPEC п.5): загрузка, список файлов, удаление.
 * @var array $files
 */
?>
<div class="admin-page-head">
    <div>
        <h1 class="h3 mb-0">Медиа</h1>
        <p class="admin-page-lead">Оригиналы изображений для страниц, статей и карточек товаров. Файл хранится без изменений, до 5 МБ.</p>
    </div>
</div>

<form method="post" action="/admin/media/upload" class="card admin-form-card mb-3" enctype="multipart/form-data">
    <div class="card-body">
        <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
        <div class="row g-2 align-items-end">
            <div class="col-md-8">
                <label class="form-label" for="media-file">Загрузить изображение (jpg/png/webp/gif, до 5 МБ)</label>
                <input type="file" class="form-control" id="media-file" name="file" accept="image/png,image/jpeg,image/webp,image/gif" required>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100">Загрузить</button>
            </div>
        </div>
    </div>
</form>

<?php if (empty($files)): ?>
    <div class="empty-state">Библиотека пуста — загрузите первое изображение.</div>
<?php else: ?>
    <p class="text-muted small">Скопируйте URL файла и вставьте в редактор страниц или в описание товара.</p>
    <div class="card admin-table-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <caption class="visually-hidden">Загруженные медиафайлы</caption>
                <thead>
                <tr><th>Превью</th><th>MIME</th><th>URL</th><th class="admin-col-actions"><span class="visually-hidden">Действия</span></th></tr>
                </thead>
                <tbody>
                <?php foreach ($files as $f): ?>
                    <tr>
                        <td>
                            <?php if (str_starts_with((string)$f['mime'], 'image/')): ?>
                                <img src="<?= e($f['path']) ?>" alt="" class="admin-thumb">
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="small text-muted"><?= e($f['mime']) ?></td>
                        <td class="admin-media-url">
                            <label class="visually-hidden" for="media-url-<?= (int)$f['id'] ?>">URL файла</label>
                            <input type="text" class="form-control form-control-sm font-monospace" id="media-url-<?= (int)$f['id'] ?>" readonly value="<?= e($f['path']) ?>" onclick="this.select()">
                        </td>
                        <td class="text-end admin-col-actions">
                            <form method="post" action="/admin/media/delete" onsubmit="return confirm('Удалить файл?')">
                                <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
                                <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Удалить</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
