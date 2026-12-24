<?php
/*
 * Election lifecycle, two-person approvals, voter list and election keys.
 */

function election_statuses(): array
{
    return [
        'draft' => 'Draft',
        'filing' => 'Candidate Filing',
        'screening' => 'Screening',
        'list_frozen' => 'Voter List Frozen',
        'ballot_locked' => 'Ballot Locked',
        'open' => 'Voting Open',
        'closed' => 'Voting Closed',
        'canvassed' => 'Canvassed',
        'proclaimed' => 'Proclaimed',
        'archived' => 'Archived',
    ];
}

function status_label(string $s): string
{
    return election_statuses()[$s] ?? $s;
}

function status_rank(string $s): int
{
    $i = array_search($s, array_keys(election_statuses()), true);
    return $i === false ? -1 : (int) $i;
}

function status_at_least(array $e, string $s): bool
{
    return status_rank($e['status']) >= status_rank($s);
}

function election_get(int $id): ?array
{
    return row('SELECT * FROM elections WHERE id = ? AND coop_id = ?', [$id, coop_id()]);
}

function election_or_404(int $id): array
{
    $e = election_get($id);
    if (!$e) {
        abort(404, 'Election not found.');
    }
    return $e;
}

/** Setup (positions, rules, candidates by staff) is allowed until the ballot is locked. */
function election_setup_open(array $e): bool
{
    return status_rank($e['status']) < status_rank('ballot_locked');
}

function election_windows(int $electionId): array
{
    $out = ['online' => null, 'kiosk' => null];
    foreach (rows('SELECT * FROM channel_windows WHERE election_id = ?', [$electionId]) as $w) {
        $out[$w['channel']] = $w;
    }
    return $out;
}

function channel_open_now(array $e, string $channel, ?int $ts = null): bool
{
    if ($e['status'] !== 'open') {
        return false;
    }
    $w = election_windows((int) $e['id'])[$channel] ?? null;
    if (!$w || !$w['opens_at'] || !$w['closes_at']) {
        return false;
    }
    $ts = $ts ?? time();
    return $ts >= strtotime($w['opens_at']) && $ts <= strtotime($w['closes_at']);
}

/** Elections members can see on public pages, newest first. */
function elections_public(): array
{
    return rows("SELECT * FROM elections WHERE coop_id = ? AND status <> 'draft' AND status <> 'archived' ORDER BY id DESC", [coop_id()]);
}

/* ---------------- approvals ---------------- */

function election_actions(): array
{
    return [
        'to_filing' => ['label' => 'Open candidate filing', 'from' => ['draft'], 'to' => 'filing'],
        'to_screening' => ['label' => 'Close filing and start screening', 'from' => ['filing'], 'to' => 'screening'],
        'freeze_list' => ['label' => 'Freeze the voter list', 'from' => ['screening'], 'to' => 'list_frozen'],
        'lock_ballot' => ['label' => 'Lock the ballot and create election keys', 'from' => ['list_frozen'], 'to' => 'ballot_locked'],
        'open_voting' => ['label' => 'Open voting', 'from' => ['ballot_locked'], 'to' => 'open'],
        'close_voting' => ['label' => 'Close voting', 'from' => ['open'], 'to' => 'closed'],
        'start_canvass' => ['label' => 'Start the canvass', 'from' => ['closed'], 'to' => null],
        'proclaim' => ['label' => 'Proclaim the winners', 'from' => ['canvassed'], 'to' => 'proclaimed'],
        'archive' => ['label' => 'Archive the election', 'from' => ['proclaimed'], 'to' => 'archived'],
        'destroy_keys' => ['label' => 'Destroy the key shares', 'from' => ['proclaimed', 'archived'], 'to' => null],
    ];
}

