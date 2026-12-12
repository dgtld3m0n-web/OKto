<div class="register-split">
    <!-- Левая часть (или фон на телефоне) - Коллаж -->
    <div class="register-images">
        <img src="/images/couple1.webp" alt="">
        <img src="/images/couple2.webp" alt="">
        <img src="/images/friends1.webp" alt="">
        <img src="/images/couple3.webp" alt="">
        <img src="/images/friends2.webp" alt="">
        <img src="/images/couple4.webp" alt="">
        <img src="/images/friends3.webp" alt="">
    </div>

    <!-- Правая часть (форма) -->
    <div class="register-form-wrapper">
        <h1>Регистрация</h1>
        <form method="post" action="/register">
            <?= csrf_field() ?>
            
            <label>Email <input type="email" name="email" required value="<?= e($old['email'] ?? '') ?>"></label>
            <?php if (!empty($errors['email'])): ?><div class="err"><?= e($errors['email']) ?></div><?php endif; ?>

            <label>Телефон <input type="tel" name="phone" required placeholder="+7 (___) ___-__-__" value="<?= e($old['phone'] ?? '') ?>"></label>
            <?php if (!empty($errors['phone'])): ?><div class="err"><?= e($errors['phone']) ?></div><?php endif; ?>

            <label>Пароль <input type="password" name="password" minlength="8" required></label>
            <?php if (!empty($errors['password'])): ?><div class="err"><?= e($errors['password']) ?></div><?php endif; ?>

            <label>Повторите пароль <input type="password" name="password2" required></label>
            <?php if (!empty($errors['password2'])): ?><div class="err"><?= e($errors['password2']) ?></div><?php endif; ?>

            <label>Имя <input name="first_name" required value="<?= e($old['first_name'] ?? '') ?>"></label>
            <?php if (!empty($errors['first_name'])): ?><div class="err"><?= e($errors['first_name']) ?></div><?php endif; ?>

            <label>Фамилия (необязательно) <input name="last_name" value="<?= e($old['last_name'] ?? '') ?>"></label>

            <label>Дата рождения <input type="date" name="birth_date" required value="<?= e($old['birth_date'] ?? '') ?>"></label>
            <?php if (!empty($errors['birth_date'])): ?><div class="err"><?= e($errors['birth_date']) ?></div><?php endif; ?>

            <label>Дата крещения (необязательно) <input type="date" name="baptism_date" value="<?= e($old['baptism_date'] ?? '') ?>"></label>

            <label>Приход <input name="parish" required value="<?= e($old['parish'] ?? '') ?>"></label>
            <?php if (!empty($errors['parish'])): ?><div class="err"><?= e($errors['parish']) ?></div><?php endif; ?>

            <label>Статус веры
                <select name="faith_status" required>
                    <option value="baptized"   <?= ($old['faith_status'] ?? '')==='baptized'   ? 'selected':'' ?>>Крещён(а)</option>
                    <option value="catechumen" <?= ($old['faith_status'] ?? '')==='catechumen' ? 'selected':'' ?>>Катехумен</option>
                    <option value="undecided"  <?= ($old['faith_status'] ?? '')==='undecided'  ? 'selected':'' ?>>Ещё не определился</option>
                </select>
            </label>

            <label>Цель знакомства
                <select name="purpose" required>
                    <option value="friendship"   <?= ($old['purpose'] ?? '')==='friendship'   ? 'selected':'' ?>>Дружба</option>
                    <option value="relationship" <?= ($old['purpose'] ?? '')==='relationship' ? 'selected':'' ?>>Отношения и семья</option>
                </select>
            </label>

            <label style="display:flex; align-items:flex-start; gap:10px; margin: 24px 0 16px; cursor:pointer;">
                <input type="checkbox" name="agree" value="1" required style="width:18px; height:18px; margin-top:2px; flex-shrink:0;">
                <span style="font-size:13px; color:var(--ink-soft); font-weight:400; line-height:1.4;">
                    Я принимаю <a href="/terms" target="_blank" style="color:var(--accent);">Пользовательское соглашение</a> и даю <a href="/personal-data" target="_blank" style="color:var(--accent);">согласие на обработку персональных данных</a>.
                </span>
            </label>
            <?php if (!empty($errors['agree'])): ?><div class="err" style="margin-top:-10px;"><?= e($errors['agree']) ?></div><?php endif; ?>

            <button type="submit" style="width: 100%;">Зарегистрироваться</button>
        </form>
        <p style="text-align:center; margin-top: 20px;">
            Уже есть аккаунт? <a href="/login">Войти</a>
        </p>
    </div>
</div>