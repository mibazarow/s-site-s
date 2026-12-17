<?php
/**
 * Веб-установщик: требования → БД → схема → админ + демо → готово.
 * Запускается до появления config.php; после установки блокируется lock-файлом.
 */

session_start();

$installDir = dirname(realpath(__FILE__));
$root = dirname($installDir);
$configFile = $root . '/config/config.php';
$lockFile = $installDir . '/lock';

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

if (is_file($lockFile) || is_file($configFile)) {
    http_response_code(403);
    exit('Система уже установлена. Для переустановки удалите install/lock и config/config.php.');
}

$step = (int)($_REQUEST['step'] ?? 1);
$errors = [];
$info = '';

// ---- Шаг 2: подключение к БД + применение схемы ----
if ($step === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim($_POST['db_host'] ?? 'localhost');
    $name = trim($_POST['db_name'] ?? '');
    $user = trim($_POST['db_user'] ?? '');
    $pass = (string)($_POST['db_pass'] ?? '');

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->exec(file_get_contents($installDir . '/schema.sql'));
        $_SESSION['install_db'] = compact('host', 'name', 'user', 'pass');
        header('Location: ?step=3');
        exit;
    } catch (PDOException $ex) {
        $errors[] = 'Не удалось подключиться или применить схему: ' . $ex->getMessage();
    }
}

