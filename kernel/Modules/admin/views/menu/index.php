<?php
/**
 * Список пунктов меню (SPEC п.4.5, 5).
 * @var array $items
 */
$typeLabels = ['category' => 'Категория', 'page' => 'Страница', 'link' => 'Ссылка'];
$typeBadges = ['category' => 'text-bg-success', 'page' => 'text-bg-info', 'link' => 'text-bg-secondary'];
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 mb-0">Меню</h1>
    <a class="btn btn-success btn-sm" href="/admin/menu/edit">+ Добавить пункт</a>
</div>

<p class="text-muted small">Порядок — по полю «Сорт.» (по возрастанию). Пункты типа «Категория»/«Страница» берут заголовок из сущности, «Ссылка» — из названия и URL.</p>

<?php if (empty($items)): ?>
    <p class="text-muted">Меню пусто — добавьте пункты: категории, страницы или ссылки.</p>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr><th>Сорт.</th><th>Тип</th><th>Пункт</th><th>Активен</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= (int)$item['sort'] ?></td>
                        <td><span class="badge <?= $typeBadges[$item['type']] ?? 'text-bg-secondary' ?>"><?= e($typeLabels[$item['type']] ?? (string)$item['type']) ?></span></td>
                        <td>
                            <?php if ($item['type'] === 'link'): ?>
                                <?= e((string)(($item['title'] ?? '') !== '' ? $item['title'] : $item['url'])) ?>
                                <?php if (!empty($item['url'])): ?><br><small class="text-muted"><?= e((string)$item['url']) ?></small><?php endif; ?>
                            <?php else: ?>
                                <?= e((string)$item['slug']) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($item['is_active']): ?>
                                <span class="badge text-bg-success">да</span>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">нет</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <div class="d-inline-flex gap-1">
                                <a class="btn btn-outline-secondary btn-sm" href="/admin/menu/edit?id=<?= (int)$item['id'] ?>">Изменить</a>
                                <form method="post" action="/admin/menu/delete" class="d-inline" onsubmit="return confirm('Удалить пункт меню?')">
                                    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
                                    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Удалить</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>