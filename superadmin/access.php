<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_tabs.php';
$me = require_superadmin();

$dbs = registry_all();
$dbId = get_int('db') ?: post_int('db') ?: (int) ($dbs[0]['id'] ?? 0);
$d = $dbId ? registry_by_id($dbId) : null;

if (is_post() && $d) {
    $wanted = [];
    foreach ((array) ($_POST['grant'] ?? []) as $uid => $roles) {
        foreach ((array) $roles as $role) {
            if (in_array($role, ROLES_ALL, true)) {
                $wanted[(int) $uid . '|' . $role] = [(int) $uid, $role];
            }
        }
    }
    $current = [];
    foreach (rows('SELECT user_id, role_code FROM user_access WHERE database_id = ?', [$dbId], mdb()) as $g) {
        $current[$g['user_id'] . '|' . $g['role_code']] = true;
    }
    $added = 0;
    $removed = 0;
    foreach ($wanted as $k => [$uid, $role]) {
        if (!isset($current[$k]) && val('SELECT id FROM users WHERE id = ?', [$uid], mdb())) {
            insert('user_access', ['user_id' => $uid, 'database_id' => $dbId, 'role_code' => $role, 'granted_by' => $me['id'], 'granted_at' => now()], mdb());
            $added++;
        }
    }
    foreach (array_keys($current) as $k) {
        if (!isset($wanted[$k])) {
            [$uid, $role] = explode('|', $k);
            q('DELETE FROM user_access WHERE user_id = ? AND database_id = ? AND role_code = ?', [(int) $uid, $dbId, $role], mdb());
            $removed++;
        }
    }
    master_audit('access_changed', ['database' => $d['code'], 'added' => $added, 'removed' => $removed]);
    flash('success', 'Access for ' . $d['label'] . ' saved: ' . $added . ' added, ' . $removed . ' removed.');
    redirect('superadmin/access.php', ['db' => $dbId]);
}

$users = rows('SELECT * FROM users WHERE is_active = 1 ORDER BY full_name', [], mdb());
$have = [];
if ($d) {
    foreach (rows('SELECT user_id, role_code FROM user_access WHERE database_id = ?', [$dbId], mdb()) as $g) {
        $have[$g['user_id']][$g['role_code']] = true;
    }
}

staff_header('Access by database', '', ['wide' => true]);
echo superadmin_tabs('access');
?>
<div class="card">
  <form method="get" class="row mb-0">
    <label for="db" class="label mb-0">Database</label>
    <select id="db" name="db" data-autosubmit class="inline-input">
      <?php foreach ($dbs as $x): ?><option value="<?= (int) $x['id'] ?>"<?= selected($x['id'], $dbId) ?>><?= e($x['label']) ?></option><?php endforeach; ?>
    </select>
    <noscript><button class="btn btn-light btn-sm">Show</button></noscript>
  </form>
</div>
<?php if ($d): ?>
<form method="post" class="card">
  <?= csrf_field() ?><input type="hidden" name="db" value="<?= (int) $dbId ?>">
  <div class="card-head"><h2><?= e($d['label']) ?></h2><button class="btn">Save access</button></div>
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>User</th><?php foreach (role_labels() as $label): ?><th><?= e($label) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td data-label="User"><strong><?= e($u['full_name']) ?></strong><div class="small muted mono"><?= e($u['username']) ?></div></td>
        <?php foreach (role_labels() as $code => $label): ?>
          <td data-label="<?= e($label) ?>"><label class="check"><input type="checkbox" name="grant[<?= (int) $u['id'] ?>][]" value="<?= e($code) ?>"<?= checked(isset($have[$u['id']][$code])) ?>><span class="sr-only"><?= e($label) ?></span></label></td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="form-actions"><button class="btn">Save access</button></div>
</form>
<?php endif;
staff_footer();
