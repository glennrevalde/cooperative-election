<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_ELECOM);
$elections = rows("SELECT * FROM elections WHERE coop_id = ? AND status <> 'archived' ORDER BY id DESC", [coop_id()]);
$e = get_int('election') ? election_get(get_int('election')) : ($elections[0] ?? null);
$defaults = notice_defaults();

if (is_post()) {
    $action = post('action');
    if ($action === 'template') {
        $code = (string) post('code');
        if (isset($defaults[$code])) {
            foreach (['sms', 'email'] as $ch) {
                $body = clean_text((string) ($_POST[$ch . '_body'] ?? ''), 4000);
                $subject = $ch === 'email' ? clean_text((string) post('email_subject'), 191) : '';
                q('INSERT INTO notices (coop_id, code, channel, subject, body, updated_at) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE subject = VALUES(subject), body = VALUES(body), updated_at = VALUES(updated_at)', [coop_id(), $code, $ch, $subject, $body, now()]);
            }
            audit('config_change', ['what' => 'notice template', 'code' => $code]);
            flash('success', 'Template saved.');
        }
        redirect('admin/notices.php', ['election' => $e['id'] ?? 0, 'edit' => $code]);
    } elseif ($action === 'reset') {
        q('DELETE FROM notices WHERE coop_id = ? AND code = ?', [coop_id(), (string) post('code')]);
        flash('success', 'Template reset to the default text.');
    } elseif ($action === 'queue' && $e) {
        $code = (string) post('code');
        $who = post('who');
        $channels = array_intersect((array) ($_POST['channels'] ?? []), ['sms', 'email']);
        if (!isset($defaults[$code]) || $code === 'otp' || $code === 'credentials' || !$channels) {
            flash('error', 'Choose a notice and at least one channel.');
        } else {
            if ($who === 'not_voted') {
                $members = rows('SELECT m.* FROM members m JOIN voter_status vs ON vs.member_id = m.id WHERE vs.election_id = ? AND vs.has_voted = 0', [$e['id']]);
            } elseif ($who === 'eligible') {
                $members = rows('SELECT m.* FROM members m JOIN voter_status vs ON vs.member_id = m.id WHERE vs.election_id = ?', [$e['id']]);
            } else {
                $members = rows("SELECT * FROM members WHERE coop_id = ? AND status = 'active'", [coop_id()]);
            }
            $n = 0;
            foreach ($channels as $ch) {
                $n += notice_queue($e, $code, $ch, $members);
            }
            audit('config_change', ['what' => 'notices queued', 'code' => $code, 'who' => $who, 'messages' => $n], ['election_id' => (int) $e['id']]);
            flash('success', $n . ' message(s) queued.');
        }
    } elseif ($action === 'send') {
        [$sent, $failed, $remaining] = notice_process_queue(100);
        flash($failed ? 'warn' : 'success', "Sent $sent, failed $failed. $remaining still queued.");
    } elseif ($action === 'clear') {
        q("UPDATE notice_log SET status = 'failed', error = 'Cancelled by ElecCom', body = '' WHERE coop_id = ? AND status = 'queued'", [coop_id()]);
        flash('success', 'The queue was cleared.');
    }
    redirect('admin/notices.php', ['election' => $e['id'] ?? 0]);
}

$queued = (int) val("SELECT COUNT(*) FROM notice_log WHERE coop_id = ? AND status = 'queued'", [coop_id()]);
$log = rows('SELECT * FROM notice_log WHERE coop_id = ? ORDER BY id DESC LIMIT 40', [coop_id()]);
$edit = get('edit');

