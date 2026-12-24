<?php
/**
 * Test Case ID: UTC-17
 * Module: Integrity
 * Unit: verify_audit_chain()
 * Role: Watcher or Auditor
 * Description: An edited audit_log row is caught by Verify Integrity.
 * Expected: After an audit record is edited behind the trigger, the check reports that record.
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
audit('utc_marker', ['n' => 1]);
audit('utc_marker', ['n' => 2]);
check(verify_audit_chain(db(), 'audit_log', 'audit_head', 'audit_row_hash')['ok'], 'audit chain intact');
$target = (int) val("SELECT MAX(id) - 1 FROM audit_log");
$pdo = db();
try {
    $pdo->exec('DROP TRIGGER IF EXISTS trg_audit_no_update');
    q('UPDATE audit_log SET details = ? WHERE id = ?', ['{"n":999}', $target]);
} finally {
    $pdo->exec("CREATE TRIGGER trg_audit_no_update BEFORE UPDATE ON audit_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log is append-only'");
}
$res = verify_audit_chain(db(), 'audit_log', 'audit_head', 'audit_row_hash');
check(!$res['ok'] && $res['broken_id'] === $target, 'edited record named: ' . $res['message']);

finish('UTC-17');
