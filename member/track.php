<?php
require __DIR__ . '/../includes/bootstrap.php';
use_public_db();
$result = null;
$fingerprint = '';
if (is_post()) {
    $code = normalize_code((string) post('code'));
    $limit = $_SESSION['track_tries'] ?? ['n' => 0, 't' => time()];
    if (time() - $limit['t'] > 600) {
        $limit = ['n' => 0, 't' => time()];
    }
    $limit['n']++;
    $_SESSION['track_tries'] = $limit;
    if ($limit['n'] > 20) {
        $result = 'limit';
    } elseif (strlen($code) === 12) {
        $h = tracking_hash($code);
        $fingerprint = substr($h, 0, 16);
        $b = row('SELECT b.election_id, e.status, e.title FROM ballots b JOIN elections e ON e.id = b.election_id WHERE b.tracking_hash = ? AND e.coop_id = ?', [$h, coop_id()]);
        $result = $b ? $b : 'none';
    } else {
        $result = 'none';
    }
}
public_header(t('track_title'));
?>
<form method="post" class="card" autocomplete="off">
  <?= csrf_field() ?>
  <div class="field"><label for="code"><?= e(t('tracking_code')) ?></label><input type="text" id="code" name="code" required placeholder="XXXX-XXXX-XXXX" class="mono" value="<?= e(post('code')) ?>"></div>
  <button class="btn"><?= e(t('track')) ?></button>
  <p class="small muted mt mb-0"><?= e(t('tracking_help')) ?></p>
</form>
<?php if ($result === 'limit'): ?>
  <div class="alert alert-warn">Too many checks. Try again in a few minutes.</div>
<?php elseif ($result === 'none'): ?>
  <div class="alert alert-error"><?= e(t('track_not_found')) ?></div>
<?php elseif (is_array($result)): ?>
  <div class="alert alert-success">
    <strong><?= e(t('track_found')) ?></strong> <?= e($result['title']) ?>.
    <?php if (status_rank($result['status']) >= status_rank('proclaimed')): ?> <?= e(t('track_counted')) ?><?php endif; ?>
    <div class="small mono mt">Fingerprint <?= e($fingerprint) ?></div>
  </div>
<?php endif; ?>
<?php
$pub = rows("SELECT id, title FROM elections WHERE coop_id = ? AND status IN ('proclaimed', 'archived') ORDER BY id DESC", [coop_id()]);
if ($pub): ?>
  <div class="card flat"><p class="mb-0 small">Published lists of all counted ballot fingerprints:
  <?php foreach ($pub as $p): ?> <a href="<?= e(purl('member/published.php', ['e' => $p['id']])) ?>"><?= e($p['title']) ?></a><?php endforeach; ?></p></div>
<?php endif;
public_footer();
