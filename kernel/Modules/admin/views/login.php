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
    <link rel="stylesheet" href="/assets/css/admin.min.css">
</head>
<body class="admin-login-page d-flex align-items-center justify-content-center min-vh-100">
<form method="post" action="/admin/login/post" class="card shadow login-card">
    <div class="card-body p-4">
        <h1 class="h4 text-center mb-4">&#127876; Админка</h1>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 px-3 small"><?= e($error) ?></div>
        <?php endif; ?>
        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
        <div class="mb-3">
            <label class="form-label" for="login-input">Логин</label>
            <input type="text" class="form-control" id="login-input" name="login" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password-input">Пароль</label>
            <input type="password" class="form-control" id="password-input" name="password" required>
        </div>
        <button type="submit" class="btn btn-success w-100">Войти</button>
    </div>
</form>
</body>
</html>