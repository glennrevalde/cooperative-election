<?php
/* Fallback thank-you screen (the kiosk app normally shows it without a page load). */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_kiosk.php';
kiosk_require();
$done = $_SESSION['kiosk_done'] ?? null;
unset($_SESSION['kiosk_done']);
kiosk_head(t('thank_you'));
?>
<main class="kiosk-screen" data-kiosk-idle data-reset="10">
  <section class="k-center">
    <h1 class="k-title"><?= e(t('thank_you')) ?></h1>
    <p class="k-lead"><?= e(t('vote_recorded')) ?></p>
    <?php if ($done && time() - $done['at'] < 300): ?>
      <p><?= e(t('tracking_code')) ?></p>
      <div class="code-big"><?= e(group_code($done['code'])) ?></div>
      <p class="k-small"><?= e(t('tracking_help')) ?></p>
    <?php endif; ?>
    <a class="kbtn kbtn-xl" href="<?= e(url('kiosk/index.php')) ?>"><?= e(t('done')) ?></a>
  </section>
</main>
<script src="<?= e(asset('js/kiosk.js')) ?>" defer></script>
</body></html>
