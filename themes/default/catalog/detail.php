<?php
/**
 * Карточка товара: галерея, цена, наличие, описание, свойства, добавление в корзину.
 * @var array $product
 * @var array|null $category
 * @var array $images
 * @var array $properties
 * @var array $related
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';
$inStock = (int)$product['quantity'] > 0;

// Короткое и полное описание часто дублируют друг друга: показываем без повтора
$short = trim((string)($product['description_short'] ?? ''));
$full = trim((string)($product['description_full'] ?? ''));
$showFull = $full !== '' && $full !== $short && !str_starts_with($full, $short);
$badges = \Kernel\Modules\Catalog\Services\ProductBadges::forProduct($product);
?>
<nav class="breadcrumbs" aria-label="Хлебные крошки">
    <a href="/">Главная</a>
    <?php if ($category): ?>
        <span class="breadcrumbs__sep" aria-hidden="true">›</span>
        <a href="/kategoriya/<?= e($category['slug']) ?>"><?= e($category['name']) ?></a>
    <?php endif; ?>
    <span class="breadcrumbs__sep" aria-hidden="true">›</span>
    <span aria-current="page"><?= e($product['name']) ?></span>
</nav>

<article class="product">
    <div class="product-gallery">
        <?php if (!empty($images)): ?>
            <div class="product-gallery__main">
                <img id="galleryMain" src="<?= e($images[0]) ?>" alt="<?= e($product['name']) ?>" width="720" height="720" fetchpriority="high" decoding="async">
            </div>
            <?php if (count($images) > 1): ?>
                <div class="product-gallery__thumbs">
                    <?php foreach ($images as $i => $image): ?>
                        <button type="button"
                                class="product-gallery__thumb<?= $i === 0 ? ' is-active' : '' ?>"
                                data-full="<?= e($image) ?>"
                                aria-label="Фото товара <?= $i + 1 ?>"
                                aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>">
                            <img src="<?= e($image) ?>" alt="" width="80" height="80" loading="lazy" decoding="async">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="product-gallery__noimg">Фото скоро появится</div>
        <?php endif; ?>
    </div>

    <div class="product-info">
        <?php if ($badges): ?>
            <div class="product-badges">
                <?php foreach ($badges as [$mod, $label]): ?>
                    <span class="badge badge--<?= e($mod) ?>"><?= e($label) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h1><?= e($product['name']) ?></h1>

        <?php if ($short !== ''): ?>
            <p class="product-desc"><?= e($short) ?></p>
        <?php endif; ?>

        <div class="product-buy">
            <div class="product-price-row">
                <span class="product-price"><?= money($product['price']) ?></span>
                <?php if ($inStock): ?>
                    <span class="product-status product-status--in"><?= theme_icon('check-circle', 'icon--sm') ?> В наличии</span>
                <?php else: ?>
                    <span class="product-status product-status--out"><?= theme_icon('close', 'icon--sm') ?> Нет в наличии</span>
                <?php endif; ?>
            </div>

            <div class="product-add">
                <?php if ($inStock): ?>
                    <button type="button" class="btn btn--lg btn-add" data-add-to-cart="<?= (int)$product['id'] ?>" aria-label="Добавить «<?= e($product['name']) ?>» в корзину">
                        <?= theme_icon('bag', 'icon--sm') ?><span class="btn-add__label"><?= e(t('cart_add')) ?></span>
                    </button>
                <?php else: ?>
                    <span class="out-of-stock"><?= e(t('out_of_stock')) ?></span>
                <?php endif; ?>
            </div>
            <p class="product-delivery-note"><?= theme_icon('truck', 'icon--sm') ?> Бесплатная доставка от 3&nbsp;000&nbsp;₽. Оплата при получении.</p>
        </div>

        <?php if ($showFull): ?>
            <div class="product-desc product-desc--full"><?= nl2br(e($full)) ?></div>
        <?php endif; ?>

        <?php if (!empty($properties)): ?>
            <?php
            // У свойства типа checkbox у товара несколько значений: показываем одной строкой
            $grouped = [];
            foreach ($properties as $prop) {
                $grouped[(string)$prop['prop_key']][] = (string)$prop['prop_value'];
            }
            ?>
            <table class="product-props">
                <caption class="sr-only">Характеристики товара</caption>
                <tbody>
                <?php foreach ($grouped as $key => $values): ?>
                    <tr>
                        <th scope="row"><?= e($key) ?></th>
                        <td><?= e(implode(', ', $values)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <ul class="product-perks">
            <li><span class="product-perks__ico"><?= theme_icon('truck', 'icon--sm') ?></span> Доставка по России, бесплатно от 3&nbsp;000&nbsp;₽</li>
            <li><span class="product-perks__ico"><?= theme_icon('shield', 'icon--sm') ?></span> Битое или не подошло: заменим или вернём деньги</li>
            <li><span class="product-perks__ico"><?= theme_icon('gift', 'icon--sm') ?></span> Бережная праздничная упаковка в подарок</li>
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
