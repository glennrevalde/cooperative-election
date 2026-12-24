<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_tabs.php';
require_superadmin();

$check = null;
if (is_post() && post('action') === 'verify') {
    $check = verify_audit_chain(mdb(), 'master_audit_log', 'master_audit_head', 'master_audit_row_hash');
    master_audit('audit_verified', ['ok' => $check['ok']]);
}
if (get('export') === 'csv') {
    master_audit('export', ['what' => 'master audit log']);
    $st = q('SELECT id, created_at, username, action, details, ip, row_hash FROM master_audit_log ORDER BY id', [], mdb());
    csv_download('master-audit-log-' . date('Ymd') . '.csv', ['ID', 'Time', 'User', 'Action', 'Details', 'IP', 'Row hash'], (function () use ($st) {
        while ($r = $st->fetch(PDO::FETCH_NUM)) {
            yield $r;
        }
    })());
}

$page = max(1, get_int('page', 1));
$per = 50;
$where = '1=1';
$params = [];
if (get('q') !== '') {
    $where .= ' AND (username LIKE ? OR action LIKE ? OR details LIKE ?)';
    $like = '%' . get('q') . '%';
    $params = [$like, $like, $like];
}
$total = (int) val("SELECT COUNT(*) FROM master_audit_log WHERE $where", $params, mdb());
$list = rows("SELECT * FROM master_audit_log WHERE $where ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params, mdb());

staff_header('Master audit log', '<a class="btn btn-light" href="' . e(url('superadmin/audit.php', ['export' => 'csv'])) . '">Export CSV</a>', ['wide' => true]);
echo superadmin_tabs('audit');
if ($check) {
    echo '<div class="alert ' . ($check['ok'] ? 'alert-success' : 'alert-error') . '">' . e($check['message']) . '</div>';
}
?>
<div class="card">
  <div class="row-between">
    <form method="get" class="row mb-0"><input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Search user, action or details" class="inline-input"><button class="btn btn-light btn-sm">Search</button></form>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="verify"><button class="btn btn-sm">Verify the chain</button></form>
  </div>
</div>
<div class="card">
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>#</th><th>Time</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
    <tbody>
    <?php foreach ($list as $r): ?>
      <tr><td data-label="#" class="mono small"><?= (int) $r['id'] ?></td><td data-label="Time" class="nowrap small"><?= e(fmt_date($r['created_at'], true)) ?></td><td data-label="User"><?= e($r['username']) ?></td><td data-label="Action"><?= e(action_text($r['action'])) ?></td><td data-label="Details" class="small break"><?= e(details_text($r['details'])) ?></td><td data-label="IP" class="small mono"><?= e($r['ip']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="row-between mt small"><span class="muted"><?= $total ?> records</span>
    <span><?php if ($page > 1): ?><a href="<?= e(url('superadmin/audit.php', ['page' => $page - 1, 'q' => get('q')])) ?>">Newer</a><?php endif; ?>
    <?php if ($page * $per < $total): ?> <a href="<?= e(url('superadmin/audit.php', ['page' => $page + 1, 'q' => get('q')])) ?>">Older</a><?php endif; ?></span></div>
</div>
<?php
staff_footer();
