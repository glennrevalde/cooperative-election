<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_tabs.php';
require_superadmin();

$dbs = registry_all();
$users = rows('SELECT * FROM users ORDER BY full_name', [], mdb());
$active = count(array_filter($users, fn($u) => (int) $u['is_active']));
$locked = count(array_filter($users, fn($u) => $u['locked_until'] && strtotime($u['locked_until']) > time()));
$no2fa = (int) val('SELECT COUNT(*) FROM users u LEFT JOIN user_2fa f ON f.user_id = u.id WHERE f.user_id IS NULL AND u.is_active = 1', [], mdb());
$recent = rows('SELECT * FROM master_audit_log ORDER BY id DESC LIMIT 12', [], mdb());

staff_header('Super Admin', '<a class="btn" href="' . e(url('superadmin/databases.php#add')) . '">Add database</a><a class="btn btn-light" href="' . e(url('superadmin/users.php#add')) . '">Add user</a>', ['wide' => true]);
echo superadmin_tabs('index');
?>
<div class="grid grid-4">
  <div class="stat"><div class="stat-label">Databases switched on</div><div class="stat-value"><?= count(array_filter($dbs, fn($d) => (int) $d['is_active'])) ?></div><div class="stat-note">of <?= count($dbs) ?> registered</div></div>
  <div class="stat"><div class="stat-label">Active users</div><div class="stat-value"><?= $active ?></div><div class="stat-note"><?= count($users) - $active ?> disabled</div></div>
  <div class="stat"><div class="stat-label">Locked right now</div><div class="stat-value"><?= $locked ?></div><div class="stat-note">after wrong passwords</div></div>
  <div class="stat"><div class="stat-label">Without two-factor yet</div><div class="stat-value"><?= $no2fa ?></div><div class="stat-note">will set it up at first sign-in</div></div>
</div>

<div class="card mt-lg">
  <div class="card-head"><h2>Election databases</h2><a href="<?= e(url('superadmin/databases.php')) ?>">Manage</a></div>
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>Database</th><th>Code</th><th>Status</th><th class="num">Users</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($dbs as $d): $n = (int) val('SELECT COUNT(DISTINCT user_id) FROM user_access WHERE database_id = ?', [$d['id']], mdb()); ?>
      <tr>
        <td data-label="Database"><strong><?= e($d['label']) ?></strong><?= (int) $d['is_default'] ? '<div class="small muted">Default for members and kiosks</div>' : '' ?></td>
        <td data-label="Code" class="mono"><?= e($d['code']) ?></td>
        <td data-label="Status"><?= (int) $d['is_active'] ? '<span class="text-ok">On</span>' : '<span class="text-bad">Off</span>' ?></td>
        <td data-label="Users" class="num"><?= $n ?></td>
        <td class="actions">
          <form method="post" action="<?= e(url('admin/select_db.php')) ?>"><?= csrf_field() ?><input type="hidden" name="db_id" value="<?= (int) $d['id'] ?>"><button class="btn btn-sm btn-light">Open</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<div class="card">
  <div class="card-head"><h2>Recent activity</h2><a href="<?= e(url('superadmin/audit.php')) ?>">Full audit log</a></div>
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $r): ?>
      <tr><td data-label="Time" class="nowrap"><?= e(fmt_date($r['created_at'], true)) ?></td><td data-label="User"><?= e($r['username']) ?></td><td data-label="Action"><?= e(action_text($r['action'])) ?></td><td data-label="Details" class="small break"><?= e(details_text($r['details'], 160)) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php
staff_footer();
