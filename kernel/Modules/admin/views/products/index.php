<?php
/**
 * Список товаров.
 */
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 mb-0">Товары</h1>
    <a class="btn btn-success btn-sm" href="/admin/products/edit">+ Добавить товар</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr><th></th><th>Название</th><th>Категория</th><th>Цена</th><th>Остаток</th><th>Активен</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach (($products ?? []) as $product): ?>
                <tr>
                    <td>
                        <?php if (!empty($product['image'])): ?>
                            <img src="<?= e($product['image']) ?>" alt="" class="admin-thumb">
                        <?php endif; ?>
                    </td>
                    <td><a href="/tovar/<?= e($product['slug']) ?>" target="_blank"><?= e($product['name']) ?></a></td>
                    <td><?= e($product['category_name'] ?? '—') ?></td>
                    <td><?= money($product['price']) ?></td>
                    <td><?= (int)$product['quantity'] ?></td>
                    <td>
                        <?php if ($product['is_active']): ?>
                            <span class="badge text-bg-success">да</span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary">нет</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap">
                        <div class="d-inline-flex gap-1">
                            <a class="btn btn-outline-secondary btn-sm" href="/admin/products/edit?id=<?= (int)$product['id'] ?>">Изменить</a>
                            <form method="post" action="/admin/products/delete" class="d-inline"
                                  onsubmit="return confirm('Удалить товар?')">
                                <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
                                <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Удалить</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>