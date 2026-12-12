<h1><?= e($user['first_name'] . ' ' . ($user['last_name'] ?? '')) ?>, <?= $age ?></h1>
<?php if ($user['avatar_path']): ?><img src="<?= e($user['avatar_path']) ?>" class="avatar-lg" alt=""><?php endif; ?>
<p><strong>Приход:</strong> <?= e($user['parish']) ?></p>
<p><strong>Статус веры:</strong> <?= e($user['faith_status']) ?></p>
<p><strong>Цель:</strong> <?= e($user['purpose']) ?></p>
<?php if ($user['bio']): ?><p><?= e($user['bio']) ?></p><?php endif; ?>
<?php if ($user['interests']): ?><p><strong>Интересы:</strong> <?= e($user['interests']) ?></p><?php endif; ?>
<?php foreach ($photos as $p): ?><img src="<?= e($p['file_path']) ?>" style="width:100px;height:100px;object-fit:cover;border-radius:8px;"><?php endforeach; ?>

<?php if ($user['id'] != current_user_id()): ?>
    <?php if ($request_status === 'approved'): ?>
        <p>✓ Переписка открыта.</p>
    <?php elseif ($request_status === 'pending'): ?>
        <p>⌛ Запрос отправлен, ожидается ответ.</p>
    <?php else: ?>
        <button onclick="openMessageRequest()">Написать</button>
    <?php endif; ?>
    <button onclick="openReport()">Пожаловаться</button>
    <button onclick="fetch('/block',{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest','Content-Type':'application/json'},body:JSON.stringify({user_id:<?= (int)$user['id'] ?>,_csrf:window.CSRF})}).then(()=>location.href='/feed')">Заблокировать</button>
<script>
    
function openMessageRequest() {
    const text = prompt('Сообщение (до 300 символов):');
    if (!text) return;
    const fd = new FormData();
    fd.append('to_user_id', <?= (int)$user['id'] ?>); fd.append('message', text); fd.append('_csrf', window.CSRF);
    fetch('/request', {method:'POST', body: fd, headers:{'X-Requested-With':'XMLHttpRequest'}})
        .then(r => r.json()).then(d => alert(d.ok ? 'Запрос отправлен' : (d.error || 'Ошибка')));
}

function openReport() {
    const reason = prompt('Причина:', 'inappropriate');
    if (!reason) return;
    const fd = new FormData();
    fd.append('user_id', <?= (int)$user['id'] ?>); fd.append('reason', reason); fd.append('_csrf', window.CSRF);
    fetch('/report', {method:'POST', body: fd, headers:{'X-Requested-With':'XMLHttpRequest'}})
        .then(r => r.json()).then(d => alert(d.ok ? 'Жалоба отправлена' : 'Ошибка'));
}

function doBlock() {
    if (!confirm('Заблокировать пользователя?')) return;
    const fd = new FormData();
    fd.append('user_id', <?= (int)$user['id'] ?>);
    fd.append('_csrf', window.CSRF);
    fetch('/block', {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': window.CSRF }
    }).then(() => location.href = '/feed');
}

</script>
<?php endif; ?>