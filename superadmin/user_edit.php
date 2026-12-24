<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_tabs.php';
$me = require_superadmin();

$id = get_int('id') ?: post_int('id');
$u = row('SELECT * FROM users WHERE id = ?', [$id], mdb());
if (!$u) {
    abort(404, 'User not found.');
}
$self = (int) $u['id'] === (int) $me['id'];

function other_superadmins(int $exceptId): int
{
    return (int) val('SELECT COUNT(*) FROM users WHERE is_superadmin = 1 AND is_active = 1 AND id <> ?', [$exceptId], mdb());
}

if (is_post()) {
    $action = post('action');
    if ($action === 'details') {
        $name = clean_text((string) post('full_name'), 150);
        $email = clean_text((string) post('email'), 150);
        $active = post('is_active') ? 1 : 0;
        $super = post('is_superadmin') ? 1 : 0;
        if ($name === '' || !v_email($email)) {
            flash('error', 'Enter a name and a valid email.');
        } elseif ($self && (!$active || !$super)) {
            flash('error', 'You cannot disable yourself or remove your own Super Admin rights.');
        } elseif ((int) $u['is_superadmin'] && (!$super || !$active) && other_superadmins((int) $u['id']) < 1) {
            flash('error', 'At least one active Super Admin must remain.');
        } else {
            update('users', ['full_name' => $name, 'email' => $email, 'is_active' => $active, 'is_superadmin' => $super, 'updated_at' => now()], 'id = ?', [$id], mdb());
            master_audit('user_updated', ['user' => $u['username'], 'active' => $active, 'superadmin' => $super]);
            flash('success', 'Saved.');
        }
    } elseif ($action === 'access') {
        $wanted = [];
        foreach ((array) ($_POST['grant'] ?? []) as $dbId => $roles) {
            foreach ((array) $roles as $role) {
                if (in_array($role, ROLES_ALL, true) && registry_by_id((int) $dbId)) {
                    $wanted[(int) $dbId . '|' . $role] = [(int) $dbId, $role];
                }
            }
        }
        $current = [];
        foreach (rows('SELECT database_id, role_code FROM user_access WHERE user_id = ?', [$id], mdb()) as $g) {
            $current[$g['database_id'] . '|' . $g['role_code']] = true;
        }
        $added = 0;
        $removed = 0;
        foreach ($wanted as $k => [$dbId, $role]) {
            if (!isset($current[$k])) {
                insert('user_access', ['user_id' => $id, 'database_id' => $dbId, 'role_code' => $role, 'granted_by' => $me['id'], 'granted_at' => now()], mdb());
                $added++;
            }
        }
        foreach (array_keys($current) as $k) {
            if (!isset($wanted[$k])) {
                [$dbId, $role] = explode('|', $k);
                q('DELETE FROM user_access WHERE user_id = ? AND database_id = ? AND role_code = ?', [$id, (int) $dbId, $role], mdb());
                $removed++;
            }
        }
        master_audit('access_changed', ['user' => $u['username'], 'added' => $added, 'removed' => $removed, 'now' => array_keys($wanted)]);
        flash('success', 'Access saved: ' . $added . ' added, ' . $removed . ' removed.');
    } elseif ($action === 'reset_password') {
        $pw = random_from_alphabet(4, 'ABCDEFGHJKLMNPQRSTUVWXYZ') . '-' . random_from_alphabet(4, 'abcdefghjkmnpqrstuvwxyz') . '-' . random_int(1000, 9999);
        update('users', ['password_hash' => staff_password_hash($pw), 'must_change_password' => 1, 'failed_logins' => 0, 'locked_until' => null, 'updated_at' => now()], 'id = ?', [$id], mdb());
        $_SESSION['new_password'] = ['user' => $u['username'], 'password' => $pw];
        master_audit('password_reset', ['user' => $u['username']]);
    } elseif ($action === 'reset_2fa') {
        q('DELETE FROM user_2fa WHERE user_id = ?', [$id], mdb());
        master_audit('2fa_reset', ['user' => $u['username']]);
        flash('success', 'Two-factor sign-in was reset. The user will set it up again at the next sign-in.');
    } elseif ($action === 'unlock') {
        update('users', ['failed_logins' => 0, 'locked_until' => null], 'id = ?', [$id], mdb());
        master_audit('user_unlocked', ['user' => $u['username']]);
        flash('success', 'The account is unlocked.');
    }
    redirect('superadmin/user_edit.php', ['id' => $id]);
}

