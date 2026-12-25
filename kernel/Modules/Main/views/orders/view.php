<?php
/**
 * Полная страница заказа — fallback для прямой ссылки.
 * Карточка общая с модалкой CRM (partial orders/card.php).
 */
?>
<?php if (!empty($_GET['saved'])): ?>
    <div class="alert alert-success py-2 px-3">Заказ сохранён.</div>
<?php endif; ?>

<?php require __DIR__ . '/card.php'; ?>