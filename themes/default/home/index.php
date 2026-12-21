<?php
/**
 * Главная страница: герой, преимущества, витрина категорий, новинки,
 * блок «о мастерской», отзывы, журнал и праздничный CTA.
 *
 * @var array $categories  корневые категории с превью-фото
 * @var array $newProducts последние товары
 */
$heroImage = '/assets/img/sections/hero-tree.webp'; // искусственные ёлки (обрезка без врезки)
$aboutImage = '/assets/img/catalog/3740_0.webp'; // ёлочные игрушки
?>

<!-- ================= ГЕРОЙ ================= -->
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-copy">
            <span class="eyebrow">Мастерская праздничного декора</span>
            <h1>Новогоднее настроение, <em>сделанное вручную</em></h1>
            <p class="hero-sub">
                Ёлочные игрушки, гирлянды, искусственные ёлки и интерьерный декор,
                которые превращают дом в сказку. Более 120 позиций уже ждут вашу ёлку.
            </p>
            <div class="hero-cta">
                <a class="btn btn--lg" href="/kategoriya/elochnye-igrushki">Смотреть каталог</a>
                <a class="btn btn--lg btn--ghost" href="/stranica/o-magazine">О мастерской</a>
            </div>
            <div class="hero-chips">
                <span class="chip"><b>★ 4.9</b> средняя оценка</span>
                <span class="chip">🚚 Доставка по всей России</span>
                <span class="chip">🎁 праздничная упаковка</span>
            </div>
        </div>

        <div class="hero-media">
            <div class="hero-frame">
                <img src="<?= e($heroImage) ?>" alt="Праздничная ёлка с игрушками" loading="eager">
            </div>
            <div class="hero-badge">
                <span class="hero-badge__ico">✦</span>
                <span>
                    <b>Ручная работа</b>
                    <span>каждое изделие — с душой</span>
                </span>
            </div>
        </div>
    </div>
</section>

<!-- ================= ПРЕИМУЩЕСТВА ================= -->
<section class="section section--tight">
    <div class="container">
        <div class="benefits">
            <div class="benefit">
                <span class="benefit__ico">🪡</span>
                <h3>Ручная работа</h3>
                <p>Каждый декор создаётся вручную. Ни одной безликой конвейерной мелочи.</p>
            </div>
            <div class="benefit">
                <span class="benefit__ico">🛡️</span>
                <h3>Гарантия качества</h3>
                <p>Следим за каждым изделием и вернём деньги, если что-то пойдёт не так.</p>
            </div>
            <div class="benefit">
                <span class="benefit__ico">🚚</span>
                <h3>Быстрая доставка</h3>
                <p>Соберём заказ за день. Бесплатно от 3 000 ₽ по всей России.</p>
            </div>
            <div class="benefit">
                <span class="benefit__ico">★</span>
                <h3>12 000 отзывов</h3>
                <p>Семьи по всей стране уже нарядили с нами свои ёлки.</p>
            </div>
        </div>
    </div>
</section>

<!-- ================= КАТЕГОРИИ ================= -->
<section class="section section--tint">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Витрина</span>
                <h2>Выберите раздел</h2>
                <p class="section-sub">От классных ёлочных игрушек до светящихся гирлянд — соберите полный праздничный набор.</p>
            </div>
            <a class="btn btn--ghost" href="/kategoriya/elochnye-igrushki">Весь каталог</a>
        </div>

        <div class="cat-grid">
            <?php foreach ($categories as $cat): ?>
                <?php
                // 3D-обложки категории (рендеры Bob) приоритетнее фото товара
                $cat3d = '/assets/img/categories/' . $cat['slug'] . '.webp';
                $catSrc = is_file(APP_ROOT . '/public' . $cat3d) ? $cat3d : ($cat['image'] ?? '');
                ?>
                <a class="cat-card" href="/kategoriya/<?= e($cat['slug']) ?>">
                    <?php if ($catSrc !== ''): ?>
                        <img src="<?= e($catSrc) ?>" alt="<?= e($cat['name']) ?>" loading="lazy">
                    <?php endif; ?>
                    <span class="cat-card__body">
                        <h3><?= e($cat['name']) ?></h3>
                        <span>Смотреть раздел →</span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ================= НОВИНКИ ================= -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Свежие поступления</span>
                <h2>Наши новинки</h2>
                <p class="section-sub">То, что приехало на прошлой неделе. Разбирают быстро — успевайте.</p>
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
            <p>Новинки скоро появятся.</p>
        <?php endif; ?>
    </div>
</section>

