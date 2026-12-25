<?php
/**
 * Карточка товара в сетке.
 * @var array $product
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';
$badges = \Kernel\Modules\Catalog\Services\ProductBadges::forProduct($product);
$inStock = (int)$product['quantity'] > 0;
?>
<article class="product-card">
    <a class="product-card__link" href="/tovar/<?= e($product['slug']) ?>">
        <div class="product-card__media">
            <?php if ($badges): ?>
                <div class="product-card__badges">
                    <?php foreach ($badges as [$mod, $label]): ?>
                        <span class="badge badge--<?= e($mod) ?>"><?= e($label) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($product['image'])): ?>
                <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>" width="480" height="480" loading="lazy" decoding="async">
            <?php else: ?>
                <div class="product-card__noimg"><?= e($product['name']) ?></div>
            <?php endif; ?>
        </div>
        <div class="product-card__body">
            <h3 class="product-card__title"><?= e($product['name']) ?></h3>
            <span class="price"><?= money($product['price']) ?></span>
        </div>
    </a>
    <div class="product-card__footer">
        <?php if ($inStock): ?>
            <button type="button" class="btn btn--sm btn--block btn-add" data-add-to-cart="<?= (int)$product['id'] ?>" aria-label="Добавить «<?= e($product['name']) ?>» в корзину">
                <?= theme_icon('bag', 'icon--sm') ?><span class="btn-add__label"><?= e(t('cart_add')) ?></span>
            </button>
        <?php else: ?>
            <span class="out-of-stock"><?= e(t('out_of_stock')) ?></span>
        <?php endif; ?>
    </div>
</article>
