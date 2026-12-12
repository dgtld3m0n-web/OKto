<h1>Запросы на переписку</h1>
<?php if (!$requests): ?>
    <p>Активных запросов нет.</p>
<?php else: ?>
    <?php foreach ($requests as $r): ?>
        <div class="request-item">
            <strong><?= e($r['first_name']) ?></strong>
            <p><?= e($r['initial_message']) ?></p>
            <button data-respond="approve" data-id="<?= (int)$r['id'] ?>">Одобрить</button>
            <button data-respond="decline" data-id="<?= (int)$r['id'] ?>">Отклонить</button>
        </div>
    <?php endforeach; ?>
<script>
document.querySelectorAll('[data-respond]').forEach(b => b.addEventListener('click', async () => {
    const fd = new FormData();
    fd.append('request_id', b.dataset.id);
    fd.append('action', b.dataset.respond);
    fd.append('_csrf', window.CSRF);
    const r = await fetch('/request/respond', {method:'POST', body: fd, headers:{'X-Requested-With':'XMLHttpRequest'}});
    const d = await r.json();
    if (d.ok) { if (d.conversation_id) location.href = '/messages/' + d.conversation_id; else location.reload(); }
    else alert(d.error || 'Ошибка');
}));
</script>
<?php endif; ?>