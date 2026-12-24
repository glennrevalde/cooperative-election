<?php
require __DIR__ . '/../includes/bootstrap.php';
use_public_db();
$member = require_member();

$candidacy = row("SELECT c.* FROM candidates c JOIN elections e ON e.id = c.election_id WHERE c.member_id = ? AND e.coop_id = ? AND e.status NOT IN ('archived') ORDER BY c.id DESC LIMIT 1", [$member['id'], coop_id()]);
$filing = null;
foreach (elections_public() as $x) {
    if ($x['status'] === 'filing') {
        $filing = $x;
    }
}

if (is_post() && post('action') === 'file' && $filing && !$candidacy) {
    $pos = row('SELECT * FROM positions WHERE id = ? AND election_id = ?', [post_int('position_id'), $filing['id']]);
    if (!$pos) {
        flash('error', 'Choose a position.');
    } elseif (!post('certify')) {
        flash('error', 'Please confirm the certification.');
    } else {
        $mi = trim($member['middle_name']) !== '' ? ' ' . mb_substr($member['middle_name'], 0, 1) . '.' : '';
        insert('candidates', [
            'coop_id' => coop_id(), 'election_id' => $filing['id'], 'position_id' => $pos['id'], 'member_id' => $member['id'],
            'ballot_name' => mb_strtoupper($member['last_name']) . ', ' . $member['first_name'] . $mi . ($member['suffix'] ? ' ' . $member['suffix'] : ''),
            'area_id' => $member['area_id'], 'years_member' => min(255, years_between($member['date_admitted'])),
            'status' => 'pending', 'filed_by_member' => 1, 'created_at' => now(),
        ]);
        audit('candidacy_filed_online', ['position' => $pos['name']], ['election_id' => (int) $filing['id'], 'member_id' => (int) $member['id']]);
        flash('success', 'Your candidacy was filed. Complete your profile and photo, and submit your documents to the Election Committee.');
    }
    redirect('candidate/profile.php', ['db' => db_current()['code']]);
}

$c = $candidacy ? candidate_full((int) $candidacy['id']) : null;
$e = $c ? election_get((int) $c['election_id']) : null;
$editable = $c && election_setup_open($e) && in_array($c['status'], ['pending', 'qualified'], true);
$id = $c ? (int) $c['id'] : 0;

if (is_post() && post('action') === 'profile' && $c) {
    if (!$editable) {
        abort(409, 'Your profile is locked because the ballot is locked.');
    }
    $res = candidate_save_profile($id, $_POST, false);
    if ($res['ok'] && !empty($_FILES['photo']['name'])) {
        $ph = photo_store($_FILES['photo']);
        if ($ph['ok']) {
            update('candidates', ['photo_file' => $ph['photo'], 'thumb_file' => $ph['thumb']], 'id = ?', [$id]);
        } else {
            $res = ['ok' => false, 'error' => $ph['error']];
        }
    }
    if ($res['ok']) {
        audit('candidate_profile_updated_by_candidate', [], ['election_id' => (int) $e['id'], 'member_id' => (int) $member['id']]);
    }
    flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Your profile was saved.' : $res['error']);
    redirect('candidate/profile.php', ['db' => db_current()['code']]);
}

public_header('My candidacy', ['actions' => $c ? '<a class="btn btn-light" href="' . e(purl('candidate/status.php')) . '">Screening status</a>' : '']);
if (!$c): ?>
  <?php if (!$filing): ?>
    <div class="card"><p class="mb-0">Filing of candidacy is not open right now.</p></div>
  <?php else: $positions = rows('SELECT * FROM positions WHERE election_id = ? ORDER BY display_order', [$filing['id']]); ?>
    <form method="post" class="card">
      <?= csrf_field() ?><input type="hidden" name="action" value="file">
      <h2>File a candidacy: <?= e($filing['title']) ?></h2>
      <div class="field"><label for="position_id">Position</label><select id="position_id" name="position_id" required><option value="">Choose</option><?php foreach ($positions as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?> (<?= (int) $p['vacancies'] ?> seat<?= $p['vacancies'] > 1 ? 's' : '' ?>)</option><?php endforeach; ?></select></div>
      <?php foreach ($positions as $p): $rs = rows('SELECT label FROM position_rules WHERE position_id = ?', [$p['id']]); if (!$rs) { continue; } ?>
        <div class="small"><strong><?= e($p['name']) ?></strong>: <?= e(implode('; ', array_column($rs, 'label'))) ?></div>
      <?php endforeach; ?>
      <label class="check mt"><input type="checkbox" name="certify" value="1"> I certify that the information I give is true and that I meet the qualifications for this position.</label>
      <button class="btn mt">File my candidacy</button>
    </form>
  <?php endif; ?>
<?php else:
    if (!$editable) {
        echo '<div class="alert alert-info">Your profile can no longer be changed. Status: ' . e(ucfirst($c['status'])) . '.</div>';
    }
    require __DIR__ . '/_profile_form.php';
endif;
public_footer();
