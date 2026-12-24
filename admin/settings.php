<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_ADMIN);

if (is_post()) {
    $section = post('section');
    if ($section === 'messaging') {
        foreach (['sms_url', 'sms_method', 'sms_params', 'sms_sender', 'smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user', 'mail_from', 'mail_from_name'] as $k) {
            setting_set($k, clean_text((string) post($k), 500));
        }
        foreach (['sms_api_key', 'smtp_pass'] as $k) {
            if ((string) ($_POST[$k] ?? '') !== '') {
                setting_set_secret($k, (string) $_POST[$k]);
            }
        }
        audit('config_change', ['what' => 'messaging settings']);
        flash('success', 'Messaging settings saved.');
    } elseif ($section === 'test') {
        $to = clean_text((string) post('to'), 150);
        $res = strpos($to, '@') !== false ? mail_send($to, 'Test message', 'This is a test from the Cooperative Election System.') : sms_send(normalize_mobile($to), 'Test message from the Cooperative Election System.');
        flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Test message sent' . (is_production() ? '.' : ' (development mode: written to storage/logs).') : $res['error']);
    } elseif ($section === 'kiosk') {
        setting_set('kiosk_warn_seconds', (string) max(30, post_int('kiosk_warn_seconds', 90)));
        setting_set('kiosk_timeout_seconds', (string) max(60, post_int('kiosk_timeout_seconds', 120)));
        setting_set('kiosk_pass_minutes', (string) max(2, post_int('kiosk_pass_minutes', 10)));
        setting_set('otp_minutes', (string) max(2, min(15, post_int('otp_minutes', 5))));
        setting_set('staff_idle_minutes', (string) max(5, min(240, post_int('staff_idle_minutes', 30))));
        audit('config_change', ['what' => 'timing settings']);
        flash('success', 'Saved.');
    } elseif ($section === 'languages') {
        $codes = array_filter(array_map(fn($c) => preg_replace('/[^a-z]/', '', strtolower(trim($c))), explode(',', (string) post('languages'))));
        setting_set('languages', implode(',', $codes ?: ['en']));
        setting_set('language_names', clean_text((string) post('language_names'), 500));
        audit('config_change', ['what' => 'languages', 'languages' => $codes]);
        flash('success', 'Languages saved.');
    }
    redirect('admin/settings.php');
}

$s = settings_all();
staff_header('Setup', '', ['wide' => true]);
?>
<div class="grid grid-4">
  <a class="card tight" href="<?= e(url('admin/cooperative.php')) ?>"><h3>Cooperative profile</h3><p class="small muted mb-0">Name, logo, colors, ElecCom contact, privacy notice</p></a>
  <a class="card tight" href="<?= e(url('admin/kiosks.php')) ?>"><h3>Kiosks</h3><p class="small muted mb-0">Register kiosk devices</p></a>
  <a class="card tight" href="<?= e(url('admin/translations.php')) ?>"><h3>Translations</h3><p class="small muted mb-0">Member text in other languages</p></a>
  <a class="card tight" href="<?= e(url('admin/backups.php')) ?>"><h3>Backups</h3><p class="small muted mb-0">Encrypted database backups</p></a>
</div>

