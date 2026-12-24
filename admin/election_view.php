<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_READ);
$canEdit = has_role(ROLE_CHAIR, ROLE_ELECOM);
$e = election_or_404(get_int('id') ?: post_int('id'));
$eid = (int) $e['id'];

if (is_post()) {
    if (!$canEdit) {
        abort(403);
    }
    $action = post('action');
    if ($action === 'settings') {
        $setup = election_setup_open($e);
        $data = [
            'title' => clean_text((string) post('title'), 191) ?: $e['title'],
            'description' => clean_text((string) post('description'), 2000),
            'assembly_date' => v_date((string) post('assembly_date')) ? post('assembly_date') : null,
            'venue' => clean_text((string) post('venue'), 255),
            'notice_text' => clean_text((string) post('notice_text'), 4000),
            'updated_at' => now(),
        ];
        if ($setup) {
            $data += [
                'auth_methods' => in_array(post('auth_methods'), ['otp', 'pin', 'both'], true) ? post('auth_methods') : 'both',
                'otp_channel' => post('otp_channel') === 'email' ? 'email' : 'sms',
                'allow_links' => post('allow_links') ? 1 : 0,
                'ballot_mode' => post('ballot_mode') === 'steps' ? 'steps' : 'single',
                'assist_limit' => max(1, min(20, post_int('assist_limit', 3))),
                'audit_slip' => post('audit_slip') ? 1 : 0,
                'ballot_order_mode' => post('ballot_order_mode') === 'lots' ? 'lots' : 'alpha',
                'key_share_count' => max(2, min(9, post_int('key_share_count', 3))),
                'key_threshold' => max(2, min(9, post_int('key_threshold', 2))),
            ];
            if ($data['key_threshold'] > $data['key_share_count']) {
                flash('error', 'The number of key holders needed cannot be more than the number of shares.');
                redirect('admin/election_view.php', ['id' => $eid]);
            }
        }
        if (!status_at_least($e, 'open')) {
            foreach (['online', 'kiosk'] as $ch) {
                $open = v_datetime_local((string) post($ch . '_opens'));
                $close = v_datetime_local((string) post($ch . '_closes'));
                if ($open && $close && strtotime($close) <= strtotime($open)) {
                    flash('error', 'The ' . $ch . ' window must close after it opens.');
                    redirect('admin/election_view.php', ['id' => $eid]);
                }
                q('INSERT INTO channel_windows (election_id, channel, opens_at, closes_at) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE opens_at = VALUES(opens_at), closes_at = VALUES(closes_at)', [$eid, $ch, $open, $close]);
            }
        }
        $before = array_intersect_key($e, $data);
        update('elections', $data, 'id = ?', [$eid]);
        audit('config_change', ['what' => 'election settings', 'before' => $before, 'after' => $data, 'windows' => election_windows($eid)], ['election_id' => $eid]);
        flash('success', 'Settings saved.');
    } elseif ($action === 'request') {
        $res = approval_request($e, (string) post('what'), (string) post('note'));
        flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Request sent. A second Election Committee member must approve it under Approvals.' : $res['error']);
    } elseif ($action === 'cancel_request') {
        approval_cancel(post_int('approval_id'));
        flash('success', 'Request cancelled.');
    } elseif ($action === 'add_rule' && status_rank($e['status']) < status_rank('list_frozen')) {
        $type = (string) post('rule_type');
        $types = eligibility_rule_types();
        if (isset($types[$type])) {
            $value = trim((string) post('rule_value'));
            if ($type === 'admitted_before' && !v_date($value)) {
                flash('error', 'Choose the cut-off date.');
            } elseif ($type === 'min_share_capital' && !is_numeric($value)) {
                flash('error', 'Enter the minimum amount.');
            } else {
                $label = $types[$type] . ($value !== '' ? ': ' . ($type === 'admitted_before' ? fmt_date($value) : fmt_money($value)) : '');
                insert('eligibility_rules', ['election_id' => $eid, 'rule_type' => $type, 'rule_value' => $value, 'label' => $label]);
                audit('config_change', ['what' => 'eligibility rule added', 'rule' => $label], ['election_id' => $eid]);
                flash('success', 'Rule added.');
            }
        }
    } elseif ($action === 'delete_rule' && status_rank($e['status']) < status_rank('list_frozen')) {
        $r = row('SELECT * FROM eligibility_rules WHERE id = ? AND election_id = ?', [post_int('rule_id'), $eid]);
        if ($r) {
            q('DELETE FROM eligibility_rules WHERE id = ?', [$r['id']]);
            audit('config_change', ['what' => 'eligibility rule removed', 'rule' => $r['label']], ['election_id' => $eid]);
        }
    } elseif ($action === 'gallery') {
        $on = post('on') ? 1 : 0;
        update('elections', ['gallery_published' => $on], 'id = ?', [$eid]);
        audit('config_change', ['what' => $on ? 'candidate gallery published' : 'candidate gallery hidden'], ['election_id' => $eid]);
        flash('success', $on ? 'Members can now see the candidate gallery.' : 'The candidate gallery is hidden.');
    } elseif ($action === 'reconcile_note') {
        $note = clean_text((string) post('note'), 2000);
        if (mb_strlen($note) < 10) {
            flash('error', 'Write a full explanation.');
        } else {
            update('elections', ['reconciliation_note' => $note], 'id = ?', [$eid]);
            audit('config_change', ['what' => 'reconciliation explanation', 'note' => $note], ['election_id' => $eid]);
            flash('success', 'Explanation recorded.');
        }
    }
    redirect('admin/election_view.php', ['id' => $eid]);
}