// ---- Шаг 3: админ, настройки, конфиг, демо-данные ----
if ($step === 3 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = $_SESSION['install_db'] ?? null;
    if (!$db) {
        header('Location: ?step=2');
        exit;
    }

    $login = trim($_POST['admin_login'] ?? '');
    $pass = (string)($_POST['admin_pass'] ?? '');
    $siteName = trim($_POST['site_name'] ?? 'Ёлочный дворик');
    $email = trim($_POST['site_email'] ?? '');

    if ($login === '' || strlen($pass) < 6) {
        $errors[] = 'Логин обязателен, пароль — минимум 6 символов.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Укажите корректный email продавца.';
    }

    if (!$errors) {
        try {
            $pdo = new PDO("mysql:host={$db['host']};dbname={$db['name']};charset=utf8mb4", $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);

            // Конфиг (секреты — только здесь, вне git)
            if (!is_dir($root . '/config')) {
                mkdir($root . '/config', 0775, true);
            }
            $cfg = var_export([
                'db' => $db,
                'debug' => false,
            ], true);
            if (file_put_contents($configFile, "<?php\nreturn $cfg;\n") === false) {
                throw new RuntimeException('Не удалось записать config/config.php — проверьте права на запись в каталог config/');
            }

            // Админ
            $stmt = $pdo->prepare('INSERT INTO users (login, password_hash, role) VALUES (?, ?, "admin")');
            $stmt->execute([$login, password_hash($pass, PASSWORD_DEFAULT)]);

            // Настройки сайта
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $hostHeader = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $settings = [
                'site_name' => $siteName,
                'site_email' => $email,
                'site_url' => $scheme . '://' . $hostHeader,
                'delivery_price' => '300',
                'delivery_method' => 'courier',
                'accent_color' => '#2e7d32',
                'phone' => '+7 (900) 000-00-00',
                'address' => 'г. Москва, ул. Новогодняя, 1',
            ];
            $stmt = $pdo->prepare('INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
            foreach ($settings as $key => $value) {
                $stmt->execute([$key, $value]);
            }

            // Демо-ёлка
            if (!empty($_POST['load_demo'])) {
                $pdo->exec(file_get_contents($installDir . '/demo-data.sql'));
            }

            // Пункты меню: сид из веток первого уровня и страниц (SPEC п.4.5)
            if ((int)$pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn() === 0) {
                $pdo->exec("INSERT INTO menu_items (title, type, slug, url, sort, is_active)
                    SELECT name, 'category', slug, NULL, sort, is_active FROM categories WHERE parent_id IS NOT NULL");
                $pdo->exec("INSERT INTO menu_items (title, type, slug, url, sort, is_active)
                    SELECT title, 'page', slug, NULL, sort + 1000, is_visible FROM pages");
            }

            // robots.txt с доменом (не критично — не блокируем установку)
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $hostHeader = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $robots = "User-agent: *\nAllow: /\nDisallow: /admin\nSitemap: $scheme://$hostHeader/sitemap.xml\n";
            @file_put_contents($root . '/public/robots.txt', $robots);

            // Блокировка установщика (критично: без lock установщик reste доступен)
            if (file_put_contents($lockFile, 'installed at ' . date('c')) === false) {
                throw new RuntimeException('Не удалось записать install/lock — проверьте права на запись в каталог install/');
            }

            $info = 'Установка завершена.';
            $step = 4;
        } catch (Throwable $ex) {
            $errors[] = 'Ошибка установки: ' . $ex->getMessage();
        }
    }
}

// ---- Шаг 1: проверка требований ----
$checks = [
    'PHP 8.5+' => version_compare(PHP_VERSION, '8.5.0', '>='),
    'pdo_mysql' => extension_loaded('pdo_mysql'),
    'gd' => extension_loaded('gd'),
    'mbstring' => extension_loaded('mbstring'),
    'curl' => extension_loaded('curl'),
    'zip' => extension_loaded('zip'),
    'intl' => extension_loaded('intl'),
    'openssl' => extension_loaded('openssl'),
    'json' => extension_loaded('json'),
    'fileinfo' => extension_loaded('fileinfo'),
    'config/ writable' => is_dir($root . '/config') ? is_writable($root . '/config') : is_writable($root),
    'storage/ writable' => is_writable($root . '/storage'),
];
$requirementsOk = !in_array(false, $checks, true);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Установка — Ёлочный дворик</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 640px; margin: 40px auto; padding: 0 20px; color: #222; }
        table { border-collapse: collapse; width: 100%; }
        td, th { border-bottom: 1px solid #ddd; padding: 6px 8px; text-align: left; }
        .ok { color: #2e7d32; } .fail { color: #c62828; }
        .error { background: #fdecea; border: 1px solid #c62828; padding: 10px; border-radius: 6px; }
        input[type=text], input[type=password], input[type=email] { width: 100%; padding: 8px; margin: 4px 0 12px; box-sizing: border-box; }
        button { background: #2e7d32; color: #fff; border: 0; padding: 10px 24px; border-radius: 6px; cursor: pointer; }
        label { font-weight: 600; }
    </style>
</head>
<body>
<h1>Ёлочный дворик — установка</h1>

<?php foreach ($errors as $error): ?>
    <p class="error"><?= e($error) ?></p>
<?php endforeach; ?>

<?php if ($step === 1): ?>
    <h2>Шаг 1. Проверка требований</h2>
    <table>
        <?php foreach ($checks as $name => $ok): ?>
            <tr>
                <td><?= e($name) ?></td>
                <td class="<?= $ok ? 'ok' : 'fail' ?>"><?= $ok ? '✓' : '✗' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php if ($requirementsOk): ?>
        <p><a href="?step=2"><button>Все требования выполнены — далее</button></a></p>
    <?php else: ?>
        <p class="error">Устраните недостающие требования и обновите страницу.</p>
    <?php endif; ?>

<?php elseif ($step === 2): ?>
    <h2>Шаг 2. База данных</h2>
    <form method="post" action="?step=2">
        <label>Хост <input type="text" name="db_host" value="localhost" required></label>
        <label>Имя базы <input type="text" name="db_name" required></label>
        <label>Пользователь <input type="text" name="db_user" required></label>
        <label>Пароль <input type="password" name="db_pass"></label>
        <button type="submit">Подключить и создать таблицы</button>
    </form>

<?php elseif ($step === 3): ?>
    <h2>Шаг 3. Администратор и сайт</h2>
    <form method="post" action="?step=3">
        <label>Название сайта <input type="text" name="site_name" value="Ёлочный дворик" required></label>
        <label>Email продавца <input type="email" name="site_email" required></label>
        <label>Логин админа <input type="text" name="admin_login" value="admin" required></label>
        <label>Пароль админа (мин. 6) <input type="password" name="admin_pass" required></label>
        <label><input type="checkbox" name="load_demo" value="1" checked> Загрузить демо-ёлку (30 игрушек)</label>
        <button type="submit">Установить</button>
    </form>

<?php elseif ($step === 4): ?>
    <h2 class="ok">Готово!</h2>
    <p>Система установлена. <a href="/">Перейти на сайт</a></p>
    <p>Папка установщика заблокирована. Админка: <code>/admin</code> (появится со следующим этапом разработки).</p>
<?php endif; ?>

</body>
</html>