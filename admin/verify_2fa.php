<?php
require __DIR__ . '/../includes/bootstrap.php';

$p = staff_pending();
if (!$p) {
    flash('info', 'Please sign in again.');
    redirect('admin/login.php');
}
if (!staff_2fa_row($p['uid'])) {
    redirect('admin/setup_2fa.php');
}

$error = '';
if (is_post()) {
    if (staff_verify_totp($p['uid'], (string) post('code'))) {
        staff_finish_login($p['uid']);
        $next = $_SESSION['after_login'] ?? '';
        unset($_SESSION['after_login']);
        if (is_superadmin() && empty($_SESSION['db_id'])) {
            redirect('superadmin/index.php');
        }
        if (empty($_SESSION['db_id'])) {
            redirect('admin/select_db.php');
        }
        if ($next && strpos($next, '/admin/login') === false) {
            header('Location: ' . $next);
            exit;
        }
        redirect('admin/dashboard.php');
    }
    $_SESSION['auth_pending']['tries'] = ($p['tries'] ?? 0) + 1;
    if ($_SESSION['auth_pending']['tries'] >= 5) {
        unset($_SESSION['auth_pending']);
        master_audit('login_2fa_failed', ['user_id' => $p['uid']]);
        flash('error', 'Too many wrong codes. Sign in again.');
        redirect('admin/login.php');
    }
    $error = 'The code is not correct. Use the newest 6-digit code from your authenticator app.';
}

auth_header('Two-factor check');
if ($error) {
    echo '<div class="alert alert-error">' . e($error) . '</div>';
}
?>
<p>Open your authenticator app and enter the 6-digit code for this account.</p>
<form method="post" autocomplete="off">
  <?= csrf_field() ?>
  <div class="field">
    <label for="code">Code</label>
    <input type="text" id="code" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" required autofocus>
  </div>
  <button class="btn btn-block btn-lg" type="submit">Verify</button>
</form>
<p class="mt small"><a href="<?= e(url('admin/login.php')) ?>">Start over</a></p>
<?php
auth_footer();
