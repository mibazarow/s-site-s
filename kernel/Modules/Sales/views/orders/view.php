<?php
/**
 * Полная страница заказа — fallback для прямой ссылки.
 * Карточка общая с модалкой CRM (partial orders/card.php).
 */
?>
<div class="d-flex justify-content-start mb-3">
    <a class="btn btn-outline-secondary btn-sm" href="/admin">← К списку заказов</a>
</div>

<?php if (!empty($_GET['saved'])): ?>
    <div class="alert alert-success py-2 px-3">Заказ сохранён.</div>
<?php endif; ?>

<?php require __DIR__ . '/card.php'; ?>