<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$user = require_user();
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$action = strtolower(trim((string) ($_GET['action'] ?? $_POST['action'] ?? '')));

if ($method === 'GET') {
    if ($id > 0) {
        json_response(listing_one($id));
    }
    if (!empty($_GET['mine'])) {
        json_response(listings_mine((int) $user['id']));
    }
    json_response(listings_feed());
}

if ($method === 'POST') {
    $actor = require_student();
    if ($id > 0 && $action === 'delete') {
        json_response(listing_delete($id, (int) $actor['id']));
    }
    if ($id > 0) {
        json_response(listing_update($id, (int) $actor['id']));
    }
    json_response(listing_create((int) $actor['id']), 201);
}

json_response(['error' => 'Μη επιτρεπτή μέθοδος'], 405);

function listing_one(int $id): array
{
    $row = fetch_listing_row($id);
    if ($row === null) {
        json_response(['error' => 'Η αγγελία δεν βρέθηκε'], 404);
    }
    $map = allergens_for_listings([$id]);
    return listing_payload($row, $map[$id] ?? []);
}

function listings_mine(int $cookId): array
{
    $stmt = db()->prepare(
        'SELECT l.*, u.name AS cook_name
         FROM listings l
         JOIN users u ON u.id = l.cook_id
         WHERE l.cook_id = ?
         ORDER BY l.created_at DESC'
    );
    $stmt->execute([$cookId]);
    $rows = $stmt->fetchAll();
    return listings_with_allergens($rows);
}

function listings_feed(): array
{
    $stmt = db()->query(
        'SELECT l.*, u.name AS cook_name
         FROM listings l
         JOIN users u ON u.id = l.cook_id
         WHERE l.deleted_at IS NULL
           AND l.created_at > DATE_SUB(NOW(), INTERVAL 48 HOUR)
         ORDER BY l.created_at DESC'
    );
    $rows = $stmt->fetchAll();
    $items = listings_with_allergens($rows);

    $originLat = isset($_GET['lat']) ? (float) $_GET['lat'] : null;
    $originLng = isset($_GET['lng']) ? (float) $_GET['lng'] : null;
    $radius = isset($_GET['radius_km']) ? (float) $_GET['radius_km'] : 0;
    $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 50;
    if ($limit < 1) {
        $limit = 50;
    }
    if ($limit > 50) {
        $limit = 50;
    }

    if ($originLat !== null && $originLng !== null) {
        foreach ($items as &$item) {
            $item['distance_km'] = round(
                haversine_km($originLat, $originLng, (float) $item['lat'], (float) $item['lng']),
                2
            );
        }
        unset($item);
        usort($items, static fn(array $a, array $b): int => $a['distance_km'] <=> $b['distance_km']);
        if ($radius > 0) {
            $items = array_values(array_filter(
                $items,
                static fn(array $it): bool => $it['distance_km'] <= $radius
            ));
        }
    }

    return attach_my_requests(array_slice($items, 0, $limit));
}

function listings_with_allergens(array $rows): array
{
    $ids = array_map(static fn(array $r): int => (int) $r['id'], $rows);
    $map = allergens_for_listings($ids);
    $out = [];
    foreach ($rows as $row) {
        $id = (int) $row['id'];
        $out[] = listing_payload($row, $map[$id] ?? []);
    }
    return $out;
}

function attach_my_requests(array $items): array
{
    $user = current_user();
    if ($user === null || $items === []) {
        return $items;
    }
    $ids = array_values(array_unique(array_map(
        static fn(array $it): int => (int) $it['id'],
        $items
    )));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT listing_id, status FROM requests
         WHERE consumer_id = ? AND listing_id IN ($in)
           AND status IN ('pending', 'approved')"
    );
    $stmt->execute(array_merge([(int) $user['id']], $ids));
    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[(int) $row['listing_id']] = (string) $row['status'];
    }
    foreach ($items as &$item) {
        $item['my_request'] = $map[(int) $item['id']] ?? null;
    }
    unset($item);
    return $items;
}

