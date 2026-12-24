<?php
require __DIR__ . '/../includes/bootstrap.php';
use_public_db();
$c = coop();
$member = member_current();
$elections = array_values(array_filter(elections_public(), fn($e) => in_array($e['status'], ['ballot_locked', 'open', 'closed'], true)));

public_header(t('election_notice'));
if (!$elections) {
    echo '<div class="card"><p class="mb-0">' . e(t('voting_closed')) . '</p></div>';
}
foreach ($elections as $e):
    $w = election_windows((int) $e['id']);
    $onlineOpen = channel_open_now($e, 'online');
    ?>
  <div class="card">
    <h2><?= e($e['title']) ?></h2>
    <?php if ($e['description']): ?><p><?= nl2br(e($e['description'])) ?></p><?php endif; ?>
    <dl class="dl">
      <dt><?= e(t('voting_period')) ?></dt>
      <dd>
        <?php if ($w['online']['opens_at']): ?><div><?= e(ucfirst(t('online'))) ?>: <?= e(fmt_date($w['online']['opens_at'], true)) ?> to <?= e(fmt_date($w['online']['closes_at'], true)) ?></div><?php endif; ?>
        <?php if ($w['kiosk']['opens_at']): ?><div><?= e(ucfirst(t('kiosk'))) ?>: <?= e(fmt_date($w['kiosk']['opens_at'], true)) ?> to <?= e(fmt_date($w['kiosk']['closes_at'], true)) ?><?= $e['venue'] ? ', ' . e($e['venue']) : '' ?></div><?php endif; ?>
      </dd>
      <dt><?= e(t('how_to_vote')) ?></dt><dd><?= nl2br(e((string) $e['notice_text'])) ?></dd>
      <dt><?= e(t('contact')) ?></dt><dd><?= e(trim($c['contact_phone'] . '  ' . $c['contact_email']) ?: $c['name']) ?></dd>
    </dl>
    <div class="btn-row mt">
      <?php if ($onlineOpen): ?>
        <a class="btn btn-lg" href="<?= e(purl($member ? 'vote/ballot.php' : 'vote/login.php', ['e' => $e['id']])) ?>"><?= e($member ? t('continue') : t('sign_in')) ?></a>
      <?php else: ?>
        <span class="muted"><?= e(t('voting_closed')) ?></span>
      <?php endif; ?>
      <a class="btn btn-light" href="<?= e(purl('member/candidates.php', ['e' => $e['id']])) ?>"><?= e(t('candidates')) ?></a>
    </div>
  </div>
<?php endforeach; ?>
<div class="card flat">
  <h2><?= e(t('privacy_title')) ?></h2>
  <p class="small mb-0"><?= nl2br(e((string) $c['privacy_notice'])) ?></p>
</div>
<?php
public_footer();
