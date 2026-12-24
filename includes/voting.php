<?php
/*
 * Ballot definition, selection checks and the one-transaction vote cast.
 */

/** Positions on the ballot of this member, each with its qualified candidates in ballot order. */
function ballot_definition(array $e, ?array $member = null): array
{
    $out = [];
    foreach (rows('SELECT * FROM positions WHERE election_id = ? ORDER BY display_order, id', [$e['id']]) as $p) {
        if ((int) $p['area_voters_only'] === 1 && $p['area_id'] && $member && (int) $member['area_id'] !== (int) $p['area_id']) {
            continue;
        }
        $cands = rows("SELECT c.*, a.name AS area_name FROM candidates c LEFT JOIN member_areas a ON a.id = c.area_id WHERE c.position_id = ? AND c.status = 'qualified' ORDER BY c.ballot_order, c.ballot_name", [$p['id']]);
        if ($p['uncontested_mode'] === 'proclaim' && count($cands) <= (int) $p['vacancies']) {
            continue;
        }
        $p['candidates'] = $cands;
        $out[] = $p;
    }
    return $out;
}

/** Short qualification lines for a candidate card (up to three). */
function candidate_summary(array $c): array
{
    $lines = [];
    if ((int) $c['years_member'] > 0) {
        $lines[] = t('years_as_member', ['n' => (int) $c['years_member']]);
    }
    $held = rows('SELECT position_title, years FROM candidate_positions_held WHERE candidate_id = ? LIMIT 1', [$c['id']]);
    if ($held) {
        $lines[] = $held[0]['position_title'] . ($held[0]['years'] ? ' (' . $held[0]['years'] . ')' : '');
    }
    if ($c['education'] !== '') {
        $lines[] = $c['education'];
    } elseif ($c['occupation'] !== '') {
        $lines[] = $c['occupation'];
    }
    return array_slice($lines, 0, 3);
}

function candidate_full(int $candidateId): ?array
{
    $c = row('SELECT c.*, p.name AS position_name, a.name AS area_name FROM candidates c JOIN positions p ON p.id = c.position_id LEFT JOIN member_areas a ON a.id = c.area_id WHERE c.id = ? AND c.coop_id = ?', [$candidateId, coop_id()]);
    if (!$c) {
        return null;
    }
    $c['trainings'] = rows('SELECT * FROM candidate_trainings WHERE candidate_id = ? ORDER BY year DESC, id', [$candidateId]);
    $c['held'] = rows('SELECT * FROM candidate_positions_held WHERE candidate_id = ? ORDER BY id', [$candidateId]);
    $c['others'] = rows('SELECT * FROM candidate_other_qualifications WHERE candidate_id = ? ORDER BY id', [$candidateId]);
    return $c;
}

/**
 * Can this member vote now through this channel?
 * Returns ['ok'=>bool, 'code'=>..., 'status'=>voter_status row|null]
 * Codes: ok, not_open, window_closed, not_eligible, already_voted
 */
function vote_eligibility(array $e, int $memberId, string $channel): array
{
    $vs = row('SELECT * FROM voter_status WHERE election_id = ? AND member_id = ?', [$e['id'], $memberId]);
    if ($e['status'] !== 'open') {
        return ['ok' => false, 'code' => 'not_open', 'status' => $vs];
    }
    if (!$vs) {
        return ['ok' => false, 'code' => 'not_eligible', 'status' => null];
    }
    if ((int) $vs['has_voted'] === 1) {
        return ['ok' => false, 'code' => 'already_voted', 'status' => $vs];
    }
    if (!channel_open_now($e, $channel)) {
        return ['ok' => false, 'code' => 'window_closed', 'status' => $vs];
    }
    return ['ok' => true, 'code' => 'ok', 'status' => $vs];
}

/**
 * Validates selections against the locked ballot.
 * $sel = [position_id => [candidate_id, ...]]
 * Returns ['errors'=>[], 'clean'=>[position_id => [ids]], 'under'=>[position names]]
 */
