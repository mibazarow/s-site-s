<?php
/**
 * Смена пароля админа.
 */
?>
<div class="admin-page-head">
    <div>
        <h1 class="h3 mb-0">Смена пароля</h1>
        <p class="admin-page-lead">Новый пароль должен содержать не менее 10 символов.</p>
    </div>
</div>

<?php if (!empty($saved)): ?>
    <div class="alert alert-success py-2 px-3" role="status">Пароль изменён.</div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 px-3" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<div class="admin-form-wrap">
    <form method="post" action="/admin/password/save" class="card admin-form-card">
        <div class="card-body">
            <input type="hidden" name="csrf" value="<?= \Kernel\Modules\Main\Security\Csrf::getToken() ?>">
            <div class="mb-3">
                <label class="form-label" for="cur-pass">Текущий пароль</label>
                <input type="password" class="form-control" id="cur-pass" name="current" required autocomplete="current-password">
            </div>
            <div class="mb-3">
                <label class="form-label" for="new-pass">Новый пароль (минимум 10 символов)</label>
                <input type="password" class="form-control" id="new-pass" name="password" required autocomplete="new-password">
            </div>
            <div class="mb-3">
                <label class="form-label" for="new-pass2">Повтори новый пароль</label>
                <input type="password" class="form-control" id="new-pass2" name="password2" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-primary">Сменить пароль</button>
        </div>
    </form>
</div>
