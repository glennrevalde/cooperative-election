<?php
/* Validates the kiosk selections on the server before the review screen is shown. JSON in, JSON out. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_kiosk.php';
$k = kiosk_require();
$s = kiosk_session($k);
if (!$s) {
    json_response(['ok' => false, 'code' => 'no_session']);
}
$_SESSION['kiosk_vote']['last'] = time();
$in = json_input();
$sel = [];
foreach ((array) ($in['sel'] ?? []) as $pid => $ids) {
    $sel[(int) $pid] = array_values(array_map('intval', (array) $ids));
}
$e = election_get($s['election_id']);
$check = selections_validate($e, member_by_id($s['member_id']), $sel);
json_response(['ok' => !$check['errors'], 'errors' => $check['errors'], 'under' => $check['under']]);
