<?php
declare(strict_types=1);

function tests_line(string $text): void
{
    echo $text . PHP_EOL;
}

function tests_assert(string $name, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        tests_line("  PASS  {$name}");
        return;
    }
    $failed++;
    tests_line("  FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : ''));
}

function tests_http(string $method, string $url, $body, string $cookieFile, bool $json = true): array
{
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    if ($body !== null) {
        if ($json) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $decoded = json_decode((string) $raw, true);
    return [
        'status' => $status,
        'json' => is_array($decoded) ? $decoded : [],
        'raw' => (string) $raw,
        'error' => $err,
    ];
}

function tests_cookies(): string
{
    $path = tempnam(sys_get_temp_dir(), 'unibite_sess_');
    if ($path === false) {
        throw new RuntimeException('cookie file');
    }
    return $path;
}

function tests_login(string $email, string $password): string
{
    $c = tests_cookies();
    $res = tests_http('POST', 'http://127.0.0.1/unibite/api/auth/login.php', [
        'email' => $email,
        'password' => $password,
    ], $c);
    if ($res['status'] !== 200) {
        throw new RuntimeException('login failed ' . $email . ' ' . $res['raw']);
    }
    return $c;
}
