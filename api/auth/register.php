<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

require_method('POST');

$body = request_json();
$name = trim((string) ($body['name'] ?? ''));
$email = strtolower(trim((string) ($body['email'] ?? '')));
$password = (string) ($body['password'] ?? '');

if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 120) {
    json_response(['error' => 'Το όνομα πρέπει να είναι 2–120 χαρακτήρες'], 422);
}

if ($email === '' || mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['error' => 'Μη έγκυρο email'], 422);
}

if (strlen($password) < 6) {
    json_response(['error' => 'Ο κωδικός πρέπει να έχει τουλάχιστον 6 χαρακτήρες'], 422);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
if ($hash === false) {
    json_response(['error' => 'Αποτυχία αποθήκευσης κωδικού'], 500);
}

$pdo = db();
$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role, credits)
         VALUES (?, ?, ?, \'student\', 5)'
    );
    $stmt->execute([$name, $email, $hash]);
    $id = (int) $pdo->lastInsertId();

    $ledger = $pdo->prepare(
        'INSERT INTO credit_ledger (user_id, delta, reason) VALUES (?, 5, \'register\')'
    );
    $ledger->execute([$id]);

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    if ($e->getCode() === '23000') {
        json_response(['error' => 'Το email χρησιμοποιείται ήδη'], 409);
    }
    json_response(['error' => 'Αποτυχία εγγραφής'], 500);
}

login_user($id);
$user = fetch_user_by_id($id);
if ($user === null) {
    json_response(['error' => 'Αποτυχία εγγραφής'], 500);
}

json_response($user, 201);
