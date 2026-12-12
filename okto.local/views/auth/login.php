<div class="register-split">

    <div class="register-images">
        <img src="/images/couple1.webp" alt="">
        <img src="/images/couple2.webp" alt="">
        <img src="/images/friends1.webp" alt="">
        <img src="/images/couple3.webp" alt="">
        <img src="/images/friends2.webp" alt="">
        <img src="/images/couple4.webp" alt="">
        <img src="/images/friends3.webp" alt="">
    </div>

    <div class="register-form-wrapper">
        <h1>Вход</h1>
        
        <?php if (!empty($error)): ?>
            <div class="flash flash-error"><?= e($error) ?></div>
        <?php endif; ?>
        
        <form method="post" action="/login">
            <?= csrf_field() ?>
            
            <label>Email 
                <input type="email" name="email" required value="<?= e($old['email'] ?? '') ?>">
            </label>
            
            <label>Пароль 
                <input type="password" name="password" required>
            </label>
            
            <button type="submit" style="width: 100%; margin-top: 10px;">Войти</button>
        </form>
        
        <p style="margin-top:16px; text-align:right;">
            <a href="/forgot" style="font-size:14px;">Забыли пароль?</a>
        </p>
        
        <p style="text-align:center; margin-top: 24px; color: var(--ink-soft);">
            Нет аккаунта? <a href="/register">Зарегистрироваться</a>
        </p>
    </div>
</div>