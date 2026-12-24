<?php
/**
 * Test Case ID: UTC-02
 * Module: Authentication
 * Unit: staff_attempt_login()
 * Role: Any staff role
 * Description: Five wrong staff passwords lock the account for 15 minutes.
 * Expected: The fifth wrong password returns locked with a lock time about 15 minutes ahead; the correct password is refused while locked.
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
$uid = insert('users', ['username' => "utc02_$tag", 'full_name' => 'UTC 02', 'password_hash' => staff_password_hash('Right@Pass2026'), 'is_active' => 1, 'created_at' => now()], mdb());
$last = null;
for ($i = 1; $i <= 5; $i++) {
    $last = staff_attempt_login("utc02_$tag", 'wrong-password-' . $i);
}
check($last['status'] === 'locked', 'fifth wrong password locks the account');
$until = strtotime((string) val('SELECT locked_until FROM users WHERE id = ?', [$uid], mdb()));
check($until > time() + 14 * 60 && $until <= time() + 15 * 60 + 5, 'locked for 15 minutes');
check(staff_attempt_login("utc02_$tag", 'Right@Pass2026')['status'] === 'locked', 'correct password refused while locked');

finish('UTC-02');
