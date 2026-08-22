<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$user = require_user();
apply_unrated_penalties();
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$action = strtolower(trim((string) ($_GET['action'] ?? '')));

if ($method === 'GET') {
    if (!empty($_GET['cook'])) {
        json_response(requests_for_cook((int) $user['id']));
    }
    json_response(requests_for_consumer((int) $user['id']));
}

if ($method === 'POST') {
    $actor = require_student();
    if ($id > 0 && $action !== '') {
        json_response(request_act($id, $action, $actor));
    }
    json_response(request_create($actor), 201);
}

json_response(['error' => 'Μη επιτρεπτή μέθοδος'], 405);

function request_payload(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'listing_id' => (int) $row['listing_id'],
        'consumer_id' => (int) $row['consumer_id'],
        'status' => $row['status'],
        'created_at' => $row['created_at'],
        'decided_at' => $row['decided_at'],
        'picked_up_at' => $row['picked_up_at'],
        'listing_title' => $row['listing_title'] ?? null,
        'cook_id' => isset($row['cook_id']) ? (int) $row['cook_id'] : null,
        'cook_name' => $row['cook_name'] ?? null,
        'consumer_name' => $row['consumer_name'] ?? null,
        'stars' => isset($row['stars']) && $row['stars'] !== null ? (int) $row['stars'] : null,
        'can_rate' => ($row['status'] ?? '') === 'picked_up' && $row['stars'] === null,
        'rate_deadline' => rating_deadline($row),
    ];
}

function rating_deadline(array $row): ?string
{
    if (($row['status'] ?? '') !== 'picked_up' || empty($row['picked_up_at'])) {
        return null;
    }
    $start = strtotime((string) $row['picked_up_at']);
    if ($start === false) {
        return null;
    }
    return date('Y-m-d H:i:s', $start + 48 * 3600);
}

function requests_for_consumer(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT r.*, l.title AS listing_title, l.cook_id, u.name AS cook_name, rat.stars
         FROM requests r
         JOIN listings l ON l.id = r.listing_id
         JOIN users u ON u.id = l.cook_id
         LEFT JOIN ratings rat ON rat.request_id = r.id
         WHERE r.consumer_id = ?
         ORDER BY r.created_at DESC'
    );
    $stmt->execute([$userId]);
    return array_map('request_payload', $stmt->fetchAll());
}

function requests_for_cook(int $cookId): array
{
    $stmt = db()->prepare(
        'SELECT r.*, l.title AS listing_title, l.cook_id, c.name AS consumer_name, rat.stars
         FROM requests r
         JOIN listings l ON l.id = r.listing_id
         JOIN users c ON c.id = r.consumer_id
         LEFT JOIN ratings rat ON rat.request_id = r.id
         WHERE l.cook_id = ?
         ORDER BY r.created_at DESC'
    );
    $stmt->execute([$cookId]);
    return array_map('request_payload', $stmt->fetchAll());
}

function request_create(array $actor): array
{
    $input = request_input();
    $listingId = (int) ($input['listing_id'] ?? 0);
    $listing = fetch_listing_row($listingId);
    if ($listing === null) {
        json_response(['error' => 'Η αγγελία δεν βρέθηκε'], 404);
    }
    if ((int) $listing['cook_id'] === (int) $actor['id']) {
        json_response(['error' => 'Δεν μπορείς να αιτηθείς τη δική σου αγγελία'], 422);
    }
    if (listing_status($listing) !== 'active') {
        json_response(['error' => 'Η αγγελία δεν είναι διαθέσιμη'], 422);
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $dup = $pdo->prepare(
            'SELECT id FROM requests
             WHERE listing_id = ? AND consumer_id = ? AND status IN (\'pending\', \'approved\')
             LIMIT 1 FOR UPDATE'
        );
        $dup->execute([$listingId, $actor['id']]);
        if ($dup->fetch() !== false) {
            $pdo->rollBack();
            json_response(['error' => 'Έχεις ήδη ενεργό αίτημα για αυτή την αγγελία'], 409);
        }

        $lock = $pdo->prepare('SELECT credits FROM users WHERE id = ? FOR UPDATE');
        $lock->execute([(int) $actor['id']]);
        $credits = (int) $lock->fetchColumn();
        if ($credits < 1) {
            $pdo->rollBack();
            json_response(['error' => 'Χρειάζεσαι τουλάχιστον 1 πόντο'], 422);
        }

        $ins = $pdo->prepare(
            'INSERT INTO requests (listing_id, consumer_id, status) VALUES (?, ?, \'pending\')'
        );
        $ins->execute([$listingId, $actor['id']]);
        $requestId = (int) $pdo->lastInsertId();
        adjust_credits($pdo, (int) $actor['id'], -1, 'request', $requestId);
        $pdo->commit();
    } catch (RuntimeException $e) {
        $pdo->rollBack();
        if ($e->getMessage() === 'insufficient_credits') {
            json_response(['error' => 'Χρειάζεσαι τουλάχιστον 1 πόντο'], 422);
        }
        json_response(['error' => 'Αποτυχία αιτήματος'], 500);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['error' => 'Αποτυχία αιτήματος'], 500);
    }

    $stmt = db()->prepare(
        'SELECT r.*, l.title AS listing_title, l.cook_id, u.name AS cook_name, rat.stars
         FROM requests r
         JOIN listings l ON l.id = r.listing_id
         JOIN users u ON u.id = l.cook_id
         LEFT JOIN ratings rat ON rat.request_id = r.id
         WHERE r.id = ?'
    );
    $stmt->execute([$requestId]);
    return request_payload($stmt->fetch());
}

