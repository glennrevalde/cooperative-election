<?php
require __DIR__ . '/../includes/bootstrap.php';
staff_check_session();
$u = staff_user();
$isElecom = (bool) val('SELECT 1 FROM user_access WHERE user_id = ? AND role_code IN (?, ?) LIMIT 1', [$u['id'], ROLE_CHAIR, ROLE_ELECOM], mdb());
if (!$isElecom) {
    abort(403, 'Only Election Committee members hold key shares.');
}
$holder = row('SELECT * FROM key_holders WHERE user_id = ?', [$u['id']], mdb());

if (is_post()) {
    $new = (string) ($_POST['new'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');
    $mode = post('mode');
    if (mb_strlen($new) < 12) {
        flash('error', 'Use a passphrase of at least 12 characters. A short sentence works well.');
    } elseif ($new !== $confirm) {
        flash('error', 'The passphrases do not match.');
    } elseif ($holder && $mode === 'change') {
        $kp = keyholder_open($holder, (string) ($_POST['old'] ?? ''));
        if (!$kp) {
            flash('error', 'The current passphrase is not correct.');
        } else {
            $salt = random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $key = passphrase_key($new, $salt);
            $enc = sodium_crypto_secretbox(sodium_crypto_box_secretkey($kp), $nonce, $key);
            update('key_holders', ['secret_enc' => base64_encode($enc), 'salt' => base64_encode($salt), 'nonce' => base64_encode($nonce), 'updated_at' => now()], 'user_id = ?', [$u['id']], mdb());
            sodium_memzero($kp);
            sodium_memzero($key);
            master_audit('key_passphrase_changed', []);
            flash('success', 'Your key passphrase was changed. Your existing key shares still work.');
            redirect('admin/profile.php');
        }
    } else {
        $k = keyholder_create($new);
        q('INSERT INTO key_holders (user_id, public_key, secret_enc, salt, nonce, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE public_key = VALUES(public_key), secret_enc = VALUES(secret_enc), salt = VALUES(salt), nonce = VALUES(nonce), updated_at = VALUES(updated_at)', [$u['id'], $k['public_key'], $k['secret_enc'], $k['salt'], $k['nonce'], now(), now()], mdb());
        master_audit($holder ? 'key_replaced' : 'key_created', []);
        flash('success', $holder ? 'A new key was created. Shares from ballots locked before today can no longer be opened with your key.' : 'Your key passphrase is set. Keep it safe; nobody can recover it.');
        redirect('admin/profile.php');
    }
    redirect('admin/keyholder.php');
}

staff_header('Election key passphrase');
?>
<div class="grid grid-2">
  <div class="card">
    <h2>What this is for</h2>
    <p>When the ballot is locked, the system creates the election key and splits it into shares, one for each key holder. Votes can only be counted when enough key holders (normally 2 of 3) enter their passphrases at the canvass.</p>
    <p><strong>Nobody can recover a forgotten passphrase.</strong> Write it down and keep it sealed in a safe place until the election is over.</p>
  </div>
  <div class="card">
    <?php if ($holder): ?>
      <h2>Change passphrase</h2>
      <p class="muted">Keeps your key and your existing shares.</p>
      <form method="post" autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="mode" value="change">
        <div class="field"><label for="old">Current passphrase</label><input type="password" id="old" name="old" required></div>
        <div class="field"><label for="new">New passphrase</label><input type="password" id="new" name="new" required minlength="12"></div>
        <div class="field"><label for="confirm">Repeat new passphrase</label><input type="password" id="confirm" name="confirm" required></div>
        <button class="btn">Change passphrase</button>
      </form>
      <hr>
      <h3>Forgot it?</h3>
      <p class="small muted">You can create a new key. Any ballot already locked with your old key cannot use your share; the other key holders must reach the threshold without you.</p>
      <form method="post" autocomplete="off" data-confirm="Create a brand-new key? Your share in already locked elections will stop working.">
        <?= csrf_field() ?><input type="hidden" name="mode" value="new">
        <div class="fields-2">
          <div class="field"><label for="new2">New passphrase</label><input type="password" id="new2" name="new" required minlength="12"></div>
          <div class="field"><label for="confirm2">Repeat</label><input type="password" id="confirm2" name="confirm" required></div>
        </div>
        <button class="btn btn-danger">Create a new key</button>
      </form>
    <?php else: ?>
      <h2>Set your passphrase</h2>
      <form method="post" autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="mode" value="new">
        <div class="field"><label for="new">Passphrase</label><input type="password" id="new" name="new" required minlength="12">
          <div class="help">At least 12 characters. Different from your sign-in password.</div></div>
        <div class="field"><label for="confirm">Repeat passphrase</label><input type="password" id="confirm" name="confirm" required></div>
        <button class="btn">Save passphrase</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php
staff_footer();
