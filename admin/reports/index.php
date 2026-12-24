<?php
require __DIR__ . '/../../includes/bootstrap.php';
require_staff(ROLES_READ);
$elections = rows('SELECT * FROM elections WHERE coop_id = ? ORDER BY id DESC', [coop_id()]);
$e = get_int('election') ? election_get(get_int('election')) : ($elections[0] ?? null);

staff_header('Reports', $e ? election_picker($elections, (int) $e['id'], 'admin/reports/index.php') : '', ['wide' => true]);
if (!$e) {
    echo '<div class="card"><p class="mb-0">No elections yet.</p></div>';
    staff_footer();
    exit;
}
$eid = (int) $e['id'];
$items = [
    ['Zero Report', 'Shows every candidate at zero and an empty ballot box when voting opened.', 'admin/reports/zero_report.php', (bool) $e['zero_report_at'], 'Available once voting opens.'],
    ['Certificate of Canvass and Proclamation', 'Votes per candidate, winners and terms, turnout, final ballot chain hash, signature lines.', 'admin/reports/certificate_of_canvass.php', status_at_least($e, 'canvassed'), 'Available after the canvass.'],
    ['Election returns', 'Ballots and votes per channel and per kiosk.', 'admin/reports/election_returns.php', status_at_least($e, 'canvassed'), 'Available after the canvass.'],
    ['Turnout report', 'Who voted and through which channel, never what they voted.', 'admin/reports/turnout.php', status_at_least($e, 'list_frozen'), 'Available once the voter list is frozen.'],
    ['Voter list', 'Eligible and ineligible members with reasons, for posting and for claims.', 'admin/reports/voter_list.php', status_at_least($e, 'list_frozen'), 'Available once the voter list is frozen.'],
    ['Candidate list', 'Candidates with screening results, or a posting version with photos.', 'admin/reports/candidate_list.php', true, ''],
    ['Incident and protest log', 'Everything recorded by the Election Committee, with resolutions.', 'admin/incidents.php', true, ''],
    ['Audit log', 'Full activity log with export to CSV.', 'admin/audit_log.php', true, ''],
    ['Verify integrity', 'Checks the ballot chain, the audit chain and the software freeze.', 'admin/integrity.php', true, ''],
];
?>
<div class="grid grid-3">
  <?php foreach ($items as [$title, $desc, $path, $ready, $why]): ?>
    <div class="card">
      <h2><?= e($title) ?></h2>
      <p class="small"><?= e($desc) ?></p>
      <?php if ($ready): ?><a class="btn btn-light" href="<?= e(url($path, ['election' => $eid])) ?>">Open</a><?php else: ?><p class="small muted mb-0"><?= e($why) ?></p><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php
staff_footer();
