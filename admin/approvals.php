<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_staff(ROLES_ELECOM);

if (is_post()) {
    $id = post_int('approval_id');
    if (post('action') === 'approve') {
        $res = approval_execute($id, (string) ($_POST['password'] ?? ''), (string) post('code'));
        flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Approved. The action was carried out.' : $res['error']);
    } elseif (post('action') === 'cancel') {
        approval_cancel($id);
        flash('success', 'Request cancelled.');
    }
    redirect('admin/approvals.php');
}

$pending = rows("SELECT a.*, e.title FROM election_approvals a JOIN elections e ON e.id = a.election_id WHERE e.coop_id = ? AND a.status = 'pending' ORDER BY a.id", [coop_id()]);
$recent = rows("SELECT a.*, e.title FROM election_approvals a JOIN elections e ON e.id = a.election_id WHERE e.coop_id = ? AND a.status <> 'pending' ORDER BY a.id DESC LIMIT 30", [coop_id()]);
$labels = election_actions();

staff_header('Approvals', '', ['sub' => 'Critical actions need two Election Committee members. One requests, the other approves here. The Chair must be one of them.']);
?>
<?php if (!$pending): ?><div class="card"><p class="mb-0 muted">Nothing is waiting for approval.</p></div><?php endif; ?>
<?php foreach ($pending as $a): $mine = (int) $a['requested_by'] === (int) $u['id']; ?>
  <div class="card">
    <div class="card-head"><h2><?= e($labels[$a['action']]['label'] ?? $a['action']) ?></h2><span class="muted small"><?= e($a['title']) ?></span></div>
    <p>Requested by <strong><?= e($a['requested_name']) ?></strong> on <?= e(fmt_date($a['requested_at'], true)) ?>.<?= $a['note'] ? ' Note: ' . e($a['note']) : '' ?></p>
    <?php $problems = election_precheck(election_get((int) $a['election_id']), $a['action']); if ($problems): ?>
      <div class="alert alert-warn">Cannot run yet: <?= e(implode(' ', $problems)) ?></div>
    <?php endif; ?>
    <?php if ($mine): ?>
      <p class="muted">You made this request. Another Election Committee member must approve it.</p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="approval_id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-light btn-sm">Cancel request</button></form>
    <?php else: ?>
      <form method="post" autocomplete="off" class="fieldset" data-confirm="Approve and carry out: <?= e($labels[$a['action']]['label'] ?? '') ?>?">
        <?= csrf_field() ?><input type="hidden" name="approval_id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="action" value="approve">
        <div class="fields-2">
          <div class="field"><label for="pw<?= (int) $a['id'] ?>">Your password</label><input type="password" id="pw<?= (int) $a['id'] ?>" name="password" required></div>
          <div class="field"><label for="code<?= (int) $a['id'] ?>">Your 2FA code</label><input type="text" id="code<?= (int) $a['id'] ?>" name="code" inputmode="numeric" maxlength="7" required></div>
        </div>
        <button class="btn">Approve and run</button>
      </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>

<div class="card">
  <h2>Recent decisions</h2>
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>Action</th><th>Election</th><th>Requested by</th><th>Approved by</th><th>Result</th><th>When</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $a): ?>
      <tr><td data-label="Action"><?= e($labels[$a['action']]['label'] ?? $a['action']) ?></td><td data-label="Election"><?= e($a['title']) ?></td><td data-label="Requested by"><?= e($a['requested_name']) ?></td><td data-label="Approved by"><?= e($a['approved_name']) ?></td>
        <td data-label="Result"><?= $a['status'] === 'executed' ? '<span class="text-ok">Done</span>' : ($a['status'] === 'failed' ? '<span class="text-bad">Failed</span>' : 'Cancelled') ?><?= $a['result_note'] ? '<div class="small muted">' . e($a['result_note']) . '</div>' : '' ?></td>
        <td data-label="When" class="nowrap small"><?= e(fmt_date($a['approved_at'] ?: $a['requested_at'], true)) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php
staff_footer();
