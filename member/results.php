<?php
require __DIR__ . '/../includes/bootstrap.php';
use_public_db();
$list = rows("SELECT * FROM elections WHERE coop_id = ? AND status IN ('proclaimed', 'archived') ORDER BY id DESC", [coop_id()]);
$e = $list[0] ?? null;
foreach ($list as $x) {
    if ((int) $x['id'] === get_int('e')) {
        $e = $x;
    }
}
public_header(t('results'));
if (!$e) {
    echo '<div class="card"><p class="mb-0">' . e(t('voting_closed')) . '</p></div>';
    public_footer();
    exit;
}
$stats = turnout_stats((int) $e['id']);
?>
<div class="card">
  <h2><?= e($e['title']) ?></h2>
  <p class="muted mb-0">Proclaimed <?= e(fmt_date($e['proclaimed_at'], true)) ?>. Turnout <?= number_format($stats['voted']) ?> of <?= number_format($stats['eligible']) ?> (<?= pct($stats['voted'], $stats['eligible']) ?>).</p>
</div>
<?php foreach (position_results($e) as $p):
    $winners = array_filter($p['candidates'], fn($c) => $c['winner']);
    ?>
  <section class="card">
    <h2><?= e($p['name']) ?></h2>
    <h3><?= e(t('winners')) ?></h3>
    <div class="cand-grid">
      <?php foreach ($winners as $c): ?>
        <?= candidate_card_html($c, '<div class="small mt"><strong>' . (int) $c['votes'] . '</strong> ' . e(mb_strtolower(t('votes'))) . '. ' . e(t('term')) . ': ' . (int) $c['term_years'] . ' ' . e(t('years')) . '</div>') ?>
      <?php endforeach; ?>
    </div>
    <div class="table-wrap mt"><table class="table stack-sm">
      <thead><tr><th class="num">#</th><th><?= e(t('candidates')) ?></th><th class="num"><?= e(t('votes')) ?></th></tr></thead>
      <tbody><?php foreach ($p['candidates'] as $c): ?><tr><td data-label="#" class="num"><?= (int) $c['rank'] ?></td><td data-label="<?= e(t('candidates')) ?>"><?= e($c['ballot_name']) ?></td><td data-label="<?= e(t('votes')) ?>" class="num"><?= (int) $c['votes'] ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
  </section>
<?php endforeach;
public_footer();
