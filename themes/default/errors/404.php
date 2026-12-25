<?php
/**
 * 404 — страница не найдена.
 */
require_once APP_ROOT . '/themes/' . APP_THEME . '/partials/icons.php';
?>
<div class="error-page">
    <div class="error-page__code" aria-hidden="true">404</div>
    <span class="error-page__script">потерялась среди ёлок…</span>
    <h1>Страница не найдена</h1>
    <p>Возможно, страница переехала или её больше нет. Но в каталоге ещё много праздника.</p>
    <div class="error-page__actions">
        <a class="btn btn--lg" href="/">На главную</a>
        <a class="btn btn--lg btn--ghost" href="/kategoriya/elochnye-igrushki">В каталог</a>
    </div>
</div>
