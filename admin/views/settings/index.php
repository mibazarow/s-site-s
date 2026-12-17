<?php
/**
 * Настройки сайта.
 */
?>
<h1>Настройки сайта</h1>

<?php if (!empty($saved)): ?>
    <p class="admin-success">Настройки сохранены.</p>
<?php endif; ?>

<form method="post" action="/admin/settings/save" class="admin-form">
    <input type="hidden" name="csrf" value="<?= \Csrf::token() ?>">

    <?php foreach (($labels ?? []) as $key => $label): ?>
        <label><?= e($label) ?>
            <input type="text" name="<?= e($key) ?>" value="<?= e($values[$key] ?? '') ?>">
        </label>
    <?php endforeach; ?>

    <button type="submit" class="btn">Сохранить</button>
</form>

<p class="hint">SMTP-настройки и бэкап — в следующих этапах развития админки.</p>