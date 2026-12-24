<?php
require __DIR__ . '/../includes/bootstrap.php';

$p = staff_pending();
if (!$p) {
    flash('info', 'Please sign in again.');
    redirect('admin/login.php');
}
if (staff_2fa_row($p['uid'])) {
    redirect('admin/verify_2fa.php');
}
$user = row('SELECT * FROM users WHERE id = ?', [$p['uid']], mdb());
if (empty($_SESSION['pending_totp'])) {
    $_SESSION['pending_totp'] = totp_new_secret();
}
$secret = $_SESSION['pending_totp'];

$error = '';
if (is_post()) {
    $step = totp_verify($secret, (string) post('code'));
    if ($step) {
        q('INSERT INTO user_2fa (user_id, secret_enc, enabled_at, last_used_step) VALUES (?, ?, ?, ?)', [$p['uid'], secret_encrypt($secret), now(), $step], mdb());
        unset($_SESSION['pending_totp']);
        staff_finish_login($p['uid']);
        master_audit('2fa_enabled', []);
        flash('success', 'Two-factor sign-in is now on for your account.');
        if (is_superadmin() && empty($_SESSION['db_id'])) {
            redirect('superadmin/index.php');
        }
        redirect(empty($_SESSION['db_id']) ? 'admin/select_db.php' : 'admin/dashboard.php');
    }
    $error = 'The code did not match. Check that the time on your phone is correct and try the newest code.';
}

$uri = totp_uri('Coop Election', $user['username'], $secret);
auth_header('Set up two-factor sign-in');
if ($error) {
    echo '<div class="alert alert-error">' . e($error) . '</div>';
}
?>
<p>Every staff account needs a second step at sign-in. Install Google Authenticator, Microsoft Authenticator or a similar app on your phone, then scan this code.</p>
<div class="qr" data-qr="<?= e($uri) ?>" aria-label="QR code for the authenticator app"></div>
<p class="small muted mt">Cannot scan? Add the account by hand with this key:</p>
<p class="code-big small break"><?= e(implode(' ', str_split($secret, 4))) ?></p>
<form method="post" autocomplete="off" class="mt">
  <?= csrf_field() ?>
  <div class="field">
    <label for="code">Enter the 6-digit code from the app</label>
    <input type="text" id="code" name="code" inputmode="numeric" maxlength="7" required>
  </div>
  <button class="btn btn-block btn-lg" type="submit">Turn on and continue</button>
</form>
<script src="<?= e(asset('vendor/qrcode.js')) ?>" defer></script>
<?php
auth_footer();
