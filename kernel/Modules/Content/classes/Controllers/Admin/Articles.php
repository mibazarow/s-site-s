<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Controllers\Admin;

use Kernel\Core\Auth;
use Kernel\Core\Cache;
use Kernel\Core\Csrf;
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

        $flat = ArticleCategory::getTreeRows();
        $tree = [];
        foreach ($flat as $row) {
            $tree[(int)($row['parent_id'] ?? 0)][] = $row;
        }
        $counts = Article::countByCategory();

        $catName = null;
        $categoryIds = [];
        if ($cat > 0) {
            $categoryIds = ArticleCategory::getSubtreeIds($cat);
            foreach ($flat as $row) {
                if ((int)$row['id'] === $cat) {
                    $catName = $row['name'];
                }
            }
        }
        $articles = Article::getAdminList($categoryIds);

        View::renderWithLayout('articles/index', [
            'cat' => $cat,
            'catName' => $catName,
            'tree' => $tree,
            'flat' => $flat,
            'counts' => $counts,
            'articles' => $articles,
            'tags' => ArticleTag::getAllTags(),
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
            'slug' => trim((string)($_POST['slug'] ?? '')) !== '' ? $this->buildSlug((string)($_POST['slug'] ?? '')) : $this->buildSlug(translit($title)),
            'excerpt' => trim((string)($_POST['excerpt'] ?? '')),
            'content_html' => Html::filterHtml((string)($_POST['content_html'] ?? '')),
            'meta_title' => trim((string)($_POST['meta_title'] ?? '')),
            'meta_description' => trim((string)($_POST['meta_description'] ?? '')),
            'status' => ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft',
        ];

        if ($data['title'] === '') {
            $this->rerenderWithError('Заполните заголовок статьи');
            return;
        }

        try {
            if ($id) {
                Article::updateRow($id, $data);
            } else {
                $id = Article::insertRow($data);
            }

            // обложка (одно изображение, свои проверки как у товаров)
            $cover = $this->uploadCover($id, $_FILES['cover'] ?? null);
            if ($cover !== null) {
                Article::updateRow($id, ['cover_path' => $cover]);
            }

            // теги: строка через запятую; существующие переиспользуются, новые создаются
            $tagIds = [];
            foreach (explode(',', (string)($_POST['tags'] ?? '')) as $name) {
                $name = trim($name);
                if ($name === '') {
                    continue;
                }
                $tagIds[] = ArticleTag::ensureTag($name, $this->buildSlug($name));
            }
            Article::attachTags($id, $tagIds);

            Cache::invalidateTags('article:' . $id, 'article-cat:' . (int)$data['category_id'], 'articles');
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
        Article::deleteRow($id);
        Cache::invalidateTags('article:' . $id, 'article-cat:' . $cat, 'articles');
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

        if ($id) {
            ArticleCategory::updateRow($id, ['parent_id' => $parentId, 'name' => $name, 'slug' => $slug, 'sort' => $sort]);
        } else {
            ArticleCategory::insertRow(['parent_id' => $parentId, 'name' => $name, 'slug' => $slug, 'sort' => $sort]);
        }
        Cache::invalidateTags('article-cat:' . $id, 'articles');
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
        ArticleCategory::deleteRow($id);
        Cache::invalidateTags('article-cat:' . $id, 'articles');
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

    private function buildSlug(string $text): string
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