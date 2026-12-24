<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_ADMIN);
$newCode = null;

if (is_post()) {
    $action = post('action');
    $k = post_int('kiosk_id') ? row('SELECT * FROM kiosks WHERE id = ? AND coop_id = ?', [post_int('kiosk_id'), coop_id()]) : null;
    if ($action === 'add') {
        $name = clean_text((string) post('name'), 100);
        if ($name === '') {
            flash('error', 'Enter a kiosk name.');
        } else {
            insert('kiosks', ['coop_id' => coop_id(), 'name' => $name, 'location' => clean_text((string) post('location'), 150), 'is_active' => 1, 'created_at' => now()]);
            audit('config_change', ['what' => 'kiosk added', 'kiosk' => $name]);
            flash('success', 'Kiosk added. Create a registration code and enter it on the kiosk device.');
        }
    } elseif ($k && $action === 'code') {
        $code = random_from_alphabet(8, CODE_ALPHABET);
        update('kiosks', ['reg_code_hash' => hash('sha256', 'kreg|' . $code), 'reg_expires_at' => date('Y-m-d H:i:s', time() + 1800)], 'id = ?', [$k['id']]);
        audit('config_change', ['what' => 'kiosk registration code created', 'kiosk' => $k['name']]);
        $newCode = ['kiosk' => $k['name'], 'code' => $code];
    } elseif ($k && $action === 'toggle') {
        update('kiosks', ['is_active' => (int) $k['is_active'] ? 0 : 1], 'id = ?', [$k['id']]);
        audit('config_change', ['what' => (int) $k['is_active'] ? 'kiosk disabled' : 'kiosk enabled', 'kiosk' => $k['name']]);
        flash('success', 'Saved.');
    } elseif ($k && $action === 'unregister') {
        update('kiosks', ['device_key_hash' => null, 'registered_at' => null], 'id = ?', [$k['id']]);
        audit('config_change', ['what' => 'kiosk device unregistered', 'kiosk' => $k['name']]);
        flash('success', 'The device was unregistered. It must be registered again before it can be used.');
    }
    if (!$newCode) {
        redirect('admin/kiosks.php');
    }
}

$kiosks = rows('SELECT * FROM kiosks WHERE coop_id = ? ORDER BY name', [coop_id()]);
staff_header('Kiosks', '<a class="btn btn-light" href="' . e(url('admin/settings.php')) . '">Back to setup</a>', ['wide' => true]);
if ($newCode): ?>
  <div class="alert alert-warn">Registration code for <strong><?= e($newCode['kiosk']) ?></strong>: <span class="mono code-inline"><?= e(group_code($newCode['code'])) ?></span>. Valid for 30 minutes. On the kiosk device open <span class="mono"><?= e(url('kiosk/register.php', ['db' => db_current()['code']])) ?></span> and enter it.</div>
<?php endif; ?>
<div class="card">
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>Kiosk</th><th>Location</th><th>Device</th><th>Last seen</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($kiosks as $k): $online = $k['last_seen_at'] && strtotime($k['last_seen_at']) > time() - 90; ?>
      <tr>
        <td data-label="Kiosk"><strong><?= e($k['name']) ?></strong></td>
        <td data-label="Location"><?= e($k['location']) ?></td>
        <td data-label="Device"><?= $k['registered_at'] ? 'Registered ' . e(fmt_date($k['registered_at'])) : '<span class="muted">Not registered</span>' ?></td>
        <td data-label="Last seen"><?= $online ? '<span class="text-ok">Online</span>' : e(fmt_date($k['last_seen_at'], true) ?: 'Never') ?></td>
        <td data-label="Status"><?= (int) $k['is_active'] ? 'Enabled' : '<span class="text-bad">Disabled</span>' ?></td>
        <td class="actions">
          <form method="post"><?= csrf_field() ?><input type="hidden" name="kiosk_id" value="<?= (int) $k['id'] ?>"><input type="hidden" name="action" value="code"><button class="btn btn-sm">Registration code</button></form>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="kiosk_id" value="<?= (int) $k['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-sm btn-light"><?= (int) $k['is_active'] ? 'Disable' : 'Enable' ?></button></form>
          <?php if ($k['registered_at']): ?><form method="post" data-confirm="Unregister this device?"><?= csrf_field() ?><input type="hidden" name="kiosk_id" value="<?= (int) $k['id'] ?>"><input type="hidden" name="action" value="unregister"><button class="btn btn-sm btn-light">Unregister</button></form><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$kiosks): ?><tr><td colspan="6" class="muted">No kiosks yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<div class="grid grid-2">
  <form method="post" class="card">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <h2>Add kiosk</h2>
    <div class="fields-2"><div class="field"><label>Name</label><input type="text" name="name" required placeholder="Kiosk 1"></div><div class="field"><label>Location</label><input type="text" name="location" placeholder="Ground floor, near the entrance"></div></div>
    <button class="btn">Add kiosk</button>
  </form>
  <div class="card">
    <h2>Setting up a kiosk</h2>
    <ul class="small">
      <li>Touchscreen of at least 15 inches, Chrome in kiosk mode: <span class="mono">chrome --kiosk <?= e(url('kiosk/index.php')) ?></span></li>
      <li>Place kiosks on the ground floor near the entrance, with a priority lane for seniors, PWDs and pregnant members.</li>
      <li>Use privacy screens so nobody else can see the display. Headphones for the read-aloud option.</li>
      <li>Optional: a 58 mm or 80 mm thermal printer set as the default printer for tracking slips.</li>
    </ul>
  </div>
</div>
<?php
staff_footer();
