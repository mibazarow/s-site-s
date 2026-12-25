<?php
declare(strict_types=1);

/**
 * Миграция «статьи из страниц в журнал» (решение 25).
 *
 * Идемпотентна: создаёт таблицы статей (если их нет), сеет демо-категории и теги,
 * переносит три статьи-страницы (по slug, не по id!) в content_articles и удаляет
 * их из content_pages. Запуск: php scripts/migrate-articles.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/kernel/bootstrap.php';

use Kernel\Modules\Main\Caching\Cache;
use Kernel\Modules\Main\Database\Database;
use Kernel\Modules\Main\Database\Query;
use Kernel\Modules\Content\Models\Article;

$createSql = [
    'CREATE TABLE IF NOT EXISTS content_article_categories (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        parent_id INT UNSIGNED NULL,
        name VARCHAR(255) NOT NULL,
        slug VARCHAR(255) NOT NULL,
        sort INT NOT NULL DEFAULT 0,
        meta_title VARCHAR(255) NULL,
        meta_description VARCHAR(500) NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        UNIQUE KEY uq_slug (slug),
        KEY idx_parent (parent_id),
        CONSTRAINT fk_art_cat_parent FOREIGN KEY (parent_id) REFERENCES content_article_categories (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    'CREATE TABLE IF NOT EXISTS content_articles (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        category_id INT UNSIGNED NULL,
        title VARCHAR(255) NOT NULL,
        slug VARCHAR(255) NOT NULL,
        excerpt VARCHAR(500) NULL,
        content_html MEDIUMTEXT NULL,
        cover_path VARCHAR(500) NULL,
        meta_title VARCHAR(255) NULL,
        meta_description VARCHAR(500) NULL,
        status ENUM(\'draft\',\'published\') NOT NULL DEFAULT \'draft\',
        published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_slug (slug),
        KEY idx_category (category_id),
        KEY idx_status_pub (status, published_at),
        FULLTEXT KEY ftx_search (title, excerpt, content_html),
        CONSTRAINT fk_art_prod_cat FOREIGN KEY (category_id) REFERENCES content_article_categories (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    'CREATE TABLE IF NOT EXISTS content_article_tags (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        slug VARCHAR(100) NOT NULL,
        UNIQUE KEY uq_slug (slug)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    'CREATE TABLE IF NOT EXISTS content_article_tag_link (
        article_id INT UNSIGNED NOT NULL,
        tag_id INT UNSIGNED NOT NULL,
        PRIMARY KEY (article_id, tag_id),
        KEY idx_tag (tag_id),
        CONSTRAINT fk_tag_art FOREIGN KEY (article_id) REFERENCES content_articles (id) ON DELETE CASCADE,
        CONSTRAINT fk_tag_link FOREIGN KEY (tag_id) REFERENCES content_article_tags (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
];
foreach ($createSql as $sql) {
    Database::executeSql($sql);
}
echo "таблицы статей готовы\n";

// демо-категории и теги журнала
$cats = [
    ['Гиды и советы', 'gidy-i-soveti', 1],
    ['Мастерская', 'masterskaya', 2],
];
$catIds = [];
foreach ($cats as [$name, $slug, $sort]) {
    Query::table('content_article_categories')->upsertValues(
        ['name' => $name, 'slug' => $slug, 'sort' => $sort],
        ['name']
    );
    $catIds[$slug] = (int)Query::table('content_article_categories')->where('slug', $slug)->value('id');
}
echo "категории журнала: " . implode(', ', $catIds) . "\n";

$tags = [
    ['Гид', 'gid'],
    ['Советы', 'soveti'],
    ['Мастерская', 'masterskaya-tag'],
];
$tagIds = [];
foreach ($tags as [$name, $slug]) {
    Query::table('content_article_tags')->upsertValues(
        ['name' => $name, 'slug' => $slug],
        ['name']
    );
    $tagIds[$slug] = (int)Query::table('content_article_tags')->where('slug', $slug)->value('id');
}
echo "теги: " . implode(', ', $tagIds) . "\n";

// перенос статей из content_pages (строго по slug)
$migrate = [
    [
        'slug' => 'kak-vybrat-elochnuyu-igrushku',
        'excerpt' => 'Стекло, дерево или пластик? Разбираем материалы, стили и цвета, чтобы набор радовал годами.',
        'category' => 'gidy-i-soveti',
        'tag' => 'gid',
    ],
    [
        'slug' => 'girlyandy-i-svet',
        'excerpt' => 'Тёплый или холодный свет, где разместить гирлянды и как не перегрузить ёлку: простые правила.',
        'category' => 'gidy-i-soveti',
        'tag' => 'soveti',
    ],
    [
        'slug' => 'kak-naryadit-elku',
        'excerpt' => 'Пошаговый план от мастеров: с чего начать, как сочетать цвета и расставить акценты.',
        'category' => 'masterskaya',
        'tag' => 'masterskaya-tag',
    ],
];

foreach ($migrate as $m) {
    $exists = Query::table('content_articles')->where('slug', $m['slug'])->value('id');
    if ($exists) {
        echo 'статья уже в журнале: ' . $m['slug'] . "\n";
        continue;
    }
    $row = Query::table('content_pages')->where('slug', $m['slug'])->first();
    if ($row === null) {
        echo 'нет страницы для переноса: ' . $m['slug'] . "\n";
        continue;
    }
    $artId = Article::insertRow([
        'category_id' => $catIds[$m['category']],
        'title' => $row['title'],
        'slug' => $row['slug'],
        'excerpt' => $m['excerpt'],
        'content_html' => $row['content_html'],
        'meta_title' => $row['meta_title'] ?? null,
        'meta_description' => $row['meta_description'] ?? null,
        'status' => 'published',
    ]);
    Query::table('content_article_tag_link')->insertIgnore([
        'article_id' => $artId,
        'tag_id' => $tagIds[$m['tag']],
    ]);
    Query::table('content_pages')->where('slug', $m['slug'])->delete();
    echo "перенесена статья #{$artId}: {$m['slug']}\n";
}

echo "миграция статей завершена\n";

// контент главной и списки страниц изменились — сбрасываем соответствующие теги кеша
Cache::invalidateTags('catalog', 'articles', 'menu', 'settings');
echo "кеш сброшен по тегам\n";