$e = election_get($eid);
$w = election_windows($eid);
$rules = rows('SELECT * FROM eligibility_rules WHERE election_id = ? ORDER BY id', [$eid]);
$history = rows('SELECT * FROM election_status_log WHERE election_id = ? ORDER BY id DESC', [$eid]);
$pending = rows("SELECT * FROM election_approvals WHERE election_id = ? AND status = 'pending' ORDER BY id", [$eid]);
$lastChange = $history[0] ?? null;
$setup = election_setup_open($e);
$nextActions = [];
foreach (election_actions() as $k => $a) {
    if (in_array($e['status'], $a['from'], true)) {
        if ($k === 'start_canvass' && $e['canvass_approved_at']) {
            continue;
        }
        if ($k === 'destroy_keys' && $e['keys_destroyed_at']) {
            continue;
        }
        $nextActions[$k] = $a;
    }
}
$holders = key_holder_candidates();
$shares = rows('SELECT * FROM key_shares WHERE election_id = ? ORDER BY share_x', [$eid]);
$counts = [
    'positions' => (int) val('SELECT COUNT(*) FROM positions WHERE election_id = ?', [$eid]),
    'candidates' => (int) val('SELECT COUNT(*) FROM candidates WHERE election_id = ?', [$eid]),
    'qualified' => (int) val("SELECT COUNT(*) FROM candidates WHERE election_id = ? AND status = 'qualified'", [$eid]),
    'pending' => (int) val("SELECT COUNT(*) FROM candidates WHERE election_id = ? AND status = 'pending'", [$eid]),
    'voters' => (int) val('SELECT COUNT(*) FROM voter_status WHERE election_id = ?', [$eid]),
];

$actions = '<a class="btn btn-light" href="' . e(url('admin/positions.php', ['election' => $eid])) . '">Positions</a>'
    . '<a class="btn btn-light" href="' . e(url('admin/candidates.php', ['election' => $eid])) . '">Candidates</a>'
    . '<a class="btn btn-light" href="' . e(url('admin/voter_roll.php', ['election' => $eid])) . '">Voter list</a>'
    . '<a class="btn btn-light" href="' . e(url('admin/reports/index.php', ['election' => $eid])) . '">Reports</a>';
staff_header($e['title'], $actions, ['wide' => true, 'sub' => e(status_label($e['status']))]);
?>
<div class="card">
  <ol class="steps">
    <?php foreach (election_statuses() as $k => $label): ?>
      <li class="<?= $k === $e['status'] ? 'current' : (status_rank($k) < status_rank($e['status']) ? 'done' : '') ?>"><?= e($label) ?></li>
    <?php endforeach; ?>
  </ol>
  <?php if ($lastChange): ?>
    <p class="small muted mt mb-0">Became <?= e(status_label($lastChange['to_status'])) ?> on <?= e(fmt_date($lastChange['changed_at'], true)) ?>. Requested by <?= e($lastChange['requested_name']) ?>, approved by <?= e($lastChange['approved_name']) ?>.</p>
  <?php endif; ?>
