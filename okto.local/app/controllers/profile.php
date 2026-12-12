<?php
function profile_view(int $id): void {
    require_login();

    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? AND is_active = 1');
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) {
        http_response_code(404);
        render('errors/404', ['title' => 'Не найдено']);
        return;
    }

    $photos = db()->prepare('SELECT * FROM user_photos WHERE user_id = ? ORDER BY sort_order, id');
    $photos->execute([$id]);

    $request_status = null;
    if ($id !== current_user_id()) {
        $r = db()->prepare('SELECT status FROM message_requests WHERE from_user_id = ? AND to_user_id = ? ORDER BY id DESC LIMIT 1');
        $r->execute([current_user_id(), $id]);
        $request_status = $r->fetchColumn() ?: null;
    }

    render('profile/view', [
        'title'          => $user['first_name'],
        'user'           => $user,
        'photos'         => $photos->fetchAll(),
        'age'            => calc_age($user['birth_date']),
        'request_status' => $request_status,
    ]);
}

function profile_edit_view(): void {
    require_login();
    $id = current_user_id();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $fields = [
            'first_name'   => trim((string)input('first_name')),
            'last_name'    => trim((string)input('last_name')) ?: null,
            'parish'       => trim((string)input('parish')),
            'faith_status' => (string)input('faith_status'),
            'purpose'      => (string)input('purpose'),
            'baptism_date' => (string)input('baptism_date') ?: null,
            'interests'    => trim((string)input('interests')) ?: null,
            'bio'          => trim((string)input('bio'))       ?: null,
        ];
        $err = [];
        if ($fields['first_name'] === '') $err[] = 'Укажите имя';
        if ($fields['parish'] === '')     $err[] = 'Укажите приход';
        if (!in_array($fields['faith_status'], ['baptized','catechumen','undecided'], true))
            $err[] = 'Некорректный статус веры';
        if (!in_array($fields['purpose'], ['friendship','marriage'], true))
            $err[] = 'Некорректная цель';

        if ($err) {
            flash('error', implode('. ', $err));
            redirect('/profile/edit');
        }

        $stmt = db()->prepare(
            'UPDATE users SET first_name=?, last_name=?, parish=?, faith_status=?, purpose=?,
             baptism_date=?, interests=?, bio=? WHERE id=?'
        );
        $stmt->execute([
            $fields['first_name'], $fields['last_name'],
            $fields['parish'], $fields['faith_status'], $fields['purpose'],
            $fields['baptism_date'], $fields['interests'], $fields['bio'], $id,
        ]);
        flash('success', 'Профиль обновлён');
        redirect('/profile/edit');
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    $photos = db()->prepare('SELECT * FROM user_photos WHERE user_id = ? ORDER BY sort_order, id');
    $photos->execute([$id]);

    render('profile/edit', ['title' => 'Мой профиль', 'user' => $user, 'photos' => $photos->fetchAll()]);
}