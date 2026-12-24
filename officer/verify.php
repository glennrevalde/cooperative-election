<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_staff(array_merge(ROLES_OFFICER, ROLES_ELECOM));

$e = null;
foreach (elections_public() as $x) {
    if ($x['status'] === 'open') {
        $e = $x;
        break;
    }
}
$issued = null;
$refusal = '';

if (is_post() && post('action') === 'issue' && $e) {
    $mid = post_int('member_id');
    $m = member_by_id($mid);
    $elig = $m ? vote_eligibility($e, $mid, 'kiosk') : ['ok' => false, 'code' => 'not_eligible', 'status' => null];
    if (!post('id_checked')) {
        $refusal = 'Confirm that you compared the person with the photo on file and a valid ID.';
    } elseif (!$elig['ok']) {
        $refusal = [
            'already_voted' => 'This member already voted' . ($elig['status'] ? ' on ' . fmt_date($elig['status']['voted_on']) . ' through ' . $elig['status']['channel'] : '') . '. No pass can be issued.',
            'not_eligible' => 'This member is not on the list of eligible voters.',
            'window_closed' => 'Kiosk voting is not open right now.',
            'not_open' => 'Voting is not open.',
        ][$elig['code']] ?? 'No pass can be issued.';
        audit('kiosk_pass_refused', ['reason' => $elig['code']], ['election_id' => (int) $e['id'], 'member_id' => $mid, 'flagged' => $elig['code'] === 'already_voted']);
    } else {
        $assisted = (bool) post('assisted');
        $assistor = clean_text((string) post('assistor_name'), 150);
        $akey = mb_strtolower(preg_replace('/\s+/', ' ', $assistor));
        if ($assisted && mb_strlen($assistor) < 3) {
            $refusal = 'Write the full name of the person who will assist.';
        } elseif ($assisted && (int) val('SELECT COUNT(*) FROM assisted_votes WHERE election_id = ? AND assistor_key = ?', [$e['id'], $akey]) >= (int) $e['assist_limit']) {
            $refusal = 'This assistor already helped ' . (int) $e['assist_limit'] . ' member(s), the limit for this election. Choose another assistor.';
        } else {
            $active = row("SELECT * FROM kiosk_passes WHERE election_id = ? AND member_id = ? AND status = 'in_use'", [$e['id'], $mid]);
            if ($active) {
                $refusal = 'This member is voting at a kiosk right now. Cancel that session under Passes first if needed.';
            } else {
                q("UPDATE kiosk_passes SET status = 'cancelled' WHERE election_id = ? AND member_id = ? AND status = 'issued'", [$e['id'], $mid]);
                $code = random_from_alphabet(6, CODE_ALPHABET);
                $minutes = max(2, (int) setting('kiosk_pass_minutes', '10'));
                $pid = insert('kiosk_passes', ['election_id' => $e['id'], 'member_id' => $mid, 'code_hash' => hmac_code('kpass|' . $code), 'issued_by' => $u['id'], 'issued_at' => now(), 'expires_at' => date('Y-m-d H:i:s', time() + $minutes * 60), 'status' => 'issued', 'assisted' => $assisted ? 1 : 0]);
                if ($assisted) {
                    insert('assisted_votes', ['election_id' => $e['id'], 'member_id' => $mid, 'assistor_name' => $assistor, 'assistor_key' => $akey, 'assistor_type' => post('assistor_type') === 'designated' ? 'designated' : 'relative', 'relationship' => clean_text((string) post('relationship'), 60), 'recorded_by' => $u['id'], 'recorded_on' => today()]);
                }
                audit('kiosk_pass_issued', ['assisted' => $assisted, 'minutes' => $minutes], ['election_id' => (int) $e['id'], 'member_id' => $mid]);
                $issued = ['code' => $code, 'member' => $m, 'minutes' => $minutes, 'expires' => date('g:i A', time() + $minutes * 60)];
            }
        }
    }
}

