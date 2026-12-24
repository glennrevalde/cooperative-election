<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_common.php';
use_public_db();
$m = require_member();
$e = vote_election();
if (!$e) {
    vote_message(t('voting_closed'), t('voting_closed'));
}
$eid = (int) $e['id'];
$elig = vote_eligibility($e, (int) $m['id'], 'online');
if (!$elig['ok']) {
    vote_message(t('election_notice'), vote_refusal_text($elig));
}
$def = ballot_definition($e, $m);
$prefill = is_post() ? posted_selections() : [];
if (empty($_SESSION['ballot_nonce'][$eid])) {
    $_SESSION['ballot_nonce'][$eid] = bin2hex(random_bytes(16));
}

public_header($e['title']);
?>
<p class="muted"><?= e(member_name($m, false)) ?>, <?= e(t('member_no')) ?> <?= e($m['member_no']) ?></p>
<form method="post" action="<?= e(purl('vote/review.php')) ?>" id="ballot" data-mode="<?= e($e['ballot_mode']) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="e" value="<?= $eid ?>">
  <input type="hidden" name="nonce" value="<?= e($_SESSION['ballot_nonce'][$eid]) ?>">
  <?php foreach ($def as $i => $p): $chosen = $prefill[(int) $p['id']] ?? []; ?>
    <section class="ballot-pos card" data-max="<?= (int) $p['max_votes'] ?>" data-step="<?= $i ?>" aria-labelledby="pos-<?= (int) $p['id'] ?>">
      <div class="ballot-pos-head">
        <h2 id="pos-<?= (int) $p['id'] ?>"><?= e($p['name']) ?></h2>
        <div><strong><?= e(t('choose_up_to', ['n' => (int) $p['max_votes']])) ?></strong>. <span class="counter" aria-live="polite" data-template="<?= e(t('selected_of', ['x' => '{x}', 'n' => (int) $p['max_votes']])) ?>"></span></div>
      </div>
      <p class="max-msg text-warn hidden" role="alert"><?= e(t('max_reached', ['n' => (int) $p['max_votes']])) ?></p>
      <div class="choice-grid">
        <?php foreach ($p['candidates'] as $c): ?>
          <label class="choice">
            <input type="checkbox" class="pick" name="sel[<?= (int) $p['id'] ?>][]" value="<?= (int) $c['id'] ?>"<?= checked(in_array((int) $c['id'], $chosen, true)) ?> aria-label="<?= e($c['ballot_name']) ?>">
            <?= candidate_card_html($c, '<button type="button" class="btn btn-sm btn-light profile-link mt" data-dialog="cand-' . (int) $c['id'] . '">' . e(t('view_profile')) . '</button>') ?>
          </label>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
  <div class="card row-between steps-nav">
    <button type="button" class="btn btn-light btn-lg hidden" data-prev><?= e(t('back')) ?></button>
    <button type="button" class="btn btn-lg hidden" data-next><?= e(t('next')) ?></button>
    <button type="submit" class="btn btn-lg" data-review><?= e(t('review')) ?></button>
  </div>
</form>
<?php
foreach ($def as $p) {
    foreach ($p['candidates'] as $c) {
        echo candidate_dialog_html((int) $c['id']);
    }
}
echo '<script src="' . e(asset('js/ballot.js')) . '" defer></script>';
public_footer();
