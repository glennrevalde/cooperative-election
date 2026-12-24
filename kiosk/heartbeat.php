<?php
/* Keeps the kiosk marked online and the voting session alive while the voter is active. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_kiosk.php';
$k = kiosk_require();
$in = json_input();
$s = kiosk_session($k);
if ($s && !empty($in['active'])) {
    $_SESSION['kiosk_vote']['last'] = time();
}
if (isset($_SESSION['kiosk_done']) && time() - (int) $_SESSION['kiosk_done']['at'] > 60) {
    unset($_SESSION['kiosk_done']);
}
json_response(['ok' => true, 'session' => (bool) $s, 'time' => time()]);
