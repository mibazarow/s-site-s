<?php
/**
 * Встроенная документация: оболочка поверх Markdown-файла из /docs/<type>/.
 *
 * @var string $type 'user'|'developer'
 * @var string $typeTitle
 * @var array $chapters
 * @var array $chapter
 */
use Kernel\Modules\Main\Services\Docs as DocsService;

$isDeveloper = $type === 'developer';
$totalChapters = count($chapters);
$chapterNumber = (int)$chapter['index'] + 1;
$lead = $isDeveloper
    ? 'Как устроена CMS, где живут классы и как создавать собственные модули.'
    : 'Пошаговые инструкции по работе с заказами, клиентами, каталогом, контентом и настройками.';
?>
<div class="admin-doc-top">
    <div>
        <span class="admin-doc-eyebrow">База знаний</span>
        <h1 class="h3 mb-0"><?= e($typeTitle) ?></h1>
        <p class="admin-page-lead"><?= e($lead) ?></p>
    </div>
    <div class="admin-doc-switch" role="group" aria-label="Раздел документации">
        <a class="<?= !$isDeveloper ? 'is-active' : '' ?>" href="/admin/docs" <?= !$isDeveloper ? 'aria-current="page"' : '' ?>>Пользователям</a>
        <a class="<?= $isDeveloper ? 'is-active' : '' ?>" href="/admin/docs/developer" <?= $isDeveloper ? 'aria-current="page"' : '' ?>>Разработчикам</a>
    </div>
</div>

<div class="admin-doc-shell">
    <aside class="admin-doc-nav" aria-label="Главы документации">
        <div class="admin-doc-nav-title">Главы</div>
        <nav>
            <?php foreach ($chapters as $idx => $item): ?>
                <?php $active = $item['slug'] === $chapter['slug']; ?>
                <a class="admin-doc-nav-link <?= $active ? 'is-active' : '' ?>"
                   href="<?= e(DocsService::url($type, $item['slug'])) ?>"
                   <?= $active ? 'aria-current="page"' : '' ?>>
                    <span class="admin-doc-nav-num"><?= sprintf('%02d', $idx + 1) ?></span>
                    <span><?= e($item['title']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <article class="admin-doc">
        <header class="admin-doc-head">
            <div class="admin-doc-meta">Глава <?= $chapterNumber ?> из <?= $totalChapters ?></div>
            <h2 class="admin-doc-title"><?= e($chapter['title']) ?></h2>
            <?php if (($chapter['summary'] ?? '') !== ''): ?>
                <p class="admin-doc-lead"><?= e($chapter['summary']) ?></p>
            <?php endif; ?>
        </header>

        <?php if (!empty($chapter['headings'])): ?>
            <nav class="admin-doc-toc" aria-label="На этой странице">
                <span class="admin-doc-toc-title">На этой странице</span>
                <ul>
                    <?php foreach ($chapter['headings'] as $heading): ?>
                        <li class="<?= (int)$heading['level'] === 3 ? 'is-sub' : '' ?>">
                            <a href="#<?= e($heading['id']) ?>"><?= e($heading['title']) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        <?php endif; ?>

        <div class="admin-doc-content">
            <?= $chapter['html'] ?>
        </div>

        <nav class="admin-doc-pager" aria-label="Соседние главы">
            <?php if (!empty($chapter['prev'])): ?>
                <a class="admin-doc-pager-link" href="<?= e(DocsService::url($type, $chapter['prev']['slug'])) ?>">
                    <small>Предыдущая глава</small>
                    <span>← <?= e($chapter['prev']['title']) ?></span>
                </a>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
            <?php if (!empty($chapter['next'])): ?>
                <a class="admin-doc-pager-link admin-doc-pager-link--next" href="<?= e(DocsService::url($type, $chapter['next']['slug'])) ?>">
                    <small>Следующая глава</small>
                    <span><?= e($chapter['next']['title']) ?> →</span>
                </a>
            <?php endif; ?>
        </nav>
    </article>
</div>
