<?php
function auth_register(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        render('auth/register', ['title' => 'Регистрация']);
        return;
    }
    csrf_check();

    $data = [
        'email'        => trim((string)input('email')),
        'phone'        => trim((string)input('phone')),
        'password'     => (string)input('password'),
        'password2'    => (string)input('password2'),
        'first_name'   => trim((string)input('first_name')),
        'last_name'    => trim((string)input('last_name')),
        'birth_date'   => (string)input('birth_date'),
        'baptism_date' => (string)input('baptism_date') ?: null,
        'parish'       => trim((string)input('parish')),
        'faith_status' => (string)input('faith_status'),
        'purpose'      => (string)input('purpose', 'friendship'),
    ];

    $errors = [];
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Некорректный email';
    if (strlen($data['password']) < 8)  $errors['password'] = 'Пароль минимум 8 символов';
    if ($data['phone'] === '') $errors['phone'] = 'Укажите телефон';
    if ($data['password'] !== $data['password2']) $errors['password2'] = 'Пароли не совпадают';
    if ($data['first_name'] === '')     $errors['first_name'] = 'Укажите имя';
    if ($data['parish'] === '')         $errors['parish'] = 'Укажите приход';
    if (!in_array($data['faith_status'], ['baptized','catechumen','undecided'], true))
        $errors['faith_status'] = 'Укажите статус веры';
    if (!in_array($data['purpose'], ['friendship','marriage'], true))
        $errors['purpose'] = 'Укажите цель';

    try {
        if (calc_age($data['birth_date']) < 18) $errors['birth_date'] = 'Сервис только для 18+';
    } catch (Throwable) {
        $errors['birth_date'] = 'Некорректная дата рождения';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) $errors['email'] = 'Этот email уже зарегистрирован';
    }

    if ($errors) {
        render('auth/register', ['title' => 'Регистрация', 'errors' => $errors, 'old' => $data]);
        return;
    }

    if (empty(input('agree'))) {
        $errors['agree'] = 'Необходимо ваше согласие на обработку данных';
    }

    $stmt = db()->prepare(
        'INSERT INTO users (email, password_hash, first_name, last_name, birth_date, baptism_date, parish, faith_status, purpose)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $data['email'],
        $data['phone'],
        password_hash($data['password'], PASSWORD_DEFAULT),
        $data['first_name'],
        $data['last_name'] ?: null,
        $data['birth_date'],
        $data['baptism_date'],
        $data['parish'],
        $data['faith_status'],
        $data['purpose'],
    ]);
    auth_login((int)db()->lastInsertId());
    flash('success', 'Добро пожаловать в OKto!');
    redirect('/profile/edit');
}

function auth_login_view(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        render('auth/login', ['title' => 'Вход']);
        return;
    }
    csrf_check();

    $email    = trim((string)input('email'));
    $password = (string)input('password');

    $stmt = db()->prepare('SELECT id, password_hash, is_admin, is_active FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $u = $stmt->fetch();

    if (!$u || !$u['is_active'] || !password_verify($password, $u['password_hash'])) {
        render('auth/login', ['title' => 'Вход', 'error' => 'Неверный email или пароль', 'old' => ['email' => $email]]);
        return;
    }
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    db()->prepare('UPDATE users SET last_active_at = NOW() WHERE id = ?')->execute([$u['id']]);
    auth_login((int)$u['id'], (bool)$u['is_admin']);
    flash('success', 'С возвращением!');
    redirect('/feed');
}

function auth_logout_view(): void {
    auth_logout();
    redirect('/');
}

function auth_forgot(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        render('auth/forgot', ['title' => 'Восстановление пароля']);
        return;
    }
    csrf_check();
    $email = trim((string)input('email'));

    // Не раскрываем, есть ли такой email. Всегда показываем одно и то же сообщение.
    $message = 'Если такой email зарегистрирован, мы отправили письмо со ссылкой для восстановления.';
    $devLink = null;

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = db()->prepare('SELECT id, is_active FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && $user['is_active']) {
            // Rate limit: не чаще, чем раз в 5 минут
            $rl = db()->prepare(
                'SELECT created_at FROM password_resets
                 WHERE user_id = ? AND created_at > NOW() - INTERVAL 5 MINUTE
                 ORDER BY id DESC LIMIT 1'
            );
            $rl->execute([$user['id']]);
            $last = $rl->fetchColumn();

            if (!$last) {
                $token     = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                $ttl       = (int)(config()['app']['reset_ttl'] ?? 3600);

                db()->prepare(
                    'INSERT INTO password_resets (user_id, token_hash, expires_at)
                     VALUES (?, ?, NOW() + INTERVAL ? SECOND)'
                )->execute([$user['id'], $tokenHash, $ttl]);

                $url = base_url() . '/reset?token=' . $token;
                send_reset_email($email, $url);

                if (!empty(config()['app']['debug'])) {
                    $devLink = $url;
                }
            }
        }
    }

    flash('success', $message);
    if ($devLink !== null) {
        $_SESSION['dev_reset_link'] = $devLink;
    }
    redirect('/forgot');
}

function auth_reset(): void {
    $token = (string)input('token', '');
    if ($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        flash('error', 'Ссылка недействительна или устарела');
        redirect('/login');
    }

    $tokenHash = hash('sha256', $token);
    $stmt = db()->prepare(
        'SELECT pr.id, pr.user_id, pr.expires_at, pr.used_at, u.email
         FROM password_resets pr
         JOIN users u ON u.id = pr.user_id
         WHERE pr.token_hash = ?
         LIMIT 1'
    );
    $stmt->execute([$tokenHash]);
    $reset = $stmt->fetch();

    $invalid = !$reset
        || $reset['used_at'] !== null
        || strtotime($reset['expires_at']) < time();

    if ($invalid) {
        flash('error', 'Ссылка недействительна или устарела');
        redirect('/login');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        render('auth/reset', ['title' => 'Новый пароль', 'token' => $token]);
        return;
    }

    csrf_check();
    $password  = (string)input('password');
    $password2 = (string)input('password2');

    $errors = [];
    if (strlen($password) < 8) {
        $errors['password'] = 'Пароль минимум 8 символов';
    }
    if ($password !== $password2) {
        $errors['password2'] = 'Пароли не совпадают';
    }
    if ($errors) {
        render('auth/reset', ['title' => 'Новый пароль', 'token' => $token, 'errors' => $errors]);
        return;
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $reset['user_id']]);

        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')
            ->execute([$reset['id']]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash('error', 'Не удалось сохранить пароль, попробуйте ещё раз');
        redirect('/forgot');
    }

    flash('success', 'Пароль обновлён. Войдите с новым паролем.');
    redirect('/login');
}

function auth_account(): void {
    require_login();
    render('profile/account', ['title' => 'Аккаунт']);
}

function legal_privacy(): void {
    render('legal/privacy', ['title' => 'Политика конфиденциальности']);
}
function legal_terms(): void {
    render('legal/terms', ['title' => 'Пользовательское соглашение']);
}
function legal_personal_data(): void {
    render('legal/personal-data', ['title' => 'Согласие на обработку персональных данных']);
}