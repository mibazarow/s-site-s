<?php
declare(strict_types=1);

/**
 * Веб-установщик: требования → БД → схема → админ + демо → готово.
 * Запускается до появления config.php и autoloader приложения: подключение к БД
 * здесь прямое PDO осознанно (ORM Main\Database ещё не знает параметров подключения).
 * После установки блокируется lock-файлом.
 */

$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $secure]);
ini_set('session.use_strict_mode', '1');
session_start();

$installDir = dirname(realpath(__FILE__));
$root = dirname($installDir);
$configFile = $root . '/config/config.php';
$lockFile = $installDir . '/lock';

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function installer_csrf(): string
{
    if (empty($_SESSION['install_csrf']) || !is_string($_SESSION['install_csrf'])) {
        $_SESSION['install_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['install_csrf'];
}

function installer_post_string(string $key, int $max = 255): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    return mb_substr(trim($value), 0, $max);
}

function installer_host(): string
{
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    return preg_match('/^[A-Za-z0-9.\-]+(?::\d{1,5})?$/', $host) === 1 ? strtolower($host) : 'localhost';
}

function installer_csrf_ok(): bool
{
    $token = $_POST['csrf'] ?? '';
    return is_string($token) && !empty($_SESSION['install_csrf']) && hash_equals($_SESSION['install_csrf'], $token);
}

if (is_file($lockFile) || is_file($configFile)) {
    http_response_code(403);
    exit('Система уже установлена. Для переустановки удалите install/lock и config/config.php.');
}

// Опасная конфигурация webroot на корень проекта открывает config/ и storage/ наружу.
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string)$_SERVER['DOCUMENT_ROOT']) : false;
if ($docRoot !== false && $docRoot === realpath($root)) {
    http_response_code(403);
    exit('Некорректный webroot: направьте корень сайта на каталог public/.');
}

$step = (int)($_REQUEST['step'] ?? 1);
$errors = [];
$info = '';

// ---- Шаг 2: подключение к БД + применение схемы ----
if ($step === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = installer_post_string('db_host', 255);
    $name = installer_post_string('db_name', 64);
    $user = installer_post_string('db_user', 100);
    $pass = is_string($_POST['db_pass'] ?? null) ? (string)$_POST['db_pass'] : '';

    if (!installer_csrf_ok()) {
        $errors[] = 'Сессия установки устарела. Обновите страницу и повторите.';
    }
    if ($host === '' || preg_match('/^[A-Za-z0-9._:\-\[\]]{1,255}$/', $host) !== 1) {
        $errors[] = 'Некорректный адрес сервера БД.';
    }
    if ($name === '' || preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $name) !== 1) {
        $errors[] = 'Некорректное имя базы данных.';
    }
    if ($user === '') {
        $errors[] = 'Укажите пользователя БД.';
    }

    if (!$errors) {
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
}

