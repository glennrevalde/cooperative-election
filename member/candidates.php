<?php
require __DIR__ . '/../includes/bootstrap.php';
use_public_db();
$list = array_values(array_filter(elections_public(), 'candidate_photo_public'));
$e = $list[0] ?? null;
foreach ($list as $x) {
    if ((int) $x['id'] === get_int('e')) {
        $e = $x;
    }
}
public_header(t('candidates'));
if (!$e) {
    echo '<div class="card"><p class="mb-0">' . e(t('voting_closed')) . '</p></div>';
    public_footer();
    exit;
}
?>
<p class="muted"><?= e($e['title']) ?></p>
<?php foreach (rows('SELECT * FROM positions WHERE election_id = ? ORDER BY display_order, id', [$e['id']]) as $p):
    $cands = rows("SELECT c.*, a.name AS area_name FROM candidates c LEFT JOIN member_areas a ON a.id = c.area_id WHERE c.position_id = ? AND c.status = 'qualified' ORDER BY c.ballot_order, c.ballot_name", [$p['id']]);
    if (!$cands) {
        continue;
    }
    ?>
  <section class="ballot-pos">
    <div class="ballot-pos-head"><h2><?= e($p['name']) ?></h2><span class="muted"><?= e(t('choose_up_to', ['n' => (int) $p['max_votes']])) ?></span></div>
    <div class="cand-grid">
      <?php foreach ($cands as $c): ?>
        <?= candidate_card_html($c, '<a class="btn btn-sm btn-light mt" href="' . e(purl('member/candidate.php', ['id' => $c['id']])) . '">' . e(t('view_profile')) . '</a>') ?>
      <?php endforeach; ?>
    </div>
  </section>
<?php endforeach;
public_footer();
