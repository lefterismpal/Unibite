<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$actor = require_student();
require_method('POST');
apply_unrated_penalties();

$input = request_input();
$requestId = (int) ($input['request_id'] ?? 0);
$stars = (int) ($input['stars'] ?? 0);
if ($stars < 1 || $stars > 5) {
    json_response(['error' => 'Η βαθμολογία πρέπει να είναι 1–5'], 422);
}

$pdo = db();
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        'SELECT r.*, l.cook_id
         FROM requests r
         JOIN listings l ON l.id = r.listing_id
         WHERE r.id = ?
         LIMIT 1 FOR UPDATE'
    );
    $stmt->execute([$requestId]);
    $row = $stmt->fetch();
    if ($row === false) {
        $pdo->rollBack();
        json_response(['error' => 'Το αίτημα δεν βρέθηκε'], 404);
    }
    if ((int) $row['consumer_id'] !== (int) $actor['id']) {
        $pdo->rollBack();
        json_response(['error' => 'Μπορείς να βαθμολογήσεις μόνο τα δικά σου αιτήματα'], 403);
    }
    if ($row['status'] !== 'picked_up') {
        $pdo->rollBack();
        json_response(['error' => 'Βαθμολογείς μόνο μετά την παραλαβή'], 422);
    }

    $exists = $pdo->prepare('SELECT id FROM ratings WHERE request_id = ?');
    $exists->execute([$requestId]);
    if ($exists->fetch() !== false) {
        $pdo->rollBack();
        json_response(['error' => 'Έχεις ήδη βαθμολογήσει'], 409);
    }

    $pdo->prepare('INSERT INTO ratings (request_id, stars) VALUES (?, ?)')
        ->execute([$requestId, $stars]);

    if ($stars > 3) {
        adjust_credits($pdo, (int) $row['cook_id'], 1, 'rating_bonus', $requestId);
    }

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    if ($e->getCode() === '23000') {
        json_response(['error' => 'Έχεις ήδη βαθμολογήσει'], 409);
    }
    json_response(['error' => 'Αποτυχία βαθμολογίας'], 500);
} catch (Throwable $e) {
    $pdo->rollBack();
    json_response(['error' => 'Αποτυχία βαθμολογίας'], 500);
}

json_response([
    'request_id' => $requestId,
    'stars' => $stars,
    'ok' => true,
], 201);
