<?php
/**
 * Test Case ID: UTC-24
 * Module: Security
 * Unit: csrf_valid(), csrf_token()
 * Role: Any user
 * Description: A form submitted without a valid CSRF token is rejected.
 * Expected: A missing, empty or different token is refused; the session token is accepted.
 *
 * Complete test steps, assertions, fixtures and doubles are contained in this file.
 * @standalone-utc v1
 */

define('CES_TEST', true);
require __DIR__ . '/../includes/bootstrap.php';
$GLOBALS['CES_CONFIG']['master_db']['name'] = cfg('test_db.master', 'ces_test_master');
$reg = registry_by_code('utc');
if (!$reg) {
    fwrite(STDERR, "Test databases are missing. Run: php tests/run_all.php\n");
    exit(2);
}
db_use($reg);
$_SESSION = [];
$GLOBALS['utc_fail'] = 0;

function check(bool $ok, string $what): void
{
    echo ($ok ? '  ok    ' : '  FAIL  ') . $what . "\n";
    if (!$ok) {
        $GLOBALS['utc_fail']++;
    }
}

function finish(string $id): void
{
    echo $GLOBALS['utc_fail'] ? "$id FAILED\n" : "$id PASSED\n";
    exit($GLOBALS['utc_fail'] ? 1 : 0);
}

// ---------- steps ----------
$token = csrf_token();
check(strlen($token) === 64, 'session token created');
check(csrf_valid($token, $token), 'correct token accepted');
check(!csrf_valid(null, $token), 'missing token refused');
check(!csrf_valid('', $token), 'empty token refused');
check(!csrf_valid(str_repeat('a', 64), $token), 'different token refused');
check(!csrf_valid($token, null), 'refused when the session has no token');
$boot = (string) file_get_contents(CES_ROOT . '/includes/bootstrap.php');
check(strpos($boot, 'csrf_verify_request()') !== false, 'every POST is checked in bootstrap');

finish('UTC-24');
