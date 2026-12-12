<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="<?= csrf_token() ?>">
<title><?= e($title ?? 'OKto') ?> · OKto</title>
<!-- Жесткий сброс кэша стилей -->
<link rel="stylesheet" href="/assets/css/style.css?v=<?= time() ?>">
<link rel="icon" href="data:,">
</head>
<body>
<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$navActive = function (array $prefixes) use ($currentPath): bool {
    foreach ($prefixes as $p) {
        if ($currentPath === $p || str_starts_with($currentPath, $p . '/')) return true;
    }
    return false;
};
$navItems = [
    [
        'href'  => '/feed', 'label' => 'Лента', 'paths' => ['/feed'],
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>',
    ],
    [
        'href'  => '/requests', 'label' => 'Запросы', 'paths' => ['/requests', '/request'],
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12c3-3 6-4 9-4 2 0 4 1 5 3l4-1-2 4-1 2c-1 1-3 2-6 2-4 0-7-2-9-6z"/><circle cx="17" cy="10.5" r=".7" fill="currentColor" stroke="none"/></svg>',
    ],
    [
        'href'  => '/messages', 'label' => 'Сообщения', 'paths' => ['/messages'],
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
    ],
    [
        'href'  => '/profile/edit', 'label' => 'Профиль', 'paths' => ['/profile'],
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
    ],
];
?>
<header class="topbar">
    <a href="/" class="logo">OKto</a>
    
    <!-- Меню для компьютера -->
    <nav class="desktop-nav">
        <?php if (is_logged_in()): ?>
            <a href="/feed">Лента</a>
            <a href="/requests">Запросы</a>
            <a href="/messages">Сообщения</a>
            <a href="/profile/edit">Профиль</a>
            <?php if (is_admin()): ?><a href="/admin/reports">Админ</a><?php endif; ?>
        <?php else: ?>
            <a href="/login">Вход</a>
            <a href="/register">Регистрация</a>
        <?php endif; ?>
    </nav>

    <!-- Кнопка аккаунта (Шестеренка) -->
    <?php if (is_logged_in()): ?>
        <a href="/account" class="account-btn" title="Аккаунт и настройки">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="3"/>
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
            </svg>
        </a>
    <?php endif; ?>
</header>

<main class="container">
    <?php if ($m = flash('success')): ?><div class="flash flash-success">✓ <?= e($m) ?></div><?php endif; ?>
    <?php if ($m = flash('error')):   ?><div class="flash flash-error">⚠ <?= e($m) ?></div><?php endif; ?>
    <?= $content ?>
</main>

<!-- Нижнее меню (только для телефонов) -->
<?php if (is_logged_in()): ?>
<nav class="bottom-nav" aria-label="Основная навигация">
    <?php foreach ($navItems as $item): ?>
        <?php $active = $navActive($item['paths']); ?>
        <a href="<?= e($item['href']) ?>" class="bottom-nav-item<?= $active ? ' active' : '' ?>">
            <span class="bottom-nav-icon"><?= $item['icon'] ?></span>
            <span class="bottom-nav-label"><?= e($item['label']) ?></span>
        </a>
    <?php endforeach; ?>
</nav>
<?php endif; ?>

<script>
    window.CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
</script>
<script src="/assets/js/app.js?v=<?= time() ?>"></script>
</body>
</html>