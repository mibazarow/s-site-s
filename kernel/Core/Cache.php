<?php
declare(strict_types=1);

namespace Kernel\Core;

/**
 * Тегированный кеш поверх memcached (SPEC решение 24).
 *
 * Хранение: значения — в memcached; теги — счётчики поколений gen:<tag>
 * (время последнего сброса). Запись помнит поколения своих тегов; при чтении
 * они сверяются с текущими — расхождение значит «данные изменились, устарело».
 * Сброс тега = один set gen:<tag>, без индексов и гонок; переживание
 * вытеснения записей в memcached корректно (промах = перерасчёт).
 *
 * Клиент — чистый PHP по текстовому протоколу memcached (без расширений):
 * persistent-соединение на запрос. Если memcached недоступен — кеш молча
 * выключается на время запроса, приложение работает как без него.
 */

class Cache
{
    public const TTL = 1800; // страховка от забытых сбросов: 30 минут

    private const HOST = '127.0.0.1';
    private const PORT = 11211;

    /** @var resource|null сокет memcached на запрос */
    private static $sock = null;
    /** @var bool если соединение упало — больше не достучаться в этом запросе */
    private static bool $dead = false;
    /** @var array теги, накопленные во время рендера (собирает PageCache) */
    private static array $renderTags = [];
    /** @var bool внутри ли мы теперь записываем страницу с тегами */
    private static bool $collecting = false;

    /**
     * Кеш доступен ли в этом запросе (конфиг + живой memcached).
     */
    public static function enabled(): bool
    {
        $config = APP_INSTALLED && is_file(APP_ROOT . '/config/config.php')
            ? (require APP_ROOT . '/config/config.php')
            : [];
        if (empty($config['cache']['enabled'])) {
            return false;
        }
        return self::connect() !== null;
    }

    /**
     * Пометить текущий рендер тегом (для PageCache: какая страница что ест).
     */
    public static function tag(string $tag): void
    {
        if (self::$collecting) {
            self::$renderTags[] = $tag;
        }
    }

    /**
     * Сбросить теги: следующие чтения их записей устареют.
     */
    public static function invalidate(string ...$tags): void
    {
        if (!self::enabled()) {
            return;
        }
        $now = (string)time();
        foreach ($tags as $tag) {
            // setRaw без префикса c:: поколения живут под ключами gen:<tag>
            self::setRaw('gen:' . $tag, $now, 0);
        }
    }

    /**
     * Полное выключение кеша (CLI-скрипт).
     */
    public static function flushAll(): bool
    {
        if (self::connect() === null) {
            return false;
        }
        self::command("flush_all\r\n");
        self::drain();
        return true;
    }

    /**
     * Значение по ключу с тегами и TTL: hit → из memcached, miss → вызов $fn и запись.
     *
     * @param string[] $tags
     */
    public static function remember(string $key, array $tags, callable $fn, int $ttl = self::TTL): mixed
    {
        if (!self::enabled()) {
            return $fn();
        }
        $ckey = 'c:' . $key;
        $keys = [$ckey];
        foreach ($tags as $tag) {
            $keys[] = 'gen:' . $tag;
        }
        $vals = self::getMulti($keys);
        $entry = $vals[$ckey] ?? null;
        if (is_string($entry)) {
            $data = @unserialize($entry);
            if (is_array($data) && isset($data['v'], $data['g'])) {
                $fresh = true;
                foreach ($tags as $tag) {
                    $cur = $vals['gen:' . $tag] ?? '0';
                    if (($data['g'][$tag] ?? '0') !== $cur) {
                        $fresh = false;
                        break;
                    }
                }
                if ($fresh) {
                    return $data['v'];
                }
            }
        }
        $value = $fn();
        $gens = [];
        foreach ($tags as $tag) {
            $gens[$tag] = $vals['gen:' . $tag] ?? '0';
        }
        self::set($ckey, serialize(['v' => $value, 'g' => $gens]), $ttl);
        return $value;
    }

    /**
     * Простое значение по ключу (без тегов).
     */
    public static function get(string $key): ?string
    {
        if (!self::enabled()) {
            return null;
        }
        $vals = self::getMulti(['c:' . $key]);
        return $vals['c:' . $key] ?? null;
    }

    public const CSRF_MARK = '@@SSITE_CSRF@@';

    /**
     * Кеш полных HTML-страниц для анонимных GET (SPEC решение 24).
     *
     * Обход: админка, uploads, мутации, авторизованные и посетители с корзиной
     * (счётчик корзины персонален). CSRF-токен в HTML хранится под маркером
     * и на хите подставляется текущий токен сессии — иначе формы остальных
     * посетителей не прошли бы проверку.
     */
    public static function page(string $uri, callable $render): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        if (!self::enabled()
            || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET'
            || str_starts_with($path, '/admin')
            || str_starts_with($path, '/uploads')
            || !empty($_SESSION['admin_id'])
            || !empty($_SESSION['customer_id'])
            || !empty($_SESSION['cart'])) {
            $render();
            return;
        }

