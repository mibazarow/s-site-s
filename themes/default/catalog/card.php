<?php
/**
 * Карточка товара в сетке.
 * @var array $product
 */
?>
<article class="product-card">
    <a class="card-link" href="/tovar/<?= e($product['slug']) ?>">
        <?php if (!empty($product['image'])): ?>
            <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
        <?php else: ?>
            <div class="product-card__noimg"><?= e($product['name']) ?></div>
        <?php endif; ?>
        <h3><?= e($product['name']) ?></h3>
        <p class="price"><?= money($product['price']) ?></p>
    </a>
    <?php if ((int)$product['quantity'] > 0): ?>
        <div class="card-actions">
            <button type="button" onclick="addToCart(<?= (int)$product['id'] ?>)"><?= e(t('cart_add')) ?></button>
        </div>
    <?php else: ?>
        <div class="card-actions">
            <span class="out-of-stock"><?= e(t('out_of_stock')) ?></span>
        </div>
    <?php endif; ?>
</article>