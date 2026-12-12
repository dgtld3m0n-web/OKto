<?php
function admin_reports(): void {
    require_admin();
    $stmt = db()->query("
        SELECT r.*, u1.first_name AS reporter_name, u2.first_name AS reported_name
        FROM reports r
        JOIN users u1 ON u1.id = r.reporter_id
        JOIN users u2 ON u2.id = r.reported_user_id
        WHERE r.status = 'open'
        ORDER BY r.created_at DESC
    ");
    render('admin/reports', ['title' => 'Жалобы', 'reports' => $stmt->fetchAll()]);
}

function admin_report_resolve(int $id): void {
    require_admin();
    csrf_check();
    $status = (string)input('status');
    if (!in_array($status, ['resolved','dismissed'], true)) redirect('/admin/reports');
    db()->prepare('UPDATE reports SET status = ?, resolved_at = NOW() WHERE id = ?')
        ->execute([$status, $id]);
    flash('success', 'Жалоба обработана');
    redirect('/admin/reports');
}

function admin_user_disable(int $id): void {
    require_admin();
    csrf_check();
    db()->prepare('UPDATE users SET is_active = 0 WHERE id = ? AND is_admin = 0')->execute([$id]);
    flash('success', 'Пользователь заблокирован');
    redirect('/admin/reports');
}