<?php
/**
 * 500 — ошибка сервера.
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';
?>
<div class="error-page">
    <div class="error-page__code" aria-hidden="true">500</div>
    <span class="error-page__script">эльфы уже тянут гирлянду…</span>
    <h1>Ошибка сервера</h1>
    <p>Что-то пошло не так. Попробуйте обновить страницу или зайдите чуть позже.</p>
    <div class="error-page__actions">
        <a class="btn btn--lg" href="/">На главную</a>
    </div>
</div>