/** ElecCom users of the current database with their roles: [user_id => ['name', 'roles']] */
function elecom_users(): array
{
    $out = [];
    $sql = 'SELECT u.id, u.full_name, a.role_code FROM user_access a JOIN users u ON u.id = a.user_id WHERE a.database_id = ? AND a.role_code IN (?, ?) AND u.is_active = 1 ORDER BY u.full_name';
    foreach (rows($sql, [db_current()['id'], ROLE_CHAIR, ROLE_ELECOM], mdb()) as $r) {
        $out[$r['id']]['name'] = $r['full_name'];
        $out[$r['id']]['roles'][] = $r['role_code'];
    }
    return $out;
}

function user_is_chair(int $userId): bool
{
    return (bool) val('SELECT 1 FROM user_access WHERE user_id = ? AND database_id = ? AND role_code = ?', [$userId, db_current()['id'], ROLE_CHAIR], mdb());
}

/** Key holders available for this database: ElecCom users who have set a key passphrase. */
function key_holder_candidates(): array
{
    $users = elecom_users();
    if (!$users) {
        return [];
    }
    $ids = array_keys($users);
    $holders = rows('SELECT * FROM key_holders WHERE user_id IN (' . in_placeholders($ids) . ')', $ids, mdb());
    $out = [];
    foreach ($holders as $h) {
        $u = $users[$h['user_id']];
        $h['name'] = $u['name'];
        $h['is_chair'] = in_array(ROLE_CHAIR, $u['roles'], true);
        $out[] = $h;
    }
    usort($out, fn($a, $b) => [$b['is_chair'], $a['name']] <=> [$a['is_chair'], $b['name']]);
    return $out;
}

function election_precheck(array $e, string $action): array
{
    $p = [];
    $acts = election_actions();
    if (!isset($acts[$action])) {
        return ['Unknown action.'];
    }
    if (!in_array($e['status'], $acts[$action]['from'], true)) {
        return ['This action is not allowed while the election is ' . status_label($e['status']) . '.'];
    }
    $eid = (int) $e['id'];
    switch ($action) {
        case 'to_filing':
            if (!(int) val('SELECT COUNT(*) FROM positions WHERE election_id = ?', [$eid])) {
                $p[] = 'Add at least one position first.';
            }
            break;
        case 'freeze_list':
            if (!(int) val('SELECT COUNT(*) FROM members WHERE coop_id = ?', [coop_id()])) {
                $p[] = 'There are no members yet. Import the member list first.';
            }
            break;
        case 'lock_ballot':
            $pending = (int) val("SELECT COUNT(*) FROM candidates WHERE election_id = ? AND status = 'pending'", [$eid]);
            if ($pending) {
                $p[] = $pending . ' candidate(s) have not been screened yet.';
            }
            foreach (rows('SELECT * FROM positions WHERE election_id = ?', [$eid]) as $pos) {
                $q = (int) val("SELECT COUNT(*) FROM candidates WHERE position_id = ? AND status = 'qualified'", [$pos['id']]);
                if ($q === 0) {
                    $p[] = $pos['name'] . ' has no qualified candidate.';
                }
                if ($pos['max_votes'] < 1 || $pos['vacancies'] < 1) {
                    $p[] = $pos['name'] . ' needs at least one vacancy and one vote.';
                }
            }
            if ($e['ballot_order_mode'] === 'lots') {
                foreach (rows('SELECT position_id, COUNT(*) n, COUNT(DISTINCT ballot_order) d, MIN(ballot_order) mn FROM candidates WHERE election_id = ? AND status = ? GROUP BY position_id', [$eid, 'qualified']) as $o) {
                    if ((int) $o['n'] !== (int) $o['d'] || (int) $o['mn'] < 1) {
                        $p[] = 'The ballot order from the draw of lots is incomplete for one position. Enter a different number for every candidate.';
                        break;
                    }
                }
            }
            $holders = count(key_holder_candidates());
            if ($e['key_threshold'] < 2 || $e['key_threshold'] > $e['key_share_count']) {
                $p[] = 'The key threshold must be at least 2 and not more than the number of key shares.';
            }
            if ($holders < (int) $e['key_share_count']) {
                $p[] = 'Only ' . $holders . ' ElecCom member(s) have set a key passphrase; ' . (int) $e['key_share_count'] . ' are needed.';
            }
            if (!(int) val('SELECT COUNT(*) FROM voter_status WHERE election_id = ?', [$eid])) {
                $p[] = 'The voter list has no eligible voters.';
            }
            break;
        case 'open_voting':
            $w = election_windows($eid);
            if (!($w['online']['opens_at'] ?? null) && !($w['kiosk']['opens_at'] ?? null)) {
                $p[] = 'Set the voting window for online voting, kiosk voting or both.';
            }
            if (!val('SELECT public_key FROM election_keys WHERE election_id = ?', [$eid])) {
                $p[] = 'The election keys are missing.';
            }
            break;
        case 'start_canvass':
            if ($e['canvass_approved_at']) {
                $p[] = 'The canvass has already been approved.';
            }
            break;
        case 'proclaim':
            if ((int) val("SELECT COUNT(*) FROM tie_breaks WHERE election_id = ? AND status = 'pending'", [$eid])) {
                $p[] = 'Resolve every tie before proclaiming.';
            }
            if ((int) $e['reconciliation_ok'] !== 1 && trim((string) $e['reconciliation_note']) === '') {
                $p[] = 'Ballots in the box do not match members marked as voted. Record an explanation first.';
            }
            break;
        case 'destroy_keys':
            if ($e['keys_destroyed_at']) {
                $p[] = 'The key shares were already destroyed.';
            }
            break;
    }
    return $p;
}

