<?php
function report_create(): void {
    require_login();
    csrf_check();
    $uid    = current_user_id();
    $target = (int)input('user_id');
    $reason = (string)input('reason');
    $comment = trim((string)input('comment')) ?: null;

    if ($target === $uid) json_response(['ok' => false], 400);
    if (!in_array($reason, ['spam','abuse','fake','inappropriate','other'], true))
        json_response(['ok' => false], 400);

    db()->prepare('INSERT INTO reports (reporter_id, reported_user_id, reason, comment) VALUES (?,?,?,?)')
        ->execute([$uid, $target, $reason, $comment]);
    json_response(['ok' => true]);
}

function block_create(): void {
    require_login();
    csrf_check();
    $uid    = current_user_id();
    $target = (int)input('user_id');
    if ($target === $uid) json_response(['ok' => false], 400);
    db()->prepare('INSERT IGNORE INTO blocks (blocker_id, blocked_id) VALUES (?,?)')
        ->execute([$uid, $target]);
    json_response(['ok' => true]);
}

function block_remove(): void {
    require_login();
    csrf_check();
    db()->prepare('DELETE FROM blocks WHERE blocker_id = ? AND blocked_id = ?')
        ->execute([current_user_id(), (int)input('user_id')]);
    json_response(['ok' => true]);
}