// ---- Шаг 3: админ, настройки, конфиг, демо-данные ----
if ($step === 3 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = $_SESSION['install_db'] ?? null;
    if (!$db) {
        header('Location: ?step=2');
        exit;
    }

    $login = installer_post_string('admin_login', 100);
    $pass = is_string($_POST['admin_pass'] ?? null) ? (string)$_POST['admin_pass'] : '';
    $siteName = installer_post_string('site_name', 255) ?: 'Ёлочный дворик';
    $email = installer_post_string('site_email', 255);

    if (!installer_csrf_ok()) {
        $errors[] = 'Сессия установки устарела. Обновите страницу и повторите.';
    }
    if ($login === '' || strlen($pass) < 10) {
        $errors[] = 'Логин обязателен, пароль — минимум 10 символов.';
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
                mkdir($root . '/config', 0770, true);
            }
            $cfg = var_export([
                'db' => $db,
                'debug' => false,
                'cache' => [
                    'enabled' => true,
                    'host' => '127.0.0.1',
                    'port' => 11211,
                ],
            ], true);
            if (file_put_contents($configFile, "<?php\nreturn $cfg;\n") === false) {
                throw new RuntimeException('Не удалось записать config/config.php — проверьте права на запись в каталог config/');
            }
            if (!chmod($configFile, 0640)) {
                error_log('[install] не удалось ограничить права на config/config.php');
            }

            // Админ
            $stmt = $pdo->prepare('INSERT INTO main_users (login, password_hash, role) VALUES (?, ?, "admin")');
            $stmt->execute([$login, password_hash($pass, PASSWORD_DEFAULT)]);

            // Настройки сайта
            $scheme = $secure ? 'https' : 'http';
            $hostHeader = installer_host();
            $settings = [
                'site_name' => $siteName,
                'site_email' => $email,
                'site_url' => $scheme . '://' . $hostHeader,
                'mail_enabled' => '0',
                'delivery_price' => '300',
                'delivery_method' => 'courier',
                'accent_color' => '#2e7d32',
                'phone' => '+7 (900) 000-00-00',
                'address' => 'г. Москва, ул. Новогодняя, 1',
            ];
            $stmt = $pdo->prepare('INSERT INTO main_settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
            foreach ($settings as $key => $value) {
                $stmt->execute([$key, $value]);
            }

            // Демо-ёлка
            if (!empty($_POST['load_demo'])) {
                $pdo->exec(file_get_contents($installDir . '/demo-data.sql'));
            }

            // robots.txt с доменом (не критично — не блокируем установку)
            $robots = "User-agent: *\nAllow: /\nDisallow: /admin\nSitemap: $scheme://$hostHeader/sitemap.xml\n";
            if (file_put_contents($root . '/public/robots.txt', $robots) === false) {
                error_log('[install] не удалось записать public/robots.txt');
            }

            // Блокировка установщика (критично: без lock установщик reste доступен)
            if (file_put_contents($lockFile, 'installed at ' . date('c')) === false) {
                throw new RuntimeException('Не удалось записать install/lock — проверьте права на запись в каталог install/');
            }

            session_regenerate_id(true);
            $info = 'Установка завершена.';
            $step = 4;
        } catch (Throwable $ex) {
            $errors[] = 'Ошибка установки: ' . $ex->getMessage();
        }
    }
}

// ---- Шаг 1: проверка требований ----
$checks = [
    'PHP 8.3+' => version_compare(PHP_VERSION, '8.3.0', '>='),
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
        <input type="hidden" name="csrf" value="<?= e(installer_csrf()) ?>">
        <label>Хост <input type="text" name="db_host" value="localhost" required></label>
        <label>Имя базы <input type="text" name="db_name" required></label>
        <label>Пользователь <input type="text" name="db_user" required></label>
        <label>Пароль <input type="password" name="db_pass"></label>
        <button type="submit">Подключить и создать таблицы</button>
    </form>

<?php elseif ($step === 3): ?>
    <h2>Шаг 3. Администратор и сайт</h2>
    <form method="post" action="?step=3">
        <input type="hidden" name="csrf" value="<?= e(installer_csrf()) ?>">
        <label>Название сайта <input type="text" name="site_name" value="Ёлочный дворик" required></label>
        <label>Email продавца <input type="email" name="site_email" required></label>
        <label>Логин админа <input type="text" name="admin_login" value="admin" required></label>
        <label>Пароль админа (мин. 10) <input type="password" name="admin_pass" required></label>
        <label><input type="checkbox" name="load_demo" value="1" checked> Загрузить демо-ёлку (30 игрушек)</label>
        <button type="submit">Установить</button>
    </form>

<?php elseif ($step === 4): ?>
    <h2 class="ok">Готово!</h2>
    <p>Система установлена. <a href="/">Перейти на сайт</a></p>
    <p>Папка установщика заблокирована. Админка: <code>/admin</code>.</p>
<?php endif; ?>

</body>
</html>