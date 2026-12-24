<?php
/**
 * Test Case ID: UTC-03
 * Module: Access control
 * Unit: roles_allow(), role groups used by require_staff()
 * Role: Kiosk Officer
 * Description: A Kiosk Officer cannot open any ElecCom or administrator page.
 * Expected: The officer role is refused for every ElecCom and administrator role group and allowed only on kiosk desk pages.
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
$officer = [ROLE_OFFICER];
check(!roles_allow($officer, ROLES_ELECOM), 'not allowed on ElecCom pages');
check(!roles_allow($officer, ROLES_ADMIN), 'not allowed on administrator pages');
check(!roles_allow($officer, ROLES_READ), 'not allowed on results, reports and audit pages');
check(roles_allow($officer, array_merge(ROLES_OFFICER, ROLES_ELECOM)), 'allowed on the kiosk desk');
check(!roles_allow([], ROLES_OFFICER), 'a user without roles is refused everywhere');
$pages = ['admin/positions.php' => 'ROLES_READ', 'admin/approvals.php' => 'ROLES_ELECOM', 'admin/settings.php' => 'ROLES_ADMIN', 'admin/canvass.php' => 'ROLES_READ', 'admin/pins.php' => 'ROLES_ELECOM'];
foreach ($pages as $page => $group) {
    $src = (string) file_get_contents(CES_ROOT . '/' . $page);
    check(strpos($src, 'require_staff(' . $group) !== false, "$page is protected by $group");
}

finish('UTC-03');
