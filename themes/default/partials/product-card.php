<?php
/**
 * Карточка товара в сетке.
 * @var array $product
 */
?>
<article class="product-card">
    <a href="/tovar/<?= e($product['slug']) ?>">
        <?php if (!empty($product['image'])): ?>
            <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
        <?php else: ?>
            <div class="product-card__noimg"><?= e($product['name']) ?></div>
        <?php endif; ?>
        <h3><?= e($product['name']) ?></h3>
        <p class="price"><?= money($product['price']) ?></p>
        <?php if ((int)$product['quantity'] > 0): ?>
            <button type="button" onclick="addToCart(<?= (int)$product['id'] ?>)">В корзину</button>
        <?php else: ?>
            <span class="out-of-stock">Нет в наличии</span>
        <?php endif; ?>
    </a>
</article>