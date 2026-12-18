<?php
/**
 * Дерево категорий.
 * @var array $tree ключ — parent_id (0 = корень)
 */
$render = function (int $parentId, int $depth) use (&$render, &$tree): void {
    foreach (($tree[$parentId] ?? []) as $cat): ?>
        <tr>
            <td style="padding-left: <?= 12 + $depth * 24 ?>px">
                <?= $depth ? '└ ' : '' ?><?= e($cat['name']) ?>
            </td>
            <td><?= e($cat['slug']) ?></td>
            <td><?= (int)$cat['sort'] ?></td>
            <td><?= $cat['is_active'] ? '✓' : '—' ?></td>
            <td class="actions">
                <a class="btn btn-small" href="/admin/categories/edit?id=<?= (int)$cat['id'] ?>">Изменить</a>
                <form method="post" action="/admin/categories/delete" class="inline"
                      onsubmit="return confirm('Удалить категорию вместе с подразделами и товарами?')">
                    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                    <button type="submit" class="btn btn-small btn-danger">Удалить</button>
                </form>
            </td>
        </tr>
    <?php
        $render((int)$cat['id'], $depth + 1);
    endforeach;
};
?>
<div class="page-head">
    <h1>Категории</h1>
    <a class="btn" href="/admin/categories/edit">+ Добавить категорию</a>
</div>

<table class="admin-table">
    <tr><th>Название</th><th>Slug</th><th>Сорт.</th><th>Активна</th><th></th></tr>
    <?php $render(0, 0); ?>
</table>