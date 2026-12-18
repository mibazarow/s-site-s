<?php
/**
 * Медиа-библиотека (SPEC п.5): загрузка, список файлов, удаление.
 * @var array $files
 */
?>
<div class="page-head">
    <h1>Медиа</h1>
</div>

<form method="post" action="/admin/media/upload" class="admin-form" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
    <label>Загрузить изображение (jpg/png/webp/gif, до 5 МБ)
        <input type="file" name="file" accept="image/png,image/jpeg,image/webp,image/gif" required>
    </label>
    <button type="submit" class="btn">Загрузить</button>
</form>

<?php if (empty($files)): ?>
    <p>Библиотека пуста — загрузите первое изображение.</p>
<?php else: ?>
    <p class="hint">Скопируйте URL файла и вставьте в редактор страниц или в описание товара.</p>
    <table class="admin-table">
        <tr><th>Превью</th><th>MIME</th><th>URL</th><th></th></tr>
        <?php foreach ($files as $f): ?>
            <tr>
                <td><?php if (str_starts_with((string)$f['mime'], 'image/')): ?><img src="<?= e($f['path']) ?>" alt="" style="max-height:48px"><?php endif; ?></td>
                <td><?= e($f['mime']) ?></td>
                <td><input type="text" readonly value="<?= e($f['path']) ?>" onclick="this.select()" style="width:100%"></td>
                <td>
                    <form method="post" action="/admin/media/delete" style="display:inline" onsubmit="return confirm('Удалить файл?')">
                        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
                        <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                        <button type="submit" class="btn btn-small">Удалить</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>