function approval_request(array $e, string $action, string $note): array
{
    $u = staff_user();
    if (!roles_allow(staff_roles(), ROLES_ELECOM)) {
        return ['ok' => false, 'error' => 'Only Election Committee members can request this.'];
    }
    $problems = election_precheck($e, $action);
    if ($problems) {
        return ['ok' => false, 'error' => implode(' ', $problems)];
    }
    if (val("SELECT id FROM election_approvals WHERE election_id = ? AND action = ? AND status = 'pending'", [$e['id'], $action])) {
        return ['ok' => false, 'error' => 'This action is already waiting for approval.'];
    }
    $id = insert('election_approvals', [
        'election_id' => $e['id'], 'action' => $action, 'requested_by' => $u['id'], 'requested_name' => $u['full_name'],
        'requested_at' => now(), 'note' => clean_text($note, 1000), 'status' => 'pending',
    ]);
    audit('approval_requested', ['action' => $action, 'approval_id' => $id], ['election_id' => (int) $e['id']]);
    return ['ok' => true, 'id' => $id];
}

function approval_cancel(int $id): void
{
    $a = row("SELECT a.* FROM election_approvals a JOIN elections e ON e.id = a.election_id WHERE a.id = ? AND e.coop_id = ? AND a.status = 'pending'", [$id, coop_id()]);
    if ($a) {
        update('election_approvals', ['status' => 'cancelled', 'result_note' => 'Cancelled by ' . staff_user()['full_name']], 'id = ?', [$id]);
        audit('config_change', ['what' => 'approval cancelled', 'action' => $a['action']], ['election_id' => (int) $a['election_id']]);
    }
}

/**
 * Second person approves and the action runs immediately.
 * Rules: approver differs from requester, both are ElecCom, one of them is the Chair,
 * and the approver re-enters password and 2FA code.
 */
