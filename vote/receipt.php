<?php
require __DIR__ . '/../includes/bootstrap.php';
use_public_db();
$r = $_SESSION['receipt'] ?? null;
unset($_SESSION['receipt']);
if (!$r) {
    redirect('vote/index.php', ['db' => db_current()['code']]);
}
$code = group_code($r['code']);
$fp = substr(tracking_hash($r['code']), 0, 16);
member_logout();

public_header(t('thank_you'));
?>
<div class="card">
  <p class="h-title"><?= e(t('vote_recorded')) ?></p>
  <p><?= e($r['election']) ?></p>
  <h2 class="mt"><?= e(t('tracking_code')) ?></h2>
  <div class="code-big" id="tcode"><?= e($code) ?></div>
  <p class="small muted mt">Fingerprint: <span class="mono"><?= e($fp) ?></span></p>
  <p><?= e(t('tracking_help')) ?></p>
  <div class="btn-row no-print">
    <button type="button" class="btn btn-light" data-print><?= e(t('print_slip')) ?></button>
    <button type="button" class="btn btn-light" data-copy="tcode">Copy</button>
    <a class="btn" href="<?= e(purl('member/track.php')) ?>"><?= e(t('track')) ?></a>
  </div>
</div>
<?php
public_footer();
