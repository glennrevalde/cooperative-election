<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_READ);
$canEdit = has_role(ROLE_CHAIR, ROLE_ELECOM);
$elections = rows('SELECT * FROM elections WHERE coop_id = ? ORDER BY id DESC', [coop_id()]);
$e = get_int('election') ? election_get(get_int('election')) : ($elections[0] ?? null);
$types = ['incident' => 'Incident', 'complaint' => 'Complaint', 'protest' => 'Election protest'];

if (is_post() && $canEdit) {
    $u = staff_user();
    if (post('action') === 'add') {
        $desc = clean_text((string) post('description'), 4000);
        if (mb_strlen($desc) < 5) {
            flash('error', 'Describe what happened.');
        } else {
            $id = insert('incidents', ['coop_id' => coop_id(), 'election_id' => $e['id'] ?? null, 'incident_type' => isset($types[post('incident_type')]) ? post('incident_type') : 'incident', 'reported_by_name' => clean_text((string) post('reported_by_name'), 150), 'description' => $desc, 'recorded_by' => $u['id'], 'recorded_name' => $u['full_name'], 'recorded_at' => now(), 'status' => 'open']);
            audit('incident_recorded', ['incident_id' => $id, 'type' => post('incident_type')], ['election_id' => $e['id'] ?? null, 'flagged' => post('incident_type') === 'protest']);
            flash('success', 'Recorded.');
        }
    } elseif (post('action') === 'resolve') {
        $res = clean_text((string) post('resolution'), 4000);
        if (mb_strlen($res) < 5) {
            flash('error', 'Write the resolution.');
        } else {
            update('incidents', ['status' => 'resolved', 'resolution' => $res, 'resolved_by' => $u['id'], 'resolved_name' => $u['full_name'], 'resolved_at' => now()], 'id = ? AND coop_id = ?', [post_int('incident_id'), coop_id()]);
            audit('incident_resolved', ['incident_id' => post_int('incident_id')], ['election_id' => $e['id'] ?? null]);
            flash('success', 'Resolution saved.');
        }
    }
    redirect('admin/incidents.php', ['election' => $e['id'] ?? 0]);
}

$list = $e ? rows('SELECT * FROM incidents WHERE coop_id = ? AND election_id = ? ORDER BY id DESC', [coop_id(), $e['id']]) : [];
if (get('print') && $e) {
    require __DIR__ . '/reports/_report.php';
    report_start('Incident and Protest Log', $e, url('admin/incidents.php', ['election' => $e['id']]));
    echo '<table class="table report-table"><thead><tr><th>#</th><th>Type</th><th>Reported</th><th>Description</th><th>Resolution</th></tr></thead><tbody>';
    foreach ($list as $i) {
        echo '<tr><td>' . (int) $i['id'] . '</td><td>' . e($types[$i['incident_type']] ?? $i['incident_type']) . '</td><td>' . e(fmt_date($i['recorded_at'], true)) . '<br>' . e($i['reported_by_name']) . '</td><td>' . nl2br(e($i['description'])) . '</td><td>' . ($i['status'] === 'resolved' ? nl2br(e((string) $i['resolution'])) . '<br><span class="small">' . e($i['resolved_name'] . ', ' . fmt_date($i['resolved_at'], true)) . '</span>' : 'Open') . '</td></tr>';
    }
    echo '</tbody></table>';
    report_signatures(false);
    report_end();
    exit;
}

staff_header('Incidents and protests', election_picker($elections, (int) ($e['id'] ?? 0), 'admin/incidents.php') . ($e ? '<a class="btn btn-light" href="' . e(url('admin/incidents.php', ['election' => $e['id'], 'print' => 1])) . '">Print log</a>' : ''), ['wide' => true]);
if ($canEdit && $e): ?>
  <form method="post" class="card">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <h2>Record</h2>
    <div class="fields-2">
      <div class="field"><label>Type</label><select name="incident_type"><?php foreach ($types as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Reported by</label><input type="text" name="reported_by_name" placeholder="Name of member, watcher or officer"></div>
    </div>
    <div class="field"><label>What happened</label><textarea name="description" rows="3" required></textarea></div>
    <button class="btn">Record</button>
  </form>
<?php endif; ?>
<?php foreach ($list as $i): ?>
  <div class="card">
    <div class="card-head"><h2><?= e($types[$i['incident_type']] ?? $i['incident_type']) ?> #<?= (int) $i['id'] ?></h2><span><?= $i['status'] === 'resolved' ? '<span class="text-ok">Resolved</span>' : '<span class="text-warn">Open</span>' ?></span></div>
    <p class="small muted">Recorded <?= e(fmt_date($i['recorded_at'], true)) ?> by <?= e($i['recorded_name']) ?><?= $i['reported_by_name'] ? '. Reported by ' . e($i['reported_by_name']) : '' ?>.</p>
    <p><?= nl2br(e($i['description'])) ?></p>
    <?php if ($i['status'] === 'resolved'): ?>
      <div class="fieldset"><strong>Resolution</strong><p class="mb-0"><?= nl2br(e((string) $i['resolution'])) ?></p><p class="small muted mb-0"><?= e($i['resolved_name']) ?>, <?= e(fmt_date($i['resolved_at'], true)) ?></p></div>
    <?php elseif ($canEdit): ?>
      <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="resolve"><input type="hidden" name="incident_id" value="<?= (int) $i['id'] ?>"><input type="text" name="resolution" placeholder="Decision or action taken" class="inline-input" required><button class="btn btn-sm">Resolve</button></form>
    <?php endif; ?>
  </div>
<?php endforeach;
if (!$list) {
    echo '<div class="card"><p class="muted mb-0">Nothing recorded.</p></div>';
}
staff_footer();
