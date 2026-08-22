<?php
declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_NAME = 'unibite';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function json_response(mixed $data, int $status = 200): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function require_method(string $method): void
{
    if (strcasecmp($_SERVER['REQUEST_METHOD'] ?? '', $method) !== 0) {
        json_response(['error' => 'Μη επιτρεπτή μέθοδος'], 405);
    }
}

function request_json(): array
{
    $raw = file_get_contents('php://input') ?: '';
    if ($raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_response(['error' => 'Μη έγκυρο JSON'], 400);
    }
    return $data;
}

function app_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function user_payload(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'name' => $row['name'],
        'email' => $row['email'],
        'role' => $row['role'],
        'credits' => (int) $row['credits'],
    ];
}

function fetch_user_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT id, name, email, role, credits FROM users WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row === false ? null : user_payload($row);
}

function current_user(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        if (!isset($_COOKIE[session_name()])) {
            return null;
        }
        app_session_start();
    }
    $id = $_SESSION['user_id'] ?? null;
    if (!is_numeric($id)) {
        return null;
    }
    return fetch_user_by_id((int) $id);
}

function require_user(): array
{
    $user = current_user();
    if ($user === null) {
        json_response(['error' => 'Απαιτείται σύνδεση'], 401);
    }
    return $user;
}

function login_user(int $id): void
{
    $hadSession = session_status() === PHP_SESSION_ACTIVE || isset($_COOKIE[session_name()]);
    app_session_start();
    if ($hadSession) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id'] = $id;
}

function logout_user(): void
{
    app_session_start();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => (bool) $params['secure'],
            'httponly' => (bool) $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

const ALLERGEN_CODES = [
    'gluten', 'crustaceans', 'eggs', 'fish', 'peanuts', 'soy', 'milk',
    'nuts', 'celery', 'mustard', 'sesame', 'sulphites', 'lupin', 'molluscs',
];

function require_student(): array
{
    $user = require_user();
    if ($user['role'] !== 'student') {
        json_response(['error' => 'Μόνο φοιτητές μπορούν να το κάνουν αυτό'], 403);
    }
    return $user;
}

function require_admin(): array
{
    $user = require_user();
    if ($user['role'] !== 'admin') {
        json_response(['error' => 'Μόνο διαχειριστής'], 403);
    }
    return $user;
}

function listing_status(array $row): string
{
    if (!empty($row['deleted_at'])) {
        return 'deleted';
    }
    $created = strtotime((string) $row['created_at']);
    if ($created === false || (time() - $created) >= 48 * 3600) {
        return 'deleted';
    }
    if ((int) $row['portions_available'] <= 0) {
        return 'inactive';
    }
    return 'active';
}

function haversine_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earth = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function public_photo_url(?string $path): ?string
{
    if ($path === null || $path === '') {
        return null;
    }
    return '/unibite/public/' . ltrim($path, '/');
}

function listing_payload(array $row, array $allergens = [], ?float $distanceKm = null): array
{
    $payload = [
        'id' => (int) $row['id'],
        'cook_id' => (int) $row['cook_id'],
        'cook_name' => $row['cook_name'] ?? null,
        'title' => $row['title'],
        'notes' => $row['notes'],
        'photo_path' => $row['photo_path'],
        'photo_url' => public_photo_url($row['photo_path'] ?? null),
        'portions_total' => (int) $row['portions_total'],
        'portions_available' => (int) $row['portions_available'],
        'pickup_text' => $row['pickup_text'],
        'lat' => (float) $row['lat'],
        'lng' => (float) $row['lng'],
        'pickup_time' => $row['pickup_time'],
        'created_at' => $row['created_at'],
        'deleted_at' => $row['deleted_at'],
        'status' => listing_status($row),
        'allergens' => $allergens,
    ];
    if ($distanceKm !== null) {
        $payload['distance_km'] = round($distanceKm, 2);
    }
    return $payload;
}

function allergens_for_listings(array $listingIds): array
{
    if ($listingIds === []) {
        return [];
    }
    $in = implode(',', array_fill(0, count($listingIds), '?'));
    $stmt = db()->prepare(
        "SELECT listing_id, allergen_code FROM listing_allergens WHERE listing_id IN ($in)"
    );
    $stmt->execute(array_values($listingIds));
    $map = [];
    foreach ($stmt as $row) {
        $map[(int) $row['listing_id']][] = $row['allergen_code'];
    }
    return $map;
}

function sanitize_allergen_codes(array $codes): array
{
    $out = [];
    foreach ($codes as $code) {
        $code = strtolower(trim((string) $code));
        if (in_array($code, ALLERGEN_CODES, true) && !in_array($code, $out, true)) {
            $out[] = $code;
        }
    }
    return $out;
}

function replace_listing_allergens(PDO $pdo, int $listingId, array $codes): void
{
    $pdo->prepare('DELETE FROM listing_allergens WHERE listing_id = ?')->execute([$listingId]);
    $ins = $pdo->prepare(
        'INSERT INTO listing_allergens (listing_id, allergen_code) VALUES (?, ?)'
    );
    foreach (sanitize_allergen_codes($codes) as $code) {
        $ins->execute([$listingId, $code]);
    }
}

function normalize_datetime(string $value): ?string
{
    $value = trim(str_replace('T', ' ', $value));
    if ($value === '') {
        return null;
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return null;
    }
    return date('Y-m-d H:i:s', $ts);
}

function save_listing_photo(?array $file, ?string $existing = null): ?string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $existing;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        json_response(['error' => 'Αποτυχία ανεβάσματος φωτογραφίας'], 422);
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        json_response(['error' => 'Η φωτογραφία πρέπει να είναι έως 2MB'], 422);
    }
    $info = getimagesize($file['tmp_name']);
    if ($info === false) {
        json_response(['error' => 'Μη έγκυρη εικόνα'], 422);
    }
    $ext = match ($info[2]) {
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_GIF => 'gif',
        default => null,
    };
    if ($ext === null) {
        json_response(['error' => 'Επιτρέπονται JPG, PNG, WEBP, GIF'], 422);
    }
    $dir = dirname(__DIR__) . '/public/uploads';
    if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
        json_response(['error' => 'Δεν δημιουργήθηκε ο φάκελος uploads'], 500);
    }
    $name = 'uploads/' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = dirname(__DIR__) . '/public/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        json_response(['error' => 'Αποτυχία αποθήκευσης φωτογραφίας'], 500);
    }
    return $name;
}

