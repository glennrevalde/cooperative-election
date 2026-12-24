<?php
/*
 * Integrity checks: ballot chain, audit chains and the software freeze manifest.
 */

function verify_ballot_chain(int $electionId): array
{
    $key = row('SELECT public_key FROM election_keys WHERE election_id = ?', [$electionId]);
    $e = row('SELECT ballot_chain_head, ballot_count FROM elections WHERE id = ?', [$electionId]);
    if (!$key) {
        return ['ok' => true, 'count' => 0, 'broken_id' => null, 'head' => '', 'message' => 'No ballot box yet (the ballot is not locked).'];
    }
    $head = ballot_genesis($electionId, $key['public_key']);
    $count = 0;
    $st = q('SELECT id, ballot_uid, ciphertext, tracking_hash, prev_hash, chain_hash FROM ballots WHERE election_id = ? ORDER BY id', [$electionId]);
    while ($b = $st->fetch()) {
        $count++;
        if (!hash_equals($head, $b['prev_hash'])) {
            return ['ok' => false, 'count' => $count, 'broken_id' => (int) $b['id'], 'head' => $head, 'message' => 'Ballot record ' . $b['id'] . ' does not follow the record before it (a ballot was removed, added or reordered).'];
        }
        $calc = ballot_link_hash($b['prev_hash'], $b['ballot_uid'], $b['ciphertext'], $b['tracking_hash']);
        if (!hash_equals($calc, $b['chain_hash'])) {
            return ['ok' => false, 'count' => $count, 'broken_id' => (int) $b['id'], 'head' => $head, 'message' => 'Ballot record ' . $b['id'] . ' was changed after it was cast.'];
        }
        $head = $b['chain_hash'];
    }
    if ($e && $e['ballot_chain_head'] && !hash_equals($e['ballot_chain_head'], $head)) {
        return ['ok' => false, 'count' => $count, 'broken_id' => null, 'head' => $head, 'message' => 'The last ballot does not match the recorded chain head (ballots were removed from the end).'];
    }
    if ($e && (int) $e['ballot_count'] !== $count) {
        return ['ok' => false, 'count' => $count, 'broken_id' => null, 'head' => $head, 'message' => 'The number of ballots (' . $count . ') differs from the recorded count (' . (int) $e['ballot_count'] . ').'];
    }
    return ['ok' => true, 'count' => $count, 'broken_id' => null, 'head' => $head, 'message' => 'All ' . $count . ' ballot records are intact.'];
}

function verify_audit_chain(PDO $pdo, string $table, string $headTable, callable $hasher): array
{
    $prev = CHAIN_GENESIS;
    $count = 0;
    $lastId = 0;
    do {
        $batch = rows('SELECT * FROM ' . $table . ' WHERE id > ? ORDER BY id LIMIT 2000', [$lastId], $pdo);
        foreach ($batch as $r) {
            $count++;
            $lastId = (int) $r['id'];
            if (!hash_equals($prev, $r['prev_hash'])) {
                return ['ok' => false, 'count' => $count, 'broken_id' => $lastId, 'message' => 'Audit record ' . $lastId . ' does not follow the record before it.'];
            }
            if (!hash_equals($hasher($r), $r['row_hash'])) {
                return ['ok' => false, 'count' => $count, 'broken_id' => $lastId, 'message' => 'Audit record ' . $lastId . ' was changed after it was written.'];
            }
            $prev = $r['row_hash'];
        }
    } while (count($batch) === 2000);
    $head = val('SELECT head FROM ' . $headTable . ' WHERE id = 1', [], $pdo);
    if ($head && !hash_equals($head, $prev)) {
        return ['ok' => false, 'count' => $count, 'broken_id' => null, 'message' => 'The newest audit records are missing.'];
    }
    return ['ok' => true, 'count' => $count, 'broken_id' => null, 'message' => 'All ' . $count . ' audit records are intact.'];
}

/** Code files covered by the software freeze. */
function manifest_files(): array
{
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(CES_ROOT, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen(CES_ROOT) + 1));
        if (preg_match('#^(storage|tests|sql|\.git)/#', $rel) || $rel === 'config/config.php') {
            continue;
        }
        if (preg_match('/\.(php|js|css|htaccess)$/', $rel) || basename($rel) === '.htaccess') {
            $out[$rel] = hash_file('sha256', $f->getPathname());
        }
    }
    ksort($out);
    return $out;
}

function manifest_build(int $electionId): void
{
    q('DELETE FROM file_manifest WHERE election_id = ?', [$electionId]);
    foreach (manifest_files() as $path => $hash) {
        insert('file_manifest', ['election_id' => $electionId, 'path' => $path, 'sha256' => $hash, 'created_at' => now()]);
    }
    update('elections', ['manifest_at' => now()], 'id = ?', [$electionId]);
}

/** Returns ['ok'=>bool, 'changed'=>[], 'missing'=>[], 'added'=>[], 'checked'=>int] */
function manifest_check(int $electionId): array
{
    $saved = [];
    foreach (rows('SELECT path, sha256 FROM file_manifest WHERE election_id = ?', [$electionId]) as $r) {
        $saved[$r['path']] = $r['sha256'];
    }
    if (!$saved) {
        return ['ok' => true, 'changed' => [], 'missing' => [], 'added' => [], 'checked' => 0];
    }
    $now = manifest_files();
    $changed = [];
    $missing = [];
    foreach ($saved as $p => $h) {
        if (!isset($now[$p])) {
            $missing[] = $p;
        } elseif (!hash_equals($h, $now[$p])) {
            $changed[] = $p;
        }
    }
    $added = array_values(array_diff(array_keys($now), array_keys($saved)));
    return ['ok' => !$changed && !$missing && !$added, 'changed' => $changed, 'missing' => $missing, 'added' => $added, 'checked' => count($saved)];
}
