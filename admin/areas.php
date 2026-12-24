<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(array_merge(ROLES_ELECOM, ROLES_ADMIN));

if (is_post()) {
    $action = post('action');
    if ($action === 'add' || $action === 'edit') {
        $code = strtoupper(clean_text((string) post('code'), 30));
        $name = clean_text((string) post('name'), 150);
        $id = post_int('id');
        if ($code === '' || $name === '') {
            flash('error', 'Enter a code and a name.');
        } elseif (val('SELECT id FROM member_areas WHERE coop_id = ? AND code = ? AND id <> ?', [coop_id(), $code, $id])) {
            flash('error', 'That code is already used.');
        } elseif ($action === 'add') {
            insert('member_areas', ['coop_id' => coop_id(), 'code' => $code, 'name' => $name]);
            audit('config_change', ['what' => 'area added', 'code' => $code]);
            flash('success', 'Area added.');
        } else {
            update('member_areas', ['code' => $code, 'name' => $name], 'id = ? AND coop_id = ?', [$id, coop_id()]);
            audit('config_change', ['what' => 'area renamed', 'code' => $code]);
            flash('success', 'Area saved.');
        }
    } elseif ($action === 'delete') {
        $id = post_int('id');
        if ((int) val('SELECT COUNT(*) FROM members WHERE area_id = ?', [$id]) || (int) val('SELECT COUNT(*) FROM positions WHERE area_id = ?', [$id])) {
            flash('error', 'Members or positions still use this area.');
        } else {
            q('DELETE FROM member_areas WHERE id = ? AND coop_id = ?', [$id, coop_id()]);
            flash('success', 'Area deleted.');
        }
    }
    redirect('admin/areas.php');
}

$areas = rows('SELECT a.*, (SELECT COUNT(*) FROM members m WHERE m.area_id = a.id) AS members FROM member_areas a WHERE a.coop_id = ? ORDER BY a.name', [coop_id()]);
staff_header('Areas and branches', '<a class="btn btn-light" href="' . e(url('admin/members.php')) . '">Back to members</a>');
?>
<div class="grid grid-2">
  <div class="card">
    <div class="table-wrap"><table class="table stack-sm">
      <thead><tr><th>Code</th><th>Name</th><th class="num">Members</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($areas as $a): ?>
        <tr>
          <td data-label="Code" colspan="2">
            <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
              <input type="text" name="code" value="<?= e($a['code']) ?>" class="inline-input" required>
              <input type="text" name="name" value="<?= e($a['name']) ?>" class="inline-input" required>
              <button class="btn btn-sm btn-light">Save</button></form>
          </td>
          <td data-label="Members" class="num"><?= (int) $a['members'] ?></td>
          <td class="actions"><form method="post" data-confirm="Delete this area?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm btn-light">Delete</button></form></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$areas): ?><tr><td colspan="4" class="muted">No areas yet.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
  <div class="card">
    <h2>Add area</h2>
    <p class="small muted">Areas are used for area seats on the Board and for turnout reports. The member import can also create them.</p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add">
      <div class="fields-2">
        <div class="field"><label>Code</label><input type="text" name="code" required placeholder="NORTH"></div>
        <div class="field"><label>Name</label><input type="text" name="name" required placeholder="North District"></div>
      </div>
      <button class="btn">Add area</button>
    </form>
  </div>
</div>
<?php
staff_footer();
