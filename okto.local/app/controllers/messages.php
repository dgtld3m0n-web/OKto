<?php
function message_request_create(): void {
    require_login();
    csrf_check();
    $uid    = current_user_id();
    $target = (int)input('to_user_id');
    $body   = trim((string)input('message'));

    if ($target === $uid) json_response(['ok' => false, 'error' => 'self'], 400);
    if ($body === '' || mb_strlen($body) > 300)
        json_response(['ok' => false, 'error' => 'Сообщение 1–300 символов'], 400);

    // Уже есть pending
    $ex = db()->prepare("SELECT 1 FROM message_requests
                         WHERE from_user_id=? AND to_user_id=? AND status='pending'");
    $ex->execute([$uid, $target]);
    if ($ex->fetch()) json_response(['ok' => false, 'error' => 'Запрос уже отправлен'], 400);

    // Лимит 10/день
    $c = db()->prepare('SELECT COUNT(*) FROM message_requests
                        WHERE from_user_id=? AND created_at > NOW() - INTERVAL 1 DAY');
    $c->execute([$uid]);
    if ((int)$c->fetchColumn() >= 10)
        json_response(['ok' => false, 'error' => 'Дневной лимит: 10 запросов'], 429);

    db()->prepare('INSERT INTO message_requests (from_user_id, to_user_id, initial_message) VALUES (?,?,?)')
        ->execute([$uid, $target, $body]);
    json_response(['ok' => true, 'request_id' => (int)db()->lastInsertId()]);
}

function message_requests_list(): void {
    require_login();
    $stmt = db()->prepare("
        SELECT mr.*, u.first_name, u.last_name, u.avatar_path
        FROM message_requests mr
        JOIN users u ON u.id = mr.from_user_id
        WHERE mr.to_user_id = ? AND mr.status = 'pending'
        ORDER BY mr.created_at DESC
    ");
    $stmt->execute([current_user_id()]);
    render('messages/requests', ['title' => 'Запросы', 'requests' => $stmt->fetchAll()]);
}

function message_request_respond(): void {
    require_login();
    csrf_check();
    $uid    = current_user_id();
    $rid    = (int)input('request_id');
    $action = (string)input('action');

    $stmt = db()->prepare("SELECT * FROM message_requests
                           WHERE id=? AND to_user_id=? AND status='pending'");
    $stmt->execute([$rid, $uid]);
    $req = $stmt->fetch();
    if (!$req) json_response(['ok' => false, 'error' => 'not_found'], 404);

    if ($action === 'approve') {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE message_requests SET status='approved', responded_at=NOW() WHERE id=?")
                ->execute([$rid]);

            $a = min((int)$req['from_user_id'], (int)$req['to_user_id']);
            $b = max((int)$req['from_user_id'], (int)$req['to_user_id']);

            $up = $pdo->prepare('INSERT INTO conversations (user_a_id, user_b_id, created_at, last_message_at)
                                 VALUES (?,?,NOW(),NOW())
                                 ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)');
            $up->execute([$a, $b]);
            $cid = (int)$pdo->lastInsertId();

            $pdo->prepare('INSERT INTO messages (conversation_id, sender_id, body) VALUES (?,?,?)')
                ->execute([$cid, (int)$req['from_user_id'], $req['initial_message']]);

            $pdo->commit();
            json_response(['ok' => true, 'conversation_id' => $cid]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            json_response(['ok' => false, 'error' => 'server'], 500);
        }
    }

    db()->prepare("UPDATE message_requests SET status='declined', responded_at=NOW() WHERE id=?")
        ->execute([$rid]);
    json_response(['ok' => true]);
}

function conversations_list(): void {
    require_login();
    $uid = current_user_id();

    $stmt = db()->prepare("
        SELECT c.id, c.last_message_at,
            CASE WHEN c.user_a_id = ? THEN c.user_b_id ELSE c.user_a_id END AS other_id,
            (SELECT body      FROM messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) AS last_body,
            (SELECT sender_id FROM messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) AS last_sender
        FROM conversations c
        WHERE c.user_a_id = ? OR c.user_b_id = ?
        ORDER BY c.last_message_at DESC
    ");
    $stmt->execute([$uid, $uid, $uid]);
    $convos = $stmt->fetchAll();

    foreach ($convos as &$c) {
        $u = db()->prepare('SELECT id, first_name, last_name, avatar_path FROM users WHERE id = ?');
        $u->execute([$c['other_id']]);
        $c['other'] = $u->fetch() ?: ['first_name' => '—', 'avatar_path' => null];
    }
    unset($c);

    render('messages/index', ['title' => 'Сообщения', 'conversations' => $convos]);
}

function conversation_view(int $id): void {
    require_login();
    $uid = current_user_id();

    $stmt = db()->prepare('SELECT * FROM conversations WHERE id = ? AND (user_a_id = ? OR user_b_id = ?)');
    $stmt->execute([$id, $uid, $uid]);
    $c = $stmt->fetch();
    if (!$c) {
        http_response_code(404);
        render('errors/404', ['title' => 'Не найдено']);
        return;
    }
    $other = (int)$c['user_a_id'] === $uid ? (int)$c['user_b_id'] : (int)$c['user_a_id'];
    $u = db()->prepare('SELECT id, first_name, last_name, avatar_path FROM users WHERE id = ?');
    $u->execute([$other]);
    $other_user = $u->fetch();

    render('messages/conversation', [
        'title'        => 'Чат с ' . $other_user['first_name'],
        'conversation' => $c,
        'other'        => $other_user,
    ]);
}

function conversation_messages(int $id): void {
    require_login();
    $uid   = current_user_id();
    $since = (int)input('since', 0);

    $check = db()->prepare('SELECT 1 FROM conversations WHERE id = ? AND (user_a_id = ? OR user_b_id = ?)');
    $check->execute([$id, $uid, $uid]);
    if (!$check->fetch()) json_response(['ok' => false], 404);

    $m = db()->prepare('SELECT id, sender_id, body, created_at FROM messages
                        WHERE conversation_id = ? AND id > ? ORDER BY id ASC LIMIT 200');
    $m->execute([$id, $since]);

    db()->prepare('UPDATE messages SET read_at = NOW()
                   WHERE conversation_id = ? AND sender_id != ? AND read_at IS NULL')
        ->execute([$id, $uid]);

    json_response(['ok' => true, 'messages' => $m->fetchAll()]);
}

function conversation_send(int $id): void {
    require_login();
    csrf_check();
    $uid  = current_user_id();
    $body = trim((string)input('body'));

    if ($body === '' || mb_strlen($body) > 2000)
        json_response(['ok' => false, 'error' => 'Неверная длина'], 400);

    $check = db()->prepare('SELECT 1 FROM conversations WHERE id = ? AND (user_a_id = ? OR user_b_id = ?)');
    $check->execute([$id, $uid, $uid]);
    if (!$check->fetch()) json_response(['ok' => false], 404);

    db()->prepare('INSERT INTO messages (conversation_id, sender_id, body) VALUES (?,?,?)')
        ->execute([$id, $uid, $body]);
    db()->prepare('UPDATE conversations SET last_message_at = NOW() WHERE id = ?')->execute([$id]);

    json_response(['ok' => true, 'message_id' => (int)db()->lastInsertId()]);
}