function selections_validate(array $e, ?array $member, array $sel): array
{
    $def = ballot_definition($e, $member);
    $byPos = [];
    foreach ($def as $p) {
        $byPos[(int) $p['id']] = $p;
    }
    $errors = [];
    $clean = [];
    $under = [];
    foreach ($sel as $pid => $ids) {
        if (!isset($byPos[(int) $pid])) {
            $errors[] = 'A selection was made for a position that is not on your ballot.';
            continue;
        }
        if (!is_array($ids)) {
            $ids = [$ids];
        }
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (count($ids) > (int) $byPos[(int) $pid]['max_votes']) {
            $errors[] = 'Too many choices for ' . $byPos[(int) $pid]['name'] . ' (maximum ' . (int) $byPos[(int) $pid]['max_votes'] . ').';
            continue;
        }
        $valid = array_map('intval', array_column($byPos[(int) $pid]['candidates'], 'id'));
        foreach ($ids as $cid) {
            if (!in_array($cid, $valid, true)) {
                $errors[] = 'An invalid candidate was chosen for ' . $byPos[(int) $pid]['name'] . '.';
                continue 2;
            }
        }
        sort($ids);
        $clean[(int) $pid] = $ids;
    }
    foreach ($byPos as $pid => $p) {
        if (count($clean[$pid] ?? []) < (int) $p['max_votes']) {
            $under[] = $p['name'];
        }
        if (!isset($clean[$pid])) {
            $clean[$pid] = [];
        }
    }
    ksort($clean);
    return ['errors' => $errors, 'clean' => $clean, 'under' => $under];
}

/**
 * Records a vote in one database transaction.
 * $o: kiosk_id, pass_id (kiosk), cred_id (PIN or link credential)
 * Returns ['ok'=>true, 'tracking'=>code] or ['ok'=>false, 'code'=>reason, 'error'=>text]
 */
