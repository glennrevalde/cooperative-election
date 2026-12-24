<?php
/**
 * Test Case ID: UTC-21
 * Module: Canvass
 * Unit: ties_detect(), election_precheck(proclaim)
 * Role: ElecCom Chair
 * Description: A tie for the last seat is detected and blocks proclamation until resolved.
 * Expected: Equal votes for the only Audit seat create a pending tie that blocks proclamation; recording the draw lets it proceed.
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

/** Fixture step: close voting, approve the canvass and count with two key holders. */
function fx_canvass(array $fx): array
{
    $e = election_get((int) $fx['e']['id']);
    election_perform($e, 'close_voting', $fx['users']['m1'], $fx['users']['chair'], 'UTC m1', 'UTC Chair');
    election_perform(election_get((int) $e['id']), 'start_canvass', $fx['users']['m1'], $fx['users']['chair'], 'UTC m1', 'UTC Chair');
    $entries = [$fx['users']['chair'] => $fx['pass'][$fx['users']['chair']], $fx['users']['m1'] => $fx['pass'][$fx['users']['m1']]];
    return canvass_run(election_get((int) $e['id']), $entries);
}

// ---------- steps ----------
$fx = fx_open_election();
$eid = (int) $fx['e']['id'];
cast_ballot($eid, $fx['members'][0], 'online', [$fx['pos']['board'] => [$fx['cands'][0], $fx['cands'][1]], $fx['pos']['audit'] => [$fx['cands'][3]]]);
cast_ballot($eid, $fx['members'][1], 'online', [$fx['pos']['board'] => [$fx['cands'][0]], $fx['pos']['audit'] => [$fx['cands'][4]]]);
check(fx_canvass($fx)['ok'], 'canvass completed');
check(!val("SELECT id FROM tie_breaks WHERE election_id = ? AND position_id = ?", [$eid, $fx['pos']['board']]), 'no tie for the Board (2, 1 and 0 votes)');
$ties = rows("SELECT * FROM tie_breaks WHERE election_id = ? AND position_id = ? AND status = 'pending'", [$eid, $fx['pos']['audit']]);
check(count($ties) === 1, 'tie detected for the Audit seat');
$blocked = election_precheck(election_get($eid), 'proclaim');
check((bool) $blocked, 'proclamation blocked: ' . implode(' ', $blocked));
$res = tie_resolve((int) $ties[0]['id'], [$fx['cands'][4], $fx['cands'][3]], 'draw_lots', 'Watcher A, Watcher B');
check($res['ok'], 'tie result recorded');
check(!election_precheck(election_get($eid), 'proclaim'), 'proclamation allowed');
$winner = array_values(array_filter(position_results(election_get($eid))[1]['candidates'], fn($c) => $c['winner']));
check((int) $winner[0]['id'] === $fx['cands'][4], 'draw winner takes the seat');

finish('UTC-21');
