<?php
function photo_upload(): void {
    require_login();
    csrf_check();
    $cfg = config()['app'];

    if (empty($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        flash('error', 'Ошибка загрузки');
        redirect('/profile/edit');
    }
    $f = $_FILES['photo'];
    if ($f['size'] > $cfg['max_photo_size']) {
        flash('error', 'Файл больше 5 МБ');
        redirect('/profile/edit');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!in_array($mime, $cfg['allowed_mime'], true)) {
        flash('error', 'Только JPG, PNG или WEBP');
        redirect('/profile/edit');
    }

    $uid       = current_user_id();
    $is_avatar = input('kind') === 'avatar';
    $path      = save_photo($f['tmp_name'], $mime);
    if ($path === null) {
        flash('error', 'Не удалось сохранить фото. Проверьте папку uploads и её права.');
        redirect('/profile/edit');
    }

    if ($is_avatar) {
        $old = db()->prepare('SELECT avatar_path FROM users WHERE id = ?');
        $old->execute([$uid]);
        $old = $old->fetchColumn();
        db()->prepare('UPDATE users SET avatar_path = ? WHERE id = ?')->execute([$path, $uid]);
        if ($old) {
            $fp = __DIR__ . '/../../' . ltrim($old, '/');
            if (is_file($fp)) @unlink($fp);
        }
    } else {
        $c = db()->prepare('SELECT COUNT(*) FROM user_photos WHERE user_id = ?');
        $c->execute([$uid]);
        if ((int)$c->fetchColumn() >= $cfg['max_extra_photos']) {
            flash('error', 'Максимум ' . $cfg['max_extra_photos'] . ' фото');
            redirect('/profile/edit');
        }
        $max = db()->prepare('SELECT COALESCE(MAX(sort_order),0)+1 FROM user_photos WHERE user_id = ?');
        $max->execute([$uid]);
        db()->prepare('INSERT INTO user_photos (user_id, file_path, sort_order) VALUES (?,?,?)')
            ->execute([$uid, $path, (int)$max->fetchColumn()]);
    }
    flash('success', 'Фото загружено');
    redirect('/profile/edit');
}

function photo_delete(): void {
    require_login();
    csrf_check();
    $id  = (int)input('id');
    $uid = current_user_id();
    $stmt = db()->prepare('SELECT file_path FROM user_photos WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $uid]);
    $path = $stmt->fetchColumn();
    if ($path) {
        db()->prepare('DELETE FROM user_photos WHERE id = ? AND user_id = ?')->execute([$id, $uid]);
        $fp = __DIR__ . '/../../' . ltrim($path, '/');
        if (is_file($fp)) @unlink($fp);
    }
    if (is_ajax()) json_response(['ok' => true]);
    redirect('/profile/edit');
}

function save_photo(string $tmp, string $mime): ?string {
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null) {
        return null;
    }

    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    $dir  = config()['app']['upload_dir'];

    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0755, true) && !is_dir($dir)) {
            error_log("[OKto] uploads dir missing and mkdir failed: $dir");
            return null;
        }
    }
    if (!is_writable($dir)) {
        error_log("[OKto] uploads dir not writable: $dir");
        return null;
    }

    $img = @imagecreatefromstring((string)file_get_contents($tmp));
    if ($img) {
        $w   = imagesx($img);
        $h   = imagesy($img);
        $max = 1200;
        if ($w > $max || $h > $max) {
            $r  = min($max / $w, $max / $h);
            $nw = (int)round($w * $r);
            $nh = (int)round($h * $r);
            $new = imagecreatetruecolor($nw, $nh);
            imagecopyresampled($new, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $new;
        }
        $ok = match ($ext) {
            'jpg'   => imagejpeg($img, "$dir/$name", 85),
            'png'   => imagepng($img,  "$dir/$name", 8),
            'webp'  => function_exists('imagewebp') ? imagewebp($img, "$dir/$name", 85) : false,
            default => false,
        };
        imagedestroy($img);
        if ($ok && is_file("$dir/$name")) {
            return '/uploads/' . $name;
        }
    }

    if (!@move_uploaded_file($tmp, "$dir/$name")) {
        error_log("[OKto] move_uploaded_file failed: $dir/$name");
        return null;
    }
    if (!is_file("$dir/$name")) {
        error_log("[OKto] file not found after move: $dir/$name");
        return null;
    }
    return '/uploads/' . $name;
}