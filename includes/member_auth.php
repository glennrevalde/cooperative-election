<?php
/*
 * Member sign-in for voting: member number plus a one-time code (SMS or
 * email), a pre-printed voting PIN, or a one-click link followed by a code.
 */

const MEMBER_MAX_FAILS = 5;
const MEMBER_LOCK_MINUTES = 15;

function member_by_no(string $memberNo): ?array
{
    return row('SELECT * FROM members WHERE coop_id = ? AND member_no = ?', [coop_id(), trim($memberNo)]);
}

function member_by_id(int $id): ?array
{
    return row('SELECT * FROM members WHERE id = ? AND coop_id = ?', [$id, coop_id()]);
}

function member_locked_until(int $memberId): ?string
{
    $until = val('SELECT locked_until FROM member_locks WHERE member_id = ?', [$memberId]);
    return ($until && strtotime($until) > time()) ? $until : null;
}

function member_fail(int $memberId, string $why): ?string
{
    $r = row('SELECT failed FROM member_locks WHERE member_id = ?', [$memberId]);
    $fails = ($r ? (int) $r['failed'] : 0) + 1;
    $until = null;
    if ($fails >= MEMBER_MAX_FAILS) {
        $until = date('Y-m-d H:i:s', time() + MEMBER_LOCK_MINUTES * 60);
        $fails = 0;
    }
    q('INSERT INTO member_locks (member_id, failed, locked_until, updated_at) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE failed = VALUES(failed), locked_until = VALUES(locked_until), updated_at = VALUES(updated_at)', [$memberId, $fails, $until, now()]);
    audit('member_login_failed', ['reason' => $why, 'locked' => (bool) $until], ['member_id' => $memberId, 'flagged' => (bool) $until]);
    return $until;
}

function member_reset_fails(int $memberId): void
{
    q('DELETE FROM member_locks WHERE member_id = ?', [$memberId]);
}

/** Sends a one-time code. Returns ['ok'=>bool, 'error'=>string, 'to'=>masked]. */
function otp_issue(array $member, string $channel): array
{
    $recent = (int) val('SELECT COUNT(*) FROM otp_codes WHERE member_id = ? AND created_at >= ?', [$member['id'], date('Y-m-d H:i:s', time() - 60)]);
    if ($recent > 0) {
        return ['ok' => false, 'error' => 'Please wait one minute before asking for another code.', 'to' => ''];
    }
    $hour = (int) val('SELECT COUNT(*) FROM otp_codes WHERE member_id = ? AND created_at >= ?', [$member['id'], date('Y-m-d H:i:s', time() - 3600)]);
    if ($hour >= 5) {
        return ['ok' => false, 'error' => 'Too many codes requested. Try again later or see the Election Committee.', 'to' => ''];
    }
    $mobile = normalize_mobile((string) $member['mobile']);
    $email = (string) $member['email'];
    if ($channel === 'sms' && $mobile === '' && $email !== '') {
        $channel = 'email';
    } elseif ($channel === 'email' && $email === '' && $mobile !== '') {
        $channel = 'sms';
    }
    $to = $channel === 'sms' ? $mobile : $email;
    if ($to === '') {
        return ['ok' => false, 'error' => 'There is no mobile number or email on file for this member. Please see the Election Committee.', 'to' => ''];
    }
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $minutes = max(1, (int) setting('otp_minutes', '5'));
    insert('otp_codes', [
        'coop_id' => coop_id(),
        'member_id' => $member['id'],
        'code_hash' => hmac_code('otp|' . $member['id'] . '|' . $code),
        'channel' => $channel,
        'sent_to' => $channel === 'sms' ? mask_mobile($to) : mask_email($to),
        'created_at' => now(),
        'expires_at' => date('Y-m-d H:i:s', time() + $minutes * 60),
    ]);
    $c = coop();
    $text = notice_render_text('otp', $channel, ['code' => $code, 'minutes' => $minutes, 'coop' => $c['short_name'] ?: $c['name']]);
    $sent = $channel === 'sms' ? sms_send($to, $text['body']) : mail_send($to, $text['subject'] ?: 'Your one-time code', $text['body']);
    insert('notice_log', [
        'coop_id' => coop_id(), 'election_id' => null, 'notice_code' => 'otp', 'channel' => $channel,
        'member_id' => $member['id'], 'recipient' => $channel === 'sms' ? mask_mobile($to) : mask_email($to),
        'subject' => 'One-time code', 'body' => '(code not stored)', 'status' => $sent['ok'] ? 'sent' : 'failed',
        'error' => mb_substr($sent['error'] ?? '', 0, 255), 'created_at' => now(), 'sent_at' => $sent['ok'] ? now() : null,
    ]);
    audit('otp_sent', ['channel' => $channel, 'ok' => $sent['ok']], ['member_id' => (int) $member['id']]);
    dev_note('Development mode: the one-time code is ' . $code);
    if (!$sent['ok'] && is_production()) {
        return ['ok' => false, 'error' => 'The code could not be sent. Please see the Election Committee.', 'to' => ''];
    }
    return ['ok' => true, 'error' => '', 'to' => $channel === 'sms' ? mask_mobile($to) : mask_email($to)];
}

