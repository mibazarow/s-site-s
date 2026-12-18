<?php
/**
 * Низ страницы: подвал + подключение скриптов.
 * Чтобы поменять низ сайта — правь этот файл.
 */
?>
<footer class="site-footer">
    <div class="container">
        <p>&copy; <?= date('Y') ?> <?= e(\Kernel\Core\Settings::get('site_name', 'Ёлочный дворик')) ?> — мастерская новогодних игрушек. <?= e(\Kernel\Core\Settings::get('phone', '')) ?></p>
    </div>
</footer>
<script src="/assets/js/main.min.js"></script>
</body>
</html>