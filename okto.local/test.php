<?php
header('Content-Type: text/plain; charset=utf-8');
session_start();

echo "=== ДИАГНОСТИКА СЕССИИ ===\n\n";
echo "1. ID текущей сессии: " . session_id() . "\n";
echo "2. Путь к файлам сессий (save_path): " . ini_get('session.save_path') . "\n";
echo "3. Куки сессии пришли от браузера? ";
if (isset($_COOKIE['PHPSESSID'])) {
    echo "ДА (" . $_COOKIE['PHPSESSID'] . ")\n";
} else {
    echo "НЕТ (кука не пришла!)\n";
}

echo "4. CSRF токен в сессии: " . ($_SESSION['csrf'] ?? 'ПУСТО') . "\n\n";

// Тест AJAX запроса
if (isset($_POST['test'])) {
    echo "=== РЕЗУЛЬТАТ AJAX ТЕСТА ===\n";
    echo "Токен из заголовка X-CSRF-Token: " . ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? 'НЕТ') . "\n";
    echo "Токен из формы (_csrf): " . ($_POST['_csrf'] ?? 'НЕТ') . "\n";
    $match = hash_equals($_SESSION['csrf'] ?? '', $_POST['_csrf'] ?? '');
    echo "Совпадают ли они? " . ($match ? "ДА ✅" : "НЕТ ❌") . "\n";
    exit;
}
?>
<form id="f" method="POST">
    <input type="hidden" name="test" value="1">
    <input type="hidden" name="_csrf" value="<?= $_SESSION['csrf'] ?? '' ?>">
</form>
<script>
    fetch('test.php', {
        method: 'POST',
        body: new FormData(document.getElementById('f')),
        headers: { 'X-CSRF-Token': '<?= $_SESSION['csrf'] ?? '' ?>' }
    }).then(r => r.text()).then(t => {
        document.body.innerHTML = '<pre>' + t + '</pre>';
    });
</script>