function approval_execute(int $approvalId, string $password, string $code, array $extra = []): array
{
    $u = staff_user();
    $a = row("SELECT * FROM election_approvals WHERE id = ? AND status = 'pending'", [$approvalId]);
    if (!$a) {
        return ['ok' => false, 'error' => 'This request is no longer pending.'];
    }
    $e = election_get((int) $a['election_id']);
    if (!$e) {
        return ['ok' => false, 'error' => 'Election not found.'];
    }
    if ((int) $a['requested_by'] === (int) $u['id']) {
        return ['ok' => false, 'error' => 'A second Election Committee member must approve. You made this request.'];
    }
    if (!roles_allow(staff_roles(), ROLES_ELECOM)) {
        return ['ok' => false, 'error' => 'Only Election Committee members can approve.'];
    }
    if (!user_is_chair((int) $u['id']) && !user_is_chair((int) $a['requested_by'])) {
        return ['ok' => false, 'error' => 'The ElecCom Chair must either make or approve this request.'];
    }
    if (!staff_reauth((int) $u['id'], $password, $code)) {
        audit('approval_reauth_failed', ['approval_id' => $approvalId], ['election_id' => (int) $e['id'], 'flagged' => true]);
        return ['ok' => false, 'error' => 'Password or 2FA code is not correct. If you used this code a moment ago, wait for the next one.'];
    }
    $problems = election_precheck($e, $a['action']);
    if ($problems) {
        update('election_approvals', ['status' => 'failed', 'approved_by' => $u['id'], 'approved_name' => $u['full_name'], 'approved_at' => now(), 'result_note' => implode(' ', $problems)], 'id = ?', [$approvalId]);
        return ['ok' => false, 'error' => implode(' ', $problems)];
    }
    try {
        election_perform($e, $a['action'], (int) $a['requested_by'], (int) $u['id'], $a['requested_name'], $u['full_name'], $extra);
    } catch (Throwable $ex) {
        error_log('[CES] approval failed: ' . $ex->getMessage());
        update('election_approvals', ['status' => 'failed', 'approved_by' => $u['id'], 'approved_name' => $u['full_name'], 'approved_at' => now(), 'result_note' => mb_substr($ex->getMessage(), 0, 500)], 'id = ?', [$approvalId]);
        return ['ok' => false, 'error' => 'The action failed: ' . $ex->getMessage()];
    }
    update('election_approvals', ['status' => 'executed', 'approved_by' => $u['id'], 'approved_name' => $u['full_name'], 'approved_at' => now()], 'id = ?', [$approvalId]);
    audit('approval_executed', ['action' => $a['action'], 'approval_id' => $approvalId, 'requested_by' => $a['requested_name']], ['election_id' => (int) $e['id']]);
    return ['ok' => true, 'error' => ''];
}

function election_set_status(array $e, string $to, int $reqBy, int $apprBy, string $reqName, string $apprName, string $note = ''): void
{
    update('elections', ['status' => $to, 'status_changed_at' => now(), 'updated_at' => now()], 'id = ?', [$e['id']]);
    insert('election_status_log', [
        'election_id' => $e['id'], 'from_status' => $e['status'], 'to_status' => $to, 'requested_by' => $reqBy,
        'requested_name' => $reqName, 'approved_by' => $apprBy, 'approved_name' => $apprName, 'changed_at' => now(), 'note' => $note,
    ]);
    audit('status_change', ['from' => $e['status'], 'to' => $to], ['election_id' => (int) $e['id']]);
}

function election_perform(array $e, string $action, int $reqBy, int $apprBy, string $reqName, string $apprName, array $extra = []): void
{
    $eid = (int) $e['id'];
    $acts = election_actions();
    switch ($action) {
        case 'freeze_list':
            voter_roll_freeze($e);
            break;
        case 'lock_ballot':
            ballot_order_apply($e);
            election_keys_generate($e, $apprBy);
            manifest_build($eid);
            break;
        case 'open_voting':
            $fresh = election_get($eid);
            update('elections', [
                'zero_report_at' => now(),
                'zero_ballots' => (int) val('SELECT COUNT(*) FROM ballots WHERE election_id = ?', [$eid]),
                'zero_voted' => (int) val('SELECT COUNT(*) FROM voter_status WHERE election_id = ? AND has_voted = 1', [$eid]),
                'zero_chain' => $fresh['ballot_chain_head'],
            ], 'id = ?', [$eid]);
            break;
        case 'start_canvass':
            update('elections', ['canvass_approved_at' => now()], 'id = ?', [$eid]);
            insert('election_status_log', ['election_id' => $eid, 'from_status' => $e['status'], 'to_status' => $e['status'], 'requested_by' => $reqBy, 'requested_name' => $reqName, 'approved_by' => $apprBy, 'approved_name' => $apprName, 'changed_at' => now(), 'note' => 'Canvass approved']);
            break;
        case 'proclaim':
            proclaim_run($e);
            break;
        case 'archive':
            election_archive_purge($e);
            break;
        case 'destroy_keys':
            q('DELETE FROM key_shares WHERE election_id = ?', [$eid]);
            update('election_keys', ['destroyed_at' => now()], 'election_id = ?', [$eid]);
            update('elections', ['keys_destroyed_at' => now()], 'id = ?', [$eid]);
            insert('election_status_log', ['election_id' => $eid, 'from_status' => $e['status'], 'to_status' => $e['status'], 'requested_by' => $reqBy, 'requested_name' => $reqName, 'approved_by' => $apprBy, 'approved_name' => $apprName, 'changed_at' => now(), 'note' => 'Key shares destroyed']);
            break;
    }
    if ($acts[$action]['to']) {
        election_set_status(election_get($eid), $acts[$action]['to'], $reqBy, $apprBy, $reqName, $apprName);
    }
}

