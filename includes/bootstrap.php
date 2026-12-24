<?php
/*
 * Loaded first by every page and CLI script.
 */
define('CES_ROOT', dirname(__DIR__));
define('CES_VERSION', '1.0.0');

(function () {
    $candidates = [];
    if (getenv('CES_CONFIG')) {
        $candidates[] = getenv('CES_CONFIG');
    }
    $candidates[] = dirname(CES_ROOT) . '/ces-config.php';
    $candidates[] = CES_ROOT . '/config/config.php';
    foreach ($candidates as $path) {
        if ($path !== '' && is_file($path)) {
            $GLOBALS['CES_CONFIG'] = require $path;
            $GLOBALS['CES_CONFIG_PATH'] = $path;
            return;
        }
    }
    http_response_code(500);
    echo 'Configuration file not found. Copy config/config.sample.php to config/config.php and fill it in.';
    exit;
})();

function cfg(string $key, $default = null)
{
    $value = $GLOBALS['CES_CONFIG'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function is_production(): bool
{
    return cfg('env') === 'production';
}

function storage_path(string $sub = ''): string
{
    $base = rtrim((string) cfg('storage_path', CES_ROOT . '/storage'), '/\\');
    return $sub === '' ? $base : $base . '/' . ltrim($sub, '/');
}

date_default_timezone_set((string) cfg('timezone', 'Asia/Manila'));
error_reporting(E_ALL);
ini_set('display_errors', is_production() ? '0' : '1');
ini_set('log_errors', '1');
@ini_set('error_log', storage_path('logs/php-error.log'));

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/crypto.php';
require_once __DIR__ . '/chain.php';
require_once __DIR__ . '/shamir.php';
require_once __DIR__ . '/totp.php';
require_once __DIR__ . '/roles.php';
require_once __DIR__ . '/audit.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/validator.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/member_auth.php';
require_once __DIR__ . '/images.php';
require_once __DIR__ . '/spreadsheet.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/sms.php';
require_once __DIR__ . '/notify.php';
require_once __DIR__ . '/election.php';
require_once __DIR__ . '/voting.php';
require_once __DIR__ . '/tally.php';
require_once __DIR__ . '/integrity.php';
require_once __DIR__ . '/backup.php';
require_once __DIR__ . '/header.php';
require_once __DIR__ . '/footer.php';

set_exception_handler(function (Throwable $e) {
    error_log('[CES] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    $msg = is_production() ? 'Something went wrong. The error was logged.' : $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
    if (wants_json()) {
        echo json_encode(['ok' => false, 'error' => $msg]);
        exit;
    }
    simple_message_page('Something went wrong', $msg);
});

if (!preg_match('/^[0-9a-f]{64}$/', (string) cfg('secret_key'))) {
    if (PHP_SAPI !== 'cli' || !defined('CES_ALLOW_NO_KEYS')) {
        http_response_code(500);
        echo 'secret_key in the configuration is not set. Run: php cli/make_keys.php';
        exit;
    }
}

if (PHP_SAPI !== 'cli') {
    if (cfg('force_https') && empty($_SERVER['HTTPS']) && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') !== 'https') {
        header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
        exit;
    }
    send_security_headers();
    session_boot();
    staff_restore_database();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !defined('CES_SKIP_CSRF')) {
        csrf_verify_request();
    }
}
