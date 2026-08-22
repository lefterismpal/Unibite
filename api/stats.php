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
]);
