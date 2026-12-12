<h1>Восстановление пароля</h1>
<p style="color:var(--ink-soft);margin-bottom:24px;">Укажите email, на который зарегистрирован аккаунт.</p>

<?php if (!empty($_SESSION['dev_reset_link'])): ?>
    <?php $link = $_SESSION['dev_reset_link']; unset($_SESSION['dev_reset_link']); ?>
    <div class="flash flash-success" style="display:block;">
        <div>🔧 <strong>Debug-режим:</strong> письмо не отправляется через SMTP, используйте прямую ссылку:</div>
        <div style="margin-top:8px;word-break:break-all;">
            <a href="<?= e($link) ?>"><?= e($link) ?></a>
        </div>
    </div>
<?php endif; ?>

<form method="post" action="/forgot">
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" required autofocus></label>
    <button type="submit">Отправить ссылку</button>
</form>
<p style="margin-top:16px;"><a href="/login">← Вернуться ко входу</a></p>