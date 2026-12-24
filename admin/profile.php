<?php
require __DIR__ . '/../includes/bootstrap.php';
staff_check_session();
$u = staff_user();
$me = row('SELECT * FROM users WHERE id = ?', [$u['id']], mdb());

if (is_post() && post('action') === 'password') {
    $current = (string) ($_POST['current'] ?? '');
    $new = (string) ($_POST['new'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');
    if (!password_verify($current, $me['password_hash'])) {
        flash('error', 'Your current password is not correct.');
    } elseif ($new !== $confirm) {
        flash('error', 'The new passwords do not match.');
    } elseif ($problems = password_problems($new)) {
        flash('error', 'The new password needs ' . implode(', ', $problems) . '.');
    } elseif (password_verify($new, $me['password_hash'])) {
        flash('error', 'Choose a password different from the current one.');
    } else {
        update('users', ['password_hash' => staff_password_hash($new), 'must_change_password' => 0, 'password_changed_at' => now(), 'updated_at' => now()], 'id = ?', [$u['id']], mdb());
        $_SESSION['user']['must_change'] = 0;
        master_audit('password_changed', []);
        flash('success', 'Your password was changed.');
        redirect(db_current() ? 'admin/dashboard.php' : (is_superadmin() ? 'superadmin/index.php' : 'admin/select_db.php'));
    }
    redirect('admin/profile.php');
}

$isElecom = (bool) val('SELECT 1 FROM user_access WHERE user_id = ? AND role_code IN (?, ?) LIMIT 1', [$u['id'], ROLE_CHAIR, ROLE_ELECOM], mdb());
$holder = row('SELECT * FROM key_holders WHERE user_id = ?', [$u['id']], mdb());
$access = rows('SELECT d.label, a.role_code FROM user_access a JOIN election_databases d ON d.id = a.database_id WHERE a.user_id = ? ORDER BY d.label', [$u['id']], mdb());

staff_header('My account');
?>
<div class="grid grid-2">
  <div class="card">
    <h2>Account</h2>
    <dl class="dl">
      <dt>Name</dt><dd><?= e($me['full_name']) ?></dd>
      <dt>Username</dt><dd><?= e($me['username']) ?></dd>
      <dt>Email</dt><dd><?= e($me['email'] ?: 'None') ?></dd>
      <dt>Last sign-in</dt><dd><?= e(fmt_date($me['last_login_at'], true)) ?></dd>
      <dt>Two-factor</dt><dd>On</dd>
    </dl>
    <h3 class="mt-lg">Access</h3>
    <?php if (!$access && !$me['is_superadmin']): ?>
      <p class="muted">No database access yet.</p>
    <?php else: ?>
      <ul>
        <?php if ($me['is_superadmin']): ?><li>Super Admin (all databases, users and access)</li><?php endif; ?>
        <?php foreach ($access as $a): ?><li><?= e($a['label']) ?>: <?= e(role_label($a['role_code'])) ?></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php if ($isElecom): ?>
      <h3 class="mt-lg">Election key passphrase</h3>
      <p><?= $holder ? 'Set on ' . e(fmt_date($holder['updated_at'] ?: $holder['created_at'])) . '.' : 'Not set yet. You need it to hold a key share and help count the votes.' ?></p>
      <a class="btn btn-light" href="<?= e(url('admin/keyholder.php')) ?>"><?= $holder ? 'Change key passphrase' : 'Set key passphrase' ?></a>
    <?php endif; ?>
  </div>
  <div class="card">
    <h2>Change password</h2>
    <?php if ($me['must_change_password']): ?><div class="alert alert-warn">Please set your own password before you continue.</div><?php endif; ?>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="password">
      <div class="field"><label for="current">Current password</label><input type="password" id="current" name="current" required></div>
      <div class="field"><label for="new">New password</label><input type="password" id="new" name="new" required minlength="10">
        <div class="help">At least 10 characters with upper and lower case letters and a number.</div></div>
      <div class="field"><label for="confirm">Repeat new password</label><input type="password" id="confirm" name="confirm" required></div>
      <button class="btn" type="submit">Save password</button>
    </form>
  </div>
</div>
<?php
staff_footer();
