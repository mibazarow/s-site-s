<?php
declare(strict_types=1);

namespace Kernel\Modules\Content\Controllers;

use Kernel\Modules\Main\Caching\Cache;
use Kernel\Modules\Main\Text\Input;
use Kernel\Modules\Main\View\View;
use Kernel\Modules\Content\Models\Article;
use Kernel\Modules\Content\Models\ArticleCategory;
use Kernel\Modules\Content\Models\ArticleTag;

/**
 * Витрина Content: журнал — список с пагинацией, статья, архивы категорий и тегов.
 */
class Articles
{
    public function showList(array $params = []): void
    {
        $this->renderIndex(
            'Журнал',
            'Как выбрать декор, нарядить ёлку и создать настроение: рассказываем сами.',
            null,
            null
        );
    }

    public function showArticle(array $params): void
    {
        $article = Article::getBySlug((string)$params['slug']);
        if (!$article) {
            $this->renderNotFound();
            return;
        }
        Cache::addTag('articles');
        Cache::addTag('article:' . $article['id']);
        if ($article['category_id']) {
            Cache::addTag('article-cat:' . $article['category_id']);
        }
        View::renderView('articles/single', [
            'article' => $article,
            'tags' => Article::getTags((int)$article['id']),
            'category' => $article['category_id'] ? ArticleCategory::findById((int)$article['category_id']) : null,
        ]);
    }

    public function showCategory(array $params): void
    {
        $category = ArticleCategory::getBySlug((string)$params['slug']);
        if (!$category) {
            $this->renderNotFound();
            return;
        }
        $this->renderIndex($category['name'], (string)($category['meta_description'] ?? ''), $category, null);
    }

    public function showTag(array $params): void
    {
        $tag = ArticleTag::getBySlug((string)$params['slug']);
        if (!$tag) {
            $this->renderNotFound();
            return;
        }
        $this->renderIndex('Метки: ' . $tag['name'], '', null, $tag);
    }

    private function renderIndex(string $heading, string $subtitle, ?array $category, ?array $tag): void
    {
        Cache::addTag('articles');
        if ($category) {
            Cache::addTag('article-cat:' . $category['id']);
        }
        $page = max(1, Input::int($_GET['page'] ?? 1));
        $categoryIds = $category ? ArticleCategory::getSubtreeIds((int)$category['id']) : [];
        $tagId = $tag ? (int)$tag['id'] : 0;
        $total = Article::countList($categoryIds, $tagId);
        View::renderView('articles/index', [
            'heading' => $heading,
            'subtitle' => $subtitle,
            'category' => $category,
            'tag' => $tag,
            'articles' => Article::getList($categoryIds, $tagId, Article::PER_PAGE, ($page - 1) * Article::PER_PAGE),
            'page' => $page,
            'pages' => max(1, (int)ceil($total / Article::PER_PAGE)),
            'categories' => array_values(array_filter(
                ArticleCategory::getTree(),
                static fn(array $c): bool => (int)$c['is_active'] === 1
            )),
            'tags' => ArticleTag::getAllTags(),
        ]);
    }

    private function renderNotFound(): void
    {
        http_response_code(404);
        View::renderView('errors/404');
    }
}