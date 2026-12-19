<?php
/**
 * Вход в админку (без layout-сайдбара).
 */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вход — Админка Ёлочного дворика</title>
    <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
    <link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/admin.min.css?v=<?= (int)@filemtime(APP_ROOT . '/public/assets/css/admin.min.css') ?>">
</head>
<body class="admin-login-page d-flex align-items-center justify-content-center min-vh-100">
<form method="post" action="/admin/login/post" class="card shadow login-card">
    <div class="card-body p-4">
        <h1 class="h4 text-center mb-4 d-flex align-items-center justify-content-center gap-2"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#b45309" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l4 6h-2.5l4 6h-3l3.5 5H6L9.5 14h-3l4-6H8z"/><path d="M12 19v3"/></svg>Админка</h1>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 px-3 small"><?= e($error) ?></div>
        <?php endif; ?>
        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::getToken() ?>">
        <div class="mb-3">
            <label class="form-label" for="login-input">Логин</label>
            <input type="text" class="form-control" id="login-input" name="login" required autofocus autocomplete="username">
        </div>
        <div class="mb-3">
            <label class="form-label" for="password-input">Пароль</label>
            <input type="password" class="form-control" id="password-input" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary w-100">Войти</button>
    </div>
</form>
</body>
</html>