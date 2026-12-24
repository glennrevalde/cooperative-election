<?php
require __DIR__ . '/../includes/bootstrap.php';
use_public_db();
$c = candidate_full(get_int('id'));
$e = $c ? election_get((int) $c['election_id']) : null;
if (!$c || !$e || $c['status'] !== 'qualified' || !candidate_photo_public($e)) {
    abort(404);
}
public_header($c['ballot_name'], ['actions' => '<a class="btn btn-light" href="' . e(purl('member/candidates.php', ['e' => $e['id']])) . '">' . e(t('candidates')) . '</a>']);
?>
<div class="card">
  <div class="profile">
    <img src="<?= e(image_url($c['photo_file'])) ?>" alt="<?= e($c['ballot_name']) ?>">
    <div>
      <h2><?= e($c['ballot_name']) ?><?= $c['nickname'] ? ' <span class="muted">"' . e($c['nickname']) . '"</span>' : '' ?></h2>
      <p class="muted"><?= e($c['position_name']) ?><?= $c['area_name'] ? ', ' . e($c['area_name']) : '' ?>. <?= e($e['title']) ?></p>
      <dl class="dl">
        <dt><?= e(t('years_member')) ?></dt><dd><?= (int) $c['years_member'] ?></dd>
        <?php if ($c['education']): ?><dt><?= e(t('education')) ?></dt><dd><?= e($c['education']) ?></dd><?php endif; ?>
        <?php if ($c['occupation']): ?><dt><?= e(t('occupation')) ?></dt><dd><?= e($c['occupation']) ?></dd><?php endif; ?>
      </dl>
      <?php if ($c['held']): ?><h3 class="mt-lg"><?= e(t('positions_held')) ?></h3><ul><?php foreach ($c['held'] as $h): ?><li><?= e($h['position_title']) ?><?= $h['years'] ? ' (' . e($h['years']) . ')' : '' ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if ($c['trainings']): ?><h3><?= e(t('trainings')) ?></h3><ul><?php foreach ($c['trainings'] as $t): ?><li><?= e($t['title']) ?><?= $t['provider'] ? ', ' . e($t['provider']) : '' ?><?= $t['year'] ? ' (' . (int) $t['year'] . ')' : '' ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if ($c['others']): ?><h3><?= e(t('other_quals')) ?></h3><ul><?php foreach ($c['others'] as $o): ?><li><?= e($o['description']) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if ($c['statement']): ?><h3><?= e(t('statement')) ?></h3><p><?= nl2br(e($c['statement'])) ?></p><?php endif; ?>
    </div>
  </div>
</div>
<?php
public_footer();
