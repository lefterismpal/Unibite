<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

require_admin();
require_method('GET');
apply_unrated_penalties();

$pdo = db();

$picked = $pdo->query(
    'SELECT COUNT(*) FROM requests
     WHERE status = \'picked_up\'
       AND picked_up_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)'
)->fetchColumn();

$donors = $pdo->query(
    'SELECT u.id, u.name, COUNT(*) AS portions
     FROM requests r
     JOIN listings l ON l.id = r.listing_id
     JOIN users u ON u.id = l.cook_id
     WHERE r.status = \'picked_up\'
     GROUP BY u.id, u.name
     ORDER BY portions DESC, u.name ASC
     LIMIT 10'
)->fetchAll();

$meals = $pdo->query(
    'SELECT l.id, l.title, AVG(rat.stars) AS avg_stars, COUNT(rat.id) AS ratings_count
     FROM listings l
     JOIN requests r ON r.listing_id = l.id AND r.status = \'picked_up\'
     JOIN ratings rat ON rat.request_id = r.id
     GROUP BY l.id, l.title
     HAVING ratings_count > 0
     ORDER BY avg_stars DESC, ratings_count DESC
     LIMIT 10'
)->fetchAll();

$statusRows = $pdo->query(
    'SELECT status, COUNT(*) AS c FROM requests GROUP BY status'
)->fetchAll();
$statusMap = [];
foreach ($statusRows as $row) {
    $statusMap[(string) $row['status']] = (int) $row['c'];
}
$statusOrder = ['pending', 'approved', 'picked_up', 'rejected', 'no_show'];
$statusCounts = [];
foreach ($statusOrder as $status) {
    $statusCounts[] = [
        'status' => $status,
        'count' => $statusMap[$status] ?? 0,
    ];
}

$starRows = $pdo->query(
    'SELECT stars, COUNT(*) AS c FROM ratings GROUP BY stars'
)->fetchAll();
$starMap = [];
foreach ($starRows as $row) {
    $starMap[(int) $row['stars']] = (int) $row['c'];
}
$ratingsByStars = [];
for ($s = 1; $s <= 5; $s++) {
    $ratingsByStars[] = [
        'stars' => $s,
        'count' => $starMap[$s] ?? 0,
    ];
}

$dailyRows = $pdo->query(
    'SELECT DATE(picked_up_at) AS d, COUNT(*) AS c
     FROM requests
     WHERE status = \'picked_up\'
       AND picked_up_at IS NOT NULL
       AND picked_up_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
     GROUP BY DATE(picked_up_at)'
)->fetchAll();
$dailyMap = [];
foreach ($dailyRows as $row) {
    $dailyMap[(string) $row['d']] = (int) $row['c'];
}
$pickedByDay = [];
$today = new DateTimeImmutable('today');
for ($i = 29; $i >= 0; $i--) {
    $day = $today->modify('-' . $i . ' days')->format('Y-m-d');
    $pickedByDay[] = [
        'date' => $day,
        'count' => $dailyMap[$day] ?? 0,
    ];
}

json_response([
    'picked_last_month' => (int) $picked,
    'top_donors' => array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'portions' => (int) $row['portions'],
        ];
    }, $donors),
    'top_meals' => array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'title' => $row['title'],
            'avg_stars' => round((float) $row['avg_stars'], 2),
            'ratings_count' => (int) $row['ratings_count'],
        ];
    }, $meals),
    'picked_by_day' => $pickedByDay,
    'status_counts' => $statusCounts,
    'ratings_by_stars' => $ratingsByStars,
]);
