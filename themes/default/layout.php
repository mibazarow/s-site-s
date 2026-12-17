<?php
/**
 * Layout темы: header + меню + контент + footer.
 */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($meta_title ?? Settings::get('site_name', 'Ёлочный дворик')) ?></title>
    <?php if (!empty($meta_description)): ?>
    <meta name="description" content="<?= e($meta_description) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>
<header class="site-header">
    <div class="container">
        <a class="logo" href="/"><?= e(Settings::get('site_name', 'Ёлочный дворик')) ?></a>
        <nav class="menu">
            <?php foreach (($menu ?? []) as $item): ?>
                <a href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>

<main class="container">
    <?= $content ?? '' ?>
</main>

<footer class="site-footer">
    <div class="container">
        <p>&copy; <?= date('Y') ?> <?= e(Settings::get('site_name', 'Ёлочный дворик')) ?></p>
    </div>
</footer>
<script src="/assets/js/main.min.js"></script>
</body>
</html>