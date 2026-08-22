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
