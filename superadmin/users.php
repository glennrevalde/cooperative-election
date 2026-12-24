<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_tabs.php';
require_superadmin();

if (is_post() && post('action') === 'add') {
    $username = strtolower(clean_text((string) post('username'), 60));
    $name = clean_text((string) post('full_name'), 150);
    $email = clean_text((string) post('email'), 150);
    $pw = (string) ($_POST['password'] ?? '');
    $generated = false;
    if ($pw === '') {
        $pw = random_from_alphabet(4, 'ABCDEFGHJKLMNPQRSTUVWXYZ') . '-' . random_from_alphabet(4, 'abcdefghjkmnpqrstuvwxyz') . '-' . random_int(1000, 9999);
        $generated = true;
    }
    $err = [];
    if (!preg_match('/^[a-z0-9._-]{3,60}$/', $username)) {
        $err[] = 'Username: 3 to 60 letters, numbers, dot, dash or underscore.';
    } elseif (val('SELECT id FROM users WHERE username = ?', [$username], mdb())) {
        $err[] = 'That username is taken.';
    }
    if ($name === '') {
        $err[] = 'Enter the full name.';
    }
    if (!v_email($email)) {
        $err[] = 'The email address is not valid.';
    }
    if (!$generated && ($p = password_problems($pw))) {
        $err[] = 'The password needs ' . implode(', ', $p) . '.';
    }
    if ($err) {
        flash('error', implode(' ', $err));
        redirect('superadmin/users.php#add');
    }
    $id = insert('users', [
        'username' => $username, 'full_name' => $name, 'email' => $email, 'password_hash' => staff_password_hash($pw),
        'is_superadmin' => post('is_superadmin') ? 1 : 0, 'is_active' => 1, 'must_change_password' => 1,
        'created_by' => staff_user()['id'], 'created_at' => now(),
    ], mdb());
    master_audit('user_created', ['user' => $username, 'superadmin' => (bool) post('is_superadmin')]);
    $_SESSION['new_password'] = ['user' => $username, 'password' => $pw];
    flash('success', 'User ' . $username . ' was created. Now choose which databases and roles they can use.');
    redirect('superadmin/user_edit.php', ['id' => $id]);
}

$users = rows('SELECT u.*, f.user_id AS has2fa FROM users u LEFT JOIN user_2fa f ON f.user_id = u.id ORDER BY u.is_active DESC, u.full_name', [], mdb());
$grants = [];
foreach (rows('SELECT a.user_id, d.label, a.role_code FROM user_access a JOIN election_databases d ON d.id = a.database_id ORDER BY d.label', [], mdb()) as $g) {
    $grants[$g['user_id']][$g['label']][] = role_label($g['role_code']);
}

staff_header('Users', '<a class="btn" href="#add">Add user</a>', ['wide' => true]);
echo superadmin_tabs('users');
$q = mb_strtolower(get('q'));
?>
<div class="card">
  <form method="get" class="row mb-0"><input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Search name or username" class="inline-input"><button class="btn btn-light btn-sm">Search</button></form>
</div>
<div class="card">
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>Name</th><th>Username</th><th>Access</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u):
        if ($q !== '' && strpos(mb_strtolower($u['full_name'] . ' ' . $u['username']), $q) === false) { continue; }
        $locked = $u['locked_until'] && strtotime($u['locked_until']) > time();
        $status = !(int) $u['is_active'] ? '<span class="text-bad">Disabled</span>' : ($locked ? '<span class="text-warn">Locked</span>' : '<span class="text-ok">Active</span>');
        ?>
      <tr>
        <td data-label="Name"><strong><?= e($u['full_name']) ?></strong><?= (int) $u['is_superadmin'] ? '<div class="small muted">Super Admin</div>' : '' ?></td>
        <td data-label="Username" class="mono"><?= e($u['username']) ?></td>
        <td data-label="Access" class="small">
          <?php if (empty($grants[$u['id']])): ?><span class="muted">None</span><?php endif; ?>
          <?php foreach ($grants[$u['id']] ?? [] as $label => $roles): ?><div><?= e($label) ?>: <?= e(implode(', ', $roles)) ?></div><?php endforeach; ?>
        </td>
        <td data-label="Status"><?= $status ?><?= $u['has2fa'] ? '' : '<div class="small muted">2FA not set up</div>' ?></td>
        <td data-label="Last sign-in" class="small"><?= e(fmt_date($u['last_login_at'], true) ?: 'Never') ?></td>
        <td class="actions"><a class="btn btn-sm btn-light" href="<?= e(url('superadmin/user_edit.php', ['id' => $u['id']])) ?>">Edit and access</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<div class="card" id="add">
  <h2>Add user</h2>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div class="fields-3">
      <div class="field"><label for="full_name">Full name</label><input type="text" id="full_name" name="full_name" required></div>
      <div class="field"><label for="username">Username</label><input type="text" id="username" name="username" required></div>
      <div class="field"><label for="email">Email</label><input type="email" id="email" name="email"></div>
      <div class="field"><label for="password">Temporary password</label><input type="text" id="password" name="password" placeholder="Leave blank to generate one">
        <div class="help">The user must change it at first sign-in and set up two-factor sign-in.</div></div>
    </div>
    <label class="check"><input type="checkbox" name="is_superadmin" value="1"> Super Admin (manages databases, users and access)</label>
    <div class="form-actions"><button class="btn">Create user</button></div>
  </form>
</div>
<?php
staff_footer();
