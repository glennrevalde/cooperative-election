<?php
/* Shared helpers for kiosk pages. A kiosk is identified by a long-lived device cookie. */

const KIOSK_COOKIE = 'ces_kiosk';

function kiosk_cookie_set(string $dbCode, int $kioskId, string $key): void
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $path = rtrim(parse_url(base_url(), PHP_URL_PATH) ?: '', '/') . '/';
    setcookie(KIOSK_COOKIE, $dbCode . ':' . $kioskId . ':' . $key, [
        'expires' => time() + 2 * 365 * 86400, 'path' => $path, 'secure' => $https || (bool) cfg('force_https'),
        'httponly' => true, 'samesite' => 'Strict',
    ]);
}

/** Returns the registered kiosk for this device (and selects its database), or null. */
function kiosk_current(): ?array
{
    $raw = $_COOKIE[KIOSK_COOKIE] ?? '';
    if (!preg_match('/^([a-z0-9_-]{2,40}):(\d+):([0-9a-f]{64})$/', $raw, $m)) {
        return null;
    }
    $reg = registry_by_code($m[1]);
    if (!$reg || !(int) $reg['is_active']) {
        return null;
    }
    db_use($reg);
    $_SESSION['public_db'] = $reg['code'];
    $k = row('SELECT * FROM kiosks WHERE id = ? AND is_active = 1', [(int) $m[2]]);
    if (!$k || !$k['device_key_hash'] || !hash_equals($k['device_key_hash'], hash('sha256', $m[3]))) {
        return null;
    }
    return $k;
}

function kiosk_require(): array
{
    $k = kiosk_current();
    if (!$k) {
        if (wants_json()) {
            json_response(['ok' => false, 'code' => 'not_registered'], 403);
        }
        redirect('kiosk/register.php');
    }
    q('UPDATE kiosks SET last_seen_at = ? WHERE id = ?', [now(), $k['id']]);
    return $k;
}

function kiosk_timeout(): int
{
    return max(60, (int) setting('kiosk_timeout_seconds', '120'));
}

/** Ends the voting session without casting. The pass goes back to unused so the officer can re-issue it. */
function kiosk_end_session(string $reason): void
{
    $s = $_SESSION['kiosk_vote'] ?? null;
    if ($s) {
        q("UPDATE kiosk_passes SET status = 'issued', kiosk_id = NULL, started_at = NULL WHERE id = ? AND status = 'in_use'", [$s['pass_id']]);
        audit('kiosk_session_timeout', ['reason' => $reason, 'kiosk_id' => $s['kiosk_id']], ['election_id' => $s['election_id'], 'member_id' => $s['member_id']]);
    }
    unset($_SESSION['kiosk_vote']);
}

/** The active voting session on this kiosk, or null when there is none or it timed out. */
function kiosk_session(array $kiosk): ?array
{
    $s = $_SESSION['kiosk_vote'] ?? null;
    if (!$s || (int) $s['kiosk_id'] !== (int) $kiosk['id']) {
        return null;
    }
    if (time() - (int) $s['last'] > kiosk_timeout() + 10) {
        kiosk_end_session('timeout');
        return null;
    }
    $pass = row('SELECT status FROM kiosk_passes WHERE id = ?', [$s['pass_id']]);
    if (!$pass || $pass['status'] !== 'in_use') {
        unset($_SESSION['kiosk_vote']);
        return null;
    }
    return $s;
}

function kiosk_pass_hash(string $code): string
{
    return hmac_code('kpass|' . normalize_code($code));
}

/**
 * Finds a valid kiosk pass for this code and starts the voting session.
 * Returns the pass row, or null when the code is wrong, used, cancelled or expired,
 * or the member has already voted.
 */
function kiosk_pass_claim(array $e, array $kiosk, string $code): ?array
{
    $code = normalize_code($code);
    if (strlen($code) !== 6) {
        return null;
    }
    $pass = row("SELECT * FROM kiosk_passes WHERE code_hash = ? AND election_id = ? AND status = 'issued' AND expires_at > ?", [kiosk_pass_hash($code), $e['id'], now()]);
    if (!$pass) {
        return null;
    }
    $vs = row('SELECT * FROM voter_status WHERE election_id = ? AND member_id = ?', [$e['id'], $pass['member_id']]);
    if (!$vs || (int) $vs['has_voted']) {
        return null;
    }
    $claimed = q("UPDATE kiosk_passes SET status = 'in_use', kiosk_id = ?, started_at = ? WHERE id = ? AND status = 'issued'", [$kiosk['id'], now(), $pass['id']])->rowCount();
    return $claimed ? $pass : null;
}

function kiosk_head(string $title): void
{
    render_head($title, 'kiosk', ['css/app.css', 'css/kiosk.css']);
}
