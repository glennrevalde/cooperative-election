<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(array_merge(ROLES_READ, ROLES_ADMIN));
$elections = rows('SELECT * FROM elections WHERE coop_id = ? ORDER BY id DESC', [coop_id()]);
$e = get_int('election') ? election_get(get_int('election')) : ($elections[0] ?? null);

$ballot = $audit = $manifest = null;
if (is_post() && post('action') === 'verify') {
    if ($e) {
        $ballot = verify_ballot_chain((int) $e['id']);
        $manifest = manifest_check((int) $e['id']);
    }
    $audit = verify_audit_chain(db(), 'audit_log', 'audit_head', 'audit_row_hash');
    audit('integrity_check', ['ballot_ok' => $ballot['ok'] ?? null, 'audit_ok' => $audit['ok'], 'files_ok' => $manifest['ok'] ?? null], ['election_id' => $e['id'] ?? null, 'flagged' => !(($ballot['ok'] ?? true) && $audit['ok'] && ($manifest['ok'] ?? true))]);
}

staff_header('Verify integrity', election_picker($elections, (int) ($e['id'] ?? 0), 'admin/integrity.php'), ['wide' => true, 'sub' => 'Recomputes every hash and reports the first broken record, if any.']);
?>
<form method="post" class="card row-between">
  <?= csrf_field() ?><input type="hidden" name="action" value="verify">
  <span><?= $e ? 'Election: ' . e($e['title']) : 'No election yet' ?></span>
  <button class="btn btn-lg">Run all checks</button>
</form>
<?php if ($audit): ?>
<div class="grid grid-3">
  <div class="card">
    <h2>Ballot box</h2>
    <?php if ($ballot): ?>
      <p class="<?= $ballot['ok'] ? 'text-ok' : 'text-bad' ?>"><?= e($ballot['message']) ?></p>
      <p class="small">Records checked: <?= (int) $ballot['count'] ?></p>
      <p class="small mono break">Chain head: <?= e($ballot['head']) ?></p>
      <?php if ($e['final_chain_hash']): ?><p class="small">Matches the Certificate of Canvass: <?= hash_equals((string) $e['final_chain_hash'], $ballot['head']) ? '<span class="text-ok">Yes</span>' : '<span class="text-bad">No</span>' ?></p><?php endif; ?>
    <?php else: ?><p class="muted">No election selected.</p><?php endif; ?>
  </div>
  <div class="card">
    <h2>Audit log</h2>
    <p class="<?= $audit['ok'] ? 'text-ok' : 'text-bad' ?>"><?= e($audit['message']) ?></p>
    <p class="small">Records checked: <?= (int) $audit['count'] ?></p>
  </div>
  <div class="card">
    <h2>Software freeze</h2>
    <?php if ($manifest && $manifest['checked']): ?>
      <p class="<?= $manifest['ok'] ? 'text-ok' : 'text-bad' ?>"><?= $manifest['ok'] ? 'All ' . (int) $manifest['checked'] . ' files match the copy frozen when the ballot was locked.' : 'Files changed after the ballot was locked.' ?></p>
      <?php foreach (['changed' => 'Changed', 'missing' => 'Missing', 'added' => 'New'] as $k => $l): if ($manifest[$k]): ?>
        <p class="small"><strong><?= $l ?>:</strong> <?= e(implode(', ', $manifest[$k])) ?></p>
      <?php endif; endforeach; ?>
    <?php else: ?><p class="muted">No freeze recorded yet. It is made when the ballot is locked.</p><?php endif; ?>
  </div>
</div>
<?php endif; ?>
<div class="card">
  <h2>How the checks work</h2>
  <ul class="small">
    <li>Each ballot stores the hash of the ballot before it. Changing, removing or inserting a ballot breaks every hash after it.</li>
    <li>The database refuses to update or delete ballots and audit records (triggers), so a change can only come from someone working around the system, and the chain shows it.</li>
    <li>The final chain hash is printed on the Certificate of Canvass. Anyone can compare it later.</li>
    <li>The software freeze compares every program file with the copy recorded when the ballot was locked.</li>
  </ul>
</div>
<?php
staff_footer();
