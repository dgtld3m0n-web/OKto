<?php
function feed_index(): void {
    require_login();
    render('feed/index', ['title' => 'Лента']);
}

function feed_batch(): void {
    require_login();
    csrf_check();
    $uid = current_user_id();

    $excludeRaw = input('exclude', []);
    if (is_string($excludeRaw)) {
        $decoded = json_decode($excludeRaw, true);
        $exclude = is_array($decoded) ? $decoded : [];
    } else {
        $exclude = is_array($excludeRaw) ? $excludeRaw : [];
    }
    $exclude = array_values(array_filter(array_map('intval', $exclude), fn($v) => $v > 0));

    $excl = [$uid];
    $b = db()->prepare('SELECT blocked_id AS id FROM blocks WHERE blocker_id = ?
                        UNION
                        SELECT blocker_id AS id FROM blocks WHERE blocked_id = ?');
    $b->execute([$uid, $uid]);
    foreach ($b->fetchAll() as $r) $excl[] = (int)$r['id'];

    $excl = array_values(array_unique(array_merge($excl, $exclude)));
    $ph   = implode(',', array_fill(0, count($excl), '?'));

    $stmt = db()->prepare("
        SELECT u.id, u.first_name, u.last_name, u.birth_date, u.parish,
               u.faith_status, u.purpose, u.interests, u.bio, u.avatar_path
        FROM users u
        WHERE u.is_active = 1 AND u.id NOT IN ($ph)
        ORDER BY RAND()
        LIMIT 10
    ");
    $stmt->execute($excl);
    $rows = $stmt->fetchAll();

    $liked = [];
    if ($rows) {
        $ids = array_map(fn($r) => (int)$r['id'], $rows);
        $ph2 = implode(',', array_fill(0, count($ids), '?'));
        $l = db()->prepare("SELECT to_user_id FROM likes WHERE from_user_id = ? AND to_user_id IN ($ph2)");
        $l->execute(array_merge([$uid], $ids));
        foreach ($l->fetchAll() as $r) $liked[(int)$r['to_user_id']] = true;
    }

    $out = [];
    foreach ($rows as $u) {
        $p = db()->prepare('SELECT file_path FROM user_photos WHERE user_id = ? ORDER BY sort_order LIMIT 5');
        $p->execute([$u['id']]);
        $out[] = [
            'id'           => (int)$u['id'],
            'name'         => trim($u['first_name'] . ' ' . ($u['last_name'] ?? '')),
            'age'          => calc_age($u['birth_date']),
            'parish'       => $u['parish'],
            'faith_status' => $u['faith_status'],
            'purpose'      => $u['purpose'],
            'interests'    => $u['interests'],
            'bio'          => $u['bio'],
            'avatar'       => $u['avatar_path'],
            'photos'       => array_column($p->fetchAll(), 'file_path'),
            'liked'        => isset($liked[(int)$u['id']]),
        ];
    }
    json_response(['profiles' => $out]);
}

function feed_like(): void {
    require_login();
    csrf_check();
    $uid    = current_user_id();
    $target = (int)input('user_id');

    if ($target === $uid) json_response(['ok' => false, 'error' => 'self'], 400);

    $ok = db()->prepare('SELECT 1 FROM users WHERE id = ? AND is_active = 1');
    $ok->execute([$target]);
    if (!$ok->fetch()) json_response(['ok' => false, 'error' => 'not_found'], 404);

    $blk = db()->prepare('SELECT 1 FROM blocks
        WHERE (blocker_id=? AND blocked_id=?) OR (blocker_id=? AND blocked_id=?)');
    $blk->execute([$uid, $target, $target, $uid]);
    if ($blk->fetch()) json_response(['ok' => false, 'error' => 'blocked'], 403);

    db()->prepare('INSERT IGNORE INTO likes (from_user_id, to_user_id) VALUES (?, ?)')
        ->execute([$uid, $target]);
    json_response(['ok' => true]);
}