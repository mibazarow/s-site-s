<?php
declare(strict_types=1);

/**
 * Cron: регенерация sitemap.xml (SPEC п.4.10).
 * Запускается планировщиком хостинга: php /путь/cron/sitemap.php
 */

require dirname(__DIR__, 2) . '/kernel/bootstrap.php';

try {
    $file = \Kernel\Modules\Content\Services\Seo::generateSitemap();
    echo 'Sitemap обновлён: ' . $file . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Ошибка sitemap: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}