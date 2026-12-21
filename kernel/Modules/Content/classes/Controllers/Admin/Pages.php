<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Database;
use Kernel\Core\Html;
use Kernel\Core\View;

/**
 * Админка Content: статичные страницы (список, данные для модалки, сохранение).
 */
class Pages
{
    public function showPages(array $params = []): void
    {
        Auth::requireAdmin();

        $pages = Database::getConnection()->query('SELECT * FROM content_pages ORDER BY sort, id')->fetchAll();
        View::renderWithLayout('pages/index', [
            'pages' => $pages,
            'cerr' => (string)($_GET['cerr'] ?? ''),
        ], 'kernel/Modules/Content/views', 'kernel/Modules/Main/views');
    }

    /**
     * Данные страницы для модалки (JSON).
     */
    public function getPageData(array $params = []): void
    {
        Auth::requireAdmin();

        $id = (int)($_GET['id'] ?? 0);
        $page = null;
        if ($id) {
            $stmt = Database::getConnection()->prepare('SELECT id, title, slug, content_html, sort, is_visible FROM content_pages WHERE id = ?');
            $stmt->execute([$id]);
            $page = $stmt->fetch() ?: null;
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['page' => $page], JSON_UNESCAPED_UNICODE);
    }

    public function savePage(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '') !== '' ? translit($_POST['slug']) : translit($title);
        $content = Html::filter((string)($_POST['content_html'] ?? ''));
        $sort = (int)($_POST['sort'] ?? 0);
        $visible = isset($_POST['is_visible']) ? 1 : 0;

        if ($title === '') {
            header('Location: /admin/pages?cerr=' . rawurlencode('Заполните заголовок страницы'));
            exit;
        }

        $pdo = Database::getConnection();
        if ($id) {
            $pdo->prepare('UPDATE content_pages SET title=?, slug=?, content_html=?, sort=?, is_visible=? WHERE id=?')
                ->execute([$title, $slug, $content, $sort, $visible, $id]);
        } else {
            $pdo->prepare('INSERT INTO content_pages (title, slug, content_html, sort, is_visible) VALUES (?, ?, ?, ?, ?)')
                ->execute([$title, $slug, $content, $sort, $visible]);
        }

        // кеш: страница и меню (страницы входят в подвал)
        \Kernel\Core\Cache::invalidate('page:' . $slug, 'menu');

        header('Location: /admin/pages');
        exit;
    }
}