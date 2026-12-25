<?php
/**
 * Низ страницы: подвал + подключение скриптов.
 * Категории и страницы берутся из $menu (см. layout.php); контакты из настроек.
 */
require_once __DIR__ . '/icons.php';
$menuItems = $menu ?? [];
$cats  = array_values(array_filter($menuItems, static fn($i) => str_starts_with($i['url'], '/kategoriya/')));
$pages = array_values(array_filter($menuItems, static fn($i) => str_starts_with($i['url'], '/stranica/')));
$siteName = \Kernel\Modules\Main\Settings\Settings::getSetting('site_name', 'Ёлочный дворик');
$phone = \Kernel\Modules\Main\Settings\Settings::getSetting('phone', '');
$email = \Kernel\Modules\Main\Settings\Settings::getSetting('site_email', '');
$address = \Kernel\Modules\Main\Settings\Settings::getSetting('address', '');
?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a class="logo" href="/" aria-label="<?= e($siteName) ?>, на главную">
                    <span class="logo-mark" aria-hidden="true"><?= theme_icon('tree', 'icon--md') ?></span>
                    <span class="logo-text"><?= e($siteName) ?></span>
                </a>
                <p>Мастерская праздничного декора: ёлочные игрушки, гирлянды, искусственные ёлки и интерьерный декор. Собираем новогоднее настроение вручную.</p>
                <div class="footer-soc">
                    <a href="#" aria-label="ВКонтакте">VK</a>
                    <a href="#" aria-label="Telegram">TG</a>
                    <a href="#" aria-label="YouTube">YT</a>
                </div>
            </div>

            <div class="footer-col">
                <h2>Магазин</h2>
                <ul>
                    <?php foreach ($cats as $item): ?>
                        <li><a href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a></li>
                    <?php endforeach; ?>
                    <li><a href="/korzina">Корзина</a></li>
                    <li><a href="/stati">Журнал</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h2>Покупателям</h2>
                <ul>
                    <?php foreach ($pages as $item): ?>
                        <li><a href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a></li>
                    <?php endforeach; ?>
                    <li><a href="<?= \Kernel\Modules\Main\Auth\Auth::isCustomer() ? '/account' : '/login' ?>">Личный кабинет</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h2>Контакты</h2>
                <div class="footer-contacts">
                    <?php if ($phone !== ''): ?>
                        <div><span class="ico"><?= theme_icon('phone', 'icon--sm') ?></span><a href="tel:<?= e(preg_replace('/\D+/', '', $phone)) ?>"><?= e($phone) ?></a></div>
                    <?php endif; ?>
                    <?php if ($email !== ''): ?><div><span class="ico"><?= theme_icon('mail', 'icon--sm') ?></span><span><?= e($email) ?></span></div><?php endif; ?>
                    <?php if ($address !== ''): ?><div><span class="ico"><?= theme_icon('pin', 'icon--sm') ?></span><span><?= e($address) ?></span></div><?php endif; ?>
                    <div><span class="ico"><?= theme_icon('clock', 'icon--sm') ?></span><span>Ежедневно с 10:00 до 20:00</span></div>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= e($siteName) ?>. Мастерская новогодних игрушек.</span>
            <span class="footer-pay">
                <span>Visa</span><span>MasterCard</span><span>Мир</span><span>SBP</span>
            </span>
        </div>
    </div>
</footer>
<?php $mainJsFile = APP_ROOT . '/public/assets/js/main.min.js'; ?>
<script src="/assets/js/main.min.js?v=<?= (int)(is_file($mainJsFile) ? filemtime($mainJsFile) : 0) ?>"></script>
</body>
</html>
