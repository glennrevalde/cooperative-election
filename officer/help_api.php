<?php
/* Number of open help requests, polled by the officer pages. */
require __DIR__ . '/../includes/bootstrap.php';
require_staff(array_merge(ROLES_OFFICER, ROLES_ELECOM));
$n = (int) val('SELECT COUNT(*) FROM kiosk_help h JOIN kiosks k ON k.id = h.kiosk_id WHERE k.coop_id = ? AND h.resolved_at IS NULL', [coop_id()]);
$latest = val('SELECT MAX(h.id) FROM kiosk_help h JOIN kiosks k ON k.id = h.kiosk_id WHERE k.coop_id = ? AND h.resolved_at IS NULL', [coop_id()]);
json_response(['ok' => true, 'open' => $n, 'latest' => (int) $latest]);
