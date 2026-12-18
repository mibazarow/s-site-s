<?php
/**
 * Форма пункта меню (SPEC п.4.5, 5).
 * @var array|null $item
 */
$curType = (string)($item['type'] ?? 'category');
$curSlug = (string)($item['slug'] ?? '');
$isChecked = !empty($item['id']) ? (int)($item['is_active'] ?? 0) === 1 : true;
?>
<h1 class="h3 mb-3"><?= !empty($item['id']) ? 'Редактирование пункта меню' : 'Новый пункт меню' ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 px-3"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="/admin/menu/save" class="card admin-form-card">
    <div class="card-body">
        <input type="hidden" name="csrf" value="<?= \Kernel\Core\Csrf::token() ?>">
        <?php if (!empty($item['id'])): ?>
            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="menu-type">Тип</label>
                <select class="form-select" name="type" id="menu-type">
                    <option value="category" <?= $curType === 'category' ? 'selected' : '' ?>>Категория</option>
                    <option value="page" <?= $curType === 'page' ? 'selected' : '' ?>>Страница</option>
                    <option value="link" <?= $curType === 'link' ? 'selected' : '' ?>>Ссылка</option>
                </select>
            </div>

            <div class="col-md-8" data-for="category page">
                <label class="form-label" for="menu-slug">Категория или страница</label>
                <select class="form-select" name="slug" id="menu-slug">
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
            </div>

            <div class="col-md-6" data-for="link">
                <label class="form-label" for="menu-title">Название ссылки</label>
                <input type="text" class="form-control" id="menu-title" name="title" value="<?= e((string)($item['title'] ?? '')) ?>" placeholder="Например: Телеграм">
            </div>
            <div class="col-md-6" data-for="link">
                <label class="form-label" for="menu-url">URL ссылки</label>
                <input type="text" class="form-control" id="menu-url" name="url" value="<?= e((string)($item['url'] ?? '')) ?>" placeholder="https://… или /страница">
            </div>

            <div class="col-md-4">
                <label class="form-label" for="menu-sort">Порядок сортировки (по возрастанию)</label>
                <input type="number" class="form-control" id="menu-sort" name="sort" value="<?= (int)($item['sort'] ?? 0) ?>">
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="menu-active" name="is_active" value="1" <?= $isChecked ? 'checked' : '' ?>>
                    <label class="form-check-label" for="menu-active">Активен</label>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-success mt-3">Сохранить</button>
        <a class="btn btn-outline-secondary mt-3" href="/admin/menu">Отмена</a>
    </div>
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