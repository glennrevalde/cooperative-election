<?php
/* Ends the kiosk session without casting (inactivity or the voter left). */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_kiosk.php';
$k = kiosk_require();
$in = json_input();
if (kiosk_session($k)) {
    kiosk_end_session(in_array($in['reason'] ?? '', ['timeout', 'cancel'], true) ? $in['reason'] : 'timeout');
}
json_response(['ok' => true]);
