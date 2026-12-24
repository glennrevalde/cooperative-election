<?php
/*
 * Canvass: decryption ceremony, counting, ties, terms, reconciliation and proclamation.
 */

/**
 * Runs the canvass. $entries = [user_id => passphrase] from the key holders present.
 * Returns ['ok'=>bool, 'error'=>string, 'summary'=>array]
 */
function canvass_run(array $e, array $entries): array
{
    $eid = (int) $e['id'];
    if ($e['status'] !== 'closed' || !$e['canvass_approved_at']) {
        return ['ok' => false, 'error' => 'The canvass needs Voting Closed status and an approved Start the Canvass request.', 'summary' => []];
    }
    $chain = verify_ballot_chain($eid);
    $rebuilt = election_keys_rebuild($e, $entries);
    if (!$rebuilt['ok']) {
        return ['ok' => false, 'error' => $rebuilt['error'], 'summary' => []];
    }
    $counted = canvass_count($e, $rebuilt['keypair']);
    sodium_memzero($rebuilt['keypair']);
    $holders = implode(', ', $rebuilt['holders']);

    tx(function () use ($e, $eid, $counted, $chain) {
        q('DELETE FROM tallies WHERE election_id = ?', [$eid]);
        q('DELETE FROM ballot_counts WHERE election_id = ?', [$eid]);
        foreach ($counted['tallies'] as $t) {
            insert('tallies', ['election_id' => $eid] + $t);
        }
        foreach ($counted['counts'] as $c) {
            insert('ballot_counts', ['election_id' => $eid] + $c);
        }
        update('elections', ['ballots_counted' => $counted['valid'], 'invalid_ballots' => $counted['invalid']], 'id = ?', [$eid]);
        $rec = reconciliation($eid);
        update('elections', [
            'canvassed_at' => now(),
            'final_chain_hash' => $chain['head'],
            'reconciliation_ok' => ($rec['ok'] && $chain['ok']) ? 1 : 0,
            'reconciliation_note' => $chain['ok'] ? null : 'Ballot chain check failed: ' . $chain['message'],
        ], 'id = ?', [$eid]);
        ties_detect(election_get($eid));
    });
    $file = canvass_export_anonymous($e, $counted['plain']);
    $fresh = election_get($eid);
    election_set_status($fresh, 'canvassed', (int) staff_user()['id'], 0, staff_user()['full_name'], 'Key holders: ' . $holders, 'Ballots decrypted with the key shares of ' . $holders);
    audit('canvass_completed', ['ballots' => $counted['valid'], 'invalid' => $counted['invalid'], 'chain_ok' => $chain['ok']], ['election_id' => $eid]);
    return ['ok' => true, 'error' => '', 'summary' => ['valid' => $counted['valid'], 'invalid' => $counted['invalid'], 'export' => $file, 'chain_ok' => $chain['ok']]];
}

