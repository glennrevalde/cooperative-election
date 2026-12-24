<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_kiosk.php';
$k = kiosk_require();
$c = coop();

if (kiosk_session($k)) {
    redirect('kiosk/ballot.php');
}
$e = null;
foreach (elections_public() as $x) {
    if ($x['status'] === 'open') {
        $e = $x;
        break;
    }
}
$open = $e && channel_open_now($e, 'kiosk');
$error = '';

if (is_post() && $open) {
    $fails = $_SESSION['kiosk_fails'] ?? ['n' => 0, 'until' => 0];
    if ($fails['until'] > time()) {
        $error = t('pass_invalid');
    } else {
        $pass = kiosk_pass_claim($e, $k, (string) post('pass'));
        if ($pass) {
            session_regenerate_id(true);
            $_SESSION['kiosk_vote'] = ['pass_id' => (int) $pass['id'], 'member_id' => (int) $pass['member_id'], 'election_id' => (int) $e['id'], 'kiosk_id' => (int) $k['id'], 'last' => time(), 'started' => time(), 'nonce' => bin2hex(random_bytes(16))];
            unset($_SESSION['kiosk_fails']);
            audit('kiosk_session_started', ['kiosk' => $k['name']], ['election_id' => (int) $e['id'], 'member_id' => (int) $pass['member_id']]);
            redirect('kiosk/ballot.php');
        }
        $fails['n']++;
        if ($fails['n'] >= 5) {
            $fails = ['n' => 0, 'until' => time() + 60];
        }
        $_SESSION['kiosk_fails'] = $fails;
        audit('kiosk_pass_refused', ['kiosk' => $k['name'], 'reason' => 'invalid, used or expired pass entered at kiosk'], ['election_id' => (int) $e['id'], 'flagged' => true]);
        $error = t('pass_invalid');
    }
}

$langs = i18n_languages();
$step = (get('step') === 'pass' || $error) ? 'pass' : 'welcome';
kiosk_head(t('welcome'));
?>
<main class="kiosk-screen" data-kiosk-idle data-heartbeat="<?= e(url('kiosk/heartbeat.php')) ?>" data-csrf="<?= e(csrf_token()) ?>">
  <header class="k-top">
    <div class="brand-k"><?= brand_html(url('kiosk/index.php')) ?></div>
    <div class="k-top-right"><span class="k-name"><?= e($k['name']) ?></span></div>
  </header>
  <?php if (!$open): ?>
    <section class="k-center">
      <h1 class="k-title"><?= e(t('welcome')) ?></h1>
      <p class="k-lead"><?= e(t('voting_closed')) ?></p>
    </section>
  <?php elseif ($step === 'welcome'): ?>
    <section class="k-center">
      <h1 class="k-title"><?= e($e['title']) ?></h1>
      <p class="k-lead"><?= e(t('choose_language')) ?></p>
      <div class="k-lang">
        <?php foreach ($langs as $code => $name): ?>
          <a class="kbtn kbtn-xl" href="<?= e(url('kiosk/index.php', ['step' => 'pass', 'lang' => $code])) ?>"><?= e($name) ?></a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php else: ?>
    <section class="k-center">
      <h1 class="k-title"><?= e(t('enter_pass')) ?></h1>
      <p class="k-lead"><?= e(t('enter_pass_help')) ?></p>
      <?php if ($error): ?><p class="k-error" role="alert"><?= e($error) ?></p><?php endif; ?>
      <form method="post" class="k-pass" autocomplete="off">
        <?= csrf_field() ?>
        <label class="sr-only" for="pass"><?= e(t('enter_pass')) ?></label>
        <input type="text" id="pass" name="pass" maxlength="12" required autofocus class="k-pass-input" autocapitalize="characters" spellcheck="false">
        <div class="k-keypad" data-target="pass">
          <?php foreach (str_split(CODE_ALPHABET) as $ch): ?><button type="button" class="kkey" data-key="<?= e($ch) ?>"><?= e($ch) ?></button><?php endforeach; ?>
          <button type="button" class="kkey kkey-wide" data-key="BACK"><?= e(t('delete')) ?></button>
        </div>
        <div class="k-actions">
          <a class="kbtn kbtn-light" href="<?= e(url('kiosk/index.php')) ?>"><?= e(t('back')) ?></a>
          <button class="kbtn"><?= e(t('start')) ?></button>
        </div>
      </form>
    </section>
  <?php endif; ?>
</main>
<script src="<?= e(asset('js/kiosk.js')) ?>" defer></script>
</body></html>
