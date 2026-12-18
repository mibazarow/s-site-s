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
        View::render('pages/index', ['pages' => $pages], 'kernel/Modules/admin/views');
    }

    public function editForm(array $params = []): void
    {
        Auth::requireAdmin();

        $id = (int)($_GET['id'] ?? 0);
        $stmt = Database::conn()->prepare('SELECT * FROM pages WHERE id = ?');
        $stmt->execute([$id]);
        $page = $stmt->fetch() ?: null;

        View::render('pages/edit', ['page' => $page, 'error' => ''], 'kernel/Modules/admin/views');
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

        if ($title === '') {
            View::render('pages/edit', [
                'page' => ['id' => $id, 'title' => $title, 'slug' => $slug, 'content_html' => $content, 'sort' => $sort],
                'error' => 'Заполните заголовок',
            ], 'kernel/Modules/admin/views');
            return;
        }

        $pdo = Database::conn();
        if ($id) {
            $pdo->prepare('UPDATE pages SET title=?, slug=?, content_html=?, sort=? WHERE id=?')
                ->execute([$title, $slug, $content, $sort, $id]);
        } else {
            $pdo->prepare('INSERT INTO pages (title, slug, content_html, sort, is_visible) VALUES (?, ?, ?, ?, 1)')
                ->execute([$title, $slug, $content, $sort]);
        }

        header('Location: /admin/pages');
        exit;
    }
}