function election_archive_purge(array $e): void
{
    $eid = (int) $e['id'];
    q('DELETE FROM voter_credentials WHERE election_id = ?', [$eid]);
    q('DELETE FROM otp_codes WHERE coop_id = ?', [coop_id()]);
    q('UPDATE kiosk_passes SET issued_at = NULL, expires_at = NULL, started_at = NULL, code_hash = ? WHERE election_id = ?', ['', $eid]);
    q('DELETE FROM member_locks WHERE member_id IN (SELECT member_id FROM voter_status WHERE election_id = ?)', [$eid]);
    update('elections', ['archived_at' => now()], 'id = ?', [$eid]);
}

/* ---------------- eligibility and voter list ---------------- */

function eligibility_rule_types(): array
{
    return [
        'regular_only' => 'Regular members only',
        'active_only' => 'Active members only (not suspended, terminated or deceased)',
        'admitted_before' => 'Admitted on or before a date',
        'min_share_capital' => 'Minimum paid-up share capital',
        'no_delinquent_loan' => 'No delinquent loan',
    ];
}

/** Returns [eligible(bool), reason(string)] for one member. */
function eligibility_check(array $m, array $rules): array
{
    $fails = [];
    foreach ($rules as $r) {
        switch ($r['rule_type']) {
            case 'regular_only':
                if ($m['membership_type'] !== 'regular') {
                    $fails[] = 'Associate member';
                }
                break;
            case 'active_only':
                if ($m['status'] !== 'active') {
                    $fails[] = 'Status: ' . $m['status'];
                }
                break;
            case 'admitted_before':
                if (!$m['date_admitted'] || $m['date_admitted'] > $r['rule_value']) {
                    $fails[] = 'Admitted after ' . fmt_date($r['rule_value']);
                }
                break;
            case 'min_share_capital':
                if ((float) $m['share_capital'] < (float) $r['rule_value']) {
                    $fails[] = 'Share capital below ' . fmt_money($r['rule_value']);
                }
                break;
            case 'no_delinquent_loan':
                if ($m['loan_status'] === 'delinquent') {
                    $fails[] = 'Delinquent loan';
                }
                break;
        }
    }
    return [!$fails, $fails ? implode('; ', $fails) : 'Meets all rules'];
}

function voter_roll_preview(array $e): array
{
    $rules = rows('SELECT * FROM eligibility_rules WHERE election_id = ?', [$e['id']]);
    $out = [];
    foreach (rows('SELECT * FROM members WHERE coop_id = ? ORDER BY last_name, first_name', [coop_id()]) as $m) {
        [$ok, $why] = eligibility_check($m, $rules);
        $out[] = ['member' => $m, 'eligible' => $ok, 'reason' => $why];
    }
    return $out;
}

