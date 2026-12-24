<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(array_merge(ROLES_READ, ROLES_ADMIN));

$where = 'coop_id = ?';
$params = [coop_id()];
if (get_int('election')) {
    $where .= ' AND election_id = ?';
    $params[] = get_int('election');
}
if (get('flagged')) {
    $where .= ' AND flagged = 1';
}
if (get('action') !== '') {
    $where .= ' AND action = ?';
    $params[] = get('action');
}
if (get('q') !== '') {
    $where .= ' AND (username LIKE ? OR details LIKE ?)';
    array_push($params, '%' . get('q') . '%', '%' . get('q') . '%');
}

if (get('export') === 'csv') {
    audit('export', ['what' => 'audit log']);
    $st = q("SELECT id, created_at, username, role, member_id, election_id, action, details, ip, flagged, prev_hash, row_hash FROM audit_log WHERE $where ORDER BY id", $params);
    csv_download('audit-log-' . date('Ymd') . '.csv', ['ID', 'Time', 'User', 'Role', 'Member ID', 'Election ID', 'Action', 'Details', 'IP', 'Flagged', 'Previous hash', 'Row hash'], (function () use ($st) {
        while ($r = $st->fetch(PDO::FETCH_NUM)) {
            yield $r;
        }
    })());
}

$per = 50;
$page = max(1, get_int('page', 1));
$total = (int) val("SELECT COUNT(*) FROM audit_log WHERE $where", $params);
$list = rows("SELECT * FROM audit_log WHERE $where ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
$labels = audit_action_labels();
$actionsUsed = array_column(rows('SELECT DISTINCT action FROM audit_log WHERE coop_id = ? ORDER BY action', [coop_id()]), 'action');

staff_header('Audit log', '<a class="btn btn-light" href="' . e(url('admin/audit_log.php', array_merge($_GET, ['export' => 'csv']))) . '">Export CSV</a><a class="btn btn-light" href="' . e(url('admin/integrity.php')) . '">Verify integrity</a>', ['wide' => true, 'sub' => number_format($total) . ' record(s). Append-only and hash-chained.']);
?>
<div class="card">
  <form method="get" class="row mb-0">
    <input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="User or details" class="inline-input">
    <select name="action" class="inline-input"><option value="">All actions</option><?php foreach ($actionsUsed as $a): ?><option value="<?= e($a) ?>"<?= selected($a, get('action')) ?>><?= e($labels[$a] ?? str_replace('_', ' ', $a)) ?></option><?php endforeach; ?></select>
    <label class="check"><input type="checkbox" name="flagged" value="1"<?= checked(get('flagged')) ?>> Flagged only</label>
    <?php if (get_int('election')): ?><input type="hidden" name="election" value="<?= get_int('election') ?>"><?php endif; ?>
    <button class="btn btn-light btn-sm">Filter</button>
  </form>
</div>
<div class="card">
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>#</th><th>Time</th><th>Who</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
    <tbody>
    <?php foreach ($list as $r): ?>
      <tr>
        <td data-label="#" class="mono small"><?= (int) $r['id'] ?></td>
        <td data-label="Time" class="nowrap small"><?= e(substr($r['created_at'], 11) === '00:00:00' ? fmt_date($r['created_at']) . ' (date only)' : fmt_date($r['created_at'], true)) ?></td>
        <td data-label="Who"><?= e($r['username'] ?: ($r['member_id'] ? 'Member #' . $r['member_id'] : 'System')) ?><div class="small muted"><?= e($r['role']) ?></div></td>
        <td data-label="Action"><?= (int) $r['flagged'] ? '<span class="text-bad">' . e(action_text($r['action'])) . '</span>' : e(action_text($r['action'])) ?></td>
        <td data-label="Details" class="small break"><?= e(details_text($r['details'], 400)) ?></td>
        <td data-label="IP" class="small mono"><?= e($r['ip']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="row-between mt small"><span class="muted">Page <?= $page ?> of <?= max(1, (int) ceil($total / $per)) ?></span>
    <span><?php if ($page > 1): ?><a href="<?= e(url('admin/audit_log.php', array_merge($_GET, ['page' => $page - 1]))) ?>">Newer</a><?php endif; ?>
    <?php if ($page * $per < $total): ?> <a href="<?= e(url('admin/audit_log.php', array_merge($_GET, ['page' => $page + 1]))) ?>">Older</a><?php endif; ?></span></div>
</div>
<?php
staff_footer();
