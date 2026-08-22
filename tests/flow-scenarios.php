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
const REQ_URL = 'http://127.0.0.1/unibite/api/requests.php';
const RAT_URL = 'http://127.0.0.1/unibite/api/ratings.php';
const STATS_URL = 'http://127.0.0.1/unibite/api/stats.php';
const LIST_URL = 'http://127.0.0.1/unibite/api/listings.php';

db()->exec("DELETE FROM ratings WHERE request_id IN (SELECT id FROM requests WHERE listing_id IN (SELECT id FROM listings WHERE title LIKE 'Flow %'))");
db()->exec("DELETE FROM credit_ledger WHERE request_id IN (SELECT id FROM requests WHERE listing_id IN (SELECT id FROM listings WHERE title LIKE 'Flow %'))");
db()->exec("DELETE FROM requests WHERE listing_id IN (SELECT id FROM listings WHERE title LIKE 'Flow %')");
db()->exec("DELETE FROM listing_allergens WHERE listing_id IN (SELECT id FROM listings WHERE title LIKE 'Flow %')");
db()->exec("DELETE FROM listings WHERE title LIKE 'Flow %'");

tests_line('UniBite — ροή αιτήματος / πόντων / admin');

$cook = tests_login('cook@unibite.local', 'password');
$student = tests_login('student@unibite.local', 'password');
$admin = tests_login('admin@unibite.local', 'password');

$beforeStudent = (int) db()->query("SELECT credits FROM users WHERE email='student@unibite.local'")->fetchColumn();
$beforeCook = (int) db()->query("SELECT credits FROM users WHERE email='cook@unibite.local'")->fetchColumn();

$created = tests_http('POST', LIST_URL, [
    'title' => 'Flow Φακές',
    'pickup_text' => 'Εστία Α',
    'pickup_time' => date('Y-m-d H:i:s', time() + 7200),
    'lat' => 38.2948,
    'lng' => 21.7882,
    'portions_total' => 2,
], $cook);
tests_assert('δημιουργία αγγελίας', $created['status'] === 201, (string) $created['status']);
$listingId = (int) ($created['json']['id'] ?? 0);

tests_line('Σενάριο F1: Αίτημα −1 πόντος');
$req = tests_http('POST', REQ_URL, ['listing_id' => $listingId], $student);
tests_assert('HTTP 201', $req['status'] === 201, $req['raw']);
$requestId = (int) ($req['json']['id'] ?? 0);
$afterReq = (int) db()->query("SELECT credits FROM users WHERE email='student@unibite.local'")->fetchColumn();
tests_assert('student credits −1', $afterReq === $beforeStudent - 1, "got {$afterReq}");

$dup = tests_http('POST', REQ_URL, ['listing_id' => $listingId], $student);
tests_assert('διπλό αίτημα 409', $dup['status'] === 409, (string) $dup['status']);

$own = tests_http('POST', REQ_URL, ['listing_id' => $listingId], $cook);
tests_assert('δική του αγγελία 422', $own['status'] === 422, (string) $own['status']);

tests_line('Σενάριο F2: Approve μειώνει μερίδες');
$appr = tests_http('POST', REQ_URL . '?id=' . $requestId . '&action=approve', null, $cook);
tests_assert('approve 200', $appr['status'] === 200, $appr['raw']);
$avail = (int) db()->query("SELECT portions_available FROM listings WHERE id={$listingId}")->fetchColumn();
tests_assert('μερίδες 1', $avail === 1, "got {$avail}");

tests_line('Σενάριο F3: Pickup +1 μάγειρας');
$pick = tests_http('POST', REQ_URL . '?id=' . $requestId . '&action=pickup', null, $cook);
tests_assert('pickup 200', $pick['status'] === 200, $pick['raw']);
$afterCook = (int) db()->query("SELECT credits FROM users WHERE email='cook@unibite.local'")->fetchColumn();
tests_assert('cook +1', $afterCook === $beforeCook + 1, "got {$afterCook} expected " . ($beforeCook + 1));

tests_line('Σενάριο F4: Rating 5 → +1 bonus μάγειρα');
$rate = tests_http('POST', RAT_URL, ['request_id' => $requestId, 'stars' => 5], $student);
tests_assert('rating 201', $rate['status'] === 201, $rate['raw']);
$afterCook2 = (int) db()->query("SELECT credits FROM users WHERE email='cook@unibite.local'")->fetchColumn();
tests_assert('cook +2 σύνολο από pickup+bonus', $afterCook2 === $beforeCook + 2, "got {$afterCook2}");

tests_line('Σενάριο F5: Admin stats');
$forbidden = tests_http('GET', STATS_URL, null, $student);
tests_assert('student 403 stats', $forbidden['status'] === 403);
$stats = tests_http('GET', STATS_URL, null, $admin);
tests_assert('admin 200', $stats['status'] === 200, (string) $stats['status']);
tests_assert('picked_last_month >= 1', (int) ($stats['json']['picked_last_month'] ?? 0) >= 1);

tests_line('Σενάριο F6: Reject επιστρέφει πόντο');
$created2 = tests_http('POST', LIST_URL, [
    'title' => 'Flow Ομελέτα',
    'pickup_text' => 'Βιβλιοθήκη',
    'pickup_time' => date('Y-m-d H:i:s', time() + 7200),
    'lat' => 38.288,
    'lng' => 21.786,
    'portions_total' => 1,
], $cook);
$lid2 = (int) ($created2['json']['id'] ?? 0);
$creditsBeforeReject = (int) db()->query("SELECT credits FROM users WHERE email='student@unibite.local'")->fetchColumn();
$req2 = tests_http('POST', REQ_URL, ['listing_id' => $lid2], $student);
$rid2 = (int) ($req2['json']['id'] ?? 0);
$rej = tests_http('POST', REQ_URL . '?id=' . $rid2 . '&action=reject', null, $cook);
tests_assert('reject 200', $rej['status'] === 200, $rej['raw']);
$creditsAfterReject = (int) db()->query("SELECT credits FROM users WHERE email='student@unibite.local'")->fetchColumn();
tests_assert('πόντος επιστράφηκε', $creditsAfterReject === $creditsBeforeReject, "before {$creditsBeforeReject} after {$creditsAfterReject}");

tests_line('');
tests_line("Αποτέλεσμα: {$passed} pass, {$failed} fail");
exit($failed === 0 ? 0 : 1);
