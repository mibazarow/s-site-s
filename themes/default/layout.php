<?php
/**
 * Layout темы — сборка трёх частей:
 *   Верх  (head, шапка, меню)  — partials/header.php
 *   Контент (страница)         — $content, сама вьюха
 *   Низ   (подвал, скрипты)    — partials/footer.php
 */
require __DIR__ . '/partials/header.php';
?>
<main class="container">
    <?= $content ?? '' ?>
</main>
<?php
require __DIR__ . '/partials/footer.php';