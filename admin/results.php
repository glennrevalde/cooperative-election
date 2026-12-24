<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_READ);
$elections = rows("SELECT * FROM elections WHERE coop_id = ? AND status IN ('canvassed', 'proclaimed', 'archived') ORDER BY id DESC", [coop_id()]);
$e = get_int('election') ? election_get(get_int('election')) : ($elections[0] ?? null);

staff_header('Results', $e ? election_picker($elections, (int) $e['id'], 'admin/results.php') . '<a class="btn btn-light" href="' . e(url('admin/reports/certificate_of_canvass.php', ['election' => $e['id']])) . '">Certificate of Canvass</a>' : '', ['wide' => true]);
if (!$e || !status_at_least($e, 'canvassed')) {
    echo '<div class="card"><p class="mb-0">No results yet. Votes are counted at the canvass, after voting closes.</p></div>';
    staff_footer();
    exit;
}
$proclaimed = status_at_least($e, 'proclaimed');
echo '<p class="muted">' . e($e['title']) . '. ' . ($proclaimed ? 'Proclaimed on ' . e(fmt_date($e['proclaimed_at'], true)) . '.' : 'Canvassed, not yet proclaimed.') . '</p>';
foreach (position_results($e) as $p):
    $total = array_sum(array_column($p['candidates'], 'votes'));
    ?>
  <div class="card">
    <h2><?= e($p['name']) ?></h2>
    <?php foreach ($p['candidates'] as $c): $share = $total ? $c['votes'] * 100 / $total : 0; ?>
      <div class="bars-row"><span><?= e($c['ballot_name']) ?><?= $c['winner'] ? ' <span class="text-ok small">Elected</span>' : '' ?></span><div class="bar<?= $c['winner'] ? '' : ' accent' ?>"><span data-width="<?= round($share, 1) ?>"></span></div><span class="right"><?= (int) $c['votes'] ?></span></div>
    <?php endforeach; ?>
  </div>
<?php endforeach;
staff_footer();
