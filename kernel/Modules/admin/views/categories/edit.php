<?php
/**
 * Форма категории.
 * @var array|null $category
 */
?>
<h1><?= $category ? 'Редактирование категории' : 'Новая категория' ?></h1>

<?php if (!empty($error)): ?>
    <p class="admin-error"><?= e($error) ?></p>
<?php endif; ?>

<form method="post" action="/admin/categories/save" class="admin-form">
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
    <?php if (!empty($category['id'])): ?>
        <input type="hidden" name="id" value="<?= (int)$category['id'] ?>">
    <?php endif; ?>

    <label>Название <input type="text" name="name" value="<?= e($category['name'] ?? '') ?>" required></label>
    <label>Родитель
        <select name="parent_id">
            <option value="0">— нет (корень) —</option>
            <?php foreach (($parents ?? []) as $parent): ?>
                <?php if (!empty($category['id']) && (int)$parent['id'] === (int)$category['id']) { continue; } ?>
                <option value="<?= (int)$parent['id'] ?>" <?= (int)($category['parent_id'] ?? 0) === (int)$parent['id'] ? 'selected' : '' ?>>
                    <?= e($parent['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Slug (пусто — из названия) <input type="text" name="slug" value="<?= e($category['slug'] ?? '') ?>"></label>
    <label>Сортировка <input type="number" name="sort" value="<?= e($category['sort'] ?? '0') ?>"></label>

    <button type="submit" class="btn">Сохранить</button>
    <a class="btn btn-ghost" href="/admin/categories">Отмена</a>
</form>