<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_kiosk.php';
$k = kiosk_require();
$s = kiosk_session($k);
if (!$s) {
    redirect('kiosk/index.php');
}
$e = election_get($s['election_id']);
$member = member_by_id($s['member_id']);
$def = ballot_definition($e, $member);
$_SESSION['kiosk_vote']['last'] = time();

$positions = [];
foreach ($def as $p) {
    $cands = [];
    foreach ($p['candidates'] as $c) {
        $full = candidate_full((int) $c['id']);
        $cands[] = [
            'id' => (int) $c['id'], 'name' => $c['ballot_name'], 'nick' => $c['nickname'], 'area' => $c['area_name'] ?? '',
            'photo' => image_url($c['photo_file']), 'lines' => candidate_summary($c),
            'profile' => [
                'years' => (int) $c['years_member'], 'education' => $c['education'], 'occupation' => $c['occupation'], 'statement' => $c['statement'],
                'held' => array_map(fn($h) => $h['position_title'] . ($h['years'] ? ' (' . $h['years'] . ')' : ''), $full['held']),
                'trainings' => array_map(fn($t) => $t['title'] . ($t['year'] ? ' (' . $t['year'] . ')' : ''), $full['trainings']),
                'others' => array_column($full['others'], 'description'),
            ],
        ];
    }
    $positions[] = ['id' => (int) $p['id'], 'name' => $p['name'], 'max' => (int) $p['max_votes'], 'candidates' => $cands];
}
$lang = lang_current();
$audio = [];
foreach (glob(CES_ROOT . '/assets/audio/' . preg_replace('/[^a-z]/', '', $lang) . '/*.mp3') ?: [] as $f) {
    $audio[basename($f, '.mp3')] = asset('audio/' . $lang . '/' . basename($f));
}
$keys = ['choose_up_to', 'selected_of', 'max_reached', 'undervote_warn', 'no_choice', 'review', 'change', 'cast', 'confirm_title', 'confirm_text', 'confirm_yes', 'confirm_no', 'back', 'next', 'your_choices', 'thank_you', 'vote_recorded', 'tracking_code', 'tracking_help', 'print_slip', 'done', 'help_called', 'still_there', 'still_there_text', 'keep_voting', 'session_ended', 'reconnecting', 'position', 'view_profile', 'close', 'years_member', 'education', 'occupation', 'positions_held', 'trainings', 'other_quals', 'statement'];
$tr = [];
foreach ($keys as $key) {
    $tr[$key] = t($key);
}
$data = [
    'positions' => $positions,
    't' => $tr,
    'lang' => ['en' => 'en-PH', 'fil' => 'fil-PH', 'ceb' => 'fil-PH'][$lang] ?? $lang,
    'audio' => $audio,
    'warn' => max(30, (int) setting('kiosk_warn_seconds', '90')),
    'timeout' => kiosk_timeout(),
    'nonce' => $s['nonce'],
    'auditSlip' => (int) $e['audit_slip'] === 1,
    'coop' => coop()['name'],
    'election' => $e['title'],
    'kiosk' => $k['name'],
    'urls' => [
        'review' => url('kiosk/review.php'), 'cast' => url('kiosk/cast.php'), 'heartbeat' => url('kiosk/heartbeat.php'),
        'help' => url('kiosk/help.php'), 'end' => url('kiosk/end.php'), 'home' => url('kiosk/index.php'), 'thanks' => url('kiosk/thanks.php'),
    ],
];
kiosk_head($e['title']);
?>
<main class="kiosk-screen" id="kapp" data-csrf="<?= e(csrf_token()) ?>">
  <header class="k-top">
    <div class="brand-k"><?= brand_html('#') ?></div>
    <div class="k-tools">
      <button type="button" class="kbtn kbtn-light kbtn-sm" data-act="size"><?= e(t('text_size')) ?></button>
      <button type="button" class="kbtn kbtn-light kbtn-sm" data-act="speak"><?= e(t('read_aloud')) ?></button>
      <button type="button" class="kbtn kbtn-accent kbtn-sm" data-act="help"><?= e(t('need_help')) ?></button>
    </div>
  </header>
  <div id="kview" class="k-view" aria-live="polite"></div>
  <noscript><p class="k-error">This kiosk needs JavaScript. Please call the officer.</p></noscript>
</main>
<div class="k-overlay hidden" id="k-overlay" role="dialog" aria-modal="true"><div class="k-overlay-box" id="k-overlay-box"></div></div>
<div class="k-blur hidden" id="k-blur"><div class="k-overlay-box"><p class="k-lead"><?= e(t('help_called')) ?></p><button type="button" class="kbtn" data-act="unblur"><?= e(t('keep_voting')) ?></button></div></div>
<div id="print-area" class="print-area"></div>
<script type="application/json" id="kdata"><?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= e(asset('js/kiosk.js')) ?>" defer></script>
</body></html>