/** Decrypts and counts in memory. Only totals leave this function, plus shuffled plain ballots for the export. */
function canvass_count(array $e, string $keypair): array
{
    $eid = (int) $e['id'];
    $positions = [];
    foreach (rows('SELECT * FROM positions WHERE election_id = ?', [$eid]) as $p) {
        $p['valid_ids'] = array_map('intval', array_column(rows("SELECT id FROM candidates WHERE position_id = ? AND status = 'qualified'", [$p['id']]), 'id'));
        $positions[(int) $p['id']] = $p;
    }
    $tally = [];
    $counts = [];
    $plain = [];
    $valid = 0;
    $invalid = 0;
    $st = q('SELECT ciphertext FROM ballots WHERE election_id = ? ORDER BY ballot_uid', [$eid]);
    while ($b = $st->fetch()) {
        $data = ballot_open($b['ciphertext'], $keypair);
        $ok = is_array($data) && (int) ($data['e'] ?? 0) === $eid && in_array($data['ch'] ?? '', ['online', 'kiosk'], true) && is_array($data['s'] ?? null);
        if ($ok) {
            foreach ($data['s'] as $pid => $ids) {
                $pid = (int) $pid;
                if (!isset($positions[$pid]) || !is_array($ids) || count($ids) > (int) $positions[$pid]['max_votes'] || count($ids) !== count(array_unique($ids))) {
                    $ok = false;
                    break;
                }
                foreach ($ids as $cid) {
                    if (!in_array((int) $cid, $positions[$pid]['valid_ids'], true)) {
                        $ok = false;
                        break 2;
                    }
                }
            }
        }
        if (!$ok) {
            $invalid++;
            continue;
        }
        $valid++;
        $ch = $data['ch'];
        $kid = $ch === 'kiosk' ? (int) ($data['k'] ?? 0) : 0;
        $ck = $ch . '|' . $kid;
        $counts[$ck] = ($counts[$ck] ?? 0) + 1;
        foreach ($data['s'] as $pid => $ids) {
            foreach ($ids as $cid) {
                $k = (int) $cid . '|' . $ck;
                if (!isset($tally[$k])) {
                    $tally[$k] = ['position_id' => (int) $pid, 'candidate_id' => (int) $cid, 'channel' => $ch, 'kiosk_id' => $kid, 'votes' => 0];
                }
                $tally[$k]['votes']++;
            }
        }
        $plain[] = ['ch' => $ch, 's' => $data['s']];
    }
    $countRows = [];
    foreach ($counts as $ck => $n) {
        [$ch, $kid] = explode('|', $ck);
        $countRows[] = ['channel' => $ch, 'kiosk_id' => (int) $kid, 'ballots' => $n];
    }
    shuffle($plain);
    return ['tallies' => array_values($tally), 'counts' => $countRows, 'valid' => $valid, 'invalid' => $invalid, 'plain' => $plain];
}

/** Recount during the protest period: decrypts again and compares with the stored totals. */
function canvass_recount(array $e, array $entries): array
{
    $rebuilt = election_keys_rebuild($e, $entries);
    if (!$rebuilt['ok']) {
        return ['ok' => false, 'error' => $rebuilt['error'], 'differences' => []];
    }
    $counted = canvass_count($e, $rebuilt['keypair']);
    sodium_memzero($rebuilt['keypair']);
    $stored = [];
    foreach (rows('SELECT candidate_id, SUM(votes) v FROM tallies WHERE election_id = ? GROUP BY candidate_id', [$e['id']]) as $r) {
        $stored[(int) $r['candidate_id']] = (int) $r['v'];
    }
    $now = [];
    foreach ($counted['tallies'] as $t) {
        $now[$t['candidate_id']] = ($now[$t['candidate_id']] ?? 0) + $t['votes'];
    }
    $diff = [];
    foreach (array_unique(array_merge(array_keys($stored), array_keys($now))) as $cid) {
        if (($stored[$cid] ?? 0) !== ($now[$cid] ?? 0)) {
            $diff[] = ['candidate_id' => $cid, 'stored' => $stored[$cid] ?? 0, 'recount' => $now[$cid] ?? 0];
        }
    }
    audit('recount', ['differences' => count($diff)], ['election_id' => (int) $e['id'], 'flagged' => (bool) $diff]);
    return ['ok' => true, 'error' => '', 'differences' => $diff];
}

/** Ballots in the box against members marked as voted, in total and per channel. */
function reconciliation(int $electionId): array
{
    $box = (int) val('SELECT COUNT(*) FROM ballots WHERE election_id = ?', [$electionId]);
    $voted = (int) val('SELECT COUNT(*) FROM voter_status WHERE election_id = ? AND has_voted = 1', [$electionId]);
    $per = [];
    foreach (['online', 'kiosk'] as $ch) {
        $per[$ch] = [
            'voters' => (int) val('SELECT COUNT(*) FROM voter_status WHERE election_id = ? AND has_voted = 1 AND channel = ?', [$electionId, $ch]),
            'ballots' => (int) val('SELECT COALESCE(SUM(ballots), 0) FROM ballot_counts WHERE election_id = ? AND channel = ?', [$electionId, $ch]),
        ];
    }
    $invalid = (int) val('SELECT COALESCE(invalid_ballots, 0) FROM elections WHERE id = ?', [$electionId]);
    $ok = $box === $voted && $invalid === 0;
    foreach ($per as $p) {
        if ($p['voters'] !== $p['ballots']) {
            $ok = false;
        }
    }
    return ['ok' => $ok, 'box' => $box, 'voted' => $voted, 'channels' => $per, 'invalid' => $invalid];
}

