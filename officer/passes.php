<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(array_merge(ROLES_OFFICER, ROLES_ELECOM));

if (is_post() && post('action') === 'cancel') {
    $p = row("SELECT p.* FROM kiosk_passes p JOIN elections e ON e.id = p.election_id WHERE p.id = ? AND e.coop_id = ? AND p.status IN ('issued', 'in_use')", [post_int('pass_id'), coop_id()]);
    if ($p) {
        update('kiosk_passes', ['status' => 'cancelled'], 'id = ?', [$p['id']]);
        audit('kiosk_pass_cancelled', ['was' => $p['status']], ['election_id' => (int) $p['election_id'], 'member_id' => (int) $p['member_id']]);
        flash('success', 'Pass cancelled. You can issue a new one from the kiosk desk.');
    }
    redirect('officer/passes.php');
}

q("UPDATE kiosk_passes SET status = 'expired' WHERE status = 'issued' AND expires_at < ?", [now()]);
$list = rows("SELECT p.*, m.member_no, m.last_name, m.first_name, m.middle_name, m.suffix, k.name AS kiosk_name FROM kiosk_passes p JOIN members m ON m.id = p.member_id JOIN elections e ON e.id = p.election_id LEFT JOIN kiosks k ON k.id = p.kiosk_id WHERE e.coop_id = ? AND (p.issued_at >= ? OR p.status IN ('issued', 'in_use')) ORDER BY p.id DESC", [coop_id(), today() . ' 00:00:00']);
$labels = ['issued' => 'Waiting at kiosk', 'in_use' => 'Voting now', 'used' => 'Voted', 'expired' => 'Expired', 'cancelled' => 'Cancelled'];

staff_header('Kiosk passes today', '<a class="btn" href="' . e(url('officer/verify.php')) . '">Kiosk desk</a>', ['wide' => true]);
?>
<div class="card">
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>Issued</th><th>Member</th><th>Status</th><th>Kiosk</th><th>Assisted</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $p): ?>
      <tr>
        <td data-label="Issued" class="nowrap"><?= e($p['issued_at'] ? date('g:i A', strtotime($p['issued_at'])) : '') ?></td>
        <td data-label="Member"><strong><?= e(member_name($p)) ?></strong><div class="small mono muted"><?= e($p['member_no']) ?></div></td>
        <td data-label="Status"><?= $p['status'] === 'used' ? '<span class="text-ok">Voted</span>' : e($labels[$p['status']] ?? $p['status']) ?></td>
        <td data-label="Kiosk"><?= e((string) $p['kiosk_name']) ?></td>
        <td data-label="Assisted"><?= (int) $p['assisted'] ? 'Yes' : '' ?></td>
        <td class="actions">
          <?php if (in_array($p['status'], ['issued', 'in_use'], true)): ?>
            <form method="post" data-confirm="Cancel this pass?"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="pass_id" value="<?= (int) $p['id'] ?>"><button class="btn btn-sm btn-light">Cancel</button></form>
          <?php endif; ?>
          <?php if (in_array($p['status'], ['expired', 'cancelled'], true)): ?>
            <a class="btn btn-sm btn-light" href="<?= e(url('officer/verify.php', ['q' => $p['member_no'], 'member' => $p['member_id']])) ?>">Re-issue</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="6" class="muted">No passes issued today.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php
staff_footer();
