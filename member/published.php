<?php
/* Public list of every counted ballot fingerprint (SHA-256 of the tracking code), like a ballot tracking center. */
require __DIR__ . '/../includes/bootstrap.php';
use_public_db();
$e = election_get(get_int('e'));
if (!$e || !status_at_least($e, 'proclaimed')) {
    abort(404);
}
if (get('format') === 'txt') {
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="ballot-fingerprints-' . (int) $e['id'] . '.txt"');
    foreach (rows('SELECT tracking_hash FROM tracking_codes_published WHERE election_id = ? ORDER BY tracking_hash', [$e['id']]) as $r) {
        echo $r['tracking_hash'] . "\n";
    }
    exit;
}
$n = (int) val('SELECT COUNT(*) FROM tracking_codes_published WHERE election_id = ?', [$e['id']]);
$page = max(1, get_int('page', 1));
$list = rows('SELECT tracking_hash FROM tracking_codes_published WHERE election_id = ? ORDER BY tracking_hash LIMIT 500 OFFSET ' . (($page - 1) * 500), [$e['id']]);
public_header(t('track_title'));
?>
<div class="card">
  <p><?= e($e['title']) ?>: <strong><?= $n ?></strong> counted ballots. Each line is the SHA-256 fingerprint of one tracking code. Your code's fingerprint is shown when you check it on the previous page.</p>
  <p class="small">Final ballot chain hash: <span class="mono break"><?= e((string) $e['final_chain_hash']) ?></span></p>
  <a class="btn btn-light btn-sm" href="<?= e(purl('member/published.php', ['e' => $e['id'], 'format' => 'txt'])) ?>">Download full list</a>
</div>
<div class="card"><div class="mono small break"><?php foreach ($list as $r): ?><div><?= e($r['tracking_hash']) ?></div><?php endforeach; ?></div>
  <div class="row-between mt small"><span><?php if ($page > 1): ?><a href="<?= e(purl('member/published.php', ['e' => $e['id'], 'page' => $page - 1])) ?>">Previous</a><?php endif; ?></span><span><?php if ($page * 500 < $n): ?><a href="<?= e(purl('member/published.php', ['e' => $e['id'], 'page' => $page + 1])) ?>">Next</a><?php endif; ?></span></div></div>
<?php
public_footer();
