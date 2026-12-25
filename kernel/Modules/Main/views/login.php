<?php
/**
 * Вход в админку (без layout-сайдбара).
 */
$adminCssFile = APP_ROOT . '/public/assets/css/admin.min.css';
$adminCssUrl = '/assets/css/admin.min.css?v=' . (int)(is_file($adminCssFile) ? filemtime($adminCssFile) : 0);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вход — Site-S</title>
    <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
    <link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?= e($adminCssUrl) ?>">
</head>
<body class="admin-login-page d-flex align-items-center justify-content-center min-vh-100">
<form method="post" action="/admin/login/post" class="card login-card" aria-labelledby="login-title">
    <div class="card-body">
        <div class="login-mark" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
        </div>
        <h1 id="login-title">Вход в панель управления</h1>
        <p class="login-subtitle">Войдите, чтобы управлять сайтом.</p>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 px-3 small" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
        <div class="mb-3">
            <label class="form-label" for="login-input">Логин</label>
            <input type="text" class="form-control" id="login-input" name="login" required autofocus autocomplete="username">
        </div>
        <div class="mb-4">
            <label class="form-label" for="password-input">Пароль</label>
            <input type="password" class="form-control" id="password-input" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary w-100">Войти</button>
    </div>
</form>
</body>
</html>