<div class="grid grid-2 mt-lg">
  <form method="post" class="card" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="section" value="messaging">
    <h2>SMS gateway</h2>
    <div class="field"><label>API URL</label><input type="text" name="sms_url" value="<?= e($s['sms_url']) ?>" placeholder="https://api.provider.example/v4/messages"></div>
    <div class="fields-2">
      <div class="field"><label>Method</label><select name="sms_method"><option value="POST"<?= selected('POST', $s['sms_method']) ?>>POST</option><option value="GET"<?= selected('GET', $s['sms_method']) ?>>GET</option></select></div>
      <div class="field"><label>Sender name</label><input type="text" name="sms_sender" value="<?= e($s['sms_sender']) ?>"></div>
    </div>
    <div class="field"><label>Parameters</label><input type="text" name="sms_params" value="<?= e($s['sms_params']) ?>"><div class="help">Use {key} {to} {message} {sender}. Numbers are sent as 639XXXXXXXXX.</div></div>
    <div class="field"><label>API key</label><input type="password" name="sms_api_key" placeholder="<?= $s['sms_api_key'] !== '' ? 'Saved. Type to replace.' : '' ?>"></div>
    <h2 class="mt-lg">Email (SMTP)</h2>
    <div class="fields-3">
      <div class="field"><label>Server</label><input type="text" name="smtp_host" value="<?= e($s['smtp_host']) ?>"></div>
      <div class="field"><label>Port</label><input type="text" name="smtp_port" value="<?= e($s['smtp_port']) ?>"></div>
      <div class="field"><label>Security</label><select name="smtp_secure"><option value="tls"<?= selected('tls', $s['smtp_secure']) ?>>STARTTLS</option><option value="ssl"<?= selected('ssl', $s['smtp_secure']) ?>>SSL</option><option value="none"<?= selected('none', $s['smtp_secure']) ?>>None</option></select></div>
      <div class="field"><label>Username</label><input type="text" name="smtp_user" value="<?= e($s['smtp_user']) ?>"></div>
      <div class="field"><label>Password</label><input type="password" name="smtp_pass" placeholder="<?= $s['smtp_pass'] !== '' ? 'Saved. Type to replace.' : '' ?>"></div>
      <div class="field"><label>From address</label><input type="email" name="mail_from" value="<?= e($s['mail_from']) ?>"></div>
    </div>
    <div class="field"><label>From name</label><input type="text" name="mail_from_name" value="<?= e($s['mail_from_name']) ?>"></div>
    <button class="btn">Save messaging</button>
  </form>
  <div>
    <form method="post" class="card">
      <?= csrf_field() ?><input type="hidden" name="section" value="test">
      <h2>Send a test</h2>
      <div class="field"><label>Mobile number or email</label><input type="text" name="to" required></div>
      <button class="btn btn-light">Send test</button>
      <?php if (!is_production()): ?><p class="small muted mt mb-0">Development mode: messages are written to storage/logs/sms.log and mail.log instead of being sent.</p><?php endif; ?>
    </form>
    <form method="post" class="card">
      <?= csrf_field() ?><input type="hidden" name="section" value="kiosk">
      <h2>Timing</h2>
      <div class="fields-2">
        <div class="field"><label>Kiosk warning after (seconds idle)</label><input type="number" name="kiosk_warn_seconds" value="<?= e($s['kiosk_warn_seconds']) ?>"></div>
        <div class="field"><label>Kiosk ends session after (seconds idle)</label><input type="number" name="kiosk_timeout_seconds" value="<?= e($s['kiosk_timeout_seconds']) ?>"></div>
        <div class="field"><label>Kiosk pass valid for (minutes)</label><input type="number" name="kiosk_pass_minutes" value="<?= e($s['kiosk_pass_minutes']) ?>"></div>
        <div class="field"><label>One-time code valid for (minutes)</label><input type="number" name="otp_minutes" value="<?= e($s['otp_minutes']) ?>"></div>
        <div class="field"><label>Staff signed out after (minutes idle)</label><input type="number" name="staff_idle_minutes" value="<?= e($s['staff_idle_minutes']) ?>"></div>
      </div>
      <button class="btn">Save timing</button>
    </form>
    <form method="post" class="card">
      <?= csrf_field() ?><input type="hidden" name="section" value="languages">
      <h2>Languages</h2>
      <div class="field"><label>Languages offered to members (codes)</label><input type="text" name="languages" value="<?= e($s['languages']) ?>"><div class="help">For example: en,fil,ceb. English and Filipino are built in; add texts for others under Translations.</div></div>
      <div class="field"><label>Language names</label><input type="text" name="language_names" value="<?= e($s['language_names']) ?>"></div>
      <button class="btn">Save languages</button>
    </form>
  </div>
</div>
<?php
staff_footer();
