<?php
function config(): array {
    static $c = null;
    return $c ??= require __DIR__ . '/config.php';
}

function e(?string $s): string {
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never {
    header("Location: $url");
    exit;
}

function json_input(): array {
    static $parsed = null, $done = false;
    if ($done) return $parsed;
    $done = true;
    $raw = file_get_contents('php://input');
    if ($raw === '') return $parsed = [];
    $d = json_decode($raw, true);
    return $parsed = is_array($d) ? $d : [];
}

function input(string $key, $default = null) {
    if (array_key_exists($key, $_POST)) return $_POST[$key];
    if (array_key_exists($key, $_GET))  return $_GET[$key];
    $j = json_input();
    return $j[$key] ?? $default;
}

function json_response($data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['_csrf'] ?? null;
    if ($token === null) {
        $token = json_input()['_csrf'] ?? null;
    }

    $sessionToken = $_SESSION['csrf'] ?? '';

    if (!hash_equals($sessionToken, (string)$token)) {
        http_response_code(419);
        if (is_ajax()) {
            // ОТЛАДКА: показываем, что пришло и что лежит в сессии
            json_response([
                'ok' => false, 
                'error' => 'csrf',
                'debug' => [
                    'received_token' => $token,
                    'session_token'  => $sessionToken,
                    'session_id_php' => session_id(),
                    'cookie_id'      => $_COOKIE['PHPSESSID'] ?? 'КУКИ НЕТ!',
                    'all_cookies'    => $_COOKIE
                ]
            ], 419);
        }
        die('CSRF token mismatch');
    }
}

function flash(string $key, ?string $val = null): ?string {
    if ($val !== null) { $_SESSION['flash'][$key] = $val; return null; }
    $v = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $v;
}

function is_ajax(): bool {
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'
        || str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
}

function calc_age(string $birth_date): int {
    try {
        return (new DateTime($birth_date))->diff(new DateTime())->y;
    } catch (Throwable) {
        return 0;
    }
}

function is_logged_in(): bool   { return !empty($_SESSION['user_id']); }
function current_user_id(): ?int{ return $_SESSION['user_id'] ?? null; }
function is_admin(): bool       { return !empty($_SESSION['is_admin']); }

function require_login(): void {
    if (!is_logged_in()) {
        if (is_ajax()) json_response(['ok' => false, 'error' => 'auth'], 401);
        flash('error', 'Войдите в аккаунт');
        redirect('/login');
    }
}

function require_admin(): void {
    if (!is_admin()) {
        http_response_code(403);
        die('Forbidden');
    }
}

function send_reset_email(string $to, string $resetUrl): void {
    $cfg  = config()['app'];
    $from = $cfg['mail_from'];
    $name = $cfg['mail_from_name'];

    $subject = '=?UTF-8?B?' . base64_encode('Восстановление пароля OKto') . '?=';
    $body    = "Здравствуйте!\r\n\r\n"
             . "Вы запросили восстановление пароля на OKto.\r\n"
             . "Перейдите по ссылке, чтобы задать новый пароль:\r\n\r\n"
             . $resetUrl . "\r\n\r\n"
             . "Ссылка действует 1 час. Если вы не запрашивали сброс — просто проигнорируйте это письмо.\r\n\r\n"
             . "— OKto";

    $headers = "From: $name <$from>\r\n"
             . "Reply-To: $from\r\n"
             . "Content-Type: text/plain; charset=UTF-8\r\n"
             . "Content-Transfer-Encoding: 8bit\r\n"
             . "MIME-Version: 1.0";

    @mail($to, $subject, $body, $headers);

    $log = $cfg['mail_log_path'];
    $dir = dirname($log);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $entry = str_repeat('=', 70) . "\n"
           . 'To:      ' . $to . "\n"
           . 'Date:    ' . date('Y-m-d H:i:s') . "\n"
           . 'Subject: Восстановление пароля OKto' . "\n"
           . "\n" . $body . "\n";
    @file_put_contents($log, $entry, FILE_APPEND | LOCK_EX);
}

function base_url(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'okto.local';
    return $scheme . '://' . $host;
}