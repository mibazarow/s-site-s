<?php
/**
 * Форма товара: создание/редактирование.
 * @var array|null $product
 */
$isEdit = !empty($product);
$form = $form ?? ($product ?? []);
?>
<h1><?= $isEdit ? 'Редактирование товара' : 'Новый товар' ?></h1>

<?php if (!empty($error)): ?>
    <p class="admin-error"><?= e($error) ?></p>
<?php endif; ?>

<form method="post" action="/admin/products/save" enctype="multipart/form-data" class="admin-form">
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
    <?php endif; ?>

    <label>Название <input type="text" name="name" value="<?= e($form['name'] ?? '') ?>" required></label>
    <label>Slug (ЧПУ, пусто — из названия) <input type="text" name="slug" value="<?= e($form['slug'] ?? '') ?>"></label>
    <label>Категория
        <select name="category_id" required>
            <option value="">— выберите —</option>
            <?php foreach (($categories ?? []) as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= (int)($form['category_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>>
                    <?= $cat['parent_id'] ? '— ' : '' ?><?= e($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Цена, ₽ <input type="text" name="price" value="<?= e($form['price'] ?? '0') ?>" required></label>
    <label>Остаток, шт <input type="number" name="quantity" value="<?= e($form['quantity'] ?? '0') ?>" required></label>
    <label>Краткое описание <textarea name="description_short" rows="2"><?= e($form['description_short'] ?? '') ?></textarea></label>
    <label>Полное описание <textarea name="description_full" rows="6"><?= e($form['description_full'] ?? '') ?></textarea></label>
    <label>Meta title <input type="text" name="meta_title" value="<?= e($form['meta_title'] ?? '') ?>"></label>
    <label>Meta description <input type="text" name="meta_description" value="<?= e($form['meta_description'] ?? '') ?>"></label>
    <label class="checkbox"><input type="checkbox" name="show_on_tree" <?= !empty($form['show_on_tree']) ? 'checked' : '' ?>> Показывать на ёлке</label>
    <label class="checkbox"><input type="checkbox" name="is_active" <?= ($form['is_active'] ?? 1) ? 'checked' : '' ?>> Активен</label>

    <h2>Характеристики</h2>
    <?php for ($i = 0; $i < max(3, count($properties ?? [])); $i++): ?>
        <div class="prop-row">
            <input type="text" name="prop_key[]" placeholder="Ключ (например, Цвет)" value="<?= e($properties[$i]['prop_key'] ?? '') ?>">
            <input type="text" name="prop_value[]" placeholder="Значение (например, красный)" value="<?= e($properties[$i]['prop_value'] ?? '') ?>">
        </div>
    <?php endfor; ?>

    <?php if ($isEdit && !empty($images)): ?>
        <h2>Текущие фото</h2>
        <div class="image-list">
            <?php foreach ($images as $image): ?>
                <img src="<?= e($image['path']) ?>" alt="">
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2>Загрузить фото (jpg/png/webp/gif, до 5 МБ)</h2>
    <input type="file" name="images[]" multiple accept="image/*">

    <button type="submit" class="btn">Сохранить</button>
    <a class="btn btn-ghost" href="/admin/products">Отмена</a>
</form>