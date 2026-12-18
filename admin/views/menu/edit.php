<?php
/**
 * Форма пункта меню (SPEC п.4.5, 5).
 * @var array|null $item
 */
$curType = (string)($item['type'] ?? 'category');
$curSlug = (string)($item['slug'] ?? '');
$isChecked = !empty($item['id']) ? (int)($item['is_active'] ?? 0) === 1 : true;
?>
<h1><?= !empty($item['id']) ? 'Редактирование пункта меню' : 'Новый пункт меню' ?></h1>

<?php if (!empty($error)): ?>
    <p class="admin-error"><?= e($error) ?></p>
<?php endif; ?>

<form method="post" action="/admin/menu/save" class="admin-form">
    <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
    <?php if (!empty($item['id'])): ?>
        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
    <?php endif; ?>

    <label>Тип
        <select name="type" id="menu-type">
            <option value="category" <?= $curType === 'category' ? 'selected' : '' ?>>Категория</option>
            <option value="page" <?= $curType === 'page' ? 'selected' : '' ?>>Страница</option>
            <option value="link" <?= $curType === 'link' ? 'selected' : '' ?>>Ссылка</option>
        </select>
    </label>

    <label data-for="category page">Категория или страница
        <select name="slug">
            <option value="">— выберите —</option>
            <optgroup label="Категории">
                <?php foreach (($categories ?? []) as $cat): ?>
                    <option value="<?= e($cat['slug']) ?>" <?= $curSlug === $cat['slug'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </optgroup>
            <optgroup label="Страницы">
                <?php foreach (($pages ?? []) as $page): ?>
                    <option value="<?= e($page['slug']) ?>" <?= $curSlug === $page['slug'] ? 'selected' : '' ?>><?= e($page['title']) ?></option>
                <?php endforeach; ?>
            </optgroup>
        </select>
    </label>

    <div data-for="link">
        <label>Название ссылки
            <input type="text" name="title" value="<?= e((string)($item['title'] ?? '')) ?>" placeholder="Например: Телеграм">
        </label>
        <label>URL ссылки
            <input type="text" name="url" value="<?= e((string)($item['url'] ?? '')) ?>" placeholder="https://… или /страница">
        </label>
    </div>

    <label>Порядок сортировки (по возрастанию)
        <input type="number" name="sort" value="<?= (int)($item['sort'] ?? 0) ?>">
    </label>
    <label><input type="checkbox" name="is_active" value="1" <?= $isChecked ? 'checked' : '' ?>> Активен</label>

    <button type="submit" class="btn">Сохранить</button>
    <a class="btn btn-ghost" href="/admin/menu">Отмена</a>
</form>

<script>
(function () {
    var type = document.getElementById('menu-type');
    function sync() {
        var t = type.value;
        document.querySelectorAll('[data-for]').forEach(function (el) {
            var list = el.getAttribute('data-for').split(' ');
            el.style.display = list.indexOf(t) !== -1 ? '' : 'none';
        });
    }
    type.addEventListener('change', sync);
    sync();
})();
</script>