function cast_ballot(int $electionId, int $memberId, string $channel, array $sel, array $o = []): array
{
    $pdo = db();
    $refuse = function (string $code, string $text) use ($pdo, $electionId, $memberId, $channel) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        audit('vote_refused', ['reason' => $code, 'channel' => $channel], ['election_id' => $electionId, 'member_id' => $memberId, 'flagged' => true]);
        return ['ok' => false, 'code' => $code, 'error' => $text];
    };
    if (!in_array($channel, ['online', 'kiosk'], true)) {
        return ['ok' => false, 'code' => 'bad_channel', 'error' => 'Unknown channel.'];
    }
    $pdo->beginTransaction();
    try {
        // 1. Lock this member's voter_status row.
        $vs = row('SELECT * FROM voter_status WHERE election_id = ? AND member_id = ? FOR UPDATE', [$electionId, $memberId], $pdo);
        // 2. Lock the election row (serialises the ballot chain).
        $e = row('SELECT * FROM elections WHERE id = ? FOR UPDATE', [$electionId], $pdo);
        if (!$e) {
            return $refuse('no_election', 'Election not found.');
        }
        if (!$vs) {
            return $refuse('not_eligible', 'This member is not on the list of eligible voters.');
        }
        if ((int) $vs['has_voted'] === 1) {
            return $refuse('already_voted', 'This member has already voted.');
        }
        if ($e['status'] !== 'open') {
            return $refuse('not_open', 'Voting is not open.');
        }
        if (!channel_open_now($e, $channel)) {
            return $refuse('window_closed', 'The voting window for this channel is closed.');
        }
        if (!empty($o['pass_id'])) {
            $pass = row('SELECT * FROM kiosk_passes WHERE id = ? FOR UPDATE', [$o['pass_id']], $pdo);
            if (!$pass || (int) $pass['member_id'] !== $memberId || (int) $pass['election_id'] !== $electionId || $pass['status'] !== 'in_use') {
                return $refuse('bad_pass', 'The kiosk pass is not valid.');
            }
        } elseif ($channel === 'kiosk') {
            return $refuse('bad_pass', 'A kiosk pass is required.');
        }
        if (!empty($o['cred_id'])) {
            $cred = row('SELECT * FROM voter_credentials WHERE id = ? FOR UPDATE', [$o['cred_id']], $pdo);
            if (!$cred || (int) $cred['member_id'] !== $memberId || (int) $cred['used'] === 1 || (int) $cred['revoked'] === 1) {
                return $refuse('bad_credential', 'The voting credential was already used or is not valid.');
            }
        }
        // 3. Validate the selections against the locked ballot.
        $member = row('SELECT * FROM members WHERE id = ?', [$memberId], $pdo);
        $check = selections_validate($e, $member, $sel);
        if ($check['errors']) {
            return $refuse('invalid_selection', implode(' ', $check['errors']));
        }
        // 4. Encrypt and append to the ballot box.
        $key = row('SELECT public_key FROM election_keys WHERE election_id = ? AND destroyed_at IS NULL', [$electionId], $pdo);
        if (!$key) {
            return $refuse('no_key', 'The election key is missing.');
        }
        $payload = ['v' => 1, 'e' => $electionId, 'ch' => $channel, 'k' => (int) ($o['kiosk_id'] ?? 0), 's' => $check['clean']];
        $cipher = ballot_seal($payload, $key['public_key']);
        $uid = bin2hex(random_bytes(16));
        $tracking = tracking_code_new();
        $th = tracking_hash($tracking);
        $prev = $e['ballot_chain_head'] ?: ballot_genesis($electionId, $key['public_key']);
        $chain = ballot_link_hash($prev, $uid, $cipher, $th);
        insert('ballots', ['election_id' => $electionId, 'ballot_uid' => $uid, 'ciphertext' => $cipher, 'tracking_hash' => $th, 'prev_hash' => $prev, 'chain_hash' => $chain], $pdo);
        q('UPDATE elections SET ballot_chain_head = ?, ballot_count = ballot_count + 1 WHERE id = ?', [$chain, $electionId], $pdo);
        // 5. Mark the member as voted (channel and date only) and use up the credential or pass.
        q('UPDATE voter_status SET has_voted = 1, channel = ?, voted_on = ? WHERE id = ?', [$channel, today(), $vs['id']], $pdo);
        q('INSERT INTO turnout_hourly (election_id, hour_start, channel, votes) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE votes = votes + 1', [$electionId, date('Y-m-d H:00:00'), $channel], $pdo);
        if (!empty($o['pass_id'])) {
            q("UPDATE kiosk_passes SET status = 'used', used_on = ? WHERE id = ?", [today(), $o['pass_id']], $pdo);
        }
        if (!empty($o['cred_id'])) {
            q('UPDATE voter_credentials SET used = 1 WHERE id = ?', [$o['cred_id']], $pdo);
        }
        audit('vote_cast', ['channel' => $channel], ['election_id' => $electionId, 'member_id' => $memberId, 'date_only' => true, 'pdo' => $pdo, 'role' => 'member']);
        // 6. Commit.
        $pdo->commit();
        return ['ok' => true, 'tracking' => $tracking];
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex->getCode() === '23000') {
            return $refuse('duplicate', 'The vote could not be recorded. Please try again.');
        }
        throw $ex;
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
}

/** Candidate card (photo, name, area, three qualification lines). */
function candidate_card_html(array $c, string $extra = ''): string
{
    $lines = '';
    foreach (candidate_summary($c) as $l) {
        $lines .= '<li>' . e($l) . '</li>';
    }
    return '<div class="cand"><img src="' . e(image_url($c['thumb_file'])) . '" alt="" loading="lazy">'
        . '<div class="cand-body"><div class="cand-name">' . e($c['ballot_name']) . ($c['nickname'] !== '' ? ' <span class="cand-meta">"' . e($c['nickname']) . '"</span>' : '') . '</div>'
        . (!empty($c['area_name']) ? '<div class="cand-meta">' . e($c['area_name']) . '</div>' : '')
        . '<ul class="cand-lines">' . $lines . '</ul>' . $extra . '</div></div>';
}

