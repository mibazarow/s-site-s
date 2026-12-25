<?php
/**
 * Главная страница: герой, обещание мастерской, витрина категорий, новинки,
 * блок о мастерской, отзывы, журнал и праздничный CTA.
 *
 * @var array $categories  корневые категории с превью-фото
 * @var array $newProducts последние товары
 * @var array $journal     последние статьи журнала
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';

$heroImage = '/assets/img/sections/hero-tree.webp';
$aboutImage = '/assets/img/catalog/3740_0.webp';
if (!is_file(APP_ROOT . '/public' . $aboutImage)) {
    $aboutImage = $heroImage;
}
$aboutSecond = '/assets/img/categories/elochnye-igrushki.webp';
$cats = array_values($categories ?? []);
$leadCat = $cats[0] ?? null;
$restCats = array_slice($cats, 1);
$journalItems = array_values($journal ?? []);
?>

<section class="hero">
    <div class="container hero-inner">
        <div class="hero-copy">
            <span class="eyebrow">Мастерская ёлочных игрушек</span>
            <h1>Праздник, сделанный <em>вручную</em></h1>
            <p class="hero-sub">
                Стеклянные шары, тёплые гирлянды, пушистые ёлки и декор для дома.
                Более 120 позиций, которые превращают вечер в праздник.
            </p>
            <div class="hero-cta">
                <a class="btn btn--lg" href="/kategoriya/elochnye-igrushki">
                    Смотреть каталог
                    <?= theme_icon('arrow-right', 'icon--sm') ?>
                </a>
                <a class="btn btn--lg btn--ghost" href="/stranica/o-magazine">О мастерской</a>
            </div>
            <ul class="hero-trust" aria-label="Преимущества магазина">
                <li><?= theme_icon('star', 'icon--sm icon--solid') ?> 4,9 из 5, 12 000 отзывов</li>
                <li><?= theme_icon('truck', 'icon--sm') ?> Доставка по России</li>
                <li><?= theme_icon('gift', 'icon--sm') ?> Упаковка в подарок</li>
            </ul>
        </div>

        <div class="hero-media">
            <div class="hero-frame">
                <img src="<?= e($heroImage) ?>" alt="Праздничная ёлка с игрушками" width="900" height="1100" fetchpriority="high" decoding="async">
            </div>
            <div class="hero-badge">
                <span class="hero-badge__ico"><?= theme_icon('sparkles', 'icon--md') ?></span>
                <span>
                    <b>Ручная работа</b>
                    <span>каждое изделие расписываем сами</span>
                </span>
            </div>
        </div>
    </div>
</section>

<section class="promise-band" aria-label="Почему выбирают нас">
    <div class="container promise-grid">
        <div class="promise">
            <span class="promise__ico"><?= theme_icon('pen', 'icon--md') ?></span>
            <div><h3>Ручная роспись</h3><p>Каждый узор наносит мастер, а не принтер.</p></div>
        </div>
        <div class="promise">
            <span class="promise__ico"><?= theme_icon('shield', 'icon--md') ?></span>
            <div><h3>Гарантия качества</h3><p>Битое или не подошло: заменим или вернём деньги.</p></div>
        </div>
        <div class="promise">
            <span class="promise__ico"><?= theme_icon('truck', 'icon--md') ?></span>
            <div><h3>Быстрая доставка</h3><p>Соберём заказ за день. Бесплатно от 3&nbsp;000&nbsp;₽.</p></div>
        </div>
        <div class="promise">
            <span class="promise__ico"><?= theme_icon('gift', 'icon--md') ?></span>
            <div><h3>Праздничная упаковка</h3><p>Бережно упакуем, чтобы можно было сразу подарить.</p></div>
        </div>
    </div>
</section>

<section class="section" id="categories">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Витрина</span>
                <h2>Выберите раздел</h2>
                <p class="section-sub">От стеклянных игрушек до светящихся гирлянд: соберите полный праздничный набор.</p>
            </div>
            <a class="btn btn--ghost" href="/kategoriya/elochnye-igrushki">Весь каталог</a>
        </div>

        <div class="cat-bento">
            <?php if ($leadCat): ?>
                <?php
                $lead3d = '/assets/img/categories/' . $leadCat['slug'] . '.webp';
                $leadSrc = is_file(APP_ROOT . '/public' . $lead3d) ? $lead3d : ($leadCat['image'] ?? '');
                ?>
                <a class="cat-card cat-card--lead" href="/kategoriya/<?= e($leadCat['slug']) ?>">
                    <?php if ($leadSrc !== ''): ?>
                        <img src="<?= e($leadSrc) ?>" alt="" width="720" height="900" loading="lazy" decoding="async">
                    <?php endif; ?>
                    <span class="cat-card__body">
                        <span class="cat-card__kicker">Хит сезона</span>
                        <h3><?= e($leadCat['name']) ?></h3>
                        <span class="cat-card__more">Смотреть коллекцию <?= theme_icon('arrow-right', 'icon--sm') ?></span>
                    </span>
                </a>
            <?php endif; ?>
            <?php foreach ($restCats as $i => $cat): ?>
                <?php
                $cat3d = '/assets/img/categories/' . $cat['slug'] . '.webp';
                $catSrc = is_file(APP_ROOT . '/public' . $cat3d) ? $cat3d : ($cat['image'] ?? '');
                $cardClass = $i === 0 ? 'cat-card--wide' : '';
                ?>
                <a class="cat-card <?= e($cardClass) ?>" href="/kategoriya/<?= e($cat['slug']) ?>">
                    <?php if ($catSrc !== ''): ?>
                        <img src="<?= e($catSrc) ?>" alt="" width="600" height="450" loading="lazy" decoding="async">
                    <?php endif; ?>
                    <span class="cat-card__body">
                        <h3><?= e($cat['name']) ?></h3>
                        <span class="cat-card__more">Смотреть раздел <?= theme_icon('arrow-right', 'icon--sm') ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--sand">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Свежие поступления</span>
                <h2>Новинки мастерской</h2>
                <p class="section-sub">То, что приехало на прошлой неделе. Разбирают быстро.</p>
            </div>
            <a class="btn btn--ghost" href="/kategoriya/elochnye-igrushki">Смотреть все</a>
        </div>

        <?php if (!empty($newProducts)): ?>
            <div class="products-grid">
                <?php foreach ($newProducts as $product): ?>
                    <?php require APP_ROOT . '/themes/' . APP_THEME . '/catalog/card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-state__ico"><?= theme_icon('package', 'icon--lg') ?></span>
                <h2>Новинки скоро появятся</h2>
                <p>Загляните в каталог: там уже более 120 праздничных позиций.</p>
                <a class="btn" href="/kategoriya/elochnye-igrushki">В каталог</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="about-split">
            <div class="about-media">
                <div class="about-media__main">
                    <img src="<?= e($aboutImage) ?>" alt="Ёлочные игрушки ручной работы" width="640" height="800" loading="lazy" decoding="async">
                </div>
                <?php if (is_file(APP_ROOT . '/public' . $aboutSecond)): ?>
                    <div class="about-media__secondary">
                        <img src="<?= e($aboutSecond) ?>" alt="" width="320" height="320" loading="lazy" decoding="async">
                    </div>
                <?php endif; ?>
                <span class="about-note"><?= theme_icon('sparkles', 'icon--sm') ?> собрано руками</span>
            </div>
            <div class="about-copy">
                <span class="eyebrow">О мастерской</span>
                <h2>Праздник живёт <em>в деталях</em></h2>
                <p>
                    «Ёлочный дворик» начинался как семейная мастерская: несколько рук, коробки
                    стеклянных игрушек и вера в то, что праздник живёт в деталях. Сегодня мы
                    собираем декор для домов по всей России, но подход остался прежним.
                </p>
                <ul class="about-list">
                    <li>
                        <span class="about-list__ico"><?= theme_icon('check', 'icon--sm') ?></span>
                        <span><b>Честные материалы.</b> Стекло, дерево, ткань: то, что служит годами.</span>
                    </li>
                    <li>
                        <span class="about-list__ico"><?= theme_icon('check', 'icon--sm') ?></span>
                        <span><b>Ручная роспись.</b> Каждый узор наносится мастером, а не принтером.</span>
                    </li>
                    <li>
                        <span class="about-list__ico"><?= theme_icon('check', 'icon--sm') ?></span>
                        <span><b>Забота об упаковке.</b> Бережно доедем и подарим даже себе.</span>
                    </li>
                </ul>
                <div class="about-stats">
                    <div><strong>120+</strong><span>позиций в каталоге</span></div>
                    <div><strong>4,9</strong><span>средняя оценка</span></div>
                    <div><strong>12 000</strong><span>отзывов покупателей</span></div>
                </div>
                <a class="btn" href="/stranica/o-magazine">Познакомиться с мастерской</a>
            </div>
        </div>
    </div>
</section>

<section class="section section--dark reviews-section">
    <div class="container">
        <div class="section-head section-head--dark">
            <div>
                <span class="eyebrow eyebrow--light">Отзывы</span>
                <h2>Что говорят покупатели</h2>
                <p class="section-sub">Семьи по всей стране уже нарядили с нами свои ёлки.</p>
            </div>
        </div>

        <div class="reviews-layout">
            <article class="review review--spotlight">
                <span class="review__stars" role="img" aria-label="Оценка 5 из 5">
                    <?php for ($i = 0; $i < 5; $i++): ?><?= theme_icon('star', 'icon--sm icon--solid') ?><?php endfor; ?>
                </span>
                <p class="review__text">Заказывала стеклянные игрушки: это шик. Упакованы как подарки, доехали ни одной трещинки. Ёлка преобразилась!</p>
                <span class="review__author">
                    <span class="review__avatar">АК</span>
                    <span><b>Анна К.</b><span>Москва</span></span>
                </span>
            </article>

            <div class="reviews-side">
                <div class="rating-panel">
                    <strong>4,9</strong>
                    <div>
                        <span class="review__stars" role="img" aria-label="Оценка 4,9 из 5">
                            <?php for ($i = 0; $i < 5; $i++): ?><?= theme_icon('star', 'icon--sm icon--solid') ?><?php endfor; ?>
                        </span>
                        <span>12 000 отзывов покупателей</span>
                    </div>
                </div>

                <article class="review review--compact">
                    <span class="review__stars" role="img" aria-label="Оценка 5 из 5">
                        <?php for ($i = 0; $i < 5; $i++): ?><?= theme_icon('star', 'icon--sm icon--solid') ?><?php endfor; ?>
                    </span>
                    <p class="review__text">Гирлянды огонь: тёплый свет, ровно то, что нужно для уюта. Заказал с доставкой за два дня, всё чётко.</p>
                    <span class="review__author">
                        <span class="review__avatar">ДС</span>
                        <span><b>Дмитрий С.</b><span>Санкт-Петербург</span></span>
                    </span>
                </article>
                <article class="review review--compact">
                    <span class="review__stars" role="img" aria-label="Оценка 5 из 5">
                        <?php for ($i = 0; $i < 5; $i++): ?><?= theme_icon('star', 'icon--sm icon--solid') ?><?php endfor; ?>
                    </span>
                    <p class="review__text">Искусственная ёлка выглядит как живая: ветки густые, хвоя не сыпется. Дети уже оторваться не могут.</p>
                    <span class="review__author">
                        <span class="review__avatar">МВ</span>
                        <span><b>Мария В.</b><span>Казань</span></span>
                    </span>
                </article>
            </div>
        </div>
    </div>
</section>

<section class="section section--sand">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Журнал</span>
                <h2>Праздничные идеи и советы</h2>
                <p class="section-sub">Как выбрать декор, нарядить ёлку и создать настроение.</p>
            </div>
            <a class="btn btn--ghost" href="/stati">Все статьи</a>
        </div>

        <?php if ($journalItems): ?>
            <?php $featured = $journalItems[0]; $featuredArticle = $featured['article']; ?>
            <?php $featuredCover = $featuredArticle['cover_path'] ?: \Kernel\Modules\Content\Services\ArticleCover::forSlug($featuredArticle['slug']); ?>
            <div class="journal-layout">
                <a class="article-card article-card--feature" href="/stati/<?= e($featuredArticle['slug']) ?>">
                    <span class="article-card__cover">
                        <?php if ($featuredCover): ?>
                            <img src="<?= e($featuredCover) ?>" alt="" width="800" height="500" loading="lazy" decoding="async">
                        <?php endif; ?>
                        <?php if (!empty($featured['tags'])): ?>
                            <span class="badge article-card__tag"><?= e($featured['tags'][0]['name']) ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="article-card__body">
                        <h3><?= e($featuredArticle['title']) ?></h3>
                        <p><?= e($featuredArticle['excerpt']) ?></p>
                        <span class="article-card__more">Читать статью <?= theme_icon('arrow-right', 'icon--sm') ?></span>
                    </span>
                </a>

                <div class="article-stack">
                    <?php foreach (array_slice($journalItems, 1) as $j): ?>
                        <?php $a = $j['article']; ?>
                        <?php $cover = $a['cover_path'] ?: \Kernel\Modules\Content\Services\ArticleCover::forSlug($a['slug']); ?>
                        <a class="article-card article-card--compact" href="/stati/<?= e($a['slug']) ?>">
                            <span class="article-card__cover">
                                <?php if ($cover): ?>
                                    <img src="<?= e($cover) ?>" alt="" width="320" height="320" loading="lazy" decoding="async">
                                <?php endif; ?>
                            </span>
                            <span class="article-card__body">
                                <h3><?= e($a['title']) ?></h3>
                                <p><?= e($a['excerpt']) ?></p>
                                <span class="article-card__more">Читать статью <?= theme_icon('arrow-right', 'icon--sm') ?></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-state__ico"><?= theme_icon('pen', 'icon--lg') ?></span>
                <h2>Статьи скоро появятся</h2>
                <p>Пока загляните в каталог: там уже более 120 праздничных позиций.</p>
                <a class="btn" href="/kategoriya/elochnye-igrushki">В каталог</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta-band">
            <div class="cta-band__copy">
                <h2>Соберите праздник <em>заранее</em></h2>
                <p>Выберите декор до предпраздничной суеты: весь ассортимент в наличии, доставка по России.</p>
            </div>
            <div class="cta-band__actions">
                <a class="btn btn--gold btn--lg" href="/kategoriya/elochnye-igrushki">Собрать праздничный набор</a>
                <a class="btn btn--light" href="/stranica/dostavka-i-oplata">Доставка и оплата</a>
            </div>
        </div>
    </div>
</section>
