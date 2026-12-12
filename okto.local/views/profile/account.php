<h1>Мой аккаунт</h1>
<p style="color:var(--ink-soft);margin-bottom:24px;">Настройки приложения и юридическая информация.</p>

<div class="account-sections" style="display:flex; flex-direction:column; gap:12px; max-width:500px;">
    <a href="/profile/edit" class="btn" style="background:var(--surface); color:var(--ink); border:1px solid var(--border); justify-content:flex-start;">
        <span style="font-size:18px; margin-right:8px;">👤</span> Редактировать профиль
    </a>
    
    <?php if (is_admin()): ?>
    <a href="/admin/reports" class="btn" style="background:var(--surface); color:var(--accent); border:1px solid var(--border); justify-content:flex-start;">
        <span style="font-size:18px; margin-right:8px;">⚙️</span> Админ-панель
    </a>
    <?php endif; ?>

    <hr style="border:none; border-top:1px solid var(--border); margin:12px 0;">

    <h3 style="margin-top:0;">Документы</h3>
    <a href="/privacy" target="_blank" style="color:var(--ink-soft); font-size:15px; text-decoration:none;">Политика конфиденциальности</a>
    <a href="/terms" target="_blank" style="color:var(--ink-soft); font-size:15px; text-decoration:none;">Пользовательское соглашение</a>
    <a href="/personal-data" target="_blank" style="color:var(--ink-soft); font-size:15px; text-decoration:none;">Согласие на обработку данных</a>

    <hr style="border:none; border-top:1px solid var(--border); margin:12px 0;">

    <button type="button" class="btn" onclick="clearCacheAndReload()" style="background:var(--surface); color:var(--ink-soft); border:1px solid var(--border); justify-content:flex-start;">
        <span style="font-size:18px; margin-right:8px;">🧹</span> Очистить кэш и перезагрузить
    </button>

    <a href="/logout" class="btn" style="background:var(--danger-bg); color:var(--danger); border:1px solid transparent; justify-content:flex-start; margin-top:16px;">
        <span style="font-size:18px; margin-right:8px;">🚪</span> Выйти из аккаунта
    </a>
</div>

<script>
function clearCacheAndReload() {
    if (!confirm('Очистить локальный кэш и перезагрузить страницу?')) return;
    localStorage.clear();
    sessionStorage.clear();
    if ('caches' in window) {
        caches.keys().then(names => {
            for (let name of names) caches.delete(name);
        });
    }
    // Принудительная перезагрузка без кэша
    location.reload(true); 
}
</script>