<?php
/**
 * Низ страницы: подвал + подключение скриптов.
 * Категории и страницы берутся из $menu (см. layout.php); контакты — из настроек.
 */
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
                <a class="logo" href="/">
                    <span class="logo-mark" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.5 5.5h-2.2l3.2 5h-2.3L17 17H7l2.8-4.5H7.5l3.2-5H8.5L12 2z"/><path d="M12 17v4"/></svg>
                    </span>
                    <?= e($siteName) ?>
                </a>
                <p>Мастерская праздничного декора: ёлочные игрушки, гирлянды, искусственные ёлки и интерьерный декор. Собираем новогоднее настроение вручную и с душой.</p>
                <div class="footer-soc">
                    <a href="#" aria-label="ВКонтакте" title="ВКонтакте">VK</a>
                    <a href="#" aria-label="Telegram" title="Telegram">TG</a>
                    <a href="#" aria-label="YouTube" title="YouTube">YT</a>
                </div>
            </div>

            <div>
                <h4>Магазин</h4>
                <ul>
                    <?php foreach ($cats as $item): ?>
                        <li><a href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a></li>
                    <?php endforeach; ?>
                    <li><a href="/korzina">Корзина</a></li>
                    <li><a href="/stati">Журнал</a></li>
                </ul>
            </div>

            <div>
                <h4>Покупателям</h4>
                <ul>
                    <?php foreach ($pages as $item): ?>
                        <li><a href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a></li>
                    <?php endforeach; ?>
                    <li><a href="<?= \Kernel\Modules\Main\Auth\Auth::isCustomer() ? '/account' : '/login' ?>">Личный кабинет</a></li>
                </ul>
            </div>

            <div>
                <h4>Контакты</h4>
                <div class="footer-contacts">
                    <?php if ($phone !== ''): ?>
                        <div><span class="ico">☎</span><a href="tel:<?= e(preg_replace('/\D+/', '', $phone)) ?>"><?= e($phone) ?></a></div>
                    <?php endif; ?>
                    <?php if ($email !== ''): ?><div><span class="ico">✉</span><span><?= e($email) ?></span></div><?php endif; ?>
                    <?php if ($address !== ''): ?><div><span class="ico">📍</span><span><?= e($address) ?></span></div><?php endif; ?>
                    <div><span class="ico">🕑</span><span>Ежедневно 10:00–20:00</span></div>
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
<script src="/assets/js/main.min.js"></script>
</body>
</html>