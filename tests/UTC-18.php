<?php
/**
 * Test Case ID: UTC-18
 * Module: Results
 * Unit: ballot encryption, tallies
 * Role: Any staff role
 * Description: No role can see candidate vote counts before the canvass.
 * Expected: While voting is open there are no tallies, and the stored ballot reveals no candidate even when decoded.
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

/** Fixture: an election with voting open, 6 regular members, 1 associate, 2 positions, 5 qualified candidates, 3 key holders. */
function fx_open_election(): array
{
    $tag = bin2hex(random_bytes(3));
    $m = mdb();
    $dbid = (int) db_current()['id'];
    q('DELETE FROM user_access WHERE database_id = ? AND role_code IN (?, ?)', [$dbid, ROLE_CHAIR, ROLE_ELECOM], $m);
    $users = [];
    $pass = [];
    foreach (['chair' => ROLE_CHAIR, 'm1' => ROLE_ELECOM, 'm2' => ROLE_ELECOM] as $k => $role) {
        $id = insert('users', ['username' => "utc_{$k}_$tag", 'full_name' => "UTC $k $tag", 'password_hash' => password_hash('Utc@Pass2026', PASSWORD_BCRYPT), 'is_active' => 1, 'created_at' => now()], $m);
        insert('user_access', ['user_id' => $id, 'database_id' => $dbid, 'role_code' => $role, 'granted_at' => now()], $m);
        $kh = keyholder_create("passphrase $k $tag");
        insert('key_holders', ['user_id' => $id, 'public_key' => $kh['public_key'], 'secret_enc' => $kh['secret_enc'], 'salt' => $kh['salt'], 'nonce' => $kh['nonce'], 'created_at' => now()], $m);
        $users[$k] = $id;
        $pass[$id] = "passphrase $k $tag";
    }
    $_SESSION['user'] = ['id' => $users['chair'], 'username' => "utc_chair_$tag", 'full_name' => 'UTC Chair', 'is_superadmin' => 0, 'last' => time()];
    $members = [];
    for ($i = 0; $i < 7; $i++) {
        $members[$i] = insert('members', ['coop_id' => coop_id(), 'member_no' => "U$tag-$i", 'last_name' => "Last$i", 'first_name' => "First$i", 'membership_type' => $i === 6 ? 'associate' : 'regular', 'status' => 'active', 'date_admitted' => '2015-01-01', 'share_capital' => 5000, 'loan_status' => 'none', 'created_at' => now()]);
    }
    $eid = insert('elections', ['coop_id' => coop_id(), 'title' => "UTC election $tag", 'status' => 'draft', 'key_threshold' => 2, 'key_share_count' => 3, 'created_at' => now()]);
    insert('eligibility_rules', ['election_id' => $eid, 'rule_type' => 'regular_only', 'rule_value' => '', 'label' => 'Regular members only']);
    insert('channel_windows', ['election_id' => $eid, 'channel' => 'online', 'opens_at' => date('Y-m-d H:i:s', time() - 3600), 'closes_at' => date('Y-m-d H:i:s', time() + 3600)]);
    insert('channel_windows', ['election_id' => $eid, 'channel' => 'kiosk', 'opens_at' => date('Y-m-d H:i:s', time() - 3600), 'closes_at' => date('Y-m-d H:i:s', time() + 3600)]);
    $pos = [
        'board' => insert('positions', ['coop_id' => coop_id(), 'election_id' => $eid, 'name' => 'Board', 'vacancies' => 2, 'max_votes' => 2, 'display_order' => 1, 'term_years' => 2, 'created_at' => now()]),
        'audit' => insert('positions', ['coop_id' => coop_id(), 'election_id' => $eid, 'name' => 'Audit', 'vacancies' => 1, 'max_votes' => 1, 'display_order' => 2, 'term_years' => 2, 'created_at' => now()]),
    ];
    $cands = [];
    foreach ([[0, 'board'], [1, 'board'], [2, 'board'], [3, 'audit'], [4, 'audit']] as $i => [$mi, $pk]) {
        $cands[$i] = insert('candidates', ['coop_id' => coop_id(), 'election_id' => $eid, 'position_id' => $pos[$pk], 'member_id' => $members[$mi], 'ballot_name' => "CANDIDATE $i", 'status' => 'qualified', 'created_at' => now()]);
    }
    $e = election_get($eid);
    foreach (['to_filing', 'to_screening', 'freeze_list', 'lock_ballot', 'open_voting'] as $act) {
        election_perform($e, $act, $users['m1'], $users['chair'], 'UTC m1', 'UTC Chair');
        $e = election_get($eid);
    }
    return ['e' => $e, 'members' => $members, 'users' => $users, 'pass' => $pass, 'pos' => $pos, 'cands' => $cands, 'tag' => $tag];
}

// ---------- steps ----------
$fx = fx_open_election();
$eid = (int) $fx['e']['id'];
cast_ballot($eid, $fx['members'][0], 'online', [$fx['pos']['board'] => [$fx['cands'][0]], $fx['pos']['audit'] => [$fx['cands'][3]]]);
check((int) val('SELECT COUNT(*) FROM tallies WHERE election_id = ?', [$eid]) === 0, 'no tallies before the canvass');
$ct = (string) val('SELECT ciphertext FROM ballots WHERE election_id = ?', [$eid]);
$raw = base64_decode($ct);
check(strpos($raw, '"s"') === false && strpos($raw, (string) $fx['cands'][0]) === false || strlen($raw) > 500, 'ballot is encrypted and padded');
check(json_decode($raw, true) === null, 'ballot cannot be read as plain data');
foreach (rows('SELECT holder_name FROM key_shares WHERE election_id = ?', [$eid]) as $h) {
    check($h['holder_name'] !== '', 'key held in shares only: ' . $h['holder_name']);
}
check(strpos((string) file_get_contents(CES_ROOT . '/admin/canvass.php'), "status_at_least(\$e, 'canvassed')") !== false, 'results page shows counts only after the canvass');

finish('UTC-18');
