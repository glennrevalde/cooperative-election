<?php
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/_report.php';
require_staff(ROLES_READ);
$e = election_or_404(get_int('election'));
if (!status_at_least($e, 'canvassed')) {
    abort(409, 'The Certificate of Canvass is available after the canvass.');
}
$stats = turnout_stats((int) $e['id']);
$rec = reconciliation((int) $e['id']);
$proclaimed = status_at_least($e, 'proclaimed');
report_start($proclaimed ? 'Certificate of Canvass and Proclamation' : 'Certificate of Canvass', $e);
?>
<p>We, the members of the Election Committee, certify that we canvassed the ballots of this election on <?= e(fmt_date($e['canvassed_at'], true)) ?>, and that the results below are true and correct.<?= $proclaimed ? ' The candidates marked elected are proclaimed as of ' . e(fmt_date($e['proclaimed_at'], true)) . '.' : '' ?></p>

<h2>Turnout</h2>
<table class="table report-table"><tbody>
  <tr><th>Eligible voters</th><td class="num"><?= number_format($stats['eligible']) ?></td></tr>
  <tr><th>Members who voted</th><td class="num"><?= number_format($stats['voted']) ?> (<?= pct($stats['voted'], $stats['eligible']) ?>)</td></tr>
  <tr><th>Online</th><td class="num"><?= number_format($stats['channel']['online']) ?></td></tr>
  <tr><th>Kiosk</th><td class="num"><?= number_format($stats['channel']['kiosk']) ?></td></tr>
  <tr><th>Ballots in the box</th><td class="num"><?= $rec['box'] ?></td></tr>
  <tr><th>Valid ballots counted</th><td class="num"><?= (int) $e['ballots_counted'] ?></td></tr>
  <tr><th>Invalid ballots</th><td class="num"><?= (int) $e['invalid_ballots'] ?></td></tr>
  <tr><th>Reconciliation</th><td><?= (int) $e['reconciliation_ok'] === 1 ? 'Ballots match members marked as voted, in total and per channel.' : 'Difference recorded: ' . e((string) $e['reconciliation_note']) ?></td></tr>
  <tr><th>Final ballot chain hash</th><td class="mono small break"><?= e((string) $e['final_chain_hash']) ?></td></tr>
</tbody></table>

<?php foreach (position_results($e) as $p): ?>
  <h2 class="mt-lg"><?= e($p['name']) ?> (<?= (int) $p['vacancies'] ?> seat<?= $p['vacancies'] > 1 ? 's' : '' ?>)</h2>
  <?php if ($p['unopposed']): ?><p>Proclaimed unopposed: the number of qualified candidates did not exceed the vacancies.</p><?php endif; ?>
  <table class="table report-table"><thead><tr><th class="num">Rank</th><th>Candidate</th><th class="num">Online</th><th class="num">Kiosk</th><th class="num">Total</th><th>Result</th></tr></thead><tbody>
  <?php foreach ($p['candidates'] as $c): ?>
    <tr><td class="num"><?= (int) $c['rank'] ?></td><td><?= e($c['ballot_name']) ?></td><td class="num"><?= (int) $c['online'] ?></td><td class="num"><?= (int) $c['kiosk'] ?></td><td class="num"><strong><?= (int) $c['votes'] ?></strong></td><td><?= $c['winner'] ? 'Elected, ' . (int) $c['term_years'] . ' year term' : '' ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <?php foreach (rows("SELECT * FROM tie_breaks WHERE position_id = ? AND status = 'resolved'", [$p['id']]) as $t): ?>
    <p class="small">Tie at rank <?= (int) $t['boundary_rank'] ?> resolved by <?= e(str_replace('_', ' ', $t['method'])) ?> on <?= e(fmt_date($t['recorded_at'], true)) ?>. Witnesses: <?= e((string) $t['witnesses']) ?>.</p>
  <?php endforeach; ?>
<?php endforeach; ?>
<?php report_signatures(); report_end();
