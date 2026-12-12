<div style="margin-bottom:8px;color:var(--ink-muted);font-size:13px;text-transform:uppercase;letter-spacing:.06em;font-weight:500;">
    Анкеты
</div>
<div id="feed" class="feed"></div>
<div id="feed-loading">Загрузка...</div>

<script>
(function () {
    const feed     = document.getElementById('feed');
    const loading  = document.getElementById('feed-loading');
    const exclude  = new Set();
    let loadingMore = false;

    const statusLabel  = s => ({baptized:'крещён(а)', catechumen:'катехумен', undecided:'не определился'}[s] || s);
    const purposeLabel = p => ({friendship:'дружба', relationship:'отношения и семья'}[p] || p);

    function escHtml(s) {
        return s ? String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])) : '';
    }

    async function loadMore() {
        if (loadingMore) return;
        loadingMore = true;
        loading.style.display = 'block';
        try {
            const fd = new FormData();
            fd.append('exclude', JSON.stringify(Array.from(exclude)));
            fd.append('_csrf', window.CSRF); // Берем токен из layout.php

            const res = await fetch('/feed/batch', {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': window.CSRF }
            });

            if (!res.ok) {
                loading.innerHTML = 'Ошибка загрузки (' + res.status + '). <a href="/feed">Обновите страницу</a>.';
                loadingMore = false;
                return;
            }

            const data = await res.json();
            if (!data || !Array.isArray(data.profiles)) {
                loading.textContent = 'Не удалось получить анкеты.';
                loadingMore = false;
                return;
            }
            if (!data.profiles.length) {
                loading.textContent = 'Пока больше нет анкет. Заходите позже ✝';
                loadingMore = false;
                return;
            }
            data.profiles.forEach(p => { exclude.add(p.id); feed.appendChild(renderCard(p)); });
        } catch (e) {
            console.error(e);
            loading.textContent = 'Ошибка сети.';
        } finally {
            loadingMore = false;
            loading.style.display = 'none';
        }
    }

    function renderCard(p) {
        const photo = p.avatar || (p.photos && p.photos[0]) || '';
        const d = document.createElement('div');
        d.className = 'feed-card';
        d.innerHTML = `
            <div class="feed-photo" style="${photo ? `background-image:url('${escHtml(photo)}')` : ''}"></div>
            <div class="feed-info">
                <h2>${escHtml(p.name)}, ${p.age}</h2>
                <p class="meta">✝ ${escHtml(p.parish)} · ${statusLabel(p.faith_status)} · ${purposeLabel(p.purpose)}</p>
                ${p.bio ? `<p>${escHtml(p.bio)}</p>` : ''}
                ${p.interests ? `<div class="interests"><strong>Интересы</strong>${escHtml(p.interests)}</div>` : ''}
                <div class="actions">
                    <button class="like ${p.liked ? 'active' : ''}" data-action="like">❤️ Нравится</button>
                    <button data-action="msg">✉️ Написать</button>
                    <button data-action="report" title="Пожаловаться">⚠️</button>
                </div>
            </div>`;

        d.querySelector('[data-action="like"]').addEventListener('click', async (ev) => {
            const fd = new FormData();
            fd.append('user_id', p.id); fd.append('_csrf', window.CSRF);
            const r = await fetch('/like', { method: 'POST', body: fd, headers: {'X-Requested-With':'XMLHttpRequest'} });
            if (r.ok) ev.currentTarget.classList.add('active');
        });

        d.querySelector('[data-action="msg"]').addEventListener('click', async () => {
            const text = prompt(`Сообщение для ${p.name} (до 300 символов):`);
            if (!text) return;
            const fd = new FormData();
            fd.append('to_user_id', p.id); fd.append('message', text); fd.append('_csrf', window.CSRF);
            const r = await fetch('/request', { method: 'POST', body: fd, headers: {'X-Requested-With':'XMLHttpRequest'} });
            const data = await r.json().catch(() => ({}));
            alert(data.ok ? 'Запрос отправлен — ждите ответа.' : (data.error || 'Ошибка'));
        });

        d.querySelector('[data-action="report"]').addEventListener('click', async () => {
            const reason = prompt('Причина (spam / abuse / fake / inappropriate / other):', 'inappropriate');
            if (!reason) return;
            const fd = new FormData();
            fd.append('user_id', p.id); fd.append('reason', reason); fd.append('_csrf', window.CSRF);
            const r = await fetch('/report', { method: 'POST', body: fd, headers: {'X-Requested-With':'XMLHttpRequest'} });
            const data = await r.json().catch(() => ({}));
            alert(data.ok ? 'Жалоба отправлена' : 'Ошибка');
        });

        return d;
    }

    window.addEventListener('scroll', () => {
        if (window.innerHeight + window.scrollY >= document.body.scrollHeight - 800) loadMore();
    });

    loadMore();
})();
</script>