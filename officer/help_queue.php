<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_staff(array_merge(ROLES_OFFICER, ROLES_ELECOM));

if (is_post() && post('action') === 'resolve') {
    q('UPDATE kiosk_help h JOIN kiosks k ON k.id = h.kiosk_id SET h.resolved_at = ?, h.resolved_by = ? WHERE h.id = ? AND k.coop_id = ?', [now(), $u['id'], post_int('help_id'), coop_id()]);
    redirect('officer/help_queue.php');
}
$open = rows('SELECT h.*, k.name AS kiosk_name, k.location FROM kiosk_help h JOIN kiosks k ON k.id = h.kiosk_id WHERE k.coop_id = ? AND h.resolved_at IS NULL ORDER BY h.id', [coop_id()]);
$done = rows('SELECT h.*, k.name AS kiosk_name FROM kiosk_help h JOIN kiosks k ON k.id = h.kiosk_id WHERE k.coop_id = ? AND h.resolved_at IS NOT NULL AND h.requested_at >= ? ORDER BY h.id DESC LIMIT 20', [coop_id(), today() . ' 00:00:00']);

staff_header('Help requests', '<a class="btn btn-light" href="' . e(url('officer/verify.php')) . '">Kiosk desk</a>', ['sub' => 'The voter\'s screen is blurred while waiting. Help without looking at the choices.']);
?>
<div class="card" data-help-poll="<?= e(url('officer/help_api.php')) ?>" data-reload="1">
  <?php if (!$open): ?><p class="muted mb-0">No one is waiting for help.</p><?php endif; ?>
  <?php foreach ($open as $h): ?>
    <div class="row-between fieldset">
      <span><strong><?= e($h['kiosk_name']) ?></strong> <span class="muted"><?= e($h['location']) ?></span><br><span class="small">Waiting since <?= e(date('g:i:s A', strtotime($h['requested_at']))) ?></span></span>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="resolve"><input type="hidden" name="help_id" value="<?= (int) $h['id'] ?>"><button class="btn">Helped</button></form>
    </div>
  <?php endforeach; ?>
</div>
<div class="card"><h2>Earlier today</h2>
  <?php foreach ($done as $h): ?><div class="small"><?= e($h['kiosk_name']) ?>: <?= e(date('g:i A', strtotime($h['requested_at']))) ?> to <?= e(date('g:i A', strtotime($h['resolved_at']))) ?></div><?php endforeach; ?>
  <?php if (!$done): ?><p class="muted mb-0">None.</p><?php endif; ?>
</div>
<script src="<?= e(asset('js/officer.js')) ?>" defer></script>
<?php
staff_footer();
