<?php
/**
 * Медиа-библиотека (SPEC п.5): загрузка, список файлов, удаление.
 * @var array $files
 */
?>
<div class="admin-page-head"><h1 class="h3 mb-0">Медиа</h1></div>

<form method="post" action="/admin/media/upload" class="card admin-form-card mb-3" enctype="multipart/form-data">
    <div class="card-body">
        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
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
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr><th>Превью</th><th>MIME</th><th>URL</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($files as $f): ?>
                    <tr>
                        <td><?php if (str_starts_with((string)$f['mime'], 'image/')): ?><img src="<?= e($f['path']) ?>" alt="" class="admin-thumb"><?php endif; ?></td>
                        <td class="small text-muted"><?= e($f['mime']) ?></td>
                        <td><input type="text" class="form-control form-control-sm font-monospace" readonly value="<?= e($f['path']) ?>" onclick="this.select()"></td>
                        <td>
                            <form method="post" action="/admin/media/delete" class="d-inline" onsubmit="return confirm('Удалить файл?')">
                                <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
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