/** Candidate totals per position, ranked with tie-break results applied. */
function position_results(array $e): array
{
    $eid = (int) $e['id'];
    $totals = [];
    $byCh = [];
    foreach (rows('SELECT candidate_id, channel, SUM(votes) v FROM tallies WHERE election_id = ? GROUP BY candidate_id, channel', [$eid]) as $r) {
        $totals[(int) $r['candidate_id']] = ($totals[(int) $r['candidate_id']] ?? 0) + (int) $r['v'];
        $byCh[(int) $r['candidate_id']][$r['channel']] = (int) $r['v'];
    }
    $tieOrder = [];
    foreach (rows("SELECT * FROM tie_breaks WHERE election_id = ? AND status = 'resolved'", [$eid]) as $t) {
        foreach (explode(',', (string) $t['result_order']) as $i => $cid) {
            $tieOrder[(int) $cid] = $i;
        }
    }
    $out = [];
    foreach (rows('SELECT * FROM positions WHERE election_id = ? ORDER BY display_order, id', [$eid]) as $p) {
        $cands = rows("SELECT c.*, a.name AS area_name FROM candidates c LEFT JOIN member_areas a ON a.id = c.area_id WHERE c.position_id = ? AND c.status = 'qualified'", [$p['id']]);
        $unopposed = $p['uncontested_mode'] === 'proclaim' && count($cands) <= (int) $p['vacancies'];
        foreach ($cands as &$c) {
            $c['votes'] = $totals[(int) $c['id']] ?? 0;
            $c['online'] = $byCh[(int) $c['id']]['online'] ?? 0;
            $c['kiosk'] = $byCh[(int) $c['id']]['kiosk'] ?? 0;
            $c['tie_pos'] = $tieOrder[(int) $c['id']] ?? 999;
        }
        unset($c);
        usort($cands, fn($a, $b) => [$b['votes'], $a['tie_pos'], $a['ballot_name']] <=> [$a['votes'], $b['tie_pos'], $b['ballot_name']]);
        $terms = rows('SELECT * FROM position_seat_terms WHERE position_id = ? ORDER BY rank_from', [$p['id']]);
        $rank = 0;
        foreach ($cands as &$c) {
            $rank++;
            $c['rank'] = $rank;
            $c['winner'] = $rank <= (int) $p['vacancies'];
            $c['term_years'] = (int) $p['term_years'];
            foreach ($terms as $t) {
                if ($rank >= (int) $t['rank_from'] && $rank <= (int) $t['rank_to']) {
                    $c['term_years'] = (int) $t['term_years'];
                }
            }
        }
        unset($c);
        $p['candidates'] = $cands;
        $p['unopposed'] = $unopposed;
        $p['pending_tie'] = (bool) val("SELECT COUNT(*) FROM tie_breaks WHERE position_id = ? AND status = 'pending'", [$p['id']]);
        $out[] = $p;
    }
    return $out;
}

/**
 * Finds ties that matter: at the last seat and at any staggered-term boundary.
 * Creates one pending tie_breaks row per tied group.
 */
function ties_detect(array $e): void
{
    $eid = (int) $e['id'];
    q("DELETE FROM tie_breaks WHERE election_id = ? AND status = 'pending'", [$eid]);
    foreach (position_results($e) as $p) {
        if ($p['unopposed']) {
            continue;
        }
        $cands = $p['candidates'];
        $n = count($cands);
        $bounds = [(int) $p['vacancies']];
        foreach (rows('SELECT rank_to FROM position_seat_terms WHERE position_id = ?', [$p['id']]) as $t) {
            if ((int) $t['rank_to'] < (int) $p['vacancies']) {
                $bounds[] = (int) $t['rank_to'];
            }
        }
        $bounds = array_unique($bounds);
        sort($bounds);
        $done = [];
        foreach ($bounds as $b) {
            if ($b < 1 || $b >= $n) {
                continue;
            }
            $v = $cands[$b - 1]['votes'];
            if ($cands[$b]['votes'] !== $v) {
                continue;
            }
            $group = array_values(array_filter($cands, fn($c) => $c['votes'] === $v));
            $ids = array_map(fn($c) => (int) $c['id'], $group);
            sort($ids);
            $key = implode(',', $ids);
            if (isset($done[$key])) {
                continue;
            }
            $done[$key] = true;
            $resolved = val("SELECT id FROM tie_breaks WHERE position_id = ? AND candidate_ids = ? AND status = 'resolved'", [$p['id'], $key]);
            if ($resolved) {
                continue;
            }
            insert('tie_breaks', ['election_id' => $eid, 'position_id' => $p['id'], 'boundary_rank' => $b, 'candidate_ids' => $key, 'method' => $p['tie_rule'], 'status' => 'pending']);
        }
    }
}

