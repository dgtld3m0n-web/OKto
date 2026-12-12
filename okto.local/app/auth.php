<?php
function auth_login(int $id, bool $admin = false): void {
    session_regenerate_id(true);
    $_SESSION['user_id']  = $id;
    $_SESSION['is_admin'] = $admin;
}

function auth_logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}