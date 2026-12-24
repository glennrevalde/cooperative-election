<?php
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/_report.php';
require_staff(ROLES_READ);
$e = election_or_404(get_int('election'));
if (!status_at_least($e, 'canvassed')) {
    abort(409, 'Election returns are available after the canvass.');
}
$eid = (int) $e['id'];
$kioskNames = [0 => 'Online'];
foreach (rows('SELECT id, name FROM kiosks WHERE coop_id = ?', [coop_id()]) as $k) {
    $kioskNames[(int) $k['id']] = $k['name'];
}
$groups = rows('SELECT channel, kiosk_id, ballots FROM ballot_counts WHERE election_id = ? ORDER BY channel DESC, kiosk_id', [$eid]);
$positions = rows('SELECT * FROM positions WHERE election_id = ? ORDER BY display_order, id', [$eid]);
report_start('Election Returns', $e);
?>
<p>Votes per channel and per kiosk, from the canvass of <?= e(fmt_date($e['canvassed_at'], true)) ?>.</p>
<?php foreach ($groups as $g):
    $label = $g['channel'] === 'online' ? 'Online voting' : 'Kiosk: ' . ($kioskNames[(int) $g['kiosk_id']] ?? ('#' . $g['kiosk_id']));
    ?>
  <section class="return-block">
    <h2><?= e($label) ?></h2>
    <p>Ballots: <strong><?= (int) $g['ballots'] ?></strong></p>
    <?php foreach ($positions as $p):
        $rowsP = rows('SELECT c.ballot_name, COALESCE(t.votes, 0) AS votes FROM candidates c LEFT JOIN tallies t ON t.candidate_id = c.id AND t.channel = ? AND t.kiosk_id = ? WHERE c.position_id = ? AND c.status = ? ORDER BY votes DESC, c.ballot_name', [$g['channel'], (int) $g['kiosk_id'], $p['id'], 'qualified']);
        ?>
      <h3><?= e($p['name']) ?></h3>
      <table class="table report-table"><thead><tr><th>Candidate</th><th class="num">Votes</th></tr></thead><tbody>
      <?php foreach ($rowsP as $r): ?><tr><td><?= e($r['ballot_name']) ?></td><td class="num"><?= (int) $r['votes'] ?></td></tr><?php endforeach; ?>
      </tbody></table>
    <?php endforeach; ?>
  </section>
<?php endforeach; ?>
<?php if (!$groups): ?><p>No ballots were cast.</p><?php endif; ?>
<?php report_signatures(); report_end();
