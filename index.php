<?php
declare(strict_types=1);

// Deliberately restricted to the PHP development server on loopback.
// This is a local educational demo, not an authenticated production service.
$host = $_SERVER['HTTP_HOST'] ?? '';
if (PHP_SAPI !== 'cli-server' ||
    !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) ||
    !preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:[0-9]{1,5})?$/iD', $host)) {
    http_response_code(403);
    exit('Local demo only.');
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

require_once __DIR__ . '/function.php';
require_once __DIR__ . '/database_connection.php';

$error = '';
$rows = [];
$ready = false;
try {
    $db = demo_database();
    demo_key();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $submitted = $_POST['csrf'] ?? null;
        if (!is_string($submitted) || !hash_equals($_SESSION['csrf'], $submitted)) {
            http_response_code(403);
            exit('Request rejected.');
        }
        $action = $_POST['action'] ?? '';
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($action === 'delete' && $id !== false) {
            $stmt = $db->prepare('DELETE FROM tbl_user_v2 WHERE id = :id');
            $stmt->execute(['id' => $id]);
        } elseif ($action === 'add' || ($action === 'edit' && $id !== false)) {
            $fields = [];
            foreach (DEMO_FIELDS as $field) {
                $value = $_POST[$field] ?? null;
                if (!is_string($value) || trim($value) === '' || strlen($value) > 254) {
                    throw new InvalidArgumentException('Complete all fields using valid values.');
                }
                $fields[$field] = trim($value);
            }
            if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL) ||
                !preg_match('/^[+0-9 ()-]{3,32}$/D', $fields['phone'])) {
                throw new InvalidArgumentException('Enter a valid email and phone number.');
            }
            $encrypted = [];
            foreach ($fields as $field => $value) {
                $encrypted[$field] = encrypt_field($value, $field);
            }
            if ($action === 'add') {
                $stmt = $db->prepare('INSERT INTO tbl_user_v2 (first_name, last_name, phone, email) VALUES (:first_name, :last_name, :phone, :email)');
            } else {
                $stmt = $db->prepare('UPDATE tbl_user_v2 SET first_name=:first_name, last_name=:last_name, phone=:phone, email=:email WHERE id=:id');
                $encrypted['id'] = $id;
            }
            $stmt->execute($encrypted);
        } else {
            http_response_code(400);
            exit('Invalid action.');
        }
        header('Location: /', true, 303);
        exit;
    }
    foreach ($db->query('SELECT id, first_name, last_name, phone, email FROM tbl_user_v2 ORDER BY id DESC LIMIT 100') as $row) {
        foreach (DEMO_FIELDS as $field) {
            $row[$field] = decrypt_field($row[$field], $field);
        }
        $rows[] = $row;
    }
    $ready = true;
} catch (InvalidArgumentException $e) {
    $error = $e->getMessage();
    $ready = true;
    http_response_code(400);
} catch (Throwable $e) {
    $error = 'Unable to load the demo. Check local database setup and encryption configuration.';
    http_response_code(500);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Encrypted form lab</title>
<style>
body{font:16px system-ui,sans-serif;background:#f5f7fa;color:#18212f;margin:0}
main{max-width:840px;margin:auto;padding:32px 20px}h1{margin-bottom:8px}p{line-height:1.5}
section,details{background:white;border:1px solid #dbe1e9;border-radius:10px;padding:18px;margin:12px 0}
form{display:grid;gap:10px}label{display:grid;gap:4px}input,button{font:inherit;padding:9px;border-radius:6px;border:1px solid #aab4c0}
button{background:#1758a8;color:white;border:0;cursor:pointer}button.danger{background:#a02424}
summary{cursor:pointer;font-weight:600}.error{color:#a02424}.muted{color:#536173}
</style>
</head>
<body><main>
<h1>Encrypted form lab</h1>
<p class="muted">Local educational demo. Only enter synthetic data. Records are encrypted at rest; they are decrypted for display.</p>
<?php if ($error !== ''): ?><p class="error"><?= escape_html($error) ?></p><?php endif; ?>
<?php if ($ready): ?>
<section>
<h2>Add a record</h2>
<form method="post">
<input type="hidden" name="csrf" value="<?= escape_html($_SESSION['csrf']) ?>">
<input type="hidden" name="action" value="add">
<?php foreach (DEMO_FIELDS as $field): ?>
<label><?= escape_html(ucwords(str_replace('_', ' ', $field))) ?>
<input name="<?= escape_html($field) ?>" type="<?= $field === 'email' ? 'email' : ($field === 'phone' ? 'tel' : 'text') ?>" required maxlength="<?= $field === 'phone' ? 32 : 254 ?>"></label>
<?php endforeach; ?>
<button type="submit">Add record</button>
</form>
</section>
<h2>Recent records</h2>
<?php if (!$rows): ?><p>No records displayed.</p><?php endif; ?>
<?php foreach ($rows as $row): ?>
<details>
<summary><?= escape_html($row['first_name'] . ' ' . $row['last_name']) ?> · record <?= (int)$row['id'] ?></summary>
<form method="post">
<input type="hidden" name="csrf" value="<?= escape_html($_SESSION['csrf']) ?>">
<input type="hidden" name="action" value="edit">
<input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
<?php foreach (DEMO_FIELDS as $field): ?>
<label><?= escape_html(ucwords(str_replace('_', ' ', $field))) ?>
<input name="<?= escape_html($field) ?>" type="<?= $field === 'email' ? 'email' : ($field === 'phone' ? 'tel' : 'text') ?>" value="<?= escape_html($row[$field]) ?>" required maxlength="<?= $field === 'phone' ? 32 : 254 ?>"></label>
<?php endforeach; ?>
<button type="submit">Save changes</button>
</form>
<form method="post">
<input type="hidden" name="csrf" value="<?= escape_html($_SESSION['csrf']) ?>">
<input type="hidden" name="action" value="delete">
<input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
<button type="submit" class="danger">Delete record</button>
</form>
</details>
<?php endforeach; ?>
<p class="muted">Showing up to 100 recent records.</p>
<?php endif; ?>
</main></body></html>