        $key = 'page:' . md5($uri);
        $entry = self::getMulti(['c:' . $key])['c:' . $key] ?? null;
        if (is_string($entry)) {
            $data = @unserialize($entry);
            if (is_array($data) && isset($data['v'], $data['g'], $data['s'])) {
                $cur = self::currentGens(array_keys($data['g']));
                $fresh = true;
                foreach ($data['g'] as $tag => $gen) {
                    if ($cur[$tag] !== $gen) {
                        $fresh = false;
                        break;
                    }
                }
                if ($fresh) {
                    http_response_code((int)$data['s']);
                    header('Content-Type: text/html; charset=utf-8');
                    header('X-Page-Cache: HIT');
                    echo str_replace(self::CSRF_MARK, Csrf::getToken(), $data['v']);
                    return;
                }
            }
        }

        self::$collecting = true;
        self::$renderTags = [];
        ob_start();
        try {
            $render();
            $html = (string)ob_get_clean();
        } catch (\Throwable $e) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            self::$collecting = false;
            throw $e;
        }
        self::$collecting = false;

        $status = http_response_code();
        if ($status < 400) {
            $html = str_replace(Csrf::getToken(), self::CSRF_MARK, $html);
            $tags = array_values(array_unique(self::$renderTags));
            self::setRaw(
                'c:' . $key,
                serialize(['v' => $html, 'g' => self::currentGens($tags), 's' => $status]),
                self::TTL
            );
        }
        header('X-Page-Cache: MISS');
        echo $html;
    }

    /**
     * Текущие значения поколений тегов (один мульти-get).
     *
     * @param string[] $tags
     * @return array<string, string>
     */
    private static function currentGens(array $tags): array
    {
        $gens = [];
        if ($tags === []) {
            return $gens;
        }
        $vals = self::getMulti(array_map(static fn(string $t): string => 'gen:' . $t, $tags));
        foreach ($tags as $tag) {
            $gens[$tag] = $vals['gen:' . $tag] ?? '0';
        }
        return $gens;
    }

    public static function set(string $key, string $value, int $ttl = self::TTL): void
    {
        if (!self::enabled()) {
            return;
        }
        self::setRaw('c:' . $key, $value, $ttl);
    }

    public static function delete(string $key): void
    {
        if (!self::enabled()) {
            return;
        }
        self::command('delete c:' . $key . "\r\n");
        self::drain();
    }

    // ---------- внутреннее: протокол memcached ----------

    private static function connect()
    {
        if (self::$dead) {
            return null;
        }
        if (is_resource(self::$sock)) {
            return self::$sock;
        }
        $sock = @stream_socket_client(
            'tcp://' . self::HOST . ':' . self::PORT,
            $errno,
            $errstr,
            1.0
        );
        if ($sock === false) {
            self::$dead = true;
            return null;
        }
        stream_set_timeout($sock, 1);
        self::$sock = $sock;
        return self::$sock;
    }

    /**
     * Отправить команду и прочитать весь ответ до END.
     */
    private static function command(string $cmd): string
    {
        $sock = self::connect();
        if ($sock === null) {
            return '';
        }
        if (@fwrite($sock, $cmd) === false) {
            self::$dead = true;
            return '';
        }
        $out = '';
        while (!str_ends_with($out, "END\r\n")) {
            $chunk = fread($sock, 8192);
            if ($chunk === false || $chunk === '') {
                self::$dead = true;
                break;
            }
            $out .= $chunk;
            if (strlen($out) > 16 * 1024 * 1024) {
                break;
            }
        }
        return $out;
    }

    /**
     * Вычитать остаток после команды set/delete (STORED и т.п.).
     */
    private static function drain(): void
    {
        $sock = self::connect();
        if ($sock === null) {
            return;
        }
        while (($line = fgets($sock)) !== false) {
            if ($line === "END\r\n" || $line === "STORED\r\n" || $line === "DELETED\r\n" || $line === "NOT_STORED\r\n") {
                break;
            }
        }
    }

    private static function setRaw(string $key, string $value, int $ttl): void
    {
        if (!self::enabled()) {
            return;
        }
        self::command(sprintf("set %s 0 %d %d\r\n%s\r\n", $key, $ttl, strlen($value), $value));
        self::drain();
    }

    /**
     * Мульти-get: одна команда на все ключи (текстовый протокол это умеет).
     *
     * @param string[] $keys
     * @return array<string, string>
     */
    private static function getMulti(array $keys): array
    {
        $out = [];
        if ($keys === []) {
            return $out;
        }
        $resp = self::command('get ' . implode(' ', $keys) . "\r\n");
        $pos = 0;
        while (($nl = strpos($resp, "\r\n", $pos)) !== false) {
            $line = substr($resp, $pos, $nl - $pos);
            $pos = $nl + 2;
            if ($line === 'END' || $line === '') {
                break;
            }
            if (!str_starts_with($line, 'VALUE ')) {
                continue;
            }
            $parts = explode(' ', $line);
            $key = $parts[1] ?? '';
            $len = (int)($parts[3] ?? 0);
            $value = substr($resp, $pos, $len);
            $pos += $len + 2; // данные + \r\n
            $out[$key] = $value;
        }
        return $out;
    }
}