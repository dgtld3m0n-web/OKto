<h1>Мой профиль</h1>

<div class="avatar-block">
    <?php if ($user['avatar_path']): ?>
        <img src="<?= e($user['avatar_path']) ?>" class="avatar-lg" alt="">
    <?php endif; ?>
    <form method="post" action="/photos/upload" enctype="multipart/form-data" style="margin-top:8px;">
        <?= csrf_field() ?>
        <input type="hidden" name="kind" value="avatar">
        <input type="file" name="photo" accept="image/*" required>
        <button type="submit">Обновить аватар</button>
    </form>
</div>

<h3>Доп. фотографии (макс. 5)</h3>
<div class="photo-grid">
<?php foreach ($photos as $p): ?>
    <div class="photo-item">
        <img src="<?= e($p['file_path']) ?>" alt="">
        <button type="button" data-delete="<?= (int)$p['id'] ?>">Удалить</button>
    </div>
<?php endforeach; ?>
</div>
<?php if (count($photos) < 5): ?>
<form method="post" action="/photos/upload" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="file" name="photo" accept="image/*" required>
    <button type="submit">Добавить фото</button>
</form>
<?php endif; ?>

<h3>Данные профиля</h3>
<form method="post" action="/profile/edit">
    <?= csrf_field() ?>
    <label>Имя <input name="first_name" required value="<?= e($user['first_name']) ?>"></label>
    <label>Фамилия <input name="last_name" value="<?= e($user['last_name'] ?? '') ?>"></label>
    <label>Приход <input name="parish" required value="<?= e($user['parish']) ?>"></label>
    <label>Статус веры
        <select name="faith_status">
            <?php foreach (['baptized'=>'Крещён(а)','catechumen'=>'Катехумен','undecided'=>'Не определился'] as $k=>$v): ?>
                <option value="<?= $k ?>" <?= $user['faith_status']===$k?'selected':'' ?>><?= $v ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Цель
        <select name="purpose">
            <?php foreach (['friendship'=>'Дружба','marriage'=>'Отношения и семья'] as $k=>$v): ?>
                <option value="<?= $k ?>" <?= $user['purpose']===$k?'selected':'' ?>><?= $v ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Дата крещения <input type="date" name="baptism_date" value="<?= e($user['baptism_date'] ?? '') ?>"></label>
    <label>Интересы (через запятую) <input name="interests" value="<?= e($user['interests'] ?? '') ?>" placeholder="Литургия, паломничество, ..."></label>
    <label>О себе <textarea name="bio" rows="4"><?= e($user['bio'] ?? '') ?></textarea></label>
    <button type="submit">Сохранить</button>
</form>

<?php if (is_admin()): ?>
    <p style="margin-top:32px;text-align:center;">
        <a href="/admin/reports" style="font-size:14px;color:var(--ink-muted);">
            ⚙️ Админ-панель
        </a>
    </p>
<?php endif; ?>

<script>
document.querySelectorAll('[data-delete]').forEach(b => b.addEventListener('click', async () => {
    if (!confirm('Удалить фото?')) return;
    const fd = new FormData();
    fd.append('id', b.dataset.delete);
    fd.append('_csrf', window.CSRF);
    const r = await fetch('/photos/delete', {method:'POST', body: fd, headers:{'X-Requested-With':'XMLHttpRequest'}});
    if (r.ok) location.reload();
}));
</script>