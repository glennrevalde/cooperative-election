<?php
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/_report.php';
require_staff(ROLES_READ);
$e = election_or_404(get_int('election'));
if (!status_at_least($e, 'list_frozen')) {
    abort(409, 'The voter list is available once it is frozen.');
}
$eid = (int) $e['id'];
$show = get('show') === 'ineligible' ? 'ineligible' : 'eligible';
$list = rows('SELECT r.*, m.member_no, m.last_name, m.first_name, m.middle_name, m.suffix, a.name AS area FROM voter_roll r JOIN members m ON m.id = r.member_id LEFT JOIN member_areas a ON a.id = m.area_id WHERE r.election_id = ? AND r.eligible = ? ORDER BY a.name, m.last_name, m.first_name', [$eid, $show === 'eligible' ? 1 : 0]);
report_start($show === 'eligible' ? 'List of Eligible Voters' : 'Members Not Eligible to Vote', $e);
?>
<p class="no-print"><a href="<?= e(url('admin/reports/voter_list.php', ['election' => $eid, 'show' => $show === 'eligible' ? 'ineligible' : 'eligible'])) ?>"><?= $show === 'eligible' ? 'Show members not eligible, with reasons' : 'Show eligible voters' ?></a></p>
<p>Total: <strong><?= count($list) ?></strong>. Members who believe this list is wrong may file a claim or objection with the Election Committee before the ballot is locked.</p>
<table class="table report-table"><thead><tr><th>#</th><th>Member no.</th><th>Name</th><th>Area</th><?= $show === 'ineligible' ? '<th>Reason</th>' : '' ?></tr></thead><tbody>
<?php foreach ($list as $i => $r): ?>
  <tr><td><?= $i + 1 ?></td><td><?= e($r['member_no']) ?></td><td><?= e(member_name($r)) ?></td><td><?= e((string) $r['area']) ?></td><?= $show === 'ineligible' ? '<td>' . e($r['reason']) . ($r['override_reason'] ? '. ElecCom: ' . e($r['override_reason']) : '') . '</td>' : '' ?></tr>
<?php endforeach; ?>
</tbody></table>
<?php report_signatures(false); report_end();
