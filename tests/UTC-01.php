<?php
/**
 * Test Case ID: UTC-01
 * Module: Authentication
 * Unit: staff_attempt_login(), staff_reauth()
 * Role: Any staff role
 * Description: Staff login with the correct password succeeds.
 * Expected: The right password returns ok, a wrong password is refused, and the same rule applies when a password is re-entered for an approval.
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
$tag = bin2hex(random_bytes(3));
$uid = insert('users', ['username' => "utc01_$tag", 'full_name' => 'UTC 01', 'password_hash' => staff_password_hash('Right@Pass2026'), 'is_active' => 1, 'created_at' => now()], mdb());
$res = staff_attempt_login("utc01_$tag", 'Wrong@Pass2026');
check($res['status'] === 'invalid', 'wrong password refused');
$res = staff_attempt_login("utc01_$tag", 'Right@Pass2026');
check($res['status'] === 'ok' && (int) $res['user']['id'] === $uid, 'correct password accepted');
check((int) val('SELECT failed_logins FROM users WHERE id = ?', [$uid], mdb()) === 0, 'failed sign-in count is cleared');
check(staff_reauth($uid, 'Right@Pass2026'), 'correct password accepted for an approval');
check(!staff_reauth($uid, 'Wrong@Pass2026'), 'wrong password refused for an approval');

finish('UTC-01');
