<?php
/*
 * Hash chains for the ballot box and the audit logs.
 * Each record carries the hash of the record before it, so changing,
 * removing or inserting a record breaks every hash after it.
 */

const CHAIN_GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

function ballot_genesis(int $electionId, string $publicKey): string
{
    return hash('sha256', 'CES-BALLOT-GENESIS|' . $electionId . '|' . $publicKey);
}

function ballot_link_hash(string $prev, string $uid, string $ciphertext, string $trackingHash): string
{
    return hash('sha256', $prev . '|' . $uid . '|' . $ciphertext . '|' . $trackingHash);
}

/** Length-prefixed encoding so no two different rows hash the same text. */
function chain_encode(array $fields): string
{
    $out = '';
    foreach ($fields as $f) {
        $f = $f === null ? "\0" : (string) $f;
        $out .= strlen($f) . ':' . $f . ';';
    }
    return $out;
}

function audit_row_hash(array $r): string
{
    return hash('sha256', chain_encode([
        $r['prev_hash'], $r['coop_id'] ?? null, $r['election_id'] ?? null, $r['user_id'] ?? null,
        $r['username'] ?? '', $r['member_id'] ?? null, $r['role'] ?? '', $r['action'], $r['details'] ?? '',
        $r['ip'] ?? '', $r['flagged'] ?? 0, $r['created_at'],
    ]));
}

function master_audit_row_hash(array $r): string
{
    return hash('sha256', chain_encode([
        $r['prev_hash'], $r['user_id'] ?? null, $r['username'] ?? '', $r['action'], $r['details'] ?? '', $r['ip'] ?? '', $r['created_at'],
    ]));
}
