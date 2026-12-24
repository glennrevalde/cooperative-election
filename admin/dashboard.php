<?php
require __DIR__ . '/../includes/bootstrap.php';
staff_check_session();
if (!db_current()) {
    redirect('admin/select_db.php');
}
$u = staff_user();
$roles = staff_roles();

if (!$roles) {
    staff_header('Dashboard');
    echo '<div class="card"><p>You have no role in <strong>' . e(db_current()['label']) . '</strong>.</p>';
    if (is_superadmin()) {
        echo '<p>As Super Admin you can give yourself or others access under <a href="' . e(url('superadmin/access.php', ['db' => db_current()['id']])) . '">Access by database</a>.</p>';
    }
    echo '</div>';
    staff_footer();
    exit;
}

if (roles_allow($roles, ROLES_OFFICER) && !roles_allow($roles, array_merge(ROLES_READ, ROLES_ADMIN))) {
    redirect('officer/verify.php');
}

$elections = rows("SELECT * FROM elections WHERE coop_id = ? AND status <> 'archived' ORDER BY id DESC", [coop_id()]);
$e = $elections[0] ?? null;
if (get_int('election')) {
    $e = election_get(get_int('election')) ?: $e;
}

$actions = '';
if (roles_allow($roles, ROLES_ELECOM)) {
    $actions .= '<a class="btn" href="' . e(url('admin/elections.php#new')) . '">New election</a>';
}
staff_header('Dashboard', $actions . election_picker($elections, (int) ($e['id'] ?? 0), 'admin/dashboard.php'), ['wide' => true]);

if (!$e) {
    echo '<div class="card"><h2>No election yet</h2><p>' . (roles_allow($roles, ROLES_ELECOM) ? 'Start by importing the member list, then create an election.' : 'The Election Committee has not created an election yet.') . '</p>';
    if (roles_allow($roles, array_merge(ROLES_ELECOM, ROLES_ADMIN))) {
        echo '<div class="btn-row"><a class="btn btn-light" href="' . e(url('admin/member_import.php')) . '">Import members</a></div>';
    }
    echo '</div>';
    staff_footer();
    exit;
}

$eid = (int) $e['id'];
$stats = turnout_stats($eid);
$pending = (int) val("SELECT COUNT(*) FROM election_approvals WHERE election_id = ? AND status = 'pending'", [$eid]);
$flags = rows('SELECT * FROM audit_log WHERE election_id = ? AND flagged = 1 ORDER BY id DESC LIMIT 8', [$eid]);
$openIncidents = (int) val("SELECT COUNT(*) FROM incidents WHERE election_id = ? AND status = 'open'", [$eid]);
$kiosks = rows('SELECT * FROM kiosks WHERE coop_id = ? AND is_active = 1 ORDER BY name', [coop_id()]);

if (status_at_least($e, 'ballot_locked') && !status_at_least($e, 'canvassed')) {
    $m = manifest_check($eid);
    if (!$m['ok']) {
        echo '<div class="alert alert-error"><strong>Software changed after the ballot was locked.</strong> ' . count($m['changed']) . ' changed, ' . count($m['missing']) . ' missing, ' . count($m['added']) . ' new file(s). See <a href="' . e(url('admin/integrity.php', ['election' => $eid])) . '">Verify Integrity</a>.</div>';
    }
}
if ($pending && roles_allow($roles, ROLES_ELECOM)) {
    echo '<div class="alert alert-info">' . $pending . ' request(s) wait for a second Election Committee member. <a href="' . e(url('admin/approvals.php')) . '">Open approvals</a></div>';
}
?>
<div class="card">
  <div class="card-head">
    <div><h2 class="mb-0"><?= e($e['title']) ?></h2><div class="muted small"><?= e($e['venue']) ?><?= $e['assembly_date'] ? ', ' . e(fmt_date($e['assembly_date'])) : '' ?></div></div>
    <div class="row"><?= status_text('Status', status_label($e['status'])) ?><a class="btn btn-light btn-sm" href="<?= e(url('admin/election_view.php', ['id' => $eid])) ?>">Open election</a></div>
  </div>
  <ol class="steps">
    <?php foreach (election_statuses() as $k => $label): if ($k === 'archived') { continue; } ?>
      <li class="<?= $k === $e['status'] ? 'current' : (status_rank($k) < status_rank($e['status']) ? 'done' : '') ?>"><?= e($label) ?></li>
    <?php endforeach; ?>
  </ol>
