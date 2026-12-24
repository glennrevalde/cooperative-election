<?php
/*
 * Append-only, hash-chained audit logs.
 *   audit()        - election database (everything about an election)
 *   master_audit() - master database (users, access grants, databases)
 */

function audit_append(PDO $pdo, string $table, string $headTable, array $data, callable $hasher): void
{
    $own = !$pdo->inTransaction();
    if ($own) {
        $pdo->beginTransaction();
    }
    try {
        $head = q('SELECT head FROM ' . $headTable . ' WHERE id = 1 FOR UPDATE', [], $pdo)->fetchColumn();
        if ($head === false) {
            q('INSERT INTO ' . $headTable . ' (id, head, updated_at) VALUES (1, ?, ?)', [CHAIN_GENESIS, now()], $pdo);
            $head = CHAIN_GENESIS;
        }
        $data['prev_hash'] = $head;
        $data['row_hash'] = $hasher($data);
        insert($table, $data, $pdo);
        q('UPDATE ' . $headTable . ' SET head = ?, updated_at = ? WHERE id = 1', [$data['row_hash'], now()], $pdo);
        if ($own) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($own && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Options: election_id, member_id, flagged (bool), date_only (bool: store the date, not the time),
 * pdo (use this connection, e.g. inside an open transaction).
 */
function audit(string $action, $details = [], array $o = []): void
{
    if (!db_current()) {
        master_audit($action, $details);
        return;
    }
    $u = staff_user();
    $pdo = $o['pdo'] ?? db();
    $data = [
        'coop_id' => $GLOBALS['CES_COOP']['id'] ?? null,
        'election_id' => $o['election_id'] ?? null,
        'user_id' => $u['id'] ?? null,
        'username' => $u['username'] ?? '',
        'member_id' => $o['member_id'] ?? null,
        'role' => $o['role'] ?? ($u ? implode(',', staff_roles()) : (isset($o['member_id']) ? 'member' : '')),
        'action' => $action,
        'details' => is_string($details) ? $details : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'ip' => !empty($o['date_only']) ? '' : client_ip(),
        'flagged' => !empty($o['flagged']) ? 1 : 0,
        'created_at' => !empty($o['date_only']) ? today() . ' 00:00:00' : now(),
    ];
    if ($data['coop_id'] === null) {
        $data['coop_id'] = val('SELECT id FROM cooperatives ORDER BY id LIMIT 1', [], $pdo);
    }
    audit_append($pdo, 'audit_log', 'audit_head', $data, 'audit_row_hash');
}

function master_audit(string $action, $details = []): void
{
    $u = staff_user();
    $data = [
        'user_id' => $u['id'] ?? null,
        'username' => $u['username'] ?? '',
        'action' => $action,
        'details' => is_string($details) ? $details : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'ip' => client_ip(),
        'created_at' => now(),
    ];
    audit_append(mdb(), 'master_audit_log', 'master_audit_head', $data, 'master_audit_row_hash');
}

function audit_action_labels(): array
{
    return [
        'login' => 'Staff login',
        'login_failed' => 'Failed staff login',
        'logout' => 'Logout',
        'access_denied' => 'Access denied',
        'csrf_rejected' => 'Form rejected (security token)',
        'member_login' => 'Member signed in',
        'member_login_failed' => 'Failed member sign-in',
        'otp_sent' => 'One-time code sent',
        'vote_cast' => 'Vote recorded',
        'vote_refused' => 'Vote refused',
        'kiosk_pass_issued' => 'Kiosk pass issued',
        'kiosk_pass_refused' => 'Kiosk pass refused',
        'kiosk_pass_cancelled' => 'Kiosk pass cancelled',
        'kiosk_session_timeout' => 'Kiosk session timed out',
        'config_change' => 'Configuration change',
        'status_change' => 'Election status change',
        'approval_requested' => 'Approval requested',
        'approval_executed' => 'Approval executed',
        'export' => 'Export',
        'print' => 'Report printed',
    ];
}

/** Readable text for the JSON details of an audit record. */
function details_text(?string $json, int $max = 0): string
{
    $d = json_decode((string) $json, true);
    if (!is_array($d)) {
        $s = (string) $json;
    } else {
        $parts = [];
        foreach ($d as $k => $v) {
            if (is_bool($v)) {
                $v = $v ? 'yes' : 'no';
            } elseif (is_array($v)) {
                $v = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            $parts[] = ucfirst(str_replace('_', ' ', (string) $k)) . ': ' . $v;
        }
        $s = implode('. ', $parts);
    }
    return $max && mb_strlen($s) > $max ? mb_substr($s, 0, $max) . '...' : $s;
}

function action_text(string $action): string
{
    return audit_action_labels()[$action] ?? ucfirst(str_replace('_', ' ', $action));
}