<!-- ================= О МАСТЕРСКОЙ ================= -->
<section class="section section--tint">
    <div class="container">
        <div class="about-split">
            <div class="about-media">
                <img src="<?= e($aboutImage) ?>" alt="Игрушки ручной работы" loading="lazy">
            </div>
            <div class="about-copy">
                <span class="eyebrow">О мастерской</span>
                <h2>Декор, в который вкладывается <em>душа</em></h2>
                <p>
                    «Ёлочный дворик» начинался как семейная мастерская: несколько рук, коробки
                    стеклянных игрушек и вера в то, что праздник живёт в деталях. Сегодня мы
                    собираем праздничный декор для домов по всей России — но подход остался прежним.
                </p>
                <ul class="about-list">
                    <li>
                        <span class="about-list__ico">✓</span>
                        <span><b>Честные материалы.</b> Стекло, дерево, ткань — то, что служит годами.</span>
                    </li>
                    <li>
                        <span class="about-list__ico">✓</span>
                        <span><b>Ручная роспись.</b> Каждый узор наносится мастером, а не принтером.</span>
                    </li>
                    <li>
                        <span class="about-list__ico">✓</span>
                        <span><b>Забота об упаковке.</b> Бережно доедем и подарим — даже себе.</span>
                    </li>
                </ul>
                <a class="btn" href="/stranica/o-magazine">Узнать больше</a>
            </div>
        </div>
    </div>
</section>

<!-- ================= ОТЗЫВЫ ================= -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Отзывы</span>
                <h2>Что говорят наши покупатели</h2>
                <p class="section-sub">Более 12 000 отзывов с оценкой 4.9 из 5. Вот лишь некоторые.</p>
            </div>
        </div>

        <div class="reviews-grid">
            <article class="review">
                <span class="review__stars">★★★★★</span>
                <p class="review__text">Заказывала стеклянные игрушки — это шик. Упакованы как подарки, доехали ни одной трещинки. Ёлка преобразилась!</p>
                <span class="review__author">
                    <span class="review__avatar">АК</span>
                    <span><b>Анна К.</b><span>Москва</span></span>
                </span>
            </article>
            <article class="review">
                <span class="review__stars">★★★★★</span>
                <p class="review__text">Гирлянды огонь — тёплый свет, ровно то, что нужно для уюта. Заказал с доставкой за два дня, всё чётко. Буду брать ещё.</p>
                <span class="review__author">
                    <span class="review__avatar">ДС</span>
                    <span><b>Дмитрий С.</b><span>Санкт-Петербург</span></span>
                </span>
            </article>
            <article class="review">
                <span class="review__stars">★★★★★</span>
                <p class="review__text">Искусственная ёлка выглядит как живая — ветки густые, хвоя не сыпется. Дети уже оторваться не могут. Спасибо за качество!</p>
                <span class="review__author">
                    <span class="review__avatar">МВ</span>
                    <span><b>Мария В.</b><span>Казань</span></span>
                </span>
            </article>
        </div>
    </div>
</section>

<!-- ================= ЖУРНАЛ ================= -->
<section class="section section--tint">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Журнал</span>
                <h2>Праздничные статьи и советы</h2>
                <p class="section-sub">Как выбрать декор, нарядить ёлку и создать настроение — рассказываем сами.</p>
            </div>
        </div>

        <div class="articles-grid">
            <a class="article-card" href="/stranica/kak-vybrat-elochnuyu-igrushku">
                <span class="article-card__cover">
                    <?php if ($cover = article_cover('kak-vybrat-elochnuyu-igrushku')): ?>
                        <img src="<?= e($cover) ?>" alt="" loading="lazy">
                    <?php endif; ?>
                    <span class="badge article-card__tag">Гид</span>
                </span>
                <span class="article-card__body">
                    <h3>Как выбрать ёлочную игрушку</h3>
                    <p>Стекло, дерево или пластик? Разбираем материалы, стили и цвета, чтобы набор радовал годами.</p>
                    <span class="article-card__more">Читать статью →</span>
                </span>
            </a>
            <a class="article-card" href="/stranica/girlyandy-i-svet">
                <span class="article-card__cover">
                    <?php if ($cover = article_cover('girlyandy-i-svet')): ?>
                        <img src="<?= e($cover) ?>" alt="" loading="lazy">
                    <?php endif; ?>
                    <span class="badge article-card__tag">Советы</span>
                </span>
                <span class="article-card__body">
                    <h3>Гирлянды и свет: создаём уют</h3>
                    <p>Тёплый или холодный свет, где разместить гирлянды и как не перегрузить ёлку — простые правила.</p>
                    <span class="article-card__more">Читать статью →</span>
                </span>
            </a>
            <a class="article-card" href="/stranica/kak-naryadit-elku">
                <span class="article-card__cover">
                    <?php if ($cover = article_cover('kak-naryadit-elku')): ?>
                        <img src="<?= e($cover) ?>" alt="" loading="lazy">
                    <?php endif; ?>
                    <span class="badge article-card__tag">Мастерская</span>
                </span>
                <span class="article-card__body">
                    <h3>Как нарядить ёлку красиво</h3>
                    <p>Пошаговый план от мастеров: с чего начать, как сочетать цвета и расставить акценты.</p>
                    <span class="article-card__more">Читать статью →</span>
                </span>
            </a>
        </div>
    </div>
</section>

<!-- ================= CTA ================= -->
<section class="section">
    <div class="container">
        <div class="cta-band">
            <div>
                <h2>Готовимся к Новому году <em>вместе</em></h2>
                <p>Выберите декор заранее — пока есть весь ассортимент и удобная доставка к празднику.</p>
            </div>
            <div>
                <a class="btn btn--gold btn--lg" href="/kategoriya/elochnye-igrushki">Собрать праздничный набор</a>
            </div>
        </div>
    </div>
</section>