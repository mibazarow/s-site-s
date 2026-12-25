<?php
declare(strict_types=1);

/**
 * CLI: полное выключение tagged-кеша (memcached flush_all) — например,
 * после восстановления из бэкапа. Usage: php scripts/cache-flush.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/kernel/bootstrap.php';

use Kernel\Modules\Main\Caching\Cache;

if (!APP_INSTALLED) {
    echo "Система не установлена — кеша нет.\n";
    exit(1);
}

if (Cache::flushCache()) {
    echo "Кеш выключен (flush_all).\n";
} else {
    echo "memcached недоступен — выключать нечего.\n";
    exit(1);
}