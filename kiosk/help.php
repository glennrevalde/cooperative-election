<?php
/* The voter pressed Need help: alerts the officer desk. Sends no ballot data. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_kiosk.php';
$k = kiosk_require();
$s = kiosk_session($k);
if (!val('SELECT id FROM kiosk_help WHERE kiosk_id = ? AND resolved_at IS NULL', [$k['id']])) {
    insert('kiosk_help', ['kiosk_id' => $k['id'], 'election_id' => $s['election_id'] ?? null, 'requested_at' => now()]);
}
json_response(['ok' => true]);
