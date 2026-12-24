<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_common.php';
use_public_db();
$m = require_member();
if (!is_post()) {
    redirect('vote/ballot.php', ['db' => db_current()['code']]);
}
$e = vote_election();
if (!$e) {
    vote_message(t('voting_closed'), t('voting_closed'));
}
$eid = (int) $e['id'];
$elig = vote_eligibility($e, (int) $m['id'], 'online');
if (!$elig['ok']) {
    vote_message(t('election_notice'), vote_refusal_text($elig));
}
$check = selections_validate($e, $m, posted_selections());
if ($check['errors']) {
    flash('error', implode(' ', $check['errors']));
    redirect('vote/ballot.php', ['db' => db_current()['code'], 'e' => $eid]);
}
$nonce = (string) post('nonce');
$def = ballot_definition($e, $m);

public_header(t('your_choices'));
if ($check['under']) {
    echo '<div class="alert alert-warn">' . e(t('undervote_warn', ['list' => implode(', ', $check['under'])])) . '</div>';
}
?>
<?php foreach ($def as $p): $ids = $check['clean'][(int) $p['id']] ?? []; ?>
  <div class="card">
    <h2><?= e($p['name']) ?></h2>
    <ul class="review-list">
      <?php foreach ($p['candidates'] as $c): if (!in_array((int) $c['id'], $ids, true)) { continue; } ?>
        <li class="review-item"><img src="<?= e(image_url($c['thumb_file'])) ?>" alt=""><strong><?= e($c['ballot_name']) ?></strong></li>
      <?php endforeach; ?>
      <?php if (!$ids): ?><li class="muted"><?= e(t('no_choice')) ?></li><?php endif; ?>
    </ul>
  </div>
<?php endforeach; ?>
<div class="card row-between">
  <form method="post" action="<?= e(purl('vote/ballot.php', ['e' => $eid])) ?>">
    <?= csrf_field() ?><input type="hidden" name="e" value="<?= $eid ?>"><?= hidden_selections($check['clean']) ?>
    <button class="btn btn-light btn-lg"><?= e(t('change')) ?></button>
  </form>
  <form method="post" action="<?= e(purl('vote/cast.php')) ?>" id="castform">
    <?= csrf_field() ?><input type="hidden" name="e" value="<?= $eid ?>"><input type="hidden" name="nonce" value="<?= e($nonce) ?>"><?= hidden_selections($check['clean']) ?>
    <button type="button" class="btn btn-lg" data-dialog="confirm-cast"><?= e(t('cast')) ?></button>
  </form>
</div>
<dialog id="confirm-cast"><div class="dialog-body"><h2><?= e(t('confirm_title')) ?></h2><p><?= e(t('confirm_text')) ?></p></div>
  <div class="dialog-foot"><button type="button" class="btn btn-light" data-close><?= e(t('confirm_no')) ?></button><button type="submit" form="castform" class="btn" data-once><?= e(t('confirm_yes')) ?></button></div></dialog>
<script src="<?= e(asset('js/ballot.js')) ?>" defer></script>
<?php
public_footer();
