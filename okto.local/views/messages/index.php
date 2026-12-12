<h1>Сообщения</h1>
<?php if (!$conversations): ?>
    <p>Пока нет переписок. Начните с ленты — отправьте кому-то запрос.</p>
<?php else: ?>
<div class="messages-list">
    <?php foreach ($conversations as $c): ?>
        <a class="item" href="/messages/<?= (int)$c['id'] ?>">
            <div class="avatar" style="background-image:url('<?= e($c['other']['avatar_path'] ?? '') ?>')"></div>
            <div>
                <strong><?= e($c['other']['first_name']) ?></strong>
                <div class="preview"><?= e(mb_substr((string)($c['last_body'] ?? ''), 0, 60)) ?></div>
            </div>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>