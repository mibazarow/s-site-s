<?php
/**
 * Форма товара: создание/редактирование.
 * @var array|null $product
 */
$isEdit = !empty($product);
$form = $form ?? ($product ?? []);
?>
<h1 class="h3 mb-3"><?= $isEdit ? 'Редактирование товара' : 'Новый товар' ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 px-3"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="/admin/products/save" enctype="multipart/form-data" class="card admin-form-card">
    <div class="card-body">
        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="p-name">Название</label>
                <input type="text" class="form-control" id="p-name" name="name" value="<?= e($form['name'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="p-slug">Slug (ЧПУ, пусто — из названия)</label>
                <input type="text" class="form-control" id="p-slug" name="slug" value="<?= e($form['slug'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="p-cat">Категория</label>
                <select class="form-select" id="p-cat" name="category_id" required>
                    <option value="">— выберите —</option>
                    <?php foreach (($categories ?? []) as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= (int)($form['category_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= $cat['parent_id'] ? '— ' : '' ?><?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="p-price">Цена, ₽</label>
                <input type="text" class="form-control" id="p-price" name="price" value="<?= e($form['price'] ?? '0') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="p-qty">Остаток, шт</label>
                <input type="number" class="form-control" id="p-qty" name="quantity" value="<?= e($form['quantity'] ?? '0') ?>" required>
            </div>
            <div class="col-12">
                <label class="form-label" for="p-desc-short">Краткое описание</label>
                <textarea class="form-control" id="p-desc-short" name="description_short" rows="2"><?= e($form['description_short'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label" for="p-desc-full">Полное описание</label>
                <textarea class="form-control" id="p-desc-full" name="description_full" rows="6"><?= e($form['description_full'] ?? '') ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="p-meta-title">Meta title</label>
                <input type="text" class="form-control" id="p-meta-title" name="meta_title" value="<?= e($form['meta_title'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="p-meta-desc">Meta description</label>
                <input type="text" class="form-control" id="p-meta-desc" name="meta_description" value="<?= e($form['meta_description'] ?? '') ?>">
            </div>
            <div class="col-12 d-flex gap-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="p-tree" name="show_on_tree" value="1" <?= !empty($form['show_on_tree']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="p-tree">Показывать на ёлке</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="p-active" name="is_active" value="1" <?= ($form['is_active'] ?? 1) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="p-active">Активен</label>
                </div>
            </div>
        </div>

        <h2 class="h6 mt-4 mb-2">Характеристики</h2>
        <?php for ($i = 0; $i < max(3, count($properties ?? [])); $i++): ?>
            <div class="row g-2 mb-2">
                <div class="col-md-6">
                    <input type="text" class="form-control form-control-sm" name="prop_key[]" placeholder="Ключ (например, Цвет)" value="<?= e($properties[$i]['prop_key'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <input type="text" class="form-control form-control-sm" name="prop_value[]" placeholder="Значение (например, красный)" value="<?= e($properties[$i]['prop_value'] ?? '') ?>">
                </div>
            </div>
        <?php endfor; ?>

        <?php if ($isEdit && !empty($images)): ?>
            <h2 class="h6 mt-4 mb-2">Текущие фото</h2>
            <div class="d-flex gap-2 flex-wrap mb-3">
                <?php foreach ($images as $image): ?>
                    <img src="<?= e($image['path']) ?>" alt="" class="admin-img-80">
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h2 class="h6 mt-4 mb-2">Загрузить фото (jpg/png/webp/gif, до 5 МБ)</h2>
        <input type="file" class="form-control mb-3" name="images[]" multiple accept="image/*">

        <button type="submit" class="btn btn-success">Сохранить</button>
        <a class="btn btn-outline-secondary" href="/admin/products">Отмена</a>
    </div>
</form>