</div>

<div class="grid grid-2">
  <div class="card">
    <h2>Next step</h2>
    <?php foreach ($pending as $p): ?>
      <div class="alert alert-info">
        <strong><?= e(election_actions()[$p['action']]['label'] ?? $p['action']) ?></strong> was requested by <?= e($p['requested_name']) ?> on <?= e(fmt_date($p['requested_at'], true)) ?> and waits for approval.
        <?php if ($canEdit): ?>
        <div class="btn-row mt"><a class="btn btn-sm" href="<?= e(url('admin/approvals.php')) ?>">Go to approvals</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $eid ?>"><input type="hidden" name="action" value="cancel_request"><input type="hidden" name="approval_id" value="<?= (int) $p['id'] ?>"><button class="btn btn-sm btn-light">Cancel request</button></form></div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if (!$nextActions): ?><p class="muted">No further steps.</p><?php endif; ?>
    <?php foreach ($nextActions as $k => $a): $problems = election_precheck($e, $k); $isPending = (bool) array_filter($pending, fn($p) => $p['action'] === $k); ?>
      <?php if ($isPending) { continue; } ?>
      <div class="fieldset">
        <strong><?= e($a['label']) ?></strong>
        <?php if ($problems): ?>
          <ul class="small text-bad mb-0"><?php foreach ($problems as $pr): ?><li><?= e($pr) ?></li><?php endforeach; ?></ul>
        <?php elseif ($canEdit): ?>
          <form method="post" class="mt"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $eid ?>"><input type="hidden" name="action" value="request"><input type="hidden" name="what" value="<?= e($k) ?>">
            <div class="field mb-0"><label class="sr-only" for="note-<?= e($k) ?>">Note</label><input type="text" id="note-<?= e($k) ?>" name="note" placeholder="Note for the approver (optional)"></div>
            <button class="btn btn-sm mt"><?= $k === 'destroy_keys' ? 'Request destruction' : 'Request approval' ?></button></form>
          <p class="small muted mt mb-0">A second Election Committee member approves with password and two-factor code. The Chair must be one of the two.</p>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if ($e['status'] === 'closed' && $e['canvass_approved_at']): ?>
      <a class="btn" href="<?= e(url('admin/canvass.php', ['election' => $eid])) ?>">Go to the canvass</a>
    <?php endif; ?>
    <?php if (status_at_least($e, 'canvassed')): ?>
      <a class="btn btn-light" href="<?= e(url('admin/canvass.php', ['election' => $eid])) ?>">Results and ties</a>
    <?php endif; ?>
    <?php if ($e['status'] === 'canvassed' && (int) $e['reconciliation_ok'] !== 1): ?>
      <form method="post" class="mt"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $eid ?>"><input type="hidden" name="action" value="reconcile_note">
        <div class="field"><label>Explanation for the reconciliation difference</label><textarea name="note" rows="3"><?= e((string) $e['reconciliation_note']) ?></textarea></div>
        <button class="btn btn-sm">Save explanation</button></form>
    <?php endif; ?>
  </div>
  <div class="card">
    <h2>Summary</h2>
    <dl class="dl">
      <dt>Positions</dt><dd><?= $counts['positions'] ?></dd>
      <dt>Candidates</dt><dd><?= $counts['candidates'] ?> (<?= $counts['qualified'] ?> qualified, <?= $counts['pending'] ?> not screened)</dd>
      <dt>Eligible voters</dt><dd><?= $counts['voters'] ? number_format($counts['voters']) : 'List not frozen' ?></dd>
      <dt>Online window</dt><dd><?= $w['online']['opens_at'] ? e(fmt_date($w['online']['opens_at'], true) . ' to ' . fmt_date($w['online']['closes_at'], true)) : 'Not set' ?></dd>
      <dt>Kiosk window</dt><dd><?= $w['kiosk']['opens_at'] ? e(fmt_date($w['kiosk']['opens_at'], true) . ' to ' . fmt_date($w['kiosk']['closes_at'], true)) : 'Not set' ?></dd>
      <dt>Candidate gallery</dt><dd><?= (int) $e['gallery_published'] ? 'Published' : 'Hidden' ?></dd>
      <dt>Ballots in the box</dt><dd><?= (int) $e['ballot_count'] ?></dd>
    </dl>
    <?php if ($canEdit && status_at_least($e, 'filing')): ?>
      <form method="post" class="mt"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $eid ?>"><input type="hidden" name="action" value="gallery"><input type="hidden" name="on" value="<?= (int) $e['gallery_published'] ? 0 : 1 ?>">
        <button class="btn btn-sm btn-light"><?= (int) $e['gallery_published'] ? 'Hide candidate gallery' : 'Publish candidate gallery' ?></button></form>
    <?php endif; ?>
    <?php if (in_array($e['status'], ['ballot_locked', 'open'], true) && $canEdit): ?>
      <a class="btn btn-sm btn-light mt" href="<?= e(url('admin/pins.php', ['election' => $eid])) ?>">Voting PINs and links</a>
    <?php endif; ?>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <h2>Who may vote</h2>
    <ul class="plain-list">
      <?php foreach ($rules as $r): ?>
        <li class="row-between"><span><?= e($r['label']) ?></span>
          <?php if ($canEdit && status_rank($e['status']) < status_rank('list_frozen')): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $eid ?>"><input type="hidden" name="action" value="delete_rule"><input type="hidden" name="rule_id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-light">Remove</button></form>
          <?php endif; ?></li>
      <?php endforeach; ?>
      <?php if (!$rules): ?><li class="muted">No rules: every member would be eligible.</li><?php endif; ?>
    </ul>
    <?php if ($canEdit && status_rank($e['status']) < status_rank('list_frozen')): ?>
      <form method="post" class="fieldset"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $eid ?>"><input type="hidden" name="action" value="add_rule">
        <div class="fields-2">
          <div class="field"><label for="rule_type">Add a rule</label><select id="rule_type" name="rule_type"><?php foreach (eligibility_rule_types() as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
          <div class="field" data-show-when="rule_type:admitted_before,min_share_capital"><label for="rule_value">Date or amount</label><input type="text" id="rule_value" name="rule_value" placeholder="2026-06-30 or 1000"></div>
        </div>
        <button class="btn btn-sm">Add rule</button>
      </form>
    <?php endif; ?>
  </div>
  <div class="card">
    <h2>Election keys</h2>
    <?php if ($shares): ?>
      <p>The key is split into <?= count($shares) ?> shares. <?= (int) $e['key_threshold'] ?> holders are needed to count the votes.</p>
      <ul><?php foreach ($shares as $s): ?><li><?= e($s['holder_name']) ?></li><?php endforeach; ?></ul>
    <?php elseif ($e['keys_destroyed_at']): ?>
      <p>The key shares were destroyed on <?= e(fmt_date($e['keys_destroyed_at'], true)) ?>. The stored ballots can no longer be decrypted.</p>
    <?php else: ?>
      <p>When the ballot is locked, the key will be split into <?= (int) $e['key_share_count'] ?> shares; <?= (int) $e['key_threshold'] ?> holders will be needed at the canvass.</p>
      <p class="small">ElecCom members with a key passphrase: <?= $holders ? e(implode(', ', array_column($holders, 'name'))) : '<span class="text-bad">none yet</span>' ?>.</p>
      <p class="small muted">Each ElecCom member sets a passphrase under My account.</p>
    <?php endif; ?>
  </div>
</div>

<form method="post" class="card">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $eid ?>"><input type="hidden" name="action" value="settings">
  <div class="card-head"><h2>Settings</h2><?php if ($canEdit): ?><button class="btn">Save settings</button><?php endif; ?></div>
  <div class="fields-3">
    <div class="field"><label>Title</label><input type="text" name="title" value="<?= e($e['title']) ?>"></div>
    <div class="field"><label>Assembly date</label><input type="date" name="assembly_date" value="<?= e($e['assembly_date']) ?>"></div>
    <div class="field"><label>Venue</label><input type="text" name="venue" value="<?= e($e['venue']) ?>"></div>
  </div>
  <div class="field"><label>Description</label><textarea name="description" rows="2"><?= e($e['description']) ?></textarea></div>
  <div class="field"><label>Election notice: how to vote</label><textarea name="notice_text" rows="4"><?= e($e['notice_text']) ?></textarea><div class="help">Shown to members before they sign in, with the voting period and ElecCom contact.</div></div>

  <fieldset class="fieldset"<?= status_at_least($e, 'open') ? ' disabled' : '' ?>><legend>Voting windows</legend>
    <div class="fields-2">
      <div class="field"><label>Online opens</label><input type="datetime-local" name="online_opens" value="<?= e(to_datetime_local($w['online']['opens_at'] ?? null)) ?>"></div>
      <div class="field"><label>Online closes</label><input type="datetime-local" name="online_closes" value="<?= e(to_datetime_local($w['online']['closes_at'] ?? null)) ?>"></div>
      <div class="field"><label>Kiosk opens</label><input type="datetime-local" name="kiosk_opens" value="<?= e(to_datetime_local($w['kiosk']['opens_at'] ?? null)) ?>"></div>
      <div class="field"><label>Kiosk closes</label><input type="datetime-local" name="kiosk_closes" value="<?= e(to_datetime_local($w['kiosk']['closes_at'] ?? null)) ?>"></div>
    </div>
    <p class="help mb-0">Leave a channel empty to switch it off. Windows are enforced on the server and cannot be changed after voting opens.</p>
  </fieldset>

  <fieldset class="fieldset"<?= $setup ? '' : ' disabled' ?>><legend>Ballot and sign-in (locked with the ballot)</legend>
    <div class="fields-3">
      <div class="field"><label>Online sign-in</label><select name="auth_methods"><option value="both"<?= selected('both', $e['auth_methods']) ?>>One-time code or voting PIN</option><option value="otp"<?= selected('otp', $e['auth_methods']) ?>>One-time code only</option><option value="pin"<?= selected('pin', $e['auth_methods']) ?>>Voting PIN only</option></select></div>
      <div class="field"><label>Send one-time codes by</label><select name="otp_channel"><option value="sms"<?= selected('sms', $e['otp_channel']) ?>>SMS (email if no mobile)</option><option value="email"<?= selected('email', $e['otp_channel']) ?>>Email (SMS if no email)</option></select></div>
      <div class="field"><label>Online ballot layout</label><select name="ballot_mode"><option value="single"<?= selected('single', $e['ballot_mode']) ?>>All positions on one page</option><option value="steps"<?= selected('steps', $e['ballot_mode']) ?>>One position per step</option></select></div>
      <div class="field"><label>Ballot order</label><select name="ballot_order_mode"><option value="alpha"<?= selected('alpha', $e['ballot_order_mode']) ?>>Alphabetical by surname</option><option value="lots"<?= selected('lots', $e['ballot_order_mode']) ?>>Draw of lots (entered by ElecCom)</option></select></div>
      <div class="field"><label>Key shares (holders)</label><input type="number" name="key_share_count" min="2" max="9" value="<?= (int) $e['key_share_count'] ?>"></div>
      <div class="field"><label>Holders needed to count</label><input type="number" name="key_threshold" min="2" max="9" value="<?= (int) $e['key_threshold'] ?>"></div>
      <div class="field"><label>Members one assistor may help</label><input type="number" name="assist_limit" min="1" max="20" value="<?= (int) $e['assist_limit'] ?>"></div>
    </div>
    <label class="check"><input type="checkbox" name="allow_links" value="1"<?= checked((int) $e['allow_links']) ?>> Allow personal one-click voting links (still followed by a one-time code)</label>
    <label class="check"><input type="checkbox" name="audit_slip" value="1"<?= checked((int) $e['audit_slip']) ?>> Print a paper audit slip at the kiosk for a random manual audit</label>
  </fieldset>
</form>

<div class="card">
  <h2>Status history</h2>
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>When</th><th>Change</th><th>Requested by</th><th>Approved by</th><th>Note</th></tr></thead>
    <tbody>
    <?php foreach ($history as $h): ?>
      <tr><td data-label="When" class="nowrap"><?= e(fmt_date($h['changed_at'], true)) ?></td><td data-label="Change"><?= $h['from_status'] === $h['to_status'] ? e((string) $h['note']) : e(status_label($h['from_status'])) . ' to ' . e(status_label($h['to_status'])) ?></td><td data-label="Requested by"><?= e($h['requested_name']) ?></td><td data-label="Approved by"><?= e($h['approved_name']) ?></td><td data-label="Note"><?= $h['from_status'] === $h['to_status'] ? '' : e((string) $h['note']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$history): ?><tr><td colspan="5" class="muted">No changes yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php
staff_footer();
