<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_READ);
$canEdit = has_role(ROLE_CHAIR, ROLE_ELECOM);

if (is_post() && post('action') === 'create') {
    if (!$canEdit) {
        abort(403);
    }
    $title = clean_text((string) post('title'), 191);
    $date = (string) post('assembly_date');
    if ($title === '') {
        flash('error', 'Enter a title, for example "2027 Annual General Assembly Election".');
        redirect('admin/elections.php#new');
    }
    $id = tx(function () use ($title, $date) {
        $id = insert('elections', [
            'coop_id' => coop_id(), 'title' => $title, 'description' => clean_text((string) post('description'), 2000),
            'assembly_date' => v_date($date) ? $date : null, 'venue' => clean_text((string) post('venue'), 255),
            'status' => 'draft', 'status_changed_at' => now(), 'created_by' => staff_user()['id'], 'created_at' => now(),
            'notice_text' => "Voting is done online or at the voting kiosks at the venue. Senior citizens, persons with disability and members who need help may use the kiosks, where an officer will assist.\nEach regular member in good standing may vote once.",
        ]);
        insert('eligibility_rules', ['election_id' => $id, 'rule_type' => 'regular_only', 'rule_value' => '', 'label' => eligibility_rule_types()['regular_only']]);
        insert('eligibility_rules', ['election_id' => $id, 'rule_type' => 'active_only', 'rule_value' => '', 'label' => eligibility_rule_types()['active_only']]);
        insert('channel_windows', ['election_id' => $id, 'channel' => 'online']);
        insert('channel_windows', ['election_id' => $id, 'channel' => 'kiosk']);
        return $id;
    });
    audit('config_change', ['what' => 'election created', 'title' => $title], ['election_id' => $id]);
    flash('success', 'Election created. Add the positions next.');
    redirect('admin/election_view.php', ['id' => $id]);
}

$list = rows('SELECT e.*, (SELECT COUNT(*) FROM positions p WHERE p.election_id = e.id) AS positions, (SELECT COUNT(*) FROM candidates c WHERE c.election_id = e.id) AS candidates FROM elections e WHERE e.coop_id = ? ORDER BY e.id DESC', [coop_id()]);
staff_header('Elections', $canEdit ? '<a class="btn" href="#new">New election</a>' : '', ['wide' => true]);
?>
<div class="card">
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>Election</th><th>Assembly date</th><th>Status</th><th class="num">Positions</th><th class="num">Candidates</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $e): ?>
      <tr>
        <td data-label="Election"><strong><?= e($e['title']) ?></strong><div class="small muted"><?= e($e['venue']) ?></div></td>
        <td data-label="Assembly date"><?= e(fmt_date($e['assembly_date'])) ?></td>
        <td data-label="Status"><?= e(status_label($e['status'])) ?></td>
        <td data-label="Positions" class="num"><?= (int) $e['positions'] ?></td>
        <td data-label="Candidates" class="num"><?= (int) $e['candidates'] ?></td>
        <td class="actions"><a class="btn btn-sm btn-light" href="<?= e(url('admin/election_view.php', ['id' => $e['id']])) ?>">Open</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="6" class="muted">No elections yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php if ($canEdit): ?>
<div class="card" id="new">
  <h2>New election</h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="create">
    <div class="fields-3">
      <div class="field"><label for="title">Title</label><input type="text" id="title" name="title" required placeholder="2027 Annual General Assembly Election"></div>
      <div class="field"><label for="assembly_date">Assembly date</label><input type="date" id="assembly_date" name="assembly_date"></div>
      <div class="field"><label for="venue">Venue</label><input type="text" id="venue" name="venue" placeholder="Main office function hall"></div>
    </div>
    <div class="field"><label for="description">Description</label><textarea id="description" name="description" rows="3"></textarea></div>
    <button class="btn">Create election</button>
  </form>
</div>
<?php endif;
staff_footer();