function request_input(): array
{
    $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
    if (stripos($contentType, 'application/json') !== false) {
        return request_json();
    }
    return $_POST;
}

function input_allergen_codes(array $input): array
{
    $codes = $input['allergens'] ?? [];
    if (!is_array($codes)) {
        $codes = [$codes];
    }
    return sanitize_allergen_codes($codes);
}

function adjust_credits(PDO $pdo, int $userId, int $delta, string $reason, ?int $requestId): int
{
    $stmt = $pdo->prepare('SELECT credits FROM users WHERE id = ? FOR UPDATE');
    $stmt->execute([$userId]);
    $credits = $stmt->fetchColumn();
    if ($credits === false) {
        throw new RuntimeException('missing_user');
    }
    $next = (int) $credits + $delta;
    if ($next < 0) {
        throw new RuntimeException('insufficient_credits');
    }
    $pdo->prepare('UPDATE users SET credits = ? WHERE id = ?')->execute([$next, $userId]);
    $pdo->prepare(
        'INSERT INTO credit_ledger (user_id, delta, reason, request_id) VALUES (?, ?, ?, ?)'
    )->execute([$userId, $delta, $reason, $requestId]);
    return $next;
}

function apply_unrated_penalties(): void
{
    $pdo = db();
    $sql = 'SELECT r.id, r.consumer_id
            FROM requests r
            LEFT JOIN ratings rat ON rat.request_id = r.id
            LEFT JOIN credit_ledger cl
              ON cl.request_id = r.id AND cl.reason = \'unrated_penalty\'
            WHERE r.status = \'picked_up\'
              AND r.picked_up_at IS NOT NULL
              AND r.picked_up_at <= DATE_SUB(NOW(), INTERVAL 48 HOUR)
              AND rat.id IS NULL
              AND cl.id IS NULL';
    $rows = $pdo->query($sql)->fetchAll();
    foreach ($rows as $row) {
        $pdo->beginTransaction();
        try {
            adjust_credits(
                $pdo,
                (int) $row['consumer_id'],
                -1,
                'unrated_penalty',
                (int) $row['id']
            );
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
        }
    }
}

function fetch_listing_row(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT l.*, u.name AS cook_name
         FROM listings l
         JOIN users u ON u.id = l.cook_id
         WHERE l.id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}
