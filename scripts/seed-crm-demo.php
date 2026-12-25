<?php
declare(strict_types=1);

/**
 * Демо-наполнение CRM (для стенда/демо): сказочные персонажи вместо имён,
 * заведомо фейковые контакты — телефоны и индексы ровно 13-циферные (в реальности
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

use Kernel\Modules\Main\Database\Database;

mt_srand(1313); // детерминированность демо-набора

$pdo = Database::getConnection();

$exists = (int)$pdo->query("SELECT COUNT(*) FROM customers_accounts WHERE email LIKE '%@fairytale.invalid'")->fetchColumn();
if ($exists > 0) {
    echo "Демо-клиенты уже есть — запуск отменён (чтобы не дублировать).\n";
    exit(1);
}

$products = $pdo->query('SELECT id, name, price FROM catalog_products WHERE is_active = 1 ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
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
    $local = (string)preg_replace('/[^a-z0-9]+/', '.', \Kernel\Modules\Main\Text\Slug::make($name));
    return trim($local, '.') . '.' . $i . '@fairytale.invalid';
};

$maxOrderId = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) FROM sales_orders')->fetchColumn();
$seq = 0;
$posCounters = [];

$customerStmt = $pdo->prepare('INSERT INTO customers_accounts (email, password_hash, name, phone, created_at) VALUES (?, ?, ?, ?, ?)');
$addressStmt = $pdo->prepare('INSERT INTO crm_addresses (customer_id, recipient, phone, city, street, postal_code, is_default) VALUES (?, ?, ?, ?, ?, ?, ?)');
$noteStmt = $pdo->prepare('INSERT INTO crm_notes (customer_id, author_id, text, created_at) VALUES (?, 1, ?, ?)');
$consentStmt = $pdo->prepare('INSERT INTO customers_consents (customer_id, order_id, kind, ip, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?)');
$orderStmt = $pdo->prepare(
    'INSERT INTO sales_orders (id, number, created_at, customer_id, customer_name, phone, email, address, delivery_method, delivery_price, comment, total, status, pos)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$itemStmt = $pdo->prepare('INSERT INTO sales_order_items (order_id, product_id, name_snapshot, price_snapshot, qty) VALUES (?, ?, ?, ?, ?)');

$pdo->beginTransaction();
try {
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
        $customerStmt->execute([$email, password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT), $name, $phone, $createdAt]);
        $customerId = (int)$pdo->lastInsertId();
        $customerCount++;

        // Адресная книга: 1–2 адреса
        $addrCount = mt_rand(1, 2);
        for ($a = 0; $a < $addrCount; $a++) {
            $addressStmt->execute([
                $customerId, $name, $phone,
                $cities[mt_rand(0, count($cities) - 1)],
                $streets[mt_rand(0, count($streets) - 1)],
                $fakePostal(), $a === 0 ? 1 : 0,
            ]);
        }

        // Заметки: у каждого второго
        if ($i % 2 === 0) {
            $noteCount = mt_rand(1, 2);
            for ($n = 0; $n < $noteCount; $n++) {
                $noteStmt->execute([$customerId, $noteTexts[mt_rand(0, count($noteTexts) - 1)], date('Y-m-d H:i:s', time() - mt_rand(1, 60) * 86400)]);
            }
        }

        // Согласие на регистрацию
        $consentStmt->execute([$customerId, null, 'registration', $fakeIp(), 'Mozilla/5.0 (Fairytale Demo)', $createdAt]);

        $lastOrderDaysAgo = $fresh ? mt_rand(1, 25) : mt_rand(100, 170);
        for ($o = 0; $o < $ordersWanted; $o++) {
            // последние заказы — по профилю, ранние — старше
            $daysAgo = $lastOrderDaysAgo + ($ordersWanted - 1 - $o) * mt_rand(20, 60);
            $orderTs = max($accountTs, time() - $daysAgo * 86400);
            $orderTs = min($orderTs, time() - 3600);
            $createdAt = date('Y-m-d H:i:s', $orderTs);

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

            $orderStmt->execute([
                $orderId, $number, $createdAt, $customerId, $name, $phone, $email,
                $cities[0] . ', ' . $streets[0], 'courier', 300, '', $total, $status, $posCounters[$status] * 10,
            ]);
            foreach ($items as $item) {
                $itemStmt->execute([
                    $orderId, (int)$item['product']['id'], $item['product']['name'], $item['product']['price'], $item['qty'],
                ]);
            }
            // Согласие на оформление
            $consentStmt->execute([$customerId, $orderId, 'checkout', $fakeIp(), 'Mozilla/5.0 (Fairytale Demo)', $createdAt]);
            $orderCount++;
        }
    }

    // ---------- Теги ----------
    $tagIds = [];
    $tagStmt = $pdo->prepare('INSERT INTO crm_tags (name, slug) VALUES (?, ?)');
    foreach ($tagNames as $tagName) {
        $tagStmt->execute([$tagName, \Kernel\Modules\Main\Text\Slug::make($tagName)]);
        $tagIds[$tagName] = (int)$pdo->lastInsertId();
    }
    $linkStmt = $pdo->prepare('INSERT INTO crm_tag_link (customer_id, tag_id) VALUES (?, ?)');
    $customerIds = array_map('intval', $pdo->query("SELECT id FROM customers_accounts WHERE email LIKE '%@fairytale.invalid' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN));
    foreach ($customerIds as $idx => $customerId) {
        if ($idx % 3 === 0) {
            $linkStmt->execute([(int)$customerId, $tagIds['Постоянный клиент']]);
        }
        if ($idx % 5 === 0) {
            $linkStmt->execute([(int)$customerId, $tagIds['Подарочный']]);
        }
        if ($idx % 7 === 0) {
            $linkStmt->execute([(int)$customerId, $tagIds['Корпоративный']]);
        }
        if (in_array($idx, [17, 18], true)) {
            $linkStmt->execute([(int)$customerId, $tagIds['VIP']]);
        }
    }

    // ---------- Задачи (часть просроченных, часть будущих, одна выполненная) ----------
    $taskStmt = $pdo->prepare('INSERT INTO crm_tasks (customer_id, order_id, text, due_at, done_at, created_by, created_at) VALUES (?, ?, ?, ?, ?, 1, ?)');
    $openOrders = $pdo->query("SELECT id, customer_id FROM sales_orders WHERE status IN ('new','collecting','shipped') ORDER BY id DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($openOrders as $idx => $o) {
        $due = $idx < 2
            ? date('Y-m-d H:i:s', time() - mt_rand(1, 5) * 86400)
            : date('Y-m-d H:i:s', time() + mt_rand(1, 10) * 86400);
        $done = $idx === 5 ? date('Y-m-d H:i:s', time() - mt_rand(1, 3) * 86400) : null;
        $taskStmt->execute([
            (int)$o['customer_id'], (int)$o['id'], $taskTexts[$idx % count($taskTexts)], $due, $done,
            date('Y-m-d H:i:s', time() - mt_rand(1, 10) * 86400),
        ]);
    }

    $pdo->commit();
} catch (Throwable $ex) {
    $pdo->rollBack();
    fwrite(STDERR, 'Ошибка: ' . $ex->getMessage() . "\n");
    exit(1);
}

echo "Готово: клиентов $customerCount, заказов $orderCount (последний id " . (int)$pdo->query('SELECT MAX(id) FROM sales_orders')->fetchColumn() . ")\n";
