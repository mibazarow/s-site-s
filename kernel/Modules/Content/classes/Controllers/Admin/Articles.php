<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Cache;
use Kernel\Core\Csrf;
use Kernel\Core\Database;
use Kernel\Core\Html;
use Kernel\Core\View;
use Kernel\Modules\Content\Models\Article;
use Kernel\Modules\Content\Models\ArticleCategory;
use Kernel\Modules\Content\Models\ArticleTag;

/**
 * Админка Content: журнал — дерево категорий статей, список статей, модалки.
 */
class Articles
{
    private const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

    public function showArticles(array $params = []): void
    {
        Auth::requireAdmin();

        $cat = (int)($_GET['cat'] ?? 0);
        $pdo = Database::getConnection();

        $tree = [];
        $flat = $pdo->query('SELECT * FROM content_article_categories ORDER BY sort, id')->fetchAll();
        foreach ($flat as $row) {
            $tree[(int)($row['parent_id'] ?? 0)][] = $row;
        }
        $counts = [];
        foreach ($pdo->query('SELECT category_id, COUNT(*) AS c FROM content_articles GROUP BY category_id')->fetchAll() as $row) {
            $counts[(int)$row['category_id']] = (int)$row['c'];
        }

        $catName = null;
        $where = '';
        if ($cat > 0) {
            $ids = array_map('intval', ArticleCategory::getSubtreeIds($cat));
            $where = 'WHERE a.category_id IN (' . implode(',', $ids) . ')';
            foreach ($flat as $row) {
                if ((int)$row['id'] === $cat) {
                    $catName = $row['name'];
                }
            }
        }
        $articles = $pdo->query('SELECT a.* FROM content_articles a ' . $where . ' ORDER BY a.published_at DESC, a.id DESC')->fetchAll();

        // теги одним запросом (без N+1): article_id => «Тег1, Тег2»
        $tagsLine = [];
        foreach ($pdo->query(
            'SELECT l.article_id, GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR \', \') AS names
               FROM content_article_tag_link l JOIN content_article_tags t ON t.id = l.tag_id
              GROUP BY l.article_id'
        )->fetchAll() as $row) {
            $tagsLine[(int)$row['article_id']] = (string)$row['names'];
        }
        foreach ($articles as &$a) {
            $a['tags_line'] = $tagsLine[(int)$a['id']] ?? '';
        }
        unset($a);

        View::renderWithLayout('articles/index', [
            'cat' => $cat,
            'catName' => $catName,
            'tree' => $tree,
            'flat' => $flat,
            'counts' => $counts,
            'articles' => $articles,
            'tags' => ArticleTag::allOrdered(),
            'cerr' => $_GET['cerr'] ?? '',
        ], 'kernel/Modules/Content/views', 'kernel/Modules/Main/views');
    }

    /**
     * JSON статьи для модалки: данные + теги строкой + обложка.
     */
    public function getArticleData(array $params = []): void
    {
        Auth::requireAdmin();

        $id = (int)($_GET['id'] ?? 0);
        $article = Article::getForEdit($id);
        if ($article) {
            $tags = array_column(Article::getTags($id), 'name');
            $article['tags'] = implode(', ', $tags);
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['article' => $article], JSON_UNESCAPED_UNICODE);
    }

