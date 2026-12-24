<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_READ);
$e = election_or_404(get_int('election') ?: post_int('election'));
$eid = (int) $e['id'];
$canScreen = has_role(ROLE_CHAIR, ROLE_ELECOM) && in_array($e['status'], ['filing', 'screening', 'list_frozen'], true);

if (is_post()) {
    if (!$canScreen) {
        abort(409, 'Screening is done by the Election Committee before the ballot is locked.');
    }
    $cid = post_int('candidate');
    $c = row('SELECT * FROM candidates WHERE id = ? AND election_id = ?', [$cid, $eid]);
    if (!$c) {
        abort(404);
    }
    $rules = rows('SELECT * FROM position_rules WHERE position_id = ?', [$c['position_id']]);
    $member = member_by_id((int) $c['member_id']);
    $auto = candidate_auto_checks($c, $member, $rules);
    foreach ($rules as $r) {
        $passed = $auto[$r['id']] ?? null;
        if ($passed === null) {
            $v = $_POST['check'][$r['id']] ?? '';
            $passed = $v === '1' ? true : ($v === '0' ? false : null);
        }
        q('INSERT INTO candidate_screening (candidate_id, rule_id, passed, note) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE passed = VALUES(passed), note = VALUES(note)', [$cid, $r['id'], $passed === null ? null : ($passed ? 1 : 0), clean_text((string) ($_POST['note'][$r['id']] ?? ''), 255)]);
    }
    $decision = post('decision');
    if (in_array($decision, ['qualified', 'disqualified'], true)) {
        $reason = clean_text((string) post('reason'), 2000);
        if ($decision === 'disqualified' && mb_strlen($reason) < 5) {
            flash('error', 'Write the reason for disqualification.');
            redirect('admin/screening.php', ['election' => $eid, 'candidate' => $cid]);
        }
        update('candidates', ['status' => $decision, 'screening_reason' => $reason, 'screened_by' => staff_user()['id'], 'screened_at' => now()], 'id = ?', [$cid]);
        audit('config_change', ['what' => 'candidate screened', 'candidate' => $c['ballot_name'], 'decision' => $decision, 'reason' => $reason], ['election_id' => $eid]);
        if (post('notify')) {
            $pos = row('SELECT name FROM positions WHERE id = ?', [$c['position_id']]);
            foreach (['sms', 'email'] as $ch) {
                notice_queue($e, 'screening_result', $ch, [$member], fn() => ['position' => $pos['name'], 'result' => $decision === 'qualified' ? 'Qualified' : 'Disqualified', 'reason' => $reason]);
            }
            notice_process_queue(10);
        }
        flash('success', $c['ballot_name'] . ' is marked ' . $decision . '.');
        redirect('admin/screening.php', ['election' => $eid]);
    }
    flash('success', 'Checklist saved.');
    redirect('admin/screening.php', ['election' => $eid, 'candidate' => $cid]);
}

$cid = get_int('candidate');
staff_header('Candidate screening', '<a class="btn btn-light" href="' . e(url('admin/candidates.php', ['election' => $eid])) . '">Back to candidates</a>', ['wide' => true, 'sub' => e($e['title'])]);

