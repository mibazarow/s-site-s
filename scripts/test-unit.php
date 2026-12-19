<?php
/**
 * Юнит-проверки хелперов и констант статусов: php scripts/test-unit.php
 */
require __DIR__ . '/../kernel/bootstrap.php';

$fail = 0;
$assert = static function (bool $cond, string $name) use (&$fail): void {
    if ($cond) {
        echo "ok   $name\n";
    } else {
        echo "FAIL $name\n";
        $fail = 1;
    }
};

$assert(order_status('new') === 'Новый', 'order_status: new');
$assert(order_status('cancelled') === 'Отменён', 'order_status: cancelled');
$assert(order_status('zzz') === 'zzz', 'order_status: fallback к ключу');
$assert(\Kernel\Modules\Sales\Models\Order::STATUSES === \Kernel\Modules\Sales\Controllers\Admin\Orders::STATUSES, 'STATUSES: модель и контроллер совпадают');
$assert(count(\Kernel\Modules\Sales\Controllers\Admin\Orders::BADGES) === count(\Kernel\Modules\Sales\Models\Order::STATUSES), 'BADGES: по бейджу на статус');
$assert(translit('Ёлка') === 'elka', 'translit: ё -> e');
$assert(str_contains(money(1234.5), '1'), 'money: форматирует');

exit($fail);