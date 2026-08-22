<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

require_method('POST');

$body = request_json();
$email = strtolower(trim((string) ($body['email'] ?? '')));
$password = (string) ($body['password'] ?? '');

if ($email === '' || $password === '') {
    json_response(['error' => 'Συμπλήρωσε email και κωδικό'], 422);
}

$stmt = db()->prepare(
    'SELECT id, name, email, password_hash, role, credits
     FROM users WHERE email = ? LIMIT 1'
);
$stmt->execute([$email]);
$row = $stmt->fetch();

if ($row === false || !password_verify($password, $row['password_hash'])) {
    json_response(['error' => 'Λάθος email ή κωδικός'], 401);
}

if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    if ($newHash !== false) {
        $update = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $update->execute([$newHash, $row['id']]);
    }
}

login_user((int) $row['id']);
json_response(user_payload($row));