$q = trim((string) (post('q') ?: get('q')));
$results = [];
if ($q !== '' && !$issued) {
    $exact = member_by_no($q);
    if ($exact) {
        $results = [$exact];
    } else {
        $like = '%' . $q . '%';
        $results = rows("SELECT * FROM members WHERE coop_id = ? AND (member_no LIKE ? OR CONCAT(last_name, ', ', first_name) LIKE ? OR CONCAT(first_name, ' ', last_name) LIKE ?) ORDER BY last_name, first_name LIMIT 12", [coop_id(), $like, $like, $like]);
    }
}
$selected = get_int('member') ?: (post('action') === 'issue' && !$issued ? post_int('member_id') : 0);
if (!$selected && count($results) === 1) {
    $selected = (int) $results[0]['id'];
}
$sel = $selected ? member_by_id($selected) : null;

$actions = '<a class="btn btn-light" href="' . e(url('officer/passes.php')) . '">Passes today</a><a class="btn btn-light" href="' . e(url('officer/help_queue.php')) . '">Help requests <span class="count" id="helpcount"></span></a>';
staff_header('Kiosk desk', $actions, ['wide' => true, 'sub' => $e ? e($e['title']) . (channel_open_now($e, 'kiosk') ? '. Kiosk voting is open.' : '. Kiosk voting is not open right now.') : 'No election is open.']);
echo '<div class="alert alert-warn hidden" id="help-alert" role="alert">A voter at a kiosk asked for help. <a href="' . e(url('officer/help_queue.php')) . '">Open help requests</a></div>';

if ($issued): ?>
  <div class="card">
    <div class="grid grid-2">
      <div>
        <h2>Kiosk pass for <?= e(member_name($issued['member'], false)) ?></h2>
        <p>Give this slip to the member. It works once, on any kiosk, until <?= e($issued['expires']) ?> (<?= (int) $issued['minutes'] ?> minutes).</p>
        <div class="code-big"><?= e($issued['code']) ?></div>
        <div class="btn-row mt"><button class="btn" data-print>Print pass slip</button><a class="btn btn-light" href="<?= e(url('officer/verify.php')) ?>">Next member</a></div>
      </div>
      <div class="qr" data-qr="<?= e($issued['code']) ?>" aria-label="Pass QR code"></div>
    </div>
  </div>
  <div class="pass-slip">
    <div><?= e(coop()['name']) ?></div><div><?= e($e['title']) ?></div>
    <div class="slip-code"><?= e($issued['code']) ?></div><div class="qr" data-qr="<?= e($issued['code']) ?>"></div>
    <div>Valid until <?= e($issued['expires']) ?>. One use only.</div>
  </div>
  <script src="<?= e(asset('vendor/qrcode.js')) ?>" defer></script>
<?php endif; ?>

<?php if ($refusal): ?><div class="alert alert-error"><?= e($refusal) ?></div><?php endif; ?>

<?php if (!$issued): ?>
<div class="card">
  <form method="get" class="row mb-0">
    <label for="q" class="sr-only">Member number or name</label>
    <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Scan the cooperative ID or type member number or name" class="inline-input" autofocus autocomplete="off">
    <button class="btn">Find member</button>
  </form>
</div>
<?php if ($results && !$sel): ?>
  <div class="card"><div class="table-wrap"><table class="table stack-sm"><tbody>
  <?php foreach ($results as $r): ?>
    <tr><td data-label="Photo"><img class="thumb" src="<?= e($r['photo_file'] ? image_url($r['photo_file'], 'member') : asset('img/no-photo.svg')) ?>" alt=""></td><td data-label="Member no." class="mono"><?= e($r['member_no']) ?></td><td data-label="Name"><strong><?= e(member_name($r)) ?></strong></td>
      <td class="actions"><a class="btn btn-sm" href="<?= e(url('officer/verify.php', ['q' => $q, 'member' => $r['id']])) ?>">Select</a></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></div>
<?php elseif ($q !== '' && !$results): ?>
  <div class="alert alert-info">No member found. Check the member number or spelling.</div>
<?php endif; ?>