    public function saveArticle(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $data = [
            'category_id' => (int)($_POST['category_id'] ?? 0) ?: null,
            'title' => $title,
            'slug' => trim((string)($_POST['slug'] ?? '')) !== '' ? $this->slug((string)($_POST['slug'] ?? '')) : $this->slug(translit($title)),
            'excerpt' => trim((string)($_POST['excerpt'] ?? '')),
            'content_html' => Html::filter((string)($_POST['content_html'] ?? '')),
            'meta_title' => trim((string)($_POST['meta_title'] ?? '')),
            'meta_description' => trim((string)($_POST['meta_description'] ?? '')),
            'status' => ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft',
        ];

        if ($data['title'] === '') {
            $this->rerenderWithError('Заполните заголовок статьи');
            return;
        }

        $pdo = Database::getConnection();
        try {
            if ($id) {
                $pdo->prepare(
                    'UPDATE content_articles SET category_id=?, title=?, slug=?, excerpt=?, content_html=?, meta_title=?, meta_description=?, status=? WHERE id=?'
                )->execute([...array_values($data), $id]);
            } else {
                $pdo->prepare(
                    'INSERT INTO content_articles (category_id, title, slug, excerpt, content_html, meta_title, meta_description, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute(array_values($data));
                $id = (int)$pdo->lastInsertId();
            }

            // обложка (одно изображение, свои проверки как у товаров)
            $cover = $this->uploadCover($id, $_FILES['cover'] ?? null);
            if ($cover !== null) {
                $pdo->prepare('UPDATE content_articles SET cover_path = ? WHERE id = ?')->execute([$cover, $id]);
            }

            // теги: строка через запятую; существующие переиспользуются, новые создаются
            $pdo->prepare('DELETE FROM content_article_tag_link WHERE article_id = ?')->execute([$id]);
            $tagStmt = $pdo->prepare('INSERT INTO content_article_tags (name, slug) VALUES (?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name)');
            $linkStmt = $pdo->prepare('INSERT IGNORE INTO content_article_tag_link (article_id, tag_id) VALUES (?, ?)');
            foreach (explode(',', (string)($_POST['tags'] ?? '')) as $name) {
                $name = trim($name);
                if ($name === '') {
                    continue;
                }
                $tagStmt->execute([$name, $this->slug($name)]);
                $tagId = (int)$pdo->query('SELECT id FROM content_article_tags WHERE slug = ' . $pdo->quote($this->slug($name)))->fetchColumn();
                $linkStmt->execute([$id, $tagId]);
            }

            Cache::invalidate('article:' . $id, 'article-cat:' . (int)$data['category_id'], 'articles');
            header('Location: /admin/articles?cat=' . (int)($data['category_id'] ?? 0));
            exit;
        } catch (\Throwable $ex) {
            $this->rerenderWithError('Ошибка сохранения: ' . $ex->getMessage());
        }
    }

    public function deleteArticle(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        $cat = (int)($_POST['cat'] ?? 0);
        Database::getConnection()->prepare('DELETE FROM content_articles WHERE id = ?')->execute([$id]);
        Cache::invalidate('article:' . $id, 'article-cat:' . $cat, 'articles');
        header('Location: /admin/articles?cat=' . $cat);
        exit;
    }

    public function saveArticleCategory(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $parentId = (int)($_POST['parent_id'] ?? 0) ?: null;
        $slug = trim((string)($_POST['slug'] ?? '')) !== '' ? translit((string)($_POST['slug'] ?? '')) : translit($name);
        $sort = (int)($_POST['sort'] ?? 0);

        if ($name === '') {
            header('Location: /admin/articles?cerr=' . rawurlencode('Заполните название категории'));
            exit;
        }

        $pdo = Database::getConnection();
        if ($id) {
            $pdo->prepare('UPDATE content_article_categories SET parent_id=?, name=?, slug=?, sort=? WHERE id=?')
                ->execute([$parentId, $name, $slug, $sort, $id]);
        } else {
            $pdo->prepare('INSERT INTO content_article_categories (parent_id, name, slug, sort) VALUES (?, ?, ?, ?)')
                ->execute([$parentId, $name, $slug, $sort]);
        }
        Cache::invalidate('article-cat:' . $id, 'articles');
        header('Location: /admin/articles');
        exit;
    }

    public function deleteArticleCategory(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::verifyToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        // CASCADE снесёт поддерево; статьи останутся без категории (SET NULL)
        Database::getConnection()->prepare('DELETE FROM content_article_categories WHERE id = ?')->execute([$id]);
        Cache::invalidate('article-cat:' . $id, 'articles');
        header('Location: /admin/articles');
        exit;
    }

    /**
     * Обложка статьи: одно изображение, MIME + лимит 5 МБ, своё имя.
     */
    private function uploadCover(int $articleId, array $file): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        if ((int)($file['size'] ?? 0) > self::MAX_UPLOAD_BYTES) {
            return null;
        }
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $mime = mime_content_type($file['tmp_name']);
        if (!isset($allowed[$mime])) {
            return null;
        }
        $dir = APP_ROOT . '/storage/uploads/articles';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = 'article-' . $articleId . '-' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            return null;
        }
        return '/uploads/articles/' . $name;
    }

    private function slug(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = strtr($text, ['ё' => 'e', 'ъ' => '', 'ь' => '', ' ' => '-', '—' => '-']);
        $text = (string)preg_replace('/[^a-z0-9-]+/', '-', $text);
        return trim($text, '-') ?: 'statya';
    }

    private function rerenderWithError(string $error): void
    {
        $cat = (int)($_POST['category_id'] ?? 0);
        header('Location: /admin/articles?cat=' . $cat . '&cerr=' . rawurlencode($error));
        exit;
    }
}