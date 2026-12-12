<h1>Чат с <?= e($other['first_name']) ?></h1>
<div class="chat" id="chat"></div>
<form class="chat-input" id="sendForm">
    <input type="text" id="msgInput" placeholder="Сообщение..." autocomplete="off" required>
    <button type="submit">Отправить</button>
</form>

<script>
(function () {
    const cid  = <?= (int)$conversation['id'] ?>;
    const me   = <?= (int)current_user_id() ?>;
    const chat = document.getElementById('chat');
    let lastId = 0, timer = null;

    function append(m) {
        const d = document.createElement('div');
        d.className = 'msg ' + (m.sender_id == me ? 'me' : 'other');
        d.textContent = m.body;
        chat.appendChild(d);
        if (m.id > lastId) lastId = m.id;
    }

    async function poll() {
        try {
            const r = await fetch(`/messages/${cid}/poll?since=${lastId}`, {headers:{'X-Requested-With':'XMLHttpRequest'}});
            const d = await r.json();
            if (d.ok) {
                d.messages.forEach(m => { if (m.id > lastId) append(m); });
                chat.scrollTop = chat.scrollHeight;
            }
        } catch (e) { /* ignore */ }
        timer = setTimeout(poll, 4000);
    }

    document.getElementById('sendForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const input = document.getElementById('msgInput');
        const body  = input.value.trim();
        if (!body) return;
        input.value = '';
        const fd = new FormData();
        fd.append('body', body);
        fd.append('_csrf', window.CSRF);
        await fetch(`/messages/${cid}/send`, {method:'POST', body: fd, headers:{'X-Requested-With':'XMLHttpRequest'}});
        clearTimeout(timer); poll();
    });

    poll();
})();
</script>