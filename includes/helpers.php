<?php
/*
 * General helpers: output, URLs, requests, flash messages, formatting.
 */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function today(): string
{
    return date('Y-m-d');
}

function base_url(): string
{
    return rtrim((string) cfg('base_url', ''), '/');
}

function url(string $path = '', array $params = []): string
{
    $u = base_url() . '/' . ltrim($path, '/');
    if ($params) {
        $u .= (strpos($u, '?') === false ? '?' : '&') . http_build_query($params);
    }
    return $u;
}

function asset(string $path): string
{
    $file = CES_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : CES_VERSION;
    return url('assets/' . ltrim($path, '/'), ['v' => $v]);
}

function redirect(string $path, array $params = []): void
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path, $params);
    header('Location: ' . $target);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, $default = '')
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function get(string $key, $default = '')
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function post_int(string $key, int $default = 0): int
{
    return isset($_POST[$key]) && is_numeric($_POST[$key]) ? (int) $_POST[$key] : $default;
}

function get_int(string $key, int $default = 0): int
{
    return isset($_GET[$key]) && is_numeric($_GET[$key]) ? (int) $_GET[$key] : $default;
}

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return substr((string) $ip, 0, 45);
}

function wants_json(): bool
{
    return (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
        || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);
}

function json_input(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode((string) $raw, true);
    return is_array($data) ? $data : [];
}

function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csp_nonce(): string
{
    static $nonce = null;
    if ($nonce === null) {
        $nonce = base64_encode(random_bytes(16));
    }
    return $nonce;
}

function send_security_headers(): void
{
    $nonce = csp_nonce();
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'nonce-$nonce'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; media-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'; object-src 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (cfg('force_https')) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $path = parse_url(base_url(), PHP_URL_PATH) ?: '/';
    session_name((string) cfg('session_name', 'CESSID'));
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => rtrim($path, '/') . '/',
        'secure' => $https || (bool) cfg('force_https'),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

function simple_message_page(string $title, string $message, int $code = 0): void
{
    if ($code && !headers_sent()) {
        http_response_code($code);
    }
    $css = asset('css/app.css');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . e($title) . '</title><link rel="stylesheet" href="' . e($css) . '"></head><body class="plain-body">'
        . '<main class="narrow"><div class="card"><h1 class="h-title">' . e($title) . '</h1><p>' . e($message) . '</p>'
        . '<p><a class="btn btn-light" href="' . e(url('')) . '">Back to start</a></p></div></main></body></html>';
    exit;
}

function abort(int $code, string $message = ''): void
{
    $titles = [403 => 'Access denied', 404 => 'Not found', 419 => 'Session expired', 400 => 'Bad request', 409 => 'Not allowed right now'];
    if (wants_json()) {
        json_response(['ok' => false, 'error' => $message ?: ($titles[$code] ?? 'Error')], $code);
    }
    simple_message_page($titles[$code] ?? 'Error', $message ?: 'The page cannot be shown.', $code);
}

function fmt_date($value, bool $time = false): string
{
    if (!$value) {
        return '';
    }
    $ts = is_numeric($value) ? (int) $value : strtotime((string) $value);
    if (!$ts) {
        return '';
    }
    return $time ? date('M j, Y g:i A', $ts) : date('M j, Y', $ts);
}

function fmt_money($value): string
{
    return number_format((float) $value, 2);
}

function pct(int $part, int $whole): string
{
    return $whole > 0 ? number_format($part * 100 / $whole, 1) . '%' : '0.0%';
}

function mask_mobile(string $m): string
{
    $m = preg_replace('/\D/', '', $m);
    return strlen($m) >= 4 ? str_repeat('*', max(0, strlen($m) - 4)) . substr($m, -4) : $m;
}

function mask_email(string $email): string
{
    if (strpos($email, '@') === false) {
        return $email;
    }
    [$u, $d] = explode('@', $email, 2);
    return substr($u, 0, 2) . str_repeat('*', max(1, strlen($u) - 2)) . '@' . $d;
}

function member_name(array $m, bool $lastFirst = true): string
{
    $mid = trim((string) ($m['middle_name'] ?? ''));
    $mi = $mid !== '' ? mb_substr($mid, 0, 1) . '.' : '';
    $suffix = trim((string) ($m['suffix'] ?? ''));
    if ($lastFirst) {
        return trim($m['last_name'] . ', ' . $m['first_name'] . ' ' . $mi . ($suffix ? ' ' . $suffix : ''));
    }
    return trim($m['first_name'] . ' ' . $mi . ' ' . $m['last_name'] . ($suffix ? ' ' . $suffix : ''));
}

function age_on(?string $birth, ?string $on = null): ?int
{
    if (!$birth) {
        return null;
    }
    $b = new DateTime($birth);
    $o = new DateTime($on ?: today());
    return (int) $b->diff($o)->y;
}

function years_between(?string $from, ?string $to = null): int
{
    if (!$from) {
        return 0;
    }
    $a = new DateTime($from);
    $b = new DateTime($to ?: today());
    return $a > $b ? 0 : (int) $a->diff($b)->y;
}

function random_from_alphabet(int $length, string $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'): string
{
    $out = '';
    $max = strlen($alphabet) - 1;
    for ($i = 0; $i < $length; $i++) {
        $out .= $alphabet[random_int(0, $max)];
    }
    return $out;
}

function group_code(string $code, int $size = 4): string
{
    return implode('-', str_split($code, $size));
}

function normalize_code(string $code): string
{
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
}

function csv_download(string $filename, array $header, iterable $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header);
    foreach ($rows as $r) {
        fputcsv($out, array_map(function ($v) {
            $v = (string) $v;
            return preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v;
        }, $r));
    }
    fclose($out);
    exit;
}

function selected($a, $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function checked($cond): string
{
    return $cond ? ' checked' : '';
}

function ensure_dir(string $dir): void
{
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
}

function dev_note(string $message): void
{
    if (!is_production()) {
        $_SESSION['dev_notes'][] = $message;
    }
}
