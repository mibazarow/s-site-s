<?php
/**
 * Список пунктов меню (SPEC п.4.5, 5).
 * @var array $items
 */
$typeLabels = ['category' => 'Категория', 'page' => 'Страница', 'link' => 'Ссылка'];
?>
<div class="page-head">
    <h1>Меню</h1>
    <a class="btn" href="/admin/menu/edit">+ Добавить пункт</a>
</div>

<p class="hint">Порядок — по полю «Сорт.» (по возрастанию). Пункты типа «Категория»/«Страница» берут заголовок из сущности, «Ссылка» — из названия и URL.</p>

<?php if (empty($items)): ?>
    <p>Меню пусто — добавьте пункты: категории, страницы или ссылки.</p>
<?php else: ?>
    <table class="admin-table">
        <tr><th>Сорт.</th><th>Тип</th><th>Пункт</th><th>Активен</th><th></th></tr>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= (int)$item['sort'] ?></td>
                <td><?= e($typeLabels[$item['type']] ?? (string)$item['type']) ?></td>
                <td>
                    <?php if ($item['type'] === 'link'): ?>
                        <?= e((string)(($item['title'] ?? '') !== '' ? $item['title'] : $item['url'])) ?>
                        <?php if (!empty($item['url'])): ?><br><small><?= e((string)$item['url']) ?></small><?php endif; ?>
                    <?php else: ?>
                        <?= e((string)$item['slug']) ?>
                    <?php endif; ?>
                </td>
                <td><?= $item['is_active'] ? '✓' : '—' ?></td>
                <td>
                    <a class="btn btn-small" href="/admin/menu/edit?id=<?= (int)$item['id'] ?>">Изменить</a>
                    <form method="post" action="/admin/menu/delete" style="display:inline" onsubmit="return confirm('Удалить пункт меню?')">
                        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                        <button type="submit" class="btn btn-small">Удалить</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>