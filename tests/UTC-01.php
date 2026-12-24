<?php
/**
 * Test Case ID: UTC-01
 * Module: Authentication
 * Unit: staff_attempt_login(), staff_verify_totp()
 * Role: Any staff role
 * Description: Staff login with the correct password and 2FA code succeeds.
 * Expected: Password check returns ok, the current 2FA code is accepted once and the same code is refused the second time.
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
$secret = totp_new_secret();
$uid = insert('users', ['username' => "utc01_$tag", 'full_name' => 'UTC 01', 'password_hash' => staff_password_hash('Right@Pass2026'), 'is_active' => 1, 'created_at' => now()], mdb());
insert('user_2fa', ['user_id' => $uid, 'secret_enc' => secret_encrypt($secret), 'enabled_at' => now(), 'last_used_step' => 0], mdb());
$res = staff_attempt_login("utc01_$tag", 'Right@Pass2026');
check($res['status'] === 'ok', 'password accepted');
$code = totp_code($secret, intdiv(time(), 30));
check(staff_verify_totp($uid, $code), '2FA code accepted');
check(!staff_verify_totp($uid, $code), 'the same 2FA code cannot be used twice');
check(!staff_verify_totp($uid, '000000') || $code === '000000', 'a wrong 2FA code is refused');

finish('UTC-01');
