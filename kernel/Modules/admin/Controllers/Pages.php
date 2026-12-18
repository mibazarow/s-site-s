<?php
declare(strict_types=1);

namespace Kernel\Modules\admin\Controllers;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Database;
use Kernel\Core\View;

class Pages
{
    public function index(array $params = []): void
    {
        Auth::requireAdmin();

        $pages = Database::conn()->query('SELECT * FROM pages ORDER BY sort, id')->fetchAll();
        View::render('pages/index', [
            'pages' => $pages,
            'cerr' => (string)($_GET['cerr'] ?? ''),
        ], 'kernel/Modules/admin/views');
    }

    /**
     * Данные страницы для модалки (JSON).
     */
    public function data(array $params = []): void
    {
        Auth::requireAdmin();

        $id = (int)($_GET['id'] ?? 0);
        $page = null;
        if ($id) {
            $stmt = Database::conn()->prepare('SELECT id, title, slug, content_html, sort, is_visible FROM pages WHERE id = ?');
            $stmt->execute([$id]);
            $page = $stmt->fetch() ?: null;
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['page' => $page], JSON_UNESCAPED_UNICODE);
    }

    public function save(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '') !== '' ? translit($_POST['slug']) : translit($title);
        $content = \Kernel\Core\Html::filter((string)($_POST['content_html'] ?? ''));
        $sort = (int)($_POST['sort'] ?? 0);
        $visible = isset($_POST['is_visible']) ? 1 : 0;

        if ($title === '') {
            header('Location: /admin/pages?cerr=' . rawurlencode('Заполните заголовок страницы'));
            exit;
        }

        $pdo = Database::conn();
        if ($id) {
            $pdo->prepare('UPDATE pages SET title=?, slug=?, content_html=?, sort=?, is_visible=? WHERE id=?')
                ->execute([$title, $slug, $content, $sort, $visible, $id]);
        } else {
            $pdo->prepare('INSERT INTO pages (title, slug, content_html, sort, is_visible) VALUES (?, ?, ?, ?, ?)')
                ->execute([$title, $slug, $content, $sort, $visible]);
        }

        header('Location: /admin/pages');
        exit;
    }
}