<?php
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/_report.php';
require_staff(ROLES_READ);
$e = election_or_404(get_int('election'));
if (!status_at_least($e, 'list_frozen')) {
    abort(409, 'The turnout report is available once the voter list is frozen.');
}
$eid = (int) $e['id'];
$list = rows('SELECT m.member_no, m.last_name, m.first_name, m.middle_name, m.suffix, a.name AS area, vs.has_voted, vs.channel, vs.voted_on FROM voter_status vs JOIN members m ON m.id = vs.member_id LEFT JOIN member_areas a ON a.id = m.area_id WHERE vs.election_id = ? ORDER BY m.last_name, m.first_name', [$eid]);
if (get('export') === 'csv') {
    audit('export', ['what' => 'turnout list'], ['election_id' => $eid]);
    csv_download('turnout-' . $eid . '.csv', ['Member no.', 'Name', 'Area', 'Voted', 'Channel', 'Date'], array_map(fn($r) => [$r['member_no'], member_name($r), $r['area'], (int) $r['has_voted'] ? 'Yes' : 'No', $r['channel'], $r['voted_on']], $list));
}
$stats = turnout_stats($eid);
report_start('Turnout Report', $e);
?>
<p class="no-print"><a href="<?= e(url('admin/reports/turnout.php', ['election' => $eid, 'export' => 'csv'])) ?>">Download as CSV</a></p>
<p>This report shows who voted and through which channel. It never shows how anyone voted.</p>
<table class="table report-table"><tbody>
  <tr><th>Eligible voters</th><td class="num"><?= number_format($stats['eligible']) ?></td></tr>
  <tr><th>Voted</th><td class="num"><?= number_format($stats['voted']) ?> (<?= pct($stats['voted'], $stats['eligible']) ?>)</td></tr>
  <tr><th>Online</th><td class="num"><?= number_format($stats['channel']['online']) ?></td></tr>
  <tr><th>Kiosk</th><td class="num"><?= number_format($stats['channel']['kiosk']) ?></td></tr>
</tbody></table>
<h2 class="mt-lg">By area</h2>
<table class="table report-table"><thead><tr><th>Area</th><th class="num">Eligible</th><th class="num">Voted</th><th class="num">Turnout</th></tr></thead><tbody>
<?php foreach ($stats['area'] as $a): ?><tr><td><?= e($a['area']) ?></td><td class="num"><?= (int) $a['eligible'] ?></td><td class="num"><?= (int) $a['voted'] ?></td><td class="num"><?= pct((int) $a['voted'], (int) $a['eligible']) ?></td></tr><?php endforeach; ?>
</tbody></table>
<h2 class="mt-lg">Members</h2>
<table class="table report-table"><thead><tr><th>Member no.</th><th>Name</th><th>Area</th><th>Voted</th><th>Channel</th><th>Date</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td><?= e($r['member_no']) ?></td><td><?= e(member_name($r)) ?></td><td><?= e((string) $r['area']) ?></td><td><?= (int) $r['has_voted'] ? 'Yes' : 'No' ?></td><td><?= e(ucfirst((string) $r['channel'])) ?></td><td><?= e(fmt_date($r['voted_on'])) ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php report_end();
