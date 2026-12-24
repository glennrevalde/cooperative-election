<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(array_merge(ROLES_ELECOM, ROLES_ADMIN));

if (is_post() && post('action') === 'delete') {
    $id = post_int('id');
    $m = member_by_id($id);
    $used = (int) val('SELECT COUNT(*) FROM voter_roll WHERE member_id = ?', [$id]) + (int) val('SELECT COUNT(*) FROM candidates WHERE member_id = ?', [$id]);
    if (!$m) {
        flash('error', 'Member not found.');
    } elseif ($used) {
        flash('error', 'This member is on a voter list or is a candidate and cannot be deleted. Change the status instead.');
    } else {
        q('DELETE FROM members WHERE id = ?', [$id]);
        audit('config_change', ['what' => 'member deleted', 'member_no' => $m['member_no']]);
        flash('success', 'Member deleted.');
    }
    redirect('admin/members.php');
}

$areas = rows('SELECT * FROM member_areas WHERE coop_id = ? ORDER BY name', [coop_id()]);
$where = 'm.coop_id = ?';
$params = [coop_id()];
if (get('q') !== '') {
    $where .= ' AND (m.member_no LIKE ? OR m.last_name LIKE ? OR m.first_name LIKE ?)';
    $like = '%' . get('q') . '%';
    array_push($params, $like, $like, $like);
}
if (get_int('area')) {
    $where .= ' AND m.area_id = ?';
    $params[] = get_int('area');
}
if (in_array(get('type'), ['regular', 'associate'], true)) {
    $where .= ' AND m.membership_type = ?';
    $params[] = get('type');
}
if (in_array(get('status'), ['active', 'inactive', 'suspended', 'terminated', 'deceased'], true)) {
    $where .= ' AND m.status = ?';
    $params[] = get('status');
}
$total = (int) val("SELECT COUNT(*) FROM members m WHERE $where", $params);
$per = 50;
$page = max(1, get_int('page', 1));
$list = rows("SELECT m.*, a.name AS area_name FROM members m LEFT JOIN member_areas a ON a.id = m.area_id WHERE $where ORDER BY m.last_name, m.first_name LIMIT $per OFFSET " . (($page - 1) * $per), $params);

if (get('export') === 'csv') {
    audit('export', ['what' => 'member list']);
    $all = rows("SELECT m.*, a.code AS area_code FROM members m LEFT JOIN member_areas a ON a.id = m.area_id WHERE $where ORDER BY m.last_name, m.first_name", $params);
    csv_download('members-' . date('Ymd') . '.csv', ['member_no', 'last_name', 'first_name', 'middle_name', 'suffix', 'birth_date', 'mobile', 'email', 'area', 'membership_type', 'status', 'date_admitted', 'share_capital', 'loan_status', 'is_pwd'],
        array_map(fn($m) => [$m['member_no'], $m['last_name'], $m['first_name'], $m['middle_name'], $m['suffix'], $m['birth_date'], $m['mobile'], $m['email'], $m['area_code'], $m['membership_type'], $m['status'], $m['date_admitted'], $m['share_capital'], $m['loan_status'], $m['is_pwd'] ? 'yes' : 'no'], $all));
}

$actions = '<a class="btn" href="' . e(url('admin/member_form.php')) . '">Add member</a>'
    . '<a class="btn btn-light" href="' . e(url('admin/member_import.php')) . '">Import</a>'
    . '<a class="btn btn-light" href="' . e(url('admin/areas.php')) . '">Areas</a>'
    . '<a class="btn btn-light" href="' . e(url('admin/members.php', array_merge($_GET, ['export' => 'csv']))) . '">Export CSV</a>';
staff_header('Members', $actions, ['wide' => true, 'sub' => number_format($total) . ' member(s)']);
?>
<div class="card">
  <form method="get" class="row mb-0">
    <input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Member number or name" class="inline-input">
    <select name="area" class="inline-input"><option value="">All areas</option><?php foreach ($areas as $a): ?><option value="<?= (int) $a['id'] ?>"<?= selected($a['id'], get('area')) ?>><?= e($a['name']) ?></option><?php endforeach; ?></select>
    <select name="type" class="inline-input"><option value="">All types</option><option value="regular"<?= selected('regular', get('type')) ?>>Regular</option><option value="associate"<?= selected('associate', get('type')) ?>>Associate</option></select>
    <select name="status" class="inline-input"><option value="">Any status</option><?php foreach (['active', 'inactive', 'suspended', 'terminated', 'deceased'] as $s): ?><option value="<?= $s ?>"<?= selected($s, get('status')) ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
    <button class="btn btn-light btn-sm">Filter</button>
  </form>
</div>
<div class="card">
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th></th><th>Member no.</th><th>Name</th><th>Area</th><th>Type</th><th>Status</th><th>Admitted</th><th class="num">Share capital</th><th>Loan</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $m): ?>
      <tr>
        <td data-label="Photo"><img class="thumb" src="<?= e($m['photo_file'] ? image_url($m['photo_file'], 'member') : asset('img/no-photo.svg')) ?>" alt=""></td>
        <td data-label="Member no." class="mono"><?= e($m['member_no']) ?></td>
        <td data-label="Name"><strong><?= e(member_name($m)) ?></strong><?php $age = age_on($m['birth_date']); if ($age !== null && $age >= 60): ?><div class="small muted">Senior citizen</div><?php endif; ?></td>
        <td data-label="Area"><?= e($m['area_name'] ?? '') ?></td>
        <td data-label="Type"><?= e(ucfirst($m['membership_type'])) ?></td>
        <td data-label="Status"><?= e(ucfirst($m['status'])) ?></td>
        <td data-label="Admitted" class="nowrap"><?= e(fmt_date($m['date_admitted'])) ?></td>
        <td data-label="Share capital" class="num"><?= e(fmt_money($m['share_capital'])) ?></td>
        <td data-label="Loan"><?= $m['loan_status'] === 'delinquent' ? '<span class="text-bad">Delinquent</span>' : e(ucfirst($m['loan_status'])) ?></td>
        <td class="actions"><a class="btn btn-sm btn-light" href="<?= e(url('admin/member_form.php', ['id' => $m['id']])) ?>">Edit</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="10" class="muted">No members found.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <div class="row-between mt small"><span class="muted">Page <?= $page ?> of <?= max(1, (int) ceil($total / $per)) ?></span>
    <span><?php if ($page > 1): ?><a href="<?= e(url('admin/members.php', array_merge($_GET, ['page' => $page - 1]))) ?>">Previous</a><?php endif; ?>
    <?php if ($page * $per < $total): ?> <a href="<?= e(url('admin/members.php', array_merge($_GET, ['page' => $page + 1]))) ?>">Next</a><?php endif; ?></span></div>
</div>
<?php
staff_footer();
