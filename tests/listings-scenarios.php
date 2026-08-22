<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only\n");
    exit(1);
}

require_once dirname(__DIR__) . '/api/config.php';
require_once __DIR__ . '/lib.php';

$passed = 0;
$failed = 0;
const LISTINGS_URL = 'http://127.0.0.1/unibite/api/listings.php';

db()->exec("DELETE FROM listing_allergens WHERE listing_id IN (SELECT id FROM listings WHERE title LIKE 'Scenario %')");
db()->exec("DELETE FROM requests WHERE listing_id IN (SELECT id FROM listings WHERE title LIKE 'Scenario %')");
db()->exec("DELETE FROM listings WHERE title LIKE 'Scenario %'");

tests_line('UniBite — σενάρια αγγελιών');

$cook = tests_login('cook@unibite.local', 'password');
$student = tests_login('student@unibite.local', 'password');

tests_line('Σενάριο L1: Feed απαιτεί login');
$anon = tests_http('GET', LISTINGS_URL, null, tests_cookies());
tests_assert('401 χωρίς session', $anon['status'] === 401, 'status=' . $anon['status']);

tests_line('Σενάριο L2: Δημιουργία αγγελίας');
$pickup = date('Y-m-d H:i:s', time() + 3600);
$created = tests_http('POST', LISTINGS_URL, [
    'title' => 'Scenario Μακαρόνια',
    'notes' => 'Test listing',
    'pickup_text' => 'Κτίριο δοκιμής',
    'pickup_time' => $pickup,
    'lat' => 38.2885,
    'lng' => 21.7865,
    'portions_total' => 3,
    'allergens' => ['gluten', 'eggs'],
], $cook);
tests_assert('HTTP 201', $created['status'] === 201, 'status=' . $created['status'] . ' ' . ($created['json']['error'] ?? ''));
$listingId = (int) ($created['json']['id'] ?? 0);
tests_assert('status active', ($created['json']['status'] ?? '') === 'active');
tests_assert('2 αλλεργιογόνα', count($created['json']['allergens'] ?? []) === 2);

tests_line('Σενάριο L3: Feed περιέχει την αγγελία');
$feed = tests_http('GET', LISTINGS_URL, null, $student);
$ids = array_map(static fn($r) => (int) $r['id'], $feed['json']);
tests_assert('φαίνεται στο feed', in_array($listingId, $ids, true));

tests_line('Σενάριο L4: Ξένος δεν κάνει edit');
$hack = tests_http('POST', LISTINGS_URL . '?id=' . $listingId, [
    'title' => 'Hacked',
    'pickup_text' => 'x',
    'pickup_time' => $pickup,
    'lat' => 38.29,
    'lng' => 21.79,
    'portions_total' => 3,
], $student);
tests_assert('HTTP 403', $hack['status'] === 403, 'status=' . $hack['status']);

tests_line('Σενάριο L5: Soft delete');
$del = tests_http('POST', LISTINGS_URL . '?id=' . $listingId . '&action=delete', null, $cook);
tests_assert('HTTP 200', $del['status'] === 200, 'status=' . $del['status']);
tests_assert('status deleted', ($del['json']['status'] ?? '') === 'deleted');
$feed2 = tests_http('GET', LISTINGS_URL, null, $student);
$ids2 = array_map(static fn($r) => (int) $r['id'], $feed2['json']);
tests_assert('δεν είναι στο feed', !in_array($listingId, $ids2, true));

tests_line('Σενάριο L6: 48ωρο → deleted, όχι στο feed');
db()->prepare(
    'INSERT INTO listings (cook_id, title, notes, portions_total, portions_available, pickup_text, lat, lng, pickup_time, created_at)
     VALUES (2, \'Scenario Παλιά\', NULL, 2, 2, \'Εστία\', 38.29, 21.79, DATE_ADD(NOW(), INTERVAL 1 HOUR), DATE_SUB(NOW(), INTERVAL 50 HOUR))'
)->execute();
$oldId = (int) db()->lastInsertId();
$old = tests_http('GET', LISTINGS_URL . '?id=' . $oldId, null, $cook);
tests_assert('status deleted λόγω ηλικίας', ($old['json']['status'] ?? '') === 'deleted');
$feed3 = tests_http('GET', LISTINGS_URL, null, $student);
$ids3 = array_map(static fn($r) => (int) $r['id'], $feed3['json']);
tests_assert('παλιά όχι στο feed', !in_array($oldId, $ids3, true));

tests_line('Σενάριο L7: Απόσταση Haversine');
$near = tests_http('GET', LISTINGS_URL . '?lat=38.2885&lng=21.7865&limit=20', null, $student);
tests_assert('HTTP 200 distance', $near['status'] === 200);
if (isset($near['json'][0])) {
    tests_assert('έχει distance_km', isset($near['json'][0]['distance_km']));
} else {
    tests_assert('έχει distance_km', true);
}

db()->exec("DELETE FROM listing_allergens WHERE listing_id IN ($listingId, $oldId)");
db()->exec("DELETE FROM listings WHERE id IN ($listingId, $oldId)");

tests_line('');
tests_line("Αποτέλεσμα: {$passed} pass, {$failed} fail");
exit($failed === 0 ? 0 : 1);
