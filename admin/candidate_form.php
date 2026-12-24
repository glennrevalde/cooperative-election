<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_READ);
$id = get_int('id') ?: post_int('id');
$c = candidate_full($id);
if (!$c) {
    abort(404, 'Candidate not found.');
}
$e = election_get((int) $c['election_id']);
$editable = election_setup_open($e) && has_role(ROLE_CHAIR, ROLE_ELECOM);
$member = member_by_id((int) $c['member_id']);
$positions = rows('SELECT * FROM positions WHERE election_id = ? ORDER BY display_order', [$e['id']]);

if (is_post()) {
    if (!$editable) {
        abort(409, 'The candidate can be changed only before the ballot is locked.');
    }
    $action = post('action');
    if ($action === 'profile') {
        $res = candidate_save_profile($id, $_POST, true);
        $pos = row('SELECT * FROM positions WHERE id = ? AND election_id = ?', [post_int('position_id'), $e['id']]);
        if ($res['ok'] && $pos && (int) $pos['id'] !== (int) $c['position_id']) {
            update('candidates', ['position_id' => $pos['id'], 'status' => 'pending', 'ballot_order' => 0], 'id = ?', [$id]);
            q('DELETE FROM candidate_screening WHERE candidate_id = ?', [$id]);
        }
        if ($res['ok'] && !empty($_FILES['photo']['name'])) {
            $ph = photo_store($_FILES['photo']);
            if ($ph['ok']) {
                update('candidates', ['photo_file' => $ph['photo'], 'thumb_file' => $ph['thumb']], 'id = ?', [$id]);
            } else {
                $res = ['ok' => false, 'error' => $ph['error']];
            }
        }
        if ($res['ok']) {
            audit('config_change', ['what' => 'candidate profile updated', 'candidate' => $c['ballot_name']], ['election_id' => (int) $e['id']]);
            flash('success', 'Candidate saved.');
        } else {
            flash('error', $res['error']);
        }
    } elseif ($action === 'document') {
        $doc = document_store($_FILES['doc'] ?? []);
        if ($doc['ok']) {
            insert('candidate_documents', ['candidate_id' => $id, 'doc_type' => clean_text((string) post('doc_type'), 60) ?: 'Document', 'file_name' => $doc['file'], 'original_name' => $doc['original'], 'mime' => $doc['mime'], 'uploaded_by' => staff_user()['id'], 'uploaded_at' => now()]);
            audit('config_change', ['what' => 'screening document uploaded', 'candidate' => $c['ballot_name']], ['election_id' => (int) $e['id']]);
            flash('success', 'Document uploaded.');
        } else {
            flash('error', $doc['error']);
        }
    } elseif ($action === 'delete_doc') {
        $d = row('SELECT * FROM candidate_documents WHERE id = ? AND candidate_id = ?', [post_int('doc_id'), $id]);
        if ($d) {
            q('DELETE FROM candidate_documents WHERE id = ?', [$d['id']]);
            @unlink(storage_path('uploads/docs/' . $d['file_name']));
            flash('success', 'Document removed.');
        }
    } elseif ($action === 'withdraw') {
        update('candidates', ['status' => 'withdrawn', 'screening_reason' => clean_text((string) post('reason'), 500), 'updated_at' => now()], 'id = ?', [$id]);
        audit('config_change', ['what' => 'candidate withdrawn', 'candidate' => $c['ballot_name']], ['election_id' => (int) $e['id']]);
        flash('success', 'Candidacy withdrawn.');
    } elseif ($action === 'delete') {
        q('DELETE FROM candidates WHERE id = ?', [$id]);
        audit('config_change', ['what' => 'candidate deleted', 'candidate' => $c['ballot_name']], ['election_id' => (int) $e['id']]);
        flash('success', 'Candidate deleted.');
        redirect('admin/candidates.php', ['election' => $e['id']]);
    }
    redirect('admin/candidate_form.php', ['id' => $id]);
}

$docs = rows('SELECT * FROM candidate_documents WHERE candidate_id = ? ORDER BY id', [$id]);
staff_header($c['ballot_name'], '<a class="btn btn-light" href="' . e(url('admin/candidates.php', ['election' => $e['id']])) . '">All candidates</a>', ['wide' => true, 'sub' => e($c['position_name']) . '. Member ' . e($member['member_no']) . '. Status: ' . e(ucfirst($c['status']))]);
require __DIR__ . '/../candidate/_profile_form.php';
?>
<div class="grid grid-2">
  <div class="card">
    <h2>Screening documents</h2>
    <p class="small muted">Certificate of candidacy, clearances and other papers. Seen only by the Election Committee, never shown to voters.</p>
    <ul>
      <?php foreach ($docs as $d): ?>
        <li class="row-between"><a href="<?= e(url('download.php', ['t' => 'doc', 'f' => $d['file_name']])) ?>"><?= e($d['doc_type']) ?>: <?= e($d['original_name']) ?></a>
          <?php if ($editable): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="delete_doc"><input type="hidden" name="doc_id" value="<?= (int) $d['id'] ?>"><button class="btn btn-sm btn-light">Remove</button></form><?php endif; ?></li>
      <?php endforeach; ?>
      <?php if (!$docs): ?><li class="muted">None uploaded.</li><?php endif; ?>
    </ul>
    <?php if ($editable): ?>
      <form method="post" enctype="multipart/form-data" class="fieldset"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="document">
        <div class="fields-2"><div class="field"><label>Type</label><input type="text" name="doc_type" placeholder="Certificate of candidacy"></div><div class="field"><label>File (PDF, JPG, PNG)</label><input type="file" name="doc" required></div></div>
        <button class="btn btn-sm btn-light">Upload</button></form>
    <?php endif; ?>
  </div>
  <div class="card">
    <h2>Member record</h2>
    <dl class="dl">
      <dt>Name</dt><dd><?= e(member_name($member)) ?></dd>
      <dt>Admitted</dt><dd><?= e(fmt_date($member['date_admitted'])) ?> (<?= years_between($member['date_admitted']) ?> years)</dd>
      <dt>Type and status</dt><dd><?= e(ucfirst($member['membership_type'])) ?>, <?= e($member['status']) ?></dd>
      <dt>Share capital</dt><dd><?= e(fmt_money($member['share_capital'])) ?></dd>
      <dt>Loan</dt><dd><?= e(ucfirst($member['loan_status'])) ?></dd>
    </dl>
    <?php if ($editable): ?>
      <hr>
      <form method="post" class="row" data-confirm="Mark this candidacy as withdrawn?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="withdraw"><input type="text" name="reason" placeholder="Reason for withdrawal" class="inline-input"><button class="btn btn-sm btn-light">Withdraw</button></form>
      <form method="post" class="mt" data-confirm="Delete this candidate completely?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-danger">Delete candidate</button></form>
    <?php endif; ?>
  </div>
</div>
<?php
staff_footer();
