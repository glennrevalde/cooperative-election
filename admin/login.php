<?php
require __DIR__ . '/../includes/bootstrap.php';

if (staff_user()) {
    redirect(is_superadmin() && !db_current() ? 'superadmin/index.php' : 'admin/dashboard.php');
}

$error = '';
if (is_post()) {
    $username = clean_text((string) post('username'), 60);
    $res = staff_attempt_login($username, (string) ($_POST['password'] ?? ''));
    switch ($res['status']) {
        case 'ok':
            staff_finish_login((int) $res['user']['id']);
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
            break;
        case 'locked':
            $error = 'This account is locked after too many wrong attempts. Try again after ' . date('g:i A', strtotime($res['until'])) . '.';
            break;
        case 'ip_blocked':
            $error = 'Too many failed sign-ins from this device. Wait 15 minutes and try again.';
            break;
        case 'inactive':
            $error = 'This account is disabled. Contact the Super Admin.';
            break;
        default:
            $error = 'The username or password is not correct.';
    }
}

auth_header('Staff sign in');
if ($error) {
    echo '<div class="alert alert-error">' . e($error) . '</div>';
}
?>
<form method="post" autocomplete="off">
  <?= csrf_field() ?>
  <div class="field">
    <label for="username">Username</label>
    <input type="text" id="username" name="username" required autofocus value="<?= e(post('username')) ?>">
  </div>
  <div class="field">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required>
  </div>
  <button class="btn btn-block btn-lg" type="submit">Sign in</button>
</form>
<p class="muted small mt">Members who want to vote should use the <a href="<?= e(url('vote/index.php')) ?>">voting page</a>.</p>
<?php
auth_footer();
