<?php
/**
 * Карточка товара.
 * @var array $product
 */
?>
<article class="product">
    <h1><?= e($product['name']) ?></h1>

    <?php if (!empty($images)): ?>
        <div class="product-gallery">
            <?php foreach ($images as $image): ?>
                <img src="<?= e($image) ?>" alt="<?= e($product['name']) ?>">
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p class="price"><?= money($product['price']) ?></p>

    <?php if ((int)$product['quantity'] > 0): ?>
        <button type="button" onclick="addToCart(<?= (int)$product['id'] ?>)"><?= e(t('cart_add')) ?></button>
    <?php else: ?>
        <span class="out-of-stock"><?= e(t('out_of_stock')) ?></span>
    <?php endif; ?>

    <?php if (!empty($product['description_short'])): ?>
        <div class="product-short"><?= e($product['description_short']) ?></div>
    <?php endif; ?>

    <?php if (!empty($product['description_full'])): ?>
        <div class="product-full"><?= e($product['description_full']) ?></div>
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
</article>