<?php if ($sel && $e):
    $vs = row('SELECT * FROM voter_status WHERE election_id = ? AND member_id = ?', [$e['id'], $sel['id']]);
    $pass = row("SELECT * FROM kiosk_passes WHERE election_id = ? AND member_id = ? AND status IN ('issued', 'in_use') ORDER BY id DESC LIMIT 1", [$e['id'], $sel['id']]);
    $age = age_on($sel['birth_date']);
    $area = $sel['area_id'] ? val('SELECT name FROM member_areas WHERE id = ?', [$sel['area_id']]) : '';
    ?>
  <div class="grid grid-2">
    <div class="card">
      <div class="profile">
        <img src="<?= e($sel['photo_file'] ? image_url($sel['photo_file'], 'member') : asset('img/no-photo.svg')) ?>" alt="Photo on file">
        <div>
          <h2><?= e(member_name($sel, false)) ?></h2>
          <dl class="dl">
            <dt>Member no.</dt><dd class="mono"><?= e($sel['member_no']) ?></dd>
            <dt>Birth date</dt><dd><?= e(fmt_date($sel['birth_date'])) ?><?= $age !== null ? ' (' . $age . ')' : '' ?></dd>
            <dt>Area</dt><dd><?= e((string) $area) ?></dd>
            <dt>Senior or PWD</dt><dd><?= ($age !== null && $age >= 60 ? 'Senior citizen ' : '') . ((int) $sel['is_pwd'] ? 'PWD' : '') ?: 'No' ?></dd>
            <dt>Eligible</dt><dd><?= $vs ? '<span class="text-ok">Yes</span>' : '<span class="text-bad">No</span>' ?></dd>
            <dt>Voted</dt><dd><?= $vs && (int) $vs['has_voted'] ? '<span class="text-bad">Yes, ' . e(fmt_date($vs['voted_on'])) . ' through ' . e($vs['channel']) . '</span>' : 'Not yet' ?></dd>
            <?php if ($pass): ?><dt>Current pass</dt><dd><?= e($pass['status'] === 'in_use' ? 'In use at a kiosk' : 'Issued, valid until ' . date('g:i A', strtotime($pass['expires_at']))) ?></dd><?php endif; ?>
          </dl>
          <?php if (!$sel['photo_file']): ?><p class="small text-warn">No photo on file. Check a valid ID with the member's name and birth date.</p><?php endif; ?>
        </div>
      </div>
    </div>
    <form method="post" class="card">
      <?= csrf_field() ?><input type="hidden" name="action" value="issue"><input type="hidden" name="member_id" value="<?= (int) $sel['id'] ?>"><input type="hidden" name="q" value="<?= e($q) ?>">
      <h2>Issue a kiosk pass</h2>
      <label class="check"><input type="checkbox" name="id_checked" value="1" required> I compared this person with the photo on file and a valid ID.</label>
      <label class="check"><input type="checkbox" name="assisted" value="1" id="assisted"> The member asked for help to vote</label>
      <div class="fieldset" data-show-checked="assisted">
        <div class="field"><label for="assistor_name">Assistor's full name</label><input type="text" id="assistor_name" name="assistor_name"></div>
        <div class="fields-2">
          <div class="field"><label for="assistor_type">Assistor</label><select id="assistor_type" name="assistor_type"><option value="relative">Relative chosen by the member</option><option value="designated">Assistor designated by ElecCom</option></select></div>
          <div class="field"><label for="relationship">Relationship</label><input type="text" id="relationship" name="relationship" placeholder="Daughter"></div>
        </div>
        <p class="help mb-0">One assistor may help at most <?= (int) $e['assist_limit'] ?> member(s) in this election.</p>
      </div>
      <button class="btn btn-lg"<?= $vs && !(int) $vs['has_voted'] && channel_open_now($e, 'kiosk') ? '' : ' disabled' ?>>Verify and issue pass</button>
    </form>
  </div>
<?php endif; ?>
<?php endif; ?>
<div data-help-poll="<?= e(url('officer/help_api.php')) ?>"></div>
<script src="<?= e(asset('js/officer.js')) ?>" defer></script>
<?php
staff_footer();
