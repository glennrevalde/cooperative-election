<?php
require __DIR__ . '/../includes/bootstrap.php';
use_public_db();
$c = coop();
$member = member_current();
$elections = elections_public();

public_header($c['name']);
?>
<?php if ($member): ?><p class="muted"><?= e(member_name($member, false)) ?>, <?= e(t('member_no')) ?> <?= e($member['member_no']) ?></p><?php endif; ?>
<?php if (!$elections): ?><div class="card"><p class="mb-0"><?= e(t('voting_closed')) ?></p></div><?php endif; ?>
<?php foreach ($elections as $e): ?>
  <div class="card">
    <div class="card-head"><h2><?= e($e['title']) ?></h2><?= status_text(t('election_notice'), status_label($e['status'])) ?></div>
    <?php if ($e['assembly_date'] || $e['venue']): ?><p class="muted"><?= e(trim(fmt_date($e['assembly_date']) . ($e['venue'] ? ', ' . $e['venue'] : ''), ', ')) ?></p><?php endif; ?>
    <div class="btn-row">
      <?php if (channel_open_now($e, 'online')): ?><a class="btn btn-lg" href="<?= e(purl('vote/index.php', ['e' => $e['id']])) ?>"><?= e(t('sign_in_title')) ?></a><?php endif; ?>
      <?php if (candidate_photo_public($e)): ?><a class="btn btn-light" href="<?= e(purl('member/candidates.php', ['e' => $e['id']])) ?>"><?= e(t('candidates')) ?></a><?php endif; ?>
      <?php if (status_at_least($e, 'proclaimed')): ?><a class="btn btn-light" href="<?= e(purl('member/results.php', ['e' => $e['id']])) ?>"><?= e(t('results')) ?></a><?php endif; ?>
      <?php if (status_at_least($e, 'open')): ?><a class="btn btn-light" href="<?= e(purl('member/track.php', ['e' => $e['id']])) ?>"><?= e(t('track')) ?></a><?php endif; ?>
      <?php if ($e['status'] === 'filing'): ?><a class="btn btn-light" href="<?= e(purl('candidate/profile.php', ['e' => $e['id']])) ?>">File my candidacy</a><?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
<?php
public_footer();