</div>

<div class="grid grid-4">
  <div class="stat"><div class="stat-label">Eligible voters</div><div class="stat-value"><?= number_format($stats['eligible']) ?></div><div class="stat-note"><?= status_at_least($e, 'list_frozen') ? 'from the frozen voter list' : 'list not frozen yet' ?></div></div>
  <div class="stat"><div class="stat-label">Voted</div><div class="stat-value"><?= number_format($stats['voted']) ?></div><div class="stat-note"><?= pct($stats['voted'], $stats['eligible']) ?> turnout</div></div>
  <div class="stat"><div class="stat-label">Online</div><div class="stat-value"><?= number_format($stats['channel']['online']) ?></div><div class="stat-note">members</div></div>
  <div class="stat"><div class="stat-label">Kiosk</div><div class="stat-value"><?= number_format($stats['channel']['kiosk']) ?></div><div class="stat-note">members</div></div>
</div>

<div class="grid grid-2 mt-lg">
  <div class="card">
    <h2>Turnout by area</h2>
    <?php if (!$stats['area']): ?><p class="muted">No voter list yet.</p><?php endif; ?>
    <?php foreach ($stats['area'] as $a): $p = $a['eligible'] ? $a['voted'] * 100 / $a['eligible'] : 0; ?>
      <div class="bars-row"><span><?= e($a['area']) ?></span><div class="bar"><span data-width="<?= round($p, 1) ?>"></span></div><span class="right small"><?= (int) $a['voted'] ?> / <?= (int) $a['eligible'] ?></span></div>
    <?php endforeach; ?>
    <p class="small muted mt">Candidate vote counts stay hidden until the canvass.</p>
  </div>
  <div class="card">
    <h2>Votes per hour</h2>
    <?php if (!$stats['hourly']): ?>
      <p class="muted">No votes yet.</p>
    <?php else: $max = max(array_map(fn($h) => (int) $h['votes'], $stats['hourly'])); $last = array_slice($stats['hourly'], -24); ?>
      <div class="hours"><?php foreach ($last as $h): ?><div class="h" data-height="<?= $max ? round($h['votes'] * 100 / $max) : 0 ?>" title="<?= e(fmt_date($h['hour_start'], true)) ?>: <?= (int) $h['votes'] ?>"></div><?php endforeach; ?></div>
      <div class="hours-labels"><?php foreach ($last as $h): ?><span><?= e(date('ga', strtotime($h['hour_start']))) ?></span><?php endforeach; ?></div>
      <p class="small muted mt">Last <?= count($last) ?> hour(s) with votes. Highest: <?= $max ?> votes in one hour.</p>
    <?php endif; ?>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <div class="card-head"><h2>Kiosks</h2><?php if (roles_allow($roles, ROLES_ADMIN)): ?><a href="<?= e(url('admin/kiosks.php')) ?>">Manage</a><?php endif; ?></div>
    <?php if (!$kiosks): ?><p class="muted">No kiosks registered.</p><?php endif; ?>
    <?php foreach ($kiosks as $k): $online = $k['last_seen_at'] && strtotime($k['last_seen_at']) > time() - 90; ?>
      <div class="row-between"><span><strong><?= e($k['name']) ?></strong> <span class="muted small"><?= e($k['location']) ?></span></span>
        <span class="small"><?= !$k['registered_at'] ? '<span class="muted">Not registered</span>' : ($online ? '<span class="text-ok">Online</span>' : '<span class="muted">Last seen ' . e(fmt_date($k['last_seen_at'], true) ?: 'never') . '</span>') ?></span></div>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <div class="card-head"><h2>Flagged events</h2><a href="<?= e(url('admin/audit_log.php', ['flagged' => 1, 'election' => $eid])) ?>">All</a></div>
    <?php if (!$flags): ?><p class="muted">Nothing flagged.</p><?php endif; ?>
    <?php foreach ($flags as $f): ?>
      <div class="row-between small"><span><?= e(action_text($f['action'])) ?> <span class="muted"><?= e(details_text($f['details'], 80)) ?></span></span><span class="muted nowrap"><?= e(fmt_date($f['created_at'], true)) ?></span></div>
    <?php endforeach; ?>
    <?php if ($openIncidents): ?><p class="mt"><a href="<?= e(url('admin/incidents.php', ['election' => $eid])) ?>"><?= $openIncidents ?> open incident(s)</a></p><?php endif; ?>
  </div>
</div>
<?php
staff_footer();
