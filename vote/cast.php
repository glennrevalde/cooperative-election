<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_common.php';
use_public_db();
$m = require_member();
if (!is_post()) {
    redirect('vote/ballot.php', ['db' => db_current()['code']]);
}
$e = vote_election();
if (!$e) {
    vote_message(t('voting_closed'), t('voting_closed'));
}
$eid = (int) $e['id'];

// Single-use form token: a double click or a second tab cannot submit twice.
$expected = $_SESSION['ballot_nonce'][$eid] ?? '';
unset($_SESSION['ballot_nonce'][$eid]);
if ($expected === '' || !hash_equals($expected, (string) post('nonce'))) {
    $elig = vote_eligibility($e, (int) $m['id'], 'online');
    vote_message(t('election_notice'), $elig['ok'] ? t('session_ended') : vote_refusal_text($elig));
}

$s = $_SESSION['member'];
$credId = ($s['method'] === 'pin' || $s['method'] === 'link') && (int) $s['cred_election'] === $eid ? (int) $s['cred_id'] : null;
$res = cast_ballot($eid, (int) $m['id'], 'online', posted_selections(), ['cred_id' => $credId]);
if (!$res['ok']) {
    $elig = vote_eligibility($e, (int) $m['id'], 'online');
    vote_message(t('election_notice'), $res['code'] === 'invalid_selection' ? $res['error'] : ($elig['ok'] ? $res['error'] : vote_refusal_text($elig)));
}
// Kept only until the receipt is shown once.
$_SESSION['receipt'] = ['code' => $res['tracking'], 'election' => $e['title'], 'e' => $eid];
redirect('vote/receipt.php', ['db' => db_current()['code']]);
