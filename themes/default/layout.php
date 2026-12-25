<?php
/**
 * Layout темы — сборка трёх частей:
 *   Верх  (head, шапка, меню)  — partials/header.php
 *   Контент (страница)         — $content, сама вьюха
 *   Низ   (подвал, скрипты)    — partials/footer.php
 *
 * Меню и счётчик корзины собираются здесь централизованно (публичные API модулей
 * Content и Sales), поэтому доменные контроллеры не передают их вручную.
 */
$menu = \Kernel\Modules\Content\Models\Menu::getItems();
$cart_count = \Kernel\Modules\Sales\Models\Cart::getCount();
require __DIR__ . '/partials/header.php';
?>
<main id="main-content" class="<?= empty($full_width) ? 'container' : '' ?>">
    <?= $content ?? '' ?>
</main>
<div id="cart-live" class="sr-only" aria-live="polite"></div>
<?php
require __DIR__ . '/partials/footer.php';
