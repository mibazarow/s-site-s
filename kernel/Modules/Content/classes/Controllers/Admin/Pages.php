<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Html;
use Kernel\Core\View;
use Kernel\Modules\Content\Models\Page as PageModel;

/**
 * Админка Content: статичные страницы (список, данные для модалки, сохранение).
 */
class Pages
{
    public function showPages(array $params = []): void
    {
        Auth::requireAdmin();

        $pages = PageModel::getAllPages();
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
        $page = $id ? PageModel::getForModal($id) : null;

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
        $content = Html::filterHtml((string)($_POST['content_html'] ?? ''));
        $sort = (int)($_POST['sort'] ?? 0);
        $visible = isset($_POST['is_visible']) ? 1 : 0;

        if ($title === '') {
            header('Location: /admin/pages?cerr=' . rawurlencode('Заполните заголовок страницы'));
            exit;
        }

        if ($id) {
            PageModel::updateRow($id, ['title' => $title, 'slug' => $slug, 'content_html' => $content, 'sort' => $sort, 'is_visible' => $visible]);
        } else {
            PageModel::insertRow(['title' => $title, 'slug' => $slug, 'content_html' => $content, 'sort' => $sort, 'is_visible' => $visible]);
        }

        // кеш: страница и меню (страницы входят в подвал)
        \Kernel\Core\Cache::invalidateTags('page:' . $slug, 'menu');

        header('Location: /admin/pages');
        exit;
    }
}