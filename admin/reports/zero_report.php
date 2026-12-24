<?php
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/_report.php';
require_staff(ROLES_READ);
$e = election_or_404(get_int('election'));
if (!$e['zero_report_at']) {
    abort(409, 'The Zero Report is created when voting opens.');
}
report_start('Zero Report', $e);
?>
<p>This report was generated when voting was opened on <strong><?= e(fmt_date($e['zero_report_at'], true)) ?></strong>. It shows that the ballot box was empty and no member was marked as voted at that moment.</p>
<table class="table report-table">
  <tbody>
    <tr><th>Ballots in the ballot box at opening</th><td class="num"><strong><?= (int) $e['zero_ballots'] ?></strong></td></tr>
    <tr><th>Members marked as voted at opening</th><td class="num"><strong><?= (int) $e['zero_voted'] ?></strong></td></tr>
    <tr><th>Eligible voters</th><td class="num"><?= (int) val('SELECT COUNT(*) FROM voter_status WHERE election_id = ?', [$e['id']]) ?></td></tr>
    <tr><th>Starting ballot chain hash</th><td class="mono small break"><?= e((string) $e['zero_chain']) ?></td></tr>
    <tr><th>Software freeze recorded</th><td><?= e(fmt_date($e['manifest_at'], true)) ?> (<?= (int) val('SELECT COUNT(*) FROM file_manifest WHERE election_id = ?', [$e['id']]) ?> files)</td></tr>
  </tbody>
</table>
<?php foreach (ballot_definition($e) as $p): ?>
  <h2 class="mt-lg"><?= e($p['name']) ?></h2>
  <table class="table report-table"><thead><tr><th>Candidate</th><th class="num">Votes</th></tr></thead><tbody>
  <?php foreach ($p['candidates'] as $c): ?><tr><td><?= e($c['ballot_name']) ?></td><td class="num">0</td></tr><?php endforeach; ?>
  </tbody></table>
<?php endforeach; ?>
<?php report_signatures(); report_end();