$dbs = registry_all();
$have = [];
foreach (rows('SELECT database_id, role_code FROM user_access WHERE user_id = ?', [$id], mdb()) as $g) {
    $have[$g['database_id']][$g['role_code']] = true;
}
$has2fa = (bool) val('SELECT 1 FROM user_2fa WHERE user_id = ?', [$id], mdb());
$isHolder = (bool) val('SELECT 1 FROM key_holders WHERE user_id = ?', [$id], mdb());
$newpw = $_SESSION['new_password'] ?? null;
unset($_SESSION['new_password']);

staff_header($u['full_name'], '<a class="btn btn-light" href="' . e(url('superadmin/users.php')) . '">All users</a>', ['wide' => true, 'sub' => e($u['username'])]);
echo superadmin_tabs('users');
if ($newpw && $newpw['user'] === $u['username']): ?>
  <div class="alert alert-warn">Temporary password for <strong><?= e($newpw['user']) ?></strong>: <span class="mono" id="tmppw"><?= e($newpw['password']) ?></span>
    <button type="button" class="btn btn-sm btn-light" data-copy="tmppw">Copy</button>
    <div class="small">Shown only once. Give it to the user in person. They must change it at first sign-in.</div></div>
<?php endif; ?>
<div class="grid grid-2">
  <div class="card">
    <h2>Details</h2>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="details"><input type="hidden" name="id" value="<?= (int) $id ?>">
      <div class="field"><label>Full name</label><input type="text" name="full_name" value="<?= e($u['full_name']) ?>" required></div>
      <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($u['email']) ?>"></div>
      <label class="check"><input type="checkbox" name="is_active" value="1"<?= checked((int) $u['is_active']) ?>> Account active</label>
      <label class="check"><input type="checkbox" name="is_superadmin" value="1"<?= checked((int) $u['is_superadmin']) ?>> Super Admin</label>
      <div class="form-actions"><button class="btn">Save details</button></div>
    </form>
  </div>
  <div class="card">
    <h2>Security</h2>
    <dl class="dl">
      <dt>Two-factor</dt><dd><?= $has2fa ? 'Set up' : 'Not set up yet' ?></dd>
      <dt>Election key</dt><dd><?= $isHolder ? 'Passphrase set' : 'None' ?></dd>
      <dt>Last sign-in</dt><dd><?= e(fmt_date($u['last_login_at'], true) ?: 'Never') ?></dd>
      <dt>Locked</dt><dd><?= $u['locked_until'] && strtotime($u['locked_until']) > time() ? 'Until ' . e(fmt_date($u['locked_until'], true)) : 'No' ?></dd>
    </dl>
    <div class="btn-row mt">
      <form method="post" data-confirm="Create a new temporary password for this user?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>"><input type="hidden" name="action" value="reset_password"><button class="btn btn-light btn-sm">Reset password</button></form>
      <?php if ($has2fa): ?><form method="post" data-confirm="Reset two-factor sign-in? The user sets it up again at next sign-in."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>"><input type="hidden" name="action" value="reset_2fa"><button class="btn btn-light btn-sm">Reset two-factor</button></form><?php endif; ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>"><input type="hidden" name="action" value="unlock"><button class="btn btn-light btn-sm">Unlock</button></form>
    </div>
  </div>
</div>

<div class="card">
  <h2>Database access and roles</h2>
  <p class="small muted">Tick the roles this user holds in each database. A user can hold several roles in one database and different roles in other databases.</p>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="access"><input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="table-wrap"><table class="table stack-sm">
      <thead><tr><th>Database</th><?php foreach (role_labels() as $label): ?><th><?= e($label) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach ($dbs as $d): ?>
        <tr>
          <td data-label="Database"><strong><?= e($d['label']) ?></strong><div class="small muted"><?= e($d['code']) ?><?= (int) $d['is_active'] ? '' : ', switched off' ?></div></td>
          <?php foreach (role_labels() as $code => $label): ?>
            <td data-label="<?= e($label) ?>"><label class="check"><input type="checkbox" name="grant[<?= (int) $d['id'] ?>][]" value="<?= e($code) ?>"<?= checked(isset($have[$d['id']][$code])) ?>><span class="sr-only"><?= e($label) ?> in <?= e($d['label']) ?></span></label></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <div class="alert alert-info small mt">Keep duties apart: a System Administrator should not also be on the Election Committee, and a Kiosk Officer should not be an ElecCom key holder.</div>
    <div class="form-actions"><button class="btn">Save access</button></div>
  </form>
</div>
<?php
staff_footer();