function listing_fields_from_input(array $input, bool $creating): array
{
    $title = trim((string) ($input['title'] ?? ''));
    $notes = trim((string) ($input['notes'] ?? ''));
    $pickupText = trim((string) ($input['pickup_text'] ?? ''));
    $pickupTime = normalize_datetime((string) ($input['pickup_time'] ?? ''));
    $lat = isset($input['lat']) ? (float) $input['lat'] : null;
    $lng = isset($input['lng']) ? (float) $input['lng'] : null;
    $portions = isset($input['portions_total']) ? (int) $input['portions_total'] : 0;

    if ($title === '' || mb_strlen($title) > 160) {
        json_response(['error' => 'Δώσε έγκυρο τίτλο'], 422);
    }
    if ($pickupText === '') {
        json_response(['error' => 'Το σημείο παραλαβής είναι υποχρεωτικό'], 422);
    }
    if ($pickupTime === null) {
        json_response(['error' => 'Η ώρα παραλαβής είναι υποχρεωτική'], 422);
    }
    if ($lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        json_response(['error' => 'Κάνε κλικ στον χάρτη για σημείο παραλαβής'], 422);
    }
    if ($creating && $portions < 1) {
        json_response(['error' => 'Οι μερίδες πρέπει να είναι τουλάχιστον 1'], 422);
    }

    return [
        'title' => $title,
        'notes' => $notes === '' ? null : $notes,
        'pickup_text' => $pickupText,
        'pickup_time' => $pickupTime,
        'lat' => $lat,
        'lng' => $lng,
        'portions_total' => $portions,
        'allergens' => input_allergen_codes($input),
    ];
}

function listing_create(int $cookId): array
{
    $fields = listing_fields_from_input(request_input(), true);
    $photo = save_listing_photo($_FILES['photo'] ?? null);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO listings (
                cook_id, title, notes, photo_path, portions_total, portions_available,
                pickup_text, lat, lng, pickup_time
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $cookId,
            $fields['title'],
            $fields['notes'],
            $photo,
            $fields['portions_total'],
            $fields['portions_total'],
            $fields['pickup_text'],
            $fields['lat'],
            $fields['lng'],
            $fields['pickup_time'],
        ]);
        $id = (int) $pdo->lastInsertId();
        replace_listing_allergens($pdo, $id, $fields['allergens']);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['error' => 'Αποτυχία δημιουργίας αγγελίας'], 500);
    }
    return listing_one($id);
}

function listing_update(int $id, int $cookId): array
{
    $row = fetch_listing_row($id);
    if ($row === null) {
        json_response(['error' => 'Η αγγελία δεν βρέθηκε'], 404);
    }
    if ((int) $row['cook_id'] !== $cookId) {
        json_response(['error' => 'Δεν μπορείς να επεξεργαστείς ξένη αγγελία'], 403);
    }
    if (listing_status($row) === 'deleted') {
        json_response(['error' => 'Η αγγελία έχει λήξει και δεν επεξεργάζεται'], 422);
    }

    $input = request_input();
    $fields = listing_fields_from_input($input, false);
    $committed = (int) $row['portions_total'] - (int) $row['portions_available'];
    $newTotal = $fields['portions_total'] > 0 ? $fields['portions_total'] : (int) $row['portions_total'];
    if ($newTotal < $committed) {
        json_response(['error' => 'Οι μερίδες δεν μπορεί να είναι λιγότερες από όσες έχουν ήδη δεσμευτεί'], 422);
    }
    $newAvailable = $newTotal - $committed;
    $photo = save_listing_photo($_FILES['photo'] ?? null, $row['photo_path']);

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'UPDATE listings SET
                title = ?, notes = ?, photo_path = ?, portions_total = ?, portions_available = ?,
                pickup_text = ?, lat = ?, lng = ?, pickup_time = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $fields['title'],
            $fields['notes'],
            $photo,
            $newTotal,
            $newAvailable,
            $fields['pickup_text'],
            $fields['lat'],
            $fields['lng'],
            $fields['pickup_time'],
            $id,
        ]);
        replace_listing_allergens($pdo, $id, $fields['allergens']);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['error' => 'Αποτυχία ενημέρωσης'], 500);
    }
    return listing_one($id);
}

function listing_delete(int $id, int $cookId): array
{
    $row = fetch_listing_row($id);
    if ($row === null) {
        json_response(['error' => 'Η αγγελία δεν βρέθηκε'], 404);
    }
    if ((int) $row['cook_id'] !== $cookId) {
        json_response(['error' => 'Δεν μπορείς να διαγράψεις ξένη αγγελία'], 403);
    }
    db()->prepare('UPDATE listings SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL')
        ->execute([$id]);
    return listing_one($id);
}