function request_act(int $id, string $action, array $actor): array
{
    $allowed = ['approve', 'reject', 'pickup', 'no_show'];
    if (!in_array($action, $allowed, true)) {
        json_response(['error' => 'Άγνωστη ενέργεια'], 422);
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'SELECT r.*, l.cook_id, l.portions_available, l.portions_total,
                    l.created_at AS listing_created_at, l.deleted_at
             FROM requests r
             JOIN listings l ON l.id = r.listing_id
             WHERE r.id = ?
             LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row === false) {
            $pdo->rollBack();
            json_response(['error' => 'Το αίτημα δεν βρέθηκε'], 404);
        }

        $isCook = (int) $row['cook_id'] === (int) $actor['id'];
        if (!$isCook) {
            $pdo->rollBack();
            json_response(['error' => 'Μόνο ο μάγειρας διαχειρίζεται αυτό το αίτημα'], 403);
        }

        if ($action === 'approve' || $action === 'reject') {
            if ($row['status'] !== 'pending') {
                $pdo->rollBack();
                json_response(['error' => 'Το αίτημα δεν είναι σε αναμονή'], 422);
            }
        } else {
            if ($row['status'] !== 'approved') {
                $pdo->rollBack();
                json_response(['error' => 'Πρέπει πρώτα να έχει γίνει αποδοχή'], 422);
            }
        }

        if ($action === 'approve') {
            if ((int) $row['portions_available'] < 1) {
                $pdo->rollBack();
                json_response(['error' => 'Δεν υπάρχουν διαθέσιμες μερίδες'], 422);
            }
            $pdo->prepare(
                'UPDATE listings SET portions_available = portions_available - 1 WHERE id = ?'
            )->execute([$row['listing_id']]);
            $pdo->prepare(
                'UPDATE requests SET status = \'approved\', decided_at = NOW() WHERE id = ?'
            )->execute([$id]);
        } elseif ($action === 'reject') {
            $pdo->prepare(
                'UPDATE requests SET status = \'rejected\', decided_at = NOW() WHERE id = ?'
            )->execute([$id]);
            adjust_credits($pdo, (int) $row['consumer_id'], 1, 'reject', $id);
        } elseif ($action === 'pickup') {
            $pdo->prepare(
                'UPDATE requests SET status = \'picked_up\', picked_up_at = NOW() WHERE id = ?'
            )->execute([$id]);
            adjust_credits($pdo, (int) $row['cook_id'], 1, 'pickup', $id);
        } else {
            $pdo->prepare('UPDATE requests SET status = \'no_show\' WHERE id = ?')->execute([$id]);
            adjust_credits($pdo, (int) $row['consumer_id'], -1, 'no_show', $id);
            $listingRow = [
                'created_at' => $row['listing_created_at'],
                'deleted_at' => $row['deleted_at'],
                'portions_available' => $row['portions_available'],
            ];
            if (listing_status($listingRow) !== 'deleted') {
                $pdo->prepare(
                    'UPDATE listings
                     SET portions_available = LEAST(portions_total, portions_available + 1)
                     WHERE id = ?'
                )->execute([$row['listing_id']]);
            }
        }

        $pdo->commit();
    } catch (RuntimeException $e) {
        $pdo->rollBack();
        json_response(['error' => 'Αποτυχία ενημέρωσης αιτήματος'], 422);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['error' => 'Αποτυχία ενημέρωσης αιτήματος'], 500);
    }

    $fresh = db()->prepare(
        'SELECT r.*, l.title AS listing_title, l.cook_id, c.name AS consumer_name, rat.stars
         FROM requests r
         JOIN listings l ON l.id = r.listing_id
         JOIN users c ON c.id = r.consumer_id
         LEFT JOIN ratings rat ON rat.request_id = r.id
         WHERE r.id = ?'
    );
    $fresh->execute([$id]);
    $payload = request_payload($fresh->fetch());
    $payload['credits'] = fetch_user_by_id((int) $actor['id'])['credits'] ?? null;
    return $payload;
}