function tie_resolve(int $tieId, array $orderIds, string $method, string $witnesses): array
{
    $t = row("SELECT t.* FROM tie_breaks t JOIN elections e ON e.id = t.election_id WHERE t.id = ? AND e.coop_id = ? AND t.status = 'pending'", [$tieId, coop_id()]);
    if (!$t) {
        return ['ok' => false, 'error' => 'Tie not found.'];
    }
    $expected = array_map('intval', explode(',', $t['candidate_ids']));
    $orderIds = array_map('intval', $orderIds);
    $a = $orderIds;
    sort($a);
    if ($a !== $expected) {
        return ['ok' => false, 'error' => 'Put every tied candidate in order, each once.'];
    }
    if (mb_strlen(trim($witnesses)) < 3) {
        return ['ok' => false, 'error' => 'Write the names of the witnesses.'];
    }
    update('tie_breaks', ['result_order' => implode(',', $orderIds), 'method' => $method, 'witnesses' => clean_text($witnesses, 1000), 'recorded_by' => staff_user()['id'], 'recorded_at' => now(), 'status' => 'resolved'], 'id = ?', [$tieId]);
    audit('tie_resolved', ['tie_id' => $tieId, 'order' => $orderIds, 'method' => $method], ['election_id' => (int) $t['election_id']]);
    return ['ok' => true, 'error' => ''];
}

function proclaim_run(array $e): void
{
    $eid = (int) $e['id'];
    q('DELETE FROM proclamations WHERE election_id = ?', [$eid]);
    foreach (position_results($e) as $p) {
        foreach ($p['candidates'] as $c) {
            if (!$c['winner']) {
                continue;
            }
            insert('proclamations', ['election_id' => $eid, 'position_id' => $p['id'], 'candidate_id' => $c['id'], 'final_rank' => $c['rank'], 'votes' => $c['votes'], 'term_years' => $c['term_years'], 'unopposed' => $p['unopposed'] ? 1 : 0, 'proclaimed_at' => now()]);
        }
    }
    q('INSERT IGNORE INTO tracking_codes_published (election_id, tracking_hash, published_at) SELECT election_id, tracking_hash, ? FROM ballots WHERE election_id = ?', [now(), $eid]);
    update('elections', ['proclaimed_at' => now()], 'id = ?', [$eid]);
}

/** Writes the shuffled anonymous ballots (no ballot ID, no tracking code) for auditors. */
function canvass_export_anonymous(array $e, array $plain): string
{
    $positions = rows('SELECT id, name FROM positions WHERE election_id = ? ORDER BY display_order, id', [$e['id']]);
    $names = [];
    foreach (rows('SELECT id, ballot_name FROM candidates WHERE election_id = ?', [$e['id']]) as $c) {
        $names[(int) $c['id']] = $c['ballot_name'];
    }
    $dir = storage_path('exports');
    ensure_dir($dir);
    $file = 'election-' . $e['id'] . '-anonymous-ballots-' . date('Ymd-His') . '.csv';
    $fh = fopen($dir . '/' . $file, 'w');
    fwrite($fh, "\xEF\xBB\xBF");
    fputcsv($fh, array_merge(['Row', 'Channel'], array_column($positions, 'name')));
    $i = 0;
    foreach ($plain as $b) {
        $line = [++$i, $b['ch']];
        foreach ($positions as $p) {
            $ids = $b['s'][$p['id']] ?? ($b['s'][(string) $p['id']] ?? []);
            $line[] = implode('; ', array_map(fn($id) => $names[(int) $id] ?? ('#' . $id), $ids));
        }
        fputcsv($fh, $line);
    }
    fclose($fh);
    return $file;
}
