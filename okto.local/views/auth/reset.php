<h1>Новый пароль</h1>
<p style="color:var(--ink-soft);margin-bottom:24px;">Придумайте новый пароль для вашего аккаунта. Минимум 8 символов.</p>

<form method="post" action="/reset">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">

    <label>Новый пароль <input type="password" name="password" minlength="8" required autofocus></label>
    <?php if (!empty($errors['password'])): ?><div class="err"><?= e($errors['password']) ?></div><?php endif; ?>

    <label>Повторите пароль <input type="password" name="password2" required></label>
    <?php if (!empty($errors['password2'])): ?><div class="err"><?= e($errors['password2']) ?></div><?php endif; ?>

    <button type="submit">Сохранить пароль</button>
</form>