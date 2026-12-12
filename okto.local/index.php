<?php
declare(strict_types=1);

$sessionDir = __DIR__ . '/storage/sessions';
if (!is_dir($sessionDir)) {
    @mkdir($sessionDir, 0777, true);
}
ini_set('session.save_path', $sessionDir);
ini_set('session.cookie_httponly', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_samesite', 'Lax');

session_start();

require __DIR__ . '/app/config.php';
require __DIR__ . '/app/db.php';
require __DIR__ . '/app/helpers.php';
require __DIR__ . '/app/auth.php';
require __DIR__ . '/app/view.php';

require __DIR__ . '/app/controllers/auth.php';
require __DIR__ . '/app/controllers/profile.php';
require __DIR__ . '/app/controllers/photos.php';
require __DIR__ . '/app/controllers/feed.php';
require __DIR__ . '/app/controllers/messages.php';
require __DIR__ . '/app/controllers/reports.php';
require __DIR__ . '/app/controllers/admin.php';

$route = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/', '/') ?: '/';

switch (true) {
    case $route === '/':
        if (is_logged_in()) redirect('/feed');
        render('landing', ['title' => 'OKto']);
        break;

    case $route === '/register': auth_register();       break;
    case $route === '/account': auth_account();          break;
    case $route === '/privacy': legal_privacy();         break;
    case $route === '/terms': legal_terms();           break;
    case $route === '/personal-data': legal_personal_data();   break;
    case $route === '/login': auth_login_view();     break;
    case $route === '/logout': auth_logout_view();    break;
    case $route === '/forgot': auth_forgot();   break;
    case $route === '/reset': auth_reset();    break;
    case $route === '/feed': feed_index();        break;
    case $route === '/feed/batch': feed_batch();        break;
    case $route === '/like': feed_like();         break;
    case $route === '/profile/edit': profile_edit_view(); break;
    case preg_match('#^/profile/(\d+)$#', $route, $m) === 1: profile_view((int)$m[1]); break;
    case $route === '/photos/upload': photo_upload();   break;
    case $route === '/photos/delete': photo_delete();   break;
    case $route === '/messages': conversations_list(); break;
    case preg_match('#^/messages/(\d+)$#',        $route, $m) === 1: conversation_view((int)$m[1]);     break;
    case preg_match('#^/messages/(\d+)/poll$#',   $route, $m) === 1: conversation_messages((int)$m[1]); break;
    case preg_match('#^/messages/(\d+)/send$#',   $route, $m) === 1: conversation_send((int)$m[1]);     break;
    case $route === '/request': message_request_create();  break;
    case $route === '/request/respond': message_request_respond(); break;
    case $route === '/requests': message_requests_list();   break;
    case $route === '/report': report_create(); break;
    case $route === '/block': block_create();  break;
    case $route === '/unblock': block_remove();  break;
    case $route === '/admin/reports': admin_reports(); break;
    case preg_match('#^/admin/reports/(\d+)/resolve$#', $route, $m) === 1: admin_report_resolve((int)$m[1]); break;
    case preg_match('#^/admin/users/(\d+)/disable$#',   $route, $m) === 1: admin_user_disable((int)$m[1]);   break;

    default:
        http_response_code(404);
        render('errors/404', ['title' => 'Страница не найдена']);
}