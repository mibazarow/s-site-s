<?php
/**
 * Форма категории.
 * @var array|null $category
 */
?>
<h1 class="h3 mb-3"><?= $category ? 'Редактирование категории' : 'Новая категория' ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 px-3"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="/admin/categories/save" class="card admin-form-card">
    <div class="card-body">
        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
        <?php if (!empty($category['id'])): ?>
            <input type="hidden" name="id" value="<?= (int)$category['id'] ?>">
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="c-name">Название</label>
                <input type="text" class="form-control" id="c-name" name="name" value="<?= e($category['name'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="c-parent">Родитель</label>
                <select class="form-select" id="c-parent" name="parent_id">
                    <option value="0">— нет (корень) —</option>
                    <?php foreach (($parents ?? []) as $parent): ?>
                        <?php if (!empty($category['id']) && (int)$parent['id'] === (int)$category['id']) { continue; } ?>
                        <option value="<?= (int)$parent['id'] ?>" <?= (int)($category['parent_id'] ?? 0) === (int)$parent['id'] ? 'selected' : '' ?>>
                            <?= e($parent['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="c-slug">Slug (пусто — из названия)</label>
                <input type="text" class="form-control" id="c-slug" name="slug" value="<?= e($category['slug'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="c-sort">Сортировка</label>
                <input type="number" class="form-control" id="c-sort" name="sort" value="<?= e($category['sort'] ?? '0') ?>">
            </div>
        </div>

        <button type="submit" class="btn btn-success mt-3">Сохранить</button>
        <a class="btn btn-outline-secondary mt-3" href="/admin/categories">Отмена</a>
    </div>
</form>