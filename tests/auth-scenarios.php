<?php
/**
 * Σενάρια auth: login / register / logout
 *
 * Απαιτεί Apache + MySQL (XAMPP).
 * C:\xampp\php\php.exe tests\auth-scenarios.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Τρέξε το από γραμμή εντολών.\n");
    exit(1);
}

if (!extension_loaded('curl')) {
    fwrite(STDERR, "Λείπει η επέκταση curl στο PHP.\n");
    exit(1);
}

require_once dirname(__DIR__) . '/api/config.php';

const AUTH_BASE = 'http://127.0.0.1/unibite/api/auth';

$passed = 0;
$failed = 0;

function line(string $text): void
{
    echo $text . PHP_EOL;
}

function assert_true(string $name, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        line("  PASS  {$name}");
        return;
    }
    $failed++;
    line("  FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : ''));
}

function http_json(string $method, string $url, ?array $body, string $cookieFile): array
{
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => false,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) {
        return ['status' => 0, 'json' => [], 'error' => $err];
    }
    $json = json_decode($raw, true);
    return [
        'status' => $status,
        'json' => is_array($json) ? $json : [],
        'raw' => $raw,
        'error' => '',
    ];
}

function new_cookie_file(): string
{
    $path = tempnam(sys_get_temp_dir(), 'unibite_sess_');
    if ($path === false) {
        throw new RuntimeException('Δεν δημιουργήθηκε cookie file');
    }
    return $path;
}

function cleanup_scenario_users(): void
{
    $pdo = db();
    $pdo->exec("DELETE FROM credit_ledger WHERE user_id IN (SELECT id FROM users WHERE email LIKE 'scenario-%@unibite.test')");
    $pdo->exec("DELETE FROM users WHERE email LIKE 'scenario-%@unibite.test'");
}

cleanup_scenario_users();

line('UniBite — σενάρια login / register / logout');
line('Βάση: ' . AUTH_BASE);
line('');

// -------------------------------------------------------------------------
line('Σενάριο 1: Χωρίς σύνδεση, το /me απορρίπτεται');
$cookies = new_cookie_file();
$res = http_json('GET', AUTH_BASE . '/me.php', null, $cookies);
assert_true('HTTP 401', $res['status'] === 401, 'status=' . $res['status'] . ' ' . ($res['error'] ?: ''));
assert_true('μήνυμα σφάλματος', isset($res['json']['error']));
unlink($cookies);

// -------------------------------------------------------------------------
line('Σενάριο 2: Login με demo φοιτητή');
$cookies = new_cookie_file();
$res = http_json('POST', AUTH_BASE . '/login.php', [
    'email' => 'student@unibite.local',
    'password' => 'password',
], $cookies);
assert_true('HTTP 200', $res['status'] === 200, 'status=' . $res['status']);
assert_true('επιστρέφει email', ($res['json']['email'] ?? '') === 'student@unibite.local');
assert_true('ρόλος student', ($res['json']['role'] ?? '') === 'student');
assert_true('δεν επιστρέφει password_hash', !isset($res['json']['password_hash']));

$me = http_json('GET', AUTH_BASE . '/me.php', null, $cookies);
assert_true('session: /me = ίδιος χρήστης', ($me['json']['id'] ?? null) === ($res['json']['id'] ?? null));

// -------------------------------------------------------------------------
line('Σενάριο 3: Λάθος κωδικός');
$bad = http_json('POST', AUTH_BASE . '/login.php', [
    'email' => 'student@unibite.local',
    'password' => 'wrong-password',
], new_cookie_file());
assert_true('HTTP 401', $bad['status'] === 401, 'status=' . $bad['status']);

// -------------------------------------------------------------------------
line('Σενάριο 4: Κενά πεδία login');
$empty = http_json('POST', AUTH_BASE . '/login.php', [
    'email' => '',
    'password' => '',
], new_cookie_file());
assert_true('HTTP 422', $empty['status'] === 422, 'status=' . $empty['status']);

// -------------------------------------------------------------------------
line('Σενάριο 5: Register νέου φοιτητή (κωδικός hashed)');
$email = 'scenario-' . bin2hex(random_bytes(4)) . '@unibite.test';
$password = 'secret12';
$regCookies = new_cookie_file();
$reg = http_json('POST', AUTH_BASE . '/register.php', [
    'name' => 'Σενάριο Χρήστης',
    'email' => $email,
    'password' => $password,
], $regCookies);
assert_true('HTTP 201', $reg['status'] === 201, 'status=' . $reg['status'] . ' ' . ($reg['json']['error'] ?? ''));
assert_true('ρόλος student', ($reg['json']['role'] ?? '') === 'student');
assert_true('5 πόντοι', (int) ($reg['json']['credits'] ?? 0) === 5);
assert_true('αυτόματο login: /me δουλεύει', http_json('GET', AUTH_BASE . '/me.php', null, $regCookies)['status'] === 200);

$stmt = db()->prepare('SELECT password_hash FROM users WHERE email = ?');
$stmt->execute([$email]);
$hash = (string) $stmt->fetchColumn();
assert_true('ο κωδικός ΔΕΝ είναι plaintext', $hash !== $password && $hash !== '');
assert_true('hash bcrypt ($2y$)', str_starts_with($hash, '$2y$'));
assert_true('password_verify πετυχαίνει', password_verify($password, $hash));

// -------------------------------------------------------------------------
line('Σενάριο 6: Διπλό email απορρίπτεται');
$dup = http_json('POST', AUTH_BASE . '/register.php', [
    'name' => 'Άλλος',
    'email' => $email,
    'password' => 'secret12',
], new_cookie_file());
assert_true('HTTP 409', $dup['status'] === 409, 'status=' . $dup['status']);

// -------------------------------------------------------------------------
line('Σενάριο 7: Αδύναμος κωδικός στην εγγραφή');
$weak = http_json('POST', AUTH_BASE . '/register.php', [
    'name' => 'Μικρός Κωδικός',
    'email' => 'scenario-weak-' . bin2hex(random_bytes(3)) . '@unibite.test',
    'password' => '123',
], new_cookie_file());
assert_true('HTTP 422', $weak['status'] === 422, 'status=' . $weak['status']);

// -------------------------------------------------------------------------
line('Σενάριο 8: Logout σβήνει το session');
$out = http_json('POST', AUTH_BASE . '/logout.php', null, $regCookies);
assert_true('HTTP 200', $out['status'] === 200, 'status=' . $out['status']);
assert_true('ok true', ($out['json']['ok'] ?? false) === true);
$after = http_json('GET', AUTH_BASE . '/me.php', null, $regCookies);
assert_true('/me μετά logout = 401', $after['status'] === 401, 'status=' . $after['status']);

// -------------------------------------------------------------------------
line('Σενάριο 9: Ξανά login με τον νέο λογαριασμό');
$again = new_cookie_file();
$login2 = http_json('POST', AUTH_BASE . '/login.php', [
    'email' => $email,
    'password' => $password,
], $again);
assert_true('HTTP 200', $login2['status'] === 200, 'status=' . $login2['status']);
assert_true('ίδιο email', ($login2['json']['email'] ?? '') === $email);
http_json('POST', AUTH_BASE . '/logout.php', null, $again);
unlink($again);
unlink($regCookies);

// -------------------------------------------------------------------------
line('Σενάριο 10: Login admin');
$adminCookies = new_cookie_file();
$admin = http_json('POST', AUTH_BASE . '/login.php', [
    'email' => 'admin@unibite.local',
    'password' => 'password',
], $adminCookies);
assert_true('HTTP 200', $admin['status'] === 200, 'status=' . $admin['status']);
assert_true('ρόλος admin', ($admin['json']['role'] ?? '') === 'admin');
http_json('POST', AUTH_BASE . '/logout.php', null, $adminCookies);
unlink($adminCookies);

cleanup_scenario_users();

line('');
line("Αποτέλεσμα: {$passed} pass, {$failed} fail");
exit($failed === 0 ? 0 : 1);