/** Full profile in a <dialog>, opened with a button that has data-dialog="cand-ID". */
function candidate_dialog_html(int $candidateId): string
{
    $c = candidate_full($candidateId);
    if (!$c) {
        return '';
    }
    $h = '<dialog id="cand-' . (int) $c['id'] . '" aria-labelledby="cand-title-' . (int) $c['id'] . '"><div class="dialog-body"><div class="profile">';
    $h .= '<img src="' . e(image_url($c['photo_file'])) . '" alt="">';
    $h .= '<div><h2 id="cand-title-' . (int) $c['id'] . '">' . e($c['ballot_name']) . '</h2><p class="muted">' . e($c['position_name']) . ($c['area_name'] ? ', ' . e($c['area_name']) : '') . '</p>';
    $h .= '<dl class="dl"><dt>' . e(t('years_member')) . '</dt><dd>' . (int) $c['years_member'] . '</dd>';
    if ($c['education'] !== '') {
        $h .= '<dt>' . e(t('education')) . '</dt><dd>' . e($c['education']) . '</dd>';
    }
    if ($c['occupation'] !== '') {
        $h .= '<dt>' . e(t('occupation')) . '</dt><dd>' . e($c['occupation']) . '</dd>';
    }
    $h .= '</dl>';
    if ($c['held']) {
        $h .= '<h3 class="mt">' . e(t('positions_held')) . '</h3><ul>';
        foreach ($c['held'] as $x) {
            $h .= '<li>' . e($x['position_title']) . ($x['years'] ? ' (' . e($x['years']) . ')' : '') . '</li>';
        }
        $h .= '</ul>';
    }
    if ($c['trainings']) {
        $h .= '<h3>' . e(t('trainings')) . '</h3><ul>';
        foreach ($c['trainings'] as $x) {
            $h .= '<li>' . e($x['title']) . ($x['provider'] ? ', ' . e($x['provider']) : '') . ($x['year'] ? ' (' . (int) $x['year'] . ')' : '') . '</li>';
        }
        $h .= '</ul>';
    }
    if ($c['others']) {
        $h .= '<h3>' . e(t('other_quals')) . '</h3><ul>';
        foreach ($c['others'] as $x) {
            $h .= '<li>' . e($x['description']) . '</li>';
        }
        $h .= '</ul>';
    }
    if ($c['statement'] !== '') {
        $h .= '<h3>' . e(t('statement')) . '</h3><p>' . nl2br(e($c['statement'])) . '</p>';
    }
    $h .= '</div></div></div><div class="dialog-foot"><button type="button" class="btn" data-close>' . e(t('close')) . '</button></div></dialog>';
    return $h;
}

/** Turnout numbers for dashboards (no candidate votes). */
function turnout_stats(int $electionId): array
{
    $eligible = (int) val('SELECT COUNT(*) FROM voter_status WHERE election_id = ?', [$electionId]);
    $voted = (int) val('SELECT COUNT(*) FROM voter_status WHERE election_id = ? AND has_voted = 1', [$electionId]);
    $byChannel = ['online' => 0, 'kiosk' => 0];
    foreach (rows('SELECT channel, COUNT(*) n FROM voter_status WHERE election_id = ? AND has_voted = 1 GROUP BY channel', [$electionId]) as $r) {
        $byChannel[$r['channel']] = (int) $r['n'];
    }
    $byArea = rows('SELECT COALESCE(a.name, ?) AS area, COUNT(*) AS eligible, SUM(vs.has_voted) AS voted FROM voter_status vs JOIN members m ON m.id = vs.member_id LEFT JOIN member_areas a ON a.id = m.area_id WHERE vs.election_id = ? GROUP BY a.name ORDER BY a.name', ['No area', $electionId]);
    $hourly = rows('SELECT hour_start, SUM(votes) AS votes FROM turnout_hourly WHERE election_id = ? GROUP BY hour_start ORDER BY hour_start', [$electionId]);
    return ['eligible' => $eligible, 'voted' => $voted, 'channel' => $byChannel, 'area' => $byArea, 'hourly' => $hourly, 'ballots' => (int) val('SELECT COUNT(*) FROM ballots WHERE election_id = ?', [$electionId])];
}
