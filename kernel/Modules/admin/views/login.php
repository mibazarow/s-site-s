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
</head>
<body class="admin-login">
<form method="post" action="/admin/login/post" class="login-box">
    <h1>🎄 Админка</h1>
    <?php if (!empty($error)): ?>
        <p class="login-error"><?= e($error) ?></p>
    <?php endif; ?>
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
    <label>Логин <input type="text" name="login" required autofocus></label>
    <label>Пароль <input type="password" name="password" required></label>
    <button type="submit">Войти</button>
</form>
</body>
</html>