function voter_roll_freeze(array $e): void
{
    $eid = (int) $e['id'];
    q('DELETE FROM voter_status WHERE election_id = ?', [$eid]);
    q('DELETE FROM voter_roll WHERE election_id = ?', [$eid]);
    foreach (voter_roll_preview($e) as $r) {
        $m = $r['member'];
        insert('voter_roll', ['election_id' => $eid, 'member_id' => $m['id'], 'eligible' => $r['eligible'] ? 1 : 0, 'reason' => mb_substr($r['reason'], 0, 255), 'area_id' => $m['area_id'], 'created_at' => now()]);
        if ($r['eligible']) {
            insert('voter_status', ['election_id' => $eid, 'member_id' => $m['id'], 'has_voted' => 0]);
        }
    }
}

/** Changes one member's eligibility (claims and objections). Allowed only while the list is frozen and before the ballot is locked. */
function voter_roll_override(array $e, int $memberId, bool $eligible, string $reason): array
{
    if ($e['status'] !== 'list_frozen') {
        return ['ok' => false, 'error' => 'Changes are allowed only while the voter list is frozen and before the ballot is locked.'];
    }
    $reason = clean_text($reason, 1000);
    if (mb_strlen($reason) < 5) {
        return ['ok' => false, 'error' => 'Write the reason for the change.'];
    }
    $r = row('SELECT * FROM voter_roll WHERE election_id = ? AND member_id = ?', [$e['id'], $memberId]);
    if (!$r) {
        return ['ok' => false, 'error' => 'Member is not on the list.'];
    }
    update('voter_roll', ['eligible' => $eligible ? 1 : 0, 'override_by' => staff_user()['id'], 'override_reason' => $reason, 'override_at' => now(), 'reason' => $eligible ? 'Included by ElecCom decision' : 'Excluded by ElecCom decision'], 'id = ?', [$r['id']]);
    if ($eligible) {
        q('INSERT IGNORE INTO voter_status (election_id, member_id, has_voted) VALUES (?, ?, 0)', [$e['id'], $memberId]);
    } else {
        q('DELETE FROM voter_status WHERE election_id = ? AND member_id = ? AND has_voted = 0', [$e['id'], $memberId]);
    }
    audit('config_change', ['what' => 'voter eligibility changed', 'eligible' => $eligible, 'reason' => $reason], ['election_id' => (int) $e['id'], 'member_id' => $memberId]);
    return ['ok' => true];
}

/* ---------------- positions and candidates ---------------- */

function position_rule_types(): array
{
    return [
        'regular_member' => 'Must be a regular member',
        'active_member' => 'Must be an active member',
        'min_years_member' => 'Minimum years as a member',
        'min_share_capital' => 'Minimum paid-up share capital',
        'no_delinquent_loan' => 'No delinquent loan',
        'required_training' => 'Required training completed',
        'manual' => 'Other requirement (checked by ElecCom)',
    ];
}

/** Automatic checks for a candidate. Returns [rule_id => true|false|null(manual)]. */
function candidate_auto_checks(array $cand, array $member, array $rules): array
{
    $trainings = array_map('mb_strtolower', array_column(rows('SELECT title FROM candidate_trainings WHERE candidate_id = ?', [$cand['id']]), 'title'));
    $out = [];
    foreach ($rules as $r) {
        switch ($r['rule_type']) {
            case 'regular_member':
                $out[$r['id']] = $member['membership_type'] === 'regular';
                break;
            case 'active_member':
                $out[$r['id']] = $member['status'] === 'active';
                break;
            case 'min_years_member':
                $out[$r['id']] = years_between($member['date_admitted']) >= (int) $r['rule_value'];
                break;
            case 'min_share_capital':
                $out[$r['id']] = (float) $member['share_capital'] >= (float) $r['rule_value'];
                break;
            case 'no_delinquent_loan':
                $out[$r['id']] = $member['loan_status'] !== 'delinquent';
                break;
            case 'required_training':
                $needle = mb_strtolower(trim($r['rule_value']));
                $found = false;
                foreach ($trainings as $t) {
                    if ($needle !== '' && strpos($t, $needle) !== false) {
                        $found = true;
                    }
                }
                $out[$r['id']] = $found;
                break;
            default:
                $out[$r['id']] = null;
        }
    }
    return $out;
}

function ballot_order_apply(array $e): void
{
    foreach (rows('SELECT id FROM positions WHERE election_id = ?', [$e['id']]) as $p) {
        if ($e['ballot_order_mode'] === 'lots') {
            continue;
        }
        $i = 0;
        foreach (rows("SELECT id FROM candidates WHERE position_id = ? AND status = 'qualified' ORDER BY ballot_name", [$p['id']]) as $c) {
            update('candidates', ['ballot_order' => ++$i], 'id = ?', [$c['id']]);
        }
    }
}

function candidate_photo_public(array $e): bool
{
    return (int) $e['gallery_published'] === 1 || status_at_least($e, 'ballot_locked');
}

/* ---------------- election keys ---------------- */

function election_keys_generate(array $e, int $byUser): void
{
    $eid = (int) $e['id'];
    $holders = array_slice(key_holder_candidates(), 0, (int) $e['key_share_count']);
    if (count($holders) < (int) $e['key_share_count']) {
        throw new RuntimeException('Not enough key holders.');
    }
    $kp = sodium_crypto_box_keypair();
    $secret = sodium_crypto_box_secretkey($kp);
    $public = base64_encode(sodium_crypto_box_publickey($kp));
    $shares = shamir_split($secret, count($holders), (int) $e['key_threshold']);
    sodium_memzero($secret);
    sodium_memzero($kp);
    q('DELETE FROM key_shares WHERE election_id = ?', [$eid]);
    q('DELETE FROM election_keys WHERE election_id = ?', [$eid]);
    insert('election_keys', ['election_id' => $eid, 'public_key' => $public, 'threshold' => $e['key_threshold'], 'share_count' => count($holders), 'created_at' => now(), 'created_by' => $byUser]);
    $x = 1;
    foreach ($holders as $h) {
        $sealed = sodium_crypto_box_seal(chr($x) . $shares[$x], base64_decode($h['public_key']));
        insert('key_shares', ['election_id' => $eid, 'user_id' => $h['user_id'], 'holder_name' => $h['name'], 'share_x' => $x, 'sealed_share' => base64_encode($sealed), 'created_at' => now()]);
        $x++;
    }
    update('elections', ['ballot_chain_head' => ballot_genesis($eid, $public), 'ballot_count' => 0], 'id = ?', [$eid]);
    audit('config_change', ['what' => 'election keys created', 'threshold' => (int) $e['key_threshold'], 'shares' => count($holders)], ['election_id' => $eid]);
}

/**
 * Rebuilds the election key pair from holders' passphrases.
 * $entries = [user_id => passphrase]. Returns ['ok'=>bool, 'keypair'=>string|null, 'error'=>string].
 */