if ($cid && ($c = candidate_full($cid)) && (int) $c['election_id'] === $eid):
    $member = member_by_id((int) $c['member_id']);
    $rules = rows('SELECT * FROM position_rules WHERE position_id = ? ORDER BY id', [$c['position_id']]);
    $auto = candidate_auto_checks($c, $member, $rules);
    $saved = [];
    foreach (rows('SELECT * FROM candidate_screening WHERE candidate_id = ?', [$cid]) as $s) {
        $saved[$s['rule_id']] = $s;
    }
    $docs = rows('SELECT * FROM candidate_documents WHERE candidate_id = ?', [$cid]);
    ?>
  <div class="grid grid-2">
    <div class="card">
      <div class="row"><img src="<?= e(image_url($c['thumb_file'])) ?>" alt="" class="thumb"><div><h2 class="mb-0"><?= e($c['ballot_name']) ?></h2><div class="muted"><?= e($c['position_name']) ?>, member <?= e($member['member_no']) ?></div><div><?= status_text('Status', ucfirst($c['status'])) ?></div></div></div>
      <dl class="dl mt">
        <dt>Admitted</dt><dd><?= e(fmt_date($member['date_admitted'])) ?> (<?= years_between($member['date_admitted']) ?> years)</dd>
        <dt>Type and status</dt><dd><?= e(ucfirst($member['membership_type'])) ?>, <?= e($member['status']) ?></dd>
        <dt>Share capital</dt><dd><?= e(fmt_money($member['share_capital'])) ?></dd>
        <dt>Loan</dt><dd><?= e(ucfirst($member['loan_status'])) ?></dd>
        <dt>Trainings</dt><dd><?= $c['trainings'] ? e(implode('; ', array_column($c['trainings'], 'title'))) : 'None listed' ?></dd>
        <dt>Documents</dt><dd><?php foreach ($docs as $d): ?><a href="<?= e(url('download.php', ['t' => 'doc', 'f' => $d['file_name']])) ?>"><?= e($d['doc_type']) ?></a><br><?php endforeach; ?><?= $docs ? '' : 'None' ?></dd>
      </dl>
    </div>
    <form method="post" class="card">
      <?= csrf_field() ?><input type="hidden" name="election" value="<?= $eid ?>"><input type="hidden" name="candidate" value="<?= $cid ?>">
      <h2>Qualification checklist</h2>
      <fieldset<?= $canScreen ? '' : ' disabled' ?>>
      <?php foreach ($rules as $r): $a = $auto[$r['id']] ?? null; $s = $saved[$r['id']] ?? null; ?>
        <div class="fieldset">
          <div class="row-between"><strong><?= e($r['label']) ?></strong>
            <?php if ($a !== null): ?><span class="<?= $a ? 'text-ok' : 'text-bad' ?>"><?= $a ? 'Met (checked from records)' : 'Not met (from records)' ?></span>
            <?php else: ?>
              <select name="check[<?= (int) $r['id'] ?>]" class="inline-input"><option value="">Not checked</option><option value="1"<?= selected('1', $s['passed'] ?? '') ?>>Met</option><option value="0"<?= selected('0', $s['passed'] ?? '') ?>>Not met</option></select>
            <?php endif; ?></div>
          <input type="text" name="note[<?= (int) $r['id'] ?>]" placeholder="Note" value="<?= e($s['note'] ?? '') ?>" class="mt">
        </div>
      <?php endforeach; ?>
      <?php if (!$rules): ?><p class="muted">No qualification rules for this position. Add them under Positions.</p><?php endif; ?>
      <div class="field"><label for="decision">Decision</label><select id="decision" name="decision"><option value="">Save checklist only</option><option value="qualified">Qualified</option><option value="disqualified">Disqualified</option></select></div>
      <div class="field"><label for="reason">Reason or remarks</label><textarea id="reason" name="reason" rows="3"><?= e((string) $c['screening_reason']) ?></textarea></div>
      <label class="check"><input type="checkbox" name="notify" value="1" checked> Send the result to the candidate by SMS and email</label>
      <div class="form-actions"><button class="btn">Save</button></div>
      </fieldset>
    </form>
  </div>
<?php else:
    $list = rows('SELECT c.*, p.name AS position_name FROM candidates c JOIN positions p ON p.id = c.position_id WHERE c.election_id = ? ORDER BY FIELD(c.status, \'pending\', \'qualified\', \'disqualified\', \'withdrawn\'), p.display_order, c.ballot_name', [$eid]);
    ?>
  <div class="card">
    <div class="table-wrap"><table class="table stack-sm">
      <thead><tr><th>Candidate</th><th>Position</th><th>Status</th><th>Screened</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($list as $c): ?>
        <tr><td data-label="Candidate"><strong><?= e($c['ballot_name']) ?></strong></td><td data-label="Position"><?= e($c['position_name']) ?></td>
          <td data-label="Status"><?= $c['status'] === 'qualified' ? '<span class="text-ok">Qualified</span>' : ($c['status'] === 'disqualified' ? '<span class="text-bad">Disqualified</span>' : ($c['status'] === 'withdrawn' ? 'Withdrawn' : '<span class="text-warn">Not screened</span>')) ?></td>
          <td data-label="Screened" class="small"><?= $c['screened_at'] ? e(fmt_date($c['screened_at'], true) . ', ' . user_name((int) $c['screened_by'])) : '' ?></td>
          <td class="actions"><a class="btn btn-sm btn-light" href="<?= e(url('admin/screening.php', ['election' => $eid, 'candidate' => $c['id']])) ?>">Open</a></td></tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="5" class="muted">No candidates yet.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
<?php endif;
staff_footer();
