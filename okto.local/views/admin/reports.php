<h1>Жалобы</h1>
<?php if (!$reports): ?><p>Открытых жалоб нет.</p><?php endif; ?>
<?php foreach ($reports as $r): ?>
    <div class="report-item">
        <p><strong>От:</strong> <?= e($r['reporter_name']) ?> → <strong>На:</strong> <?= e($r['reported_name']) ?></p>
        <p><strong>Причина:</strong> <?= e($r['reason']) ?></p>
        <?php if ($r['comment']): ?><p><em><?= e($r['comment']) ?></em></p><?php endif; ?>
        <form method="post" action="/admin/reports/<?= (int)$r['id'] ?>/resolve" style="display:inline;">
            <?= csrf_field() ?>
            <button name="status" value="resolved">Решено</button>
            <button name="status" value="dismissed">Отклонить</button>
        </form>
        <form method="post" action="/admin/users/<?= (int)$r['reported_user_id'] ?>/disable" style="display:inline;">
            <?= csrf_field() ?>
            <button>Заблокировать пользователя</button>
        </form>
    </div>
<?php endforeach; ?>