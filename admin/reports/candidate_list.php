<?php
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/_report.php';
require_staff(ROLES_READ);
$e = election_or_404(get_int('election'));
$posting = get('posting') === '1';
report_start($posting ? 'Official List of Candidates' : 'Candidates and Screening Results', $e);
?>
<p class="no-print"><a href="<?= e(url('admin/reports/candidate_list.php', ['election' => $e['id'], 'posting' => $posting ? 0 : 1])) ?>"><?= $posting ? 'Show screening results' : 'Show the posting version with photos (qualified candidates only)' ?></a></p>
<?php foreach (rows('SELECT * FROM positions WHERE election_id = ? ORDER BY display_order, id', [$e['id']]) as $p):
    $cands = rows('SELECT c.*, m.member_no, a.name AS area FROM candidates c JOIN members m ON m.id = c.member_id LEFT JOIN member_areas a ON a.id = c.area_id WHERE c.position_id = ?' . ($posting ? " AND c.status = 'qualified'" : '') . ' ORDER BY c.ballot_order, c.ballot_name', [$p['id']]);
    ?>
  <h2 class="mt-lg"><?= e($p['name']) ?> (<?= (int) $p['vacancies'] ?> seat<?= $p['vacancies'] > 1 ? 's' : '' ?>, vote for up to <?= (int) $p['max_votes'] ?>)</h2>
  <?php if ($posting): ?>
    <div class="cand-grid">
      <?php foreach ($cands as $c): ?><?= candidate_card_html($c + ['area_name' => $c['area']]) ?><?php endforeach; ?>
    </div>
  <?php else: ?>
    <table class="table report-table"><thead><tr><th>Ballot name</th><th>Member no.</th><th>Area</th><th>Status</th><th>Reason or remarks</th><th>Screened</th></tr></thead><tbody>
    <?php foreach ($cands as $c): ?>
      <tr><td><?= e($c['ballot_name']) ?></td><td><?= e($c['member_no']) ?></td><td><?= e((string) $c['area']) ?></td><td><?= e(ucfirst($c['status'])) ?></td><td><?= e((string) $c['screening_reason']) ?></td><td><?= e(fmt_date($c['screened_at'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
  <?php endif; ?>
<?php endforeach; ?>
<?php report_signatures(false); report_end();
