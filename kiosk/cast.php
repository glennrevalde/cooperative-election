<?php
/* Casts the kiosk ballot. JSON in, JSON out. Safe to retry: a repeated request after success returns the same outcome. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_kiosk.php';
$k = kiosk_require();
$in = json_input();
$s = kiosk_session($k);

if (!$s) {
    $done = $_SESSION['kiosk_done'] ?? null;
    if ($done && hash_equals($done['nonce'], (string) ($in['nonce'] ?? ''))) {
        json_response(['ok' => true, 'tracking' => $done['code'], 'retry' => true]);
    }
    json_response(['ok' => false, 'code' => 'no_session', 'error' => t('session_ended')]);
}
if (!hash_equals($s['nonce'], (string) ($in['nonce'] ?? ''))) {
    json_response(['ok' => false, 'code' => 'bad_nonce', 'error' => t('session_ended')]);
}
$sel = [];
foreach ((array) ($in['sel'] ?? []) as $pid => $ids) {
    $sel[(int) $pid] = array_values(array_map('intval', (array) $ids));
}
$res = cast_ballot($s['election_id'], $s['member_id'], 'kiosk', $sel, ['kiosk_id' => (int) $k['id'], 'pass_id' => $s['pass_id']]);
if (!$res['ok']) {
    if ($res['code'] !== 'invalid_selection') {
        unset($_SESSION['kiosk_vote']);
    }
    json_response(['ok' => false, 'code' => $res['code'], 'error' => $res['code'] === 'invalid_selection' ? $res['error'] : t('session_ended')]);
}
unset($_SESSION['kiosk_vote']);
// Kept for one minute only, so a lost response can be retried; never linked to the member.
$_SESSION['kiosk_done'] = ['nonce' => $s['nonce'], 'code' => $res['tracking'], 'at' => time()];
json_response(['ok' => true, 'tracking' => $res['tracking']]);
