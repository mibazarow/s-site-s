<?php
/**
 * Список товаров.
 */
?>
<div class="page-head">
    <h1>Товары</h1>
    <a class="btn" href="/admin/products/edit">+ Добавить товар</a>
</div>

<table class="admin-table">
    <tr><th></th><th>Название</th><th>Категория</th><th>Цена</th><th>Остаток</th><th>Активен</th><th></th></tr>
    <?php foreach (($products ?? []) as $product): ?>
        <tr>
            <td class="thumb">
                <?php if (!empty($product['image'])): ?>
                    <img src="<?= e($product['image']) ?>" alt="">
                <?php endif; ?>
            </td>
            <td><a href="/tovar/<?= e($product['slug']) ?>" target="_blank"><?= e($product['name']) ?></a></td>
            <td><?= e($product['category_name'] ?? '—') ?></td>
            <td><?= money($product['price']) ?></td>
            <td><?= (int)$product['quantity'] ?></td>
            <td><?= $product['is_active'] ? '✓' : '—' ?></td>
            <td class="actions">
                <a class="btn btn-small" href="/admin/products/edit?id=<?= (int)$product['id'] ?>">Изменить</a>
                <form method="post" action="/admin/products/delete" class="inline"
                      onsubmit="return confirm('Удалить товар?')">
                    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                    <button type="submit" class="btn btn-small btn-danger">Удалить</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>