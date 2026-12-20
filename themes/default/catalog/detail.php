<?php
/**
 * Карточка товара: галерея, цена, наличие, описание, свойства, добавление в корзину.
 * @var array $product
 * @var array $images
 * @var array $properties
 */
$inStock = (int)$product['quantity'] > 0;
?>
<nav class="breadcrumbs">
    <a href="/">Главная</a> &rsaquo; <span><?= e($product['name']) ?></span>
</nav>

<article class="product">
    <h1><?= e($product['name']) ?></h1>

    <div class="product-gallery">
        <?php if (!empty($images)): ?>
            <?php foreach ($images as $image): ?>
                <img src="<?= e($image) ?>" alt="<?= e($product['name']) ?>">
            <?php endforeach; ?>
        <?php else: ?>
            <div class="product-gallery__noimg">Фото скоро появится</div>
        <?php endif; ?>
    </div>

    <div class="product-info">
        <span class="product-price"><?= money($product['price']) ?></span>

        <?php if ($inStock): ?>
            <span class="product-status product-status--in">✓ В наличии</span>
        <?php else: ?>
            <span class="product-status product-status--out">Нет в наличии</span>
        <?php endif; ?>

        <?php if (!empty($product['description_short'])): ?>
            <p class="product-desc"><?= e($product['description_short']) ?></p>
        <?php endif; ?>

        <?php if (!empty($product['description_full'])): ?>
            <div class="product-desc"><?= nl2br(e($product['description_full'])) ?></div>
        <?php endif; ?>

        <?php if (!empty($properties)): ?>
            <table class="product-props">
                <?php foreach ($properties as $prop): ?>
                    <tr>
                        <th><?= e($prop['prop_key']) ?></th>
                        <td><?= e($prop['prop_value']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <div class="product-add">
            <?php if ($inStock): ?>
                <button type="button" class="btn btn--lg" onclick="addToCart(<?= (int)$product['id'] ?>)"><?= e(t('cart_add')) ?></button>
            <?php else: ?>
                <span class="out-of-stock"><?= e(t('out_of_stock')) ?></span>
            <?php endif; ?>
        </div>
    </div>
</article>