<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(array_merge(ROLES_ELECOM, ROLES_ADMIN));

$id = get_int('id') ?: post_int('id');
$m = $id ? member_by_id($id) : null;
if ($id && !$m) {
    abort(404, 'Member not found.');
}
$areas = rows('SELECT * FROM member_areas WHERE coop_id = ? ORDER BY name', [coop_id()]);

if (is_post()) {
    $d = [
        'member_no' => clean_text((string) post('member_no'), 40),
        'last_name' => clean_text((string) post('last_name'), 80),
        'first_name' => clean_text((string) post('first_name'), 80),
        'middle_name' => clean_text((string) post('middle_name'), 80),
        'suffix' => clean_text((string) post('suffix'), 20),
        'birth_date' => post('birth_date') !== '' ? (string) post('birth_date') : null,
        'mobile' => clean_text((string) post('mobile'), 20),
        'email' => clean_text((string) post('email'), 150),
        'area_id' => post_int('area_id') ?: null,
        'membership_type' => post('membership_type') === 'associate' ? 'associate' : 'regular',
        'status' => in_array(post('status'), ['active', 'inactive', 'suspended', 'terminated', 'deceased'], true) ? post('status') : 'active',
        'date_admitted' => post('date_admitted') !== '' ? (string) post('date_admitted') : null,
        'share_capital' => round((float) post('share_capital'), 2),
        'loan_status' => in_array(post('loan_status'), ['none', 'current', 'delinquent'], true) ? post('loan_status') : 'none',
        'is_pwd' => post('is_pwd') ? 1 : 0,
        'updated_at' => now(),
    ];
    $err = [];
    if ($d['member_no'] === '' || $d['last_name'] === '' || $d['first_name'] === '') {
        $err[] = 'Member number, last name and first name are required.';
    }
    if (val('SELECT id FROM members WHERE coop_id = ? AND member_no = ? AND id <> ?', [coop_id(), $d['member_no'], (int) $id])) {
        $err[] = 'Another member already has this member number.';
    }
    if ($d['mobile'] !== '' && normalize_mobile($d['mobile']) === '') {
        $err[] = 'The mobile number should look like 09171234567.';
    }
    if (!v_email($d['email'])) {
        $err[] = 'The email address is not valid.';
    }
    foreach (['birth_date', 'date_admitted'] as $f) {
        if ($d[$f] !== null && !v_date($d[$f])) {
            $err[] = 'Check the date fields.';
        }
    }
    if (!empty($_FILES['photo']['name'])) {
        $res = photo_store($_FILES['photo'], 'members');
        if ($res['ok']) {
            $d['photo_file'] = $res['photo'];
        } else {
            $err[] = $res['error'];
        }
    }
    if ($err) {
        flash('error', implode(' ', $err));
        redirect('admin/member_form.php', $id ? ['id' => $id] : []);
    }
    if ($m) {
        $before = array_intersect_key($m, $d);
        update('members', $d, 'id = ?', [$id]);
        audit('config_change', ['what' => 'member updated', 'member_no' => $d['member_no'], 'before' => $before, 'after' => $d], ['member_id' => $id]);
    } else {
        $d['coop_id'] = coop_id();
        $d['created_at'] = now();
        $id = insert('members', $d);
        audit('config_change', ['what' => 'member added', 'member_no' => $d['member_no']], ['member_id' => $id]);
    }
    flash('success', 'Member saved.');
    redirect('admin/members.php', ['q' => $d['member_no']]);
}

$v = $m ?: ['member_no' => '', 'last_name' => '', 'first_name' => '', 'middle_name' => '', 'suffix' => '', 'birth_date' => '', 'mobile' => '', 'email' => '', 'area_id' => '', 'membership_type' => 'regular', 'status' => 'active', 'date_admitted' => '', 'share_capital' => '0.00', 'loan_status' => 'none', 'is_pwd' => 0, 'photo_file' => null];
staff_header($m ? 'Edit member' : 'Add member', '<a class="btn btn-light" href="' . e(url('admin/members.php')) . '">Back to members</a>');
?>
<form method="post" enctype="multipart/form-data" class="card">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>">
  <div class="fields-3">
    <div class="field"><label>Member number</label><input type="text" name="member_no" required value="<?= e($v['member_no']) ?>"></div>
    <div class="field"><label>Last name</label><input type="text" name="last_name" required value="<?= e($v['last_name']) ?>"></div>
    <div class="field"><label>First name</label><input type="text" name="first_name" required value="<?= e($v['first_name']) ?>"></div>
    <div class="field"><label>Middle name</label><input type="text" name="middle_name" value="<?= e($v['middle_name']) ?>"></div>
    <div class="field"><label>Suffix</label><input type="text" name="suffix" value="<?= e($v['suffix']) ?>" placeholder="Jr., Sr., III"></div>
    <div class="field"><label>Birth date</label><input type="date" name="birth_date" value="<?= e($v['birth_date']) ?>"></div>
    <div class="field"><label>Mobile</label><input type="tel" name="mobile" value="<?= e($v['mobile']) ?>" placeholder="09171234567"></div>
    <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($v['email']) ?>"></div>
    <div class="field"><label>Area or branch</label><select name="area_id"><option value="">None</option><?php foreach ($areas as $a): ?><option value="<?= (int) $a['id'] ?>"<?= selected($a['id'], $v['area_id']) ?>><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Membership type</label><select name="membership_type"><option value="regular"<?= selected('regular', $v['membership_type']) ?>>Regular</option><option value="associate"<?= selected('associate', $v['membership_type']) ?>>Associate</option></select></div>
    <div class="field"><label>Status</label><select name="status"><?php foreach (['active', 'inactive', 'suspended', 'terminated', 'deceased'] as $s): ?><option value="<?= $s ?>"<?= selected($s, $v['status']) ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Date admitted</label><input type="date" name="date_admitted" value="<?= e($v['date_admitted']) ?>"></div>
    <div class="field"><label>Paid-up share capital</label><input type="number" step="0.01" min="0" name="share_capital" value="<?= e($v['share_capital']) ?>"></div>
    <div class="field"><label>Loan status</label><select name="loan_status"><?php foreach (['none' => 'No loan', 'current' => 'Current', 'delinquent' => 'Delinquent'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($k, $v['loan_status']) ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Photo (for identity check at the kiosk)</label><input type="file" name="photo" accept="image/jpeg,image/png"></div>
  </div>
  <label class="check"><input type="checkbox" name="is_pwd" value="1"<?= checked((int) $v['is_pwd']) ?>> Person with disability</label>
  <?php if ($v['photo_file']): ?><img class="thumb mt" src="<?= e(image_url($v['photo_file'], 'member')) ?>" alt="Current photo"><?php endif; ?>
  <div class="form-actions"><button class="btn">Save member</button></div>
</form>
<?php if ($m): ?>
<form method="post" action="<?= e(url('admin/members.php')) ?>" class="card tight row-between" data-confirm="Delete this member? This cannot be undone.">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $id ?>">
  <span class="small muted">Members on a voter list or running as candidates cannot be deleted.</span>
  <button class="btn btn-danger btn-sm">Delete member</button>
</form>
<?php endif;
staff_footer();