function election_keys_rebuild(array $e, array $entries): array
{
    $eid = (int) $e['id'];
    $key = row('SELECT * FROM election_keys WHERE election_id = ?', [$eid]);
    if (!$key || $key['destroyed_at']) {
        return ['ok' => false, 'keypair' => null, 'error' => 'The election key shares are not available.'];
    }
    $collected = [];
    $bad = [];
    foreach ($entries as $userId => $pass) {
        $userId = (int) $userId;
        if ($pass === '' || isset($collected[$userId])) {
            continue;
        }
        $share = row('SELECT * FROM key_shares WHERE election_id = ? AND user_id = ?', [$eid, $userId]);
        $holder = row('SELECT * FROM key_holders WHERE user_id = ?', [$userId], mdb());
        if (!$share || !$holder) {
            $bad[] = user_name($userId) . ' holds no share for this election';
            continue;
        }
        $kp = keyholder_open($holder, $pass);
        if (!$kp) {
            $bad[] = 'Wrong passphrase for ' . $share['holder_name'];
            continue;
        }
        $plain = sodium_crypto_box_seal_open(base64_decode($share['sealed_share']), $kp);
        sodium_memzero($kp);
        if ($plain === false) {
            $bad[] = 'The share of ' . $share['holder_name'] . ' could not be opened (the holder may have reset the passphrase after the ballot was locked)';
            continue;
        }
        $collected[$userId] = $plain;
    }
    if (count($collected) < (int) $key['threshold']) {
        audit('key_rebuild_failed', ['valid_shares' => count($collected), 'needed' => (int) $key['threshold']], ['election_id' => $eid, 'flagged' => true]);
        return ['ok' => false, 'keypair' => null, 'error' => 'At least ' . (int) $key['threshold'] . ' valid shares are needed; ' . count($collected) . ' given. ' . implode('. ', $bad)];
    }
    $shares = [];
    foreach ($collected as $plain) {
        $shares[ord($plain[0])] = substr($plain, 1);
    }
    $secret = shamir_combine($shares);
    $public = base64_decode($key['public_key']);
    if (!hash_equals($public, sodium_crypto_box_publickey_from_secretkey($secret))) {
        return ['ok' => false, 'keypair' => null, 'error' => 'The rebuilt key does not match the election public key.'];
    }
    $kp = sodium_crypto_box_keypair_from_secretkey_and_publickey($secret, $public);
    sodium_memzero($secret);
    $names = array_column(rows('SELECT holder_name FROM key_shares WHERE election_id = ? AND user_id IN (' . in_placeholders(array_keys($collected)) . ')', array_merge([$eid], array_keys($collected))), 'holder_name');
    return ['ok' => true, 'keypair' => $kp, 'error' => '', 'holders' => $names];
}

/** Saves profile fields and repeatable lists. Shared with the candidate portal. */
function candidate_save_profile(int $candidateId, array $src, bool $staff): array
{
    $data = [
        'nickname' => clean_text((string) ($src['nickname'] ?? ''), 40),
        'education' => clean_text((string) ($src['education'] ?? ''), 191),
        'occupation' => clean_text((string) ($src['occupation'] ?? ''), 150),
        'statement' => clean_text((string) ($src['statement'] ?? ''), 500),
        'updated_at' => now(),
    ];
    if ($staff) {
        $data['ballot_name'] = clean_text((string) ($src['ballot_name'] ?? ''), 150);
        $data['years_member'] = max(0, min(255, (int) ($src['years_member'] ?? 0)));
        if ($data['ballot_name'] === '') {
            return ['ok' => false, 'error' => 'Enter the ballot name.'];
        }
    }
    update('candidates', $data, 'id = ?', [$candidateId]);
    q('DELETE FROM candidate_trainings WHERE candidate_id = ?', [$candidateId]);
    foreach ((array) ($src['t_title'] ?? []) as $i => $title) {
        $title = clean_text((string) $title, 191);
        if ($title !== '') {
            $year = (int) ($src['t_year'][$i] ?? 0);
            insert('candidate_trainings', ['candidate_id' => $candidateId, 'title' => $title, 'provider' => clean_text((string) ($src['t_provider'][$i] ?? ''), 150), 'year' => $year >= 1950 && $year <= 2100 ? $year : null]);
        }
    }
    q('DELETE FROM candidate_positions_held WHERE candidate_id = ?', [$candidateId]);
    foreach ((array) ($src['h_title'] ?? []) as $i => $title) {
        $title = clean_text((string) $title, 150);
        if ($title !== '') {
            insert('candidate_positions_held', ['candidate_id' => $candidateId, 'position_title' => $title, 'years' => clean_text((string) ($src['h_years'][$i] ?? ''), 40)]);
        }
    }
    q('DELETE FROM candidate_other_qualifications WHERE candidate_id = ?', [$candidateId]);
    foreach ((array) ($src['o_desc'] ?? []) as $desc) {
        $desc = clean_text((string) $desc, 255);
        if ($desc !== '') {
            insert('candidate_other_qualifications', ['candidate_id' => $candidateId, 'description' => $desc]);
        }
    }
    return ['ok' => true, 'error' => '', 'data' => $data];
}
