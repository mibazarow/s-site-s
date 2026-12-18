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
            <td>
                <?php if ($cat['is_active']): ?>
                    <span class="badge text-bg-success">да</span>
                <?php else: ?>
                    <span class="badge text-bg-secondary">нет</span>
                <?php endif; ?>
            </td>
            <td class="text-nowrap">
                <div class="d-inline-flex gap-1">
                    <a class="btn btn-outline-secondary btn-sm" href="/admin/categories/edit?id=<?= (int)$cat['id'] ?>">Изменить</a>
                    <form method="post" action="/admin/categories/delete" class="d-inline"
                          onsubmit="return confirm('Удалить категорию вместе с подразделами и товарами?')">
                        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
                        <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm">Удалить</button>
                    </form>
                </div>
            </td>
        </tr>
    <?php
        $render((int)$cat['id'], $depth + 1);
    endforeach;
};
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 mb-0">Категории</h1>
    <a class="btn btn-success btn-sm" href="/admin/categories/edit">+ Добавить категорию</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr><th>Название</th><th>Slug</th><th>Сорт.</th><th>Активна</th><th></th></tr>
            </thead>
            <tbody>
            <?php $render(0, 0); ?>
            </tbody>
        </table>
    </div>
</div>