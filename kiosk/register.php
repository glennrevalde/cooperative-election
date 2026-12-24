<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_kiosk.php';

if (kiosk_current() && !get('again')) {
    redirect('kiosk/index.php');
}
$error = '';
$reg = null;
if (is_post()) {
    $reg = registry_by_code((string) post('db'));
    $code = normalize_code((string) post('code'));
    if ($reg && (int) $reg['is_active']) {
        db_use($reg);
        $k = row('SELECT * FROM kiosks WHERE reg_code_hash = ? AND reg_expires_at > ? AND is_active = 1', [hash('sha256', 'kreg|' . $code), now()]);
        if ($k) {
            $key = bin2hex(random_bytes(32));
            update('kiosks', ['device_key_hash' => hash('sha256', $key), 'reg_code_hash' => null, 'reg_expires_at' => null, 'registered_at' => now(), 'last_seen_at' => now()], 'id = ?', [$k['id']]);
            audit('config_change', ['what' => 'kiosk registered on a device', 'kiosk' => $k['name']]);
            kiosk_cookie_set($reg['code'], (int) $k['id'], $key);
            redirect('kiosk/index.php');
        }
    }
    $error = 'The database code or registration code is not valid, or the code expired.';
}

render_head('Register this kiosk', 'plain-body');
?>
<main class="auth-card">
  <div class="card">
    <h1 class="h-title">Register this kiosk</h1>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <p>The System Administrator creates the kiosk under Setup > Kiosks and gets a registration code that works for 30 minutes. Enter it here on the kiosk device.</p>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <div class="field"><label for="db">Database code</label><input type="text" id="db" name="db" required value="<?= e(post('db', get('db', registry_default()['code'] ?? ''))) ?>"></div>
      <div class="field"><label for="code">Registration code</label><input type="text" id="code" name="code" required autofocus></div>
      <button class="btn btn-lg btn-block">Register</button>
    </form>
  </div>
</main>
</body></html>
