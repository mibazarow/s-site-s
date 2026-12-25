<?php
/**
 * Карточка товара: галерея, цена, наличие, описание, свойства, добавление в корзину.
 * @var array $product
 * @var array|null $category
 * @var array $images
 * @var array $properties
 * @var array $related
 */
$inStock = (int)$product['quantity'] > 0;

// Короткое и полное описание часто дублируют друг друга — показываем без повтора
$short = trim((string)($product['description_short'] ?? ''));
$full = trim((string)($product['description_full'] ?? ''));
$showFull = $full !== '' && $full !== $short && !str_starts_with($full, $short);
?>
<nav class="breadcrumbs">
    <a href="/">Главная</a>
    <?php if ($category): ?>
        &rsaquo; <a href="/kategoriya/<?= e($category['slug']) ?>"><?= e($category['name']) ?></a>
    <?php endif; ?>
    &rsaquo; <span><?= e($product['name']) ?></span>
</nav>

<article class="product">
    <h1><?= e($product['name']) ?></h1>

    <div class="product-gallery">
        <?php if (!empty($images)): ?>
            <img id="galleryMain" src="<?= e($images[0]) ?>" alt="<?= e($product['name']) ?>">
            <?php if (count($images) > 1): ?>
                <div class="product-gallery__thumbs">
                    <?php foreach ($images as $i => $image): ?>
                        <button type="button"
                                class="product-gallery__thumb<?= $i === 0 ? ' is-active' : '' ?>"
                                data-full="<?= e($image) ?>"
                                aria-label="Фото товара <?= $i + 1 ?>">
                            <img src="<?= e($image) ?>" alt="" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="product-gallery__noimg">Фото скоро появится</div>
        <?php endif; ?>
    </div>

    <div class="product-info">
        <?php $badges = \Kernel\Modules\Catalog\Services\ProductBadges::forProduct($product); ?>
        <?php if ($badges): ?>
            <div class="product-badges">
                <?php foreach ($badges as [$mod, $label]): ?>
                    <span class="badge badge--<?= e($mod) ?>"><?= e($label) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <span class="product-price"><?= money($product['price']) ?></span>

        <?php if ($inStock): ?>
            <span class="product-status product-status--in">✓ В наличии</span>
        <?php else: ?>
            <span class="product-status product-status--out">Нет в наличии</span>
        <?php endif; ?>

        <?php if ($short !== ''): ?>
            <p class="product-desc"><?= e($short) ?></p>
        <?php endif; ?>

        <?php if ($showFull): ?>
            <div class="product-desc"><?= nl2br(e($full)) ?></div>
        <?php endif; ?>

        <?php if (!empty($properties)): ?>
            <?php
            // У свойства типа checkbox у товара несколько значений — показываем одной строкой
            $grouped = [];
            foreach ($properties as $prop) {
                $grouped[(string)$prop['prop_key']][] = (string)$prop['prop_value'];
            }
            ?>
            <table class="product-props">
                <?php foreach ($grouped as $key => $values): ?>
                    <tr>
                        <th><?= e($key) ?></th>
                        <td><?= e(implode(', ', $values)) ?></td>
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

        <ul class="product-perks">
            <li><span class="product-perks__ico">🚚</span> Доставка по России, бесплатно от 3 000 ₽</li>
            <li><span class="product-perks__ico">🛡️</span> Битое или не подошло — заменим или вернём деньги</li>
            <li><span class="product-perks__ico">✦</span> Бережная праздничная упаковка в подарок</li>
        </ul>
    </div>
</article>

<?php if (!empty($related)): ?>
    <section class="section section--tight">
        <div class="section-head">
            <div>
                <span class="eyebrow">Из этой же категории</span>
                <h2>Похожие <em>товары</em></h2>
            </div>
        </div>
        <div class="products-grid">
            <?php foreach ($related as $product): ?>
                <?php require APP_ROOT . '/themes/' . APP_THEME . '/catalog/card.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>