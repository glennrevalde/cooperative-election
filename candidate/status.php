<?php
require __DIR__ . '/../includes/bootstrap.php';
use_public_db();
$member = require_member();
$list = rows('SELECT c.*, p.name AS position_name, e.title, e.status AS election_status FROM candidates c JOIN positions p ON p.id = c.position_id JOIN elections e ON e.id = c.election_id WHERE c.member_id = ? AND e.coop_id = ? ORDER BY c.id DESC', [$member['id'], coop_id()]);
$labels = ['pending' => 'Waiting for screening', 'qualified' => 'Qualified', 'disqualified' => 'Disqualified', 'withdrawn' => 'Withdrawn'];

public_header('Screening status', ['actions' => '<a class="btn btn-light" href="' . e(purl('candidate/profile.php')) . '">My profile</a>']);
if (!$list) {
    echo '<div class="card"><p class="mb-0">You have not filed a candidacy.</p></div>';
}
foreach ($list as $c): ?>
  <div class="card">
    <h2><?= e($c['position_name']) ?></h2>
    <p class="muted"><?= e($c['title']) ?></p>
    <p><?= status_text('Status', $labels[$c['status']] ?? $c['status'], $c['status'] === 'qualified' ? 'ok' : ($c['status'] === 'disqualified' ? 'bad' : '')) ?></p>
    <?php if ($c['screened_at']): ?><p class="small">Screened on <?= e(fmt_date($c['screened_at'], true)) ?>.</p><?php endif; ?>
    <?php if ($c['screening_reason']): ?><p><?= nl2br(e($c['screening_reason'])) ?></p><?php endif; ?>
  </div>
<?php endforeach;
public_footer();