function otp_verify(int $memberId, string $code): bool
{
    $code = preg_replace('/\D/', '', $code);
    $r = row('SELECT * FROM otp_codes WHERE member_id = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1', [$memberId]);
    if (!$r || strtotime($r['expires_at']) < time() || (int) $r['attempts'] >= 5) {
        return false;
    }
    if (!hash_equals($r['code_hash'], hmac_code('otp|' . $memberId . '|' . $code))) {
        q('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?', [$r['id']]);
        return false;
    }
    q('UPDATE otp_codes SET used_at = ? WHERE id = ?', [now(), $r['id']]);
    return true;
}

function pin_hash(int $electionId, string $pin): string
{
    return hmac_code('pin|' . $electionId . '|' . normalize_code($pin));
}

/** Returns the credential id when the PIN matches this member and election. */
function pin_verify(int $electionId, int $memberId, string $pin): ?int
{
    $id = val('SELECT id FROM voter_credentials WHERE election_id = ? AND member_id = ? AND cred_type = ? AND secret_hash = ? AND revoked = 0 AND used = 0', [$electionId, $memberId, 'pin', pin_hash($electionId, $pin)]);
    return $id ? (int) $id : null;
}

/** Creates new PINs (revoking older ones). Returns [member_id => plain PIN] for one-time printing. */
function pins_generate(int $electionId, array $memberIds): array
{
    $out = [];
    foreach ($memberIds as $mid) {
        q('UPDATE voter_credentials SET revoked = 1 WHERE election_id = ? AND member_id = ? AND cred_type = ? AND used = 0', [$electionId, $mid, 'pin']);
        $pin = random_from_alphabet(10, CODE_ALPHABET);
        insert('voter_credentials', ['election_id' => $electionId, 'member_id' => $mid, 'cred_type' => 'pin', 'secret_hash' => pin_hash($electionId, $pin), 'created_at' => now()]);
        $out[$mid] = $pin;
    }
    audit('config_change', ['what' => 'voting PINs generated', 'count' => count($memberIds)], ['election_id' => $electionId]);
    return $out;
}

/** One-click links: returns [member_id => token]. */
function links_generate(int $electionId, array $memberIds): array
{
    $out = [];
    foreach ($memberIds as $mid) {
        q('UPDATE voter_credentials SET revoked = 1 WHERE election_id = ? AND member_id = ? AND cred_type = ? AND used = 0', [$electionId, $mid, 'link']);
        $token = bin2hex(random_bytes(16));
        insert('voter_credentials', ['election_id' => $electionId, 'member_id' => $mid, 'cred_type' => 'link', 'secret_hash' => hmac_code('link|' . $token), 'created_at' => now()]);
        $out[$mid] = $token;
    }
    return $out;
}

function link_lookup(string $token): ?array
{
    if (!preg_match('/^[0-9a-f]{32}$/', $token)) {
        return null;
    }
    return row('SELECT * FROM voter_credentials WHERE cred_type = ? AND secret_hash = ? AND revoked = 0 AND used = 0', ['link', hmac_code('link|' . $token)]);
}

function member_session_start(array $member, string $method, ?int $credentialId = null, ?int $electionId = null): void
{
    session_regenerate_id(true);
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    $_SESSION['member'] = [
        'id' => (int) $member['id'],
        'db' => db_current()['code'],
        'method' => $method,
        'cred_id' => $credentialId,
        'cred_election' => $electionId,
        'last' => time(),
    ];
    member_reset_fails((int) $member['id']);
    audit('member_login', ['method' => $method], ['member_id' => (int) $member['id']]);
}

function member_current(): ?array
{
    $s = $_SESSION['member'] ?? null;
    if (!$s || !db_current() || $s['db'] !== db_current()['code']) {
        return null;
    }
    if (time() - (int) $s['last'] > 15 * 60) {
        unset($_SESSION['member']);
        return null;
    }
    $_SESSION['member']['last'] = time();
    return member_by_id((int) $s['id']);
}

function require_member(): array
{
    $m = member_current();
    if (!$m) {
        $_SESSION['member_next'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('vote/login.php', ['db' => db_current()['code']]);
    }
    return $m;
}

function member_logout(): void
{
    unset($_SESSION['member'], $_SESSION['ballot_nonce'], $_SESSION['receipt']);
}