staff_header('Notices and messages', election_picker($elections, (int) ($e['id'] ?? 0), 'admin/notices.php'), ['wide' => true]);
?>
<div class="grid grid-2">
  <form method="post" class="card">
    <?= csrf_field() ?><input type="hidden" name="action" value="queue">
    <h2>Send a notice</h2>
    <?php if (!$e): ?><p class="muted">Create an election first.</p><?php else: ?>
    <p class="small muted">For <?= e($e['title']) ?>.</p>
    <div class="field"><label>Notice</label><select name="code"><?php foreach ($defaults as $k => $d): if (in_array($k, ['otp', 'credentials'], true)) { continue; } ?><option value="<?= e($k) ?>"><?= e($d['label']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Send to</label><select name="who"><option value="eligible">Eligible voters</option><option value="not_voted">Eligible voters who have not voted</option><option value="all">All active members</option></select></div>
    <label class="check"><input type="checkbox" name="channels[]" value="sms" checked> SMS</label>
    <label class="check"><input type="checkbox" name="channels[]" value="email" checked> Email</label>
    <button class="btn mt">Add to queue</button>
    <?php endif; ?>
  </form>
  <div class="card">
    <h2>Queue</h2>
    <p><strong><?= $queued ?></strong> message(s) waiting.</p>
    <div class="btn-row">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="send"><button class="btn"<?= $queued ? '' : ' disabled' ?>>Send next 100</button></form>
      <form method="post" data-confirm="Cancel every queued message?"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-light"<?= $queued ? '' : ' disabled' ?>>Clear queue</button></form>
    </div>
    <p class="small muted mt">For large lists, schedule <span class="mono">php cli/send_queue.php</span> every few minutes (see README). SMS and email gateways are set under Setup.</p>
  </div>
</div>

<div class="card">
  <h2>Templates</h2>
  <p class="small muted">Placeholders: {coop} {member_name} {election} {period} {closes} {venue} {contact} {link}. Screening: {position} {result} {reason}. One-time code: {code} {minutes}.</p>
  <?php foreach ($defaults as $code => $d): $sms = notice_template($code, 'sms'); $em = notice_template($code, 'email'); ?>
    <details class="fieldset"<?= $edit === $code ? ' open' : '' ?>><summary><strong><?= e($d['label']) ?></strong></summary>
      <form method="post" class="mt"><?= csrf_field() ?><input type="hidden" name="action" value="template"><input type="hidden" name="code" value="<?= e($code) ?>">
        <div class="field"><label>SMS text</label><textarea name="sms_body" rows="3"><?= e($sms['body']) ?></textarea><div class="help"><?= mb_strlen($sms['body']) ?> characters. Keep SMS under 160 when possible.</div></div>
        <div class="field"><label>Email subject</label><input type="text" name="email_subject" value="<?= e($em['subject']) ?>"></div>
        <div class="field"><label>Email text</label><textarea name="email_body" rows="6"><?= e($em['body']) ?></textarea></div>
        <div class="btn-row"><button class="btn btn-sm">Save template</button></div>
      </form>
      <form method="post" class="mt"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="code" value="<?= e($code) ?>"><button class="btn btn-sm btn-light">Reset to default</button></form>
    </details>
  <?php endforeach; ?>
</div>

<div class="card">
  <h2>Delivery log</h2>
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>Created</th><th>Notice</th><th>Channel</th><th>Recipient</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($log as $l): ?>
      <tr><td data-label="Created" class="nowrap small"><?= e(fmt_date($l['created_at'], true)) ?></td><td data-label="Notice"><?= e($defaults[$l['notice_code']]['label'] ?? $l['notice_code']) ?></td><td data-label="Channel"><?= e(strtoupper($l['channel'])) ?></td><td data-label="Recipient" class="mono small"><?= e($l['status'] === 'queued' ? ($l['channel'] === 'sms' ? mask_mobile($l['recipient']) : mask_email($l['recipient'])) : $l['recipient']) ?></td>
        <td data-label="Status"><?= $l['status'] === 'sent' ? '<span class="text-ok">Sent</span>' : ($l['status'] === 'failed' ? '<span class="text-bad">Failed</span> <span class="small">' . e($l['error']) . '</span>' : 'Queued') ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$log): ?><tr><td colspan="5" class="muted">Nothing sent yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php
staff_footer();
