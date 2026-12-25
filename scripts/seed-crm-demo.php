<?php
declare(strict_types=1);

/**
 * Демо-наполнение CRM (для стенда/демо): сказочные персонажи вместо имён,
 * заведомо фейковые контакты: телефоны и индексы ровно 13-циферные (в реальности
 * таких нет), email на зарезервированном домене .invalid.
 * Ничего реального: все имена — персонажи фольклора, все контакты выдуманы.
 *
 * Идемпотентность: при повторном запуске отказывается (метка — аккаунты @fairytale.invalid).
 * Запуск: php scripts/seed-crm-demo.php (после установки или на стенде).
 * Данные детерминированы (mt_srand), всё в одной транзакции.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/kernel/bootstrap.php';

use Kernel\Modules\Main\Database\Model;
use Kernel\Modules\Main\Database\Query;
use Kernel\Modules\Main\Text\Slug;

mt_srand(1313); // детерминированность демо-набора

$exists = Query::table('customers_accounts')->where('email', 'LIKE', '%@fairytale.invalid')->count();
if ($exists > 0) {
    echo "Демо-клиенты уже есть — запуск отменён (чтобы не дублировать).\n";
    exit(1);
}

$products = Query::table('catalog_products')
    ->select(['id', 'name', 'price'])
    ->where('is_active', 1)
    ->orderBy('id')
    ->get();
if ($products === []) {
    echo "В каталоге нет активных товаров — демо-заказы не создам.\n";
    exit(1);
}
// Пулы товаров: обычные заказы — недорогие позиции, VIP — с более дорогими
$poolNormal = array_values(array_filter($products, static fn(array $p): bool => (float)$p['price'] <= 10000));
$poolVip = array_values(array_filter($products, static fn(array $p): bool => (float)$p['price'] <= 20000));
if ($poolNormal === [] || $poolVip === []) {
    echo "Не хватает товаров нужного ценового диапазона.\n";
    exit(1);
}

// Собирает состав заказа суммой примерно target: позиции по одной, пока сумма не достигнет цели
$makeItems = static function (int $targetMin, int $targetMax, array $pool): array {
    $target = mt_rand($targetMin, $targetMax);
    $items = [];
    $sum = 0.0;
    do {
        $p = $pool[mt_rand(0, count($pool) - 1)];
        $items[] = ['product' => $p, 'qty' => 1];
        $sum += (float)$p['price'];
    } while ($sum < $target && count($items) < 5);
    return $items;
};

// ---------- Справочники выдуманных данных ----------
$people = [
    'Елена Прекрасная', 'Змей Горыныч', 'Баба-Яга', 'Иванушка-дурачок', 'Кощей Бессмертный',
    'Алёнушка', 'Василиса Премудрая', 'Илья Муромец', 'Добрыня Никитич', 'Алёша Попович',
    'Царевна-Лебедь', 'Соловей-Разбойник', 'Кот Баюн', 'Финист Ясен Сокол', 'Марья Искусница',
    'Елена Красивая', 'Снегурочка', 'Дед Мороз', 'Снеговик-Потапыч', 'Колобок',
    'Маша', 'Медведь', 'Лиса Патрикеевна', 'Волк',
];
// Профиль сегмента на каждого персонажа: [число заказов, последние заказы свежие?]
// 0 заказов — «без заказов»; 1 свежий — «новый»; 1 старый — «разовый»;
// 2+ свежие — «постоянный»; 2+ старые — «уснувший»; большие baskets — «VIP».
$profiles = [
    [0, false], [0, false], [0, false], [0, false],                 // без заказов
    [1, true], [1, true],                                           // новые
    [1, false], [1, false], [1, false],                             // разовые
    [2, true], [3, true], [2, true], [4, true], [3, true],          // постоянные
    [3, false], [2, false], [4, false],                             // уснувшие
    [4, true], [5, true],                                           // VIP
    [1, true], [2, true], [3, true], [1, false], [2, false],        // смешанные
];
$cities = ['Тридевятое царство', 'Горыныч', 'Лукоморье', 'Девятый вал', 'Сказочный', 'Еловый', 'Новогодний', 'Зимний'];
$streets = [
    'ул. Сказочная, д. 13, кв. 13', 'ул. Еловая, д. 13', 'пер. Волшебный, д. 7, кв. 13',
    'ул. Змеиная, д. 13, стр. 2', 'б-р Новогодний, д. 13', 'ул. Лукоморская, д. 13, кв. 7',
];
$noteTexts = [
    'Звонил, подтвердил адрес доставки.',
    'Подарок на Новый год — упаковать отдельно.',
    'Ждёт предоплату, перезвонить на этой неделе.',
    'Просил доставку после 18:00.',
    'Оставил отзыв о праздничной упаковке.',
    'Хочет повторить прошлый набор игрушек.',
];
$taskTexts = ['Перезвонить по заказу', 'Проверить оплату', 'Согласовать доставку', 'Уточнить пожелания по упаковке'];
$tagNames = ['Постоянный клиент', 'Корпоративный', 'Подарочный', 'Проблемный заказ', 'VIP'];

$fakePhone = static function (): string {
    $digits = '9';
    for ($i = 0; $i < 12; $i++) {
        $digits .= (string)mt_rand(0, 9);
    }
    return $digits; // ровно 13 цифр
};
$fakePostal = static function (): string {
    $digits = '';
    for ($i = 0; $i < 13; $i++) {
        $digits .= (string)mt_rand(0, 9);
    }
    return $digits; // ровно 13 цифр
};
$fakeIp = static function (): string {
    return '10.' . mt_rand(0, 255) . '.' . mt_rand(0, 255) . '.' . mt_rand(1, 254);
};
$fakeEmail = static function (string $name, int $i): string {
    $local = (string)preg_replace('/[^a-z0-9]+/', '.', Slug::make($name));
    return trim($local, '.') . '.' . $i . '@fairytale.invalid';
};

$maxOrderId = (int)(Query::table('sales_orders')->selectMax('id', 'max_id')->first()['max_id'] ?? 0);
$seq = 0;
$posCounters = [];

try {
    [$customerCount, $orderCount] = Model::transaction(static function () use (
        $people, $profiles, $cities, $streets, $noteTexts, $taskTexts, $tagNames,
        $poolNormal, $poolVip, $makeItems, $fakePhone, $fakePostal, $fakeIp, $fakeEmail,
        $maxOrderId, &$seq, &$posCounters
    ): array {
        $customerCount = 0;
        $orderCount = 0;

        foreach ($people as $i => $name) {
            [$ordersWanted, $fresh] = $profiles[$i] ?? [1, true];
            $vip = in_array($i, [17, 18], true);

            // Старые профили — аккаунты давние (иначе «уснувшие» не получатся)
            $accountDaysAgo = $fresh ? mt_rand(30, 200) : mt_rand(200, 360);
            $createdAt = date('Y-m-d H:i:s', time() - $accountDaysAgo * 86400);
            $accountTs = strtotime($createdAt);

            $email = $fakeEmail($name, $i + 1);
            $phone = $fakePhone();
            $customerId = Query::table('customers_accounts')->insert([
                'email' => $email,
                'password_hash' => password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT),
                'name' => $name,
                'phone' => $phone,
                'created_at' => $createdAt,
            ]);
            $customerCount++;

            // Адресная книга: 1–2 адреса
            $addrCount = mt_rand(1, 2);
            for ($a = 0; $a < $addrCount; $a++) {
                Query::table('crm_addresses')->insert([
                    'customer_id' => $customerId,
                    'recipient' => $name,
                    'phone' => $phone,
                    'city' => $cities[mt_rand(0, count($cities) - 1)],
                    'street' => $streets[mt_rand(0, count($streets) - 1)],
                    'postal_code' => $fakePostal(),
                    'is_default' => $a === 0 ? 1 : 0,
                ]);
            }

            // Заметки: у каждого второго
            if ($i % 2 === 0) {
                $noteCount = mt_rand(1, 2);
                for ($n = 0; $n < $noteCount; $n++) {
                    Query::table('crm_notes')->insert([
                        'customer_id' => $customerId,
                        'author_id' => 1,
                        'text' => $noteTexts[mt_rand(0, count($noteTexts) - 1)],
                        'created_at' => date('Y-m-d H:i:s', time() - mt_rand(1, 60) * 86400),
                    ]);
                }
            }

            // Согласие на регистрацию
            Query::table('customers_consents')->insert([
                'customer_id' => $customerId,
                'order_id' => null,
                'kind' => 'registration',
                'ip' => $fakeIp(),
                'user_agent' => 'Mozilla/5.0 (Fairytale Demo)',
                'created_at' => $createdAt,
            ]);

            $lastOrderDaysAgo = $fresh ? mt_rand(1, 25) : mt_rand(100, 170);
            for ($o = 0; $o < $ordersWanted; $o++) {
                // последние заказы — по профилю, ранние — старше
                $daysAgo = $lastOrderDaysAgo + ($ordersWanted - 1 - $o) * mt_rand(20, 60);
                $orderTs = max($accountTs, time() - $daysAgo * 86400);
                $orderTs = min($orderTs, time() - 3600);
                $orderCreatedAt = date('Y-m-d H:i:s', $orderTs);

                // Состав: сумма заказа в реалистичном диапазоне (обычные 1,5–7 тыс., VIP 9–14 тыс. за заказ)
                $items = $makeItems($vip ? 9000 : 1500, $vip ? 14000 : 7000, $vip ? $poolVip : $poolNormal);
                $total = 300.0; // доставка
                foreach ($items as $item) {
                    $total += (float)$item['product']['price'] * $item['qty'];
                }

                // Статус: последний свежий заказ — в воронке, остальные — доставленные/отменённые
                if ($fresh && $o === $ordersWanted - 1) {
                    $status = ['new', 'collecting', 'shipped'][mt_rand(0, 2)];
                } elseif ($ordersWanted >= 2 && mt_rand(0, 9) === 0) {
                    $status = 'cancelled';
                } else {
                    $status = 'delivered';
                }

                $seq++;
                $orderId = $maxOrderId + $seq;
                $number = sprintf('ЕЛ-%06d', $orderId);
                $posCounters[$status] = ($posCounters[$status] ?? 0) + 1;

                Query::table('sales_orders')->insert([
                    'id' => $orderId,
                    'number' => $number,
                    'created_at' => $orderCreatedAt,
                    'customer_id' => $customerId,
                    'customer_name' => $name,
                    'phone' => $phone,
                    'email' => $email,
                    'address' => $cities[0] . ', ' . $streets[0],
                    'delivery_method' => 'courier',
                    'delivery_price' => 300,
                    'comment' => '',
                    'total' => $total,
                    'status' => $status,
                    'pos' => $posCounters[$status] * 10,
                ]);
                foreach ($items as $item) {
                    Query::table('sales_order_items')->insert([
                        'order_id' => $orderId,
                        'product_id' => (int)$item['product']['id'],
                        'name_snapshot' => $item['product']['name'],
                        'price_snapshot' => $item['product']['price'],
                        'qty' => $item['qty'],
                    ]);
                }
                // Согласие на оформление
                Query::table('customers_consents')->insert([
                    'customer_id' => $customerId,
                    'order_id' => $orderId,
                    'kind' => 'checkout',
                    'ip' => $fakeIp(),
                    'user_agent' => 'Mozilla/5.0 (Fairytale Demo)',
                    'created_at' => $orderCreatedAt,
                ]);
                $orderCount++;
            }
        }

        // ---------- Теги ----------
        $tagIds = [];
        foreach ($tagNames as $tagName) {
            $tagIds[$tagName] = Query::table('crm_tags')->insert([
                'name' => $tagName,
                'slug' => Slug::make($tagName),
            ]);
        }
        $customerIds = array_map('intval', Query::table('customers_accounts')
            ->where('email', 'LIKE', '%@fairytale.invalid')
            ->orderBy('id')
            ->pluck('id'));
        foreach ($customerIds as $idx => $customerId) {
            if ($idx % 3 === 0) {
                Query::table('crm_tag_link')->insert(['customer_id' => (int)$customerId, 'tag_id' => $tagIds['Постоянный клиент']]);
            }
            if ($idx % 5 === 0) {
                Query::table('crm_tag_link')->insert(['customer_id' => (int)$customerId, 'tag_id' => $tagIds['Подарочный']]);
            }
            if ($idx % 7 === 0) {
                Query::table('crm_tag_link')->insert(['customer_id' => (int)$customerId, 'tag_id' => $tagIds['Корпоративный']]);
            }
            if (in_array($idx, [17, 18], true)) {
                Query::table('crm_tag_link')->insert(['customer_id' => (int)$customerId, 'tag_id' => $tagIds['VIP']]);
            }
        }

        // ---------- Задачи (часть просроченных, часть будущих, одна выполненная) ----------
        $openOrders = Query::table('sales_orders')
            ->select(['id', 'customer_id'])
            ->whereIn('status', ['new', 'collecting', 'shipped'])
            ->orderBy('id', 'DESC')
            ->limit(6)
            ->get();
        foreach ($openOrders as $idx => $o) {
            $due = $idx < 2
                ? date('Y-m-d H:i:s', time() - mt_rand(1, 5) * 86400)
                : date('Y-m-d H:i:s', time() + mt_rand(1, 10) * 86400);
            $done = $idx === 5 ? date('Y-m-d H:i:s', time() - mt_rand(1, 3) * 86400) : null;
            Query::table('crm_tasks')->insert([
                'customer_id' => (int)$o['customer_id'],
                'order_id' => (int)$o['id'],
                'text' => $taskTexts[$idx % count($taskTexts)],
                'due_at' => $due,
                'done_at' => $done,
                'created_by' => 1,
                'created_at' => date('Y-m-d H:i:s', time() - mt_rand(1, 10) * 86400),
            ]);
        }

        return [$customerCount, $orderCount];
    });
} catch (Throwable $ex) {
    fwrite(STDERR, 'Ошибка: ' . $ex->getMessage() . "\n");
    exit(1);
}

$lastOrderId = (int)(Query::table('sales_orders')->selectMax('id', 'max_id')->first()['max_id'] ?? 0);
echo "Готово: клиентов $customerCount, заказов $orderCount (последний id {$lastOrderId})\n";
