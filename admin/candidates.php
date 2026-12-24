<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_READ);
$e = election_or_404(get_int('election') ?: post_int('election'));
$eid = (int) $e['id'];
$canEdit = has_role(ROLE_CHAIR, ROLE_ELECOM);
$setup = election_setup_open($e);

if (is_post()) {
    if (!$canEdit || !$setup) {
        abort(409, 'Candidates can be changed only before the ballot is locked, by the Election Committee.');
    }
    if (post('action') === 'add') {
        $m = member_by_no((string) post('member_no'));
        $pos = row('SELECT * FROM positions WHERE id = ? AND election_id = ?', [post_int('position_id'), $eid]);
        if (!$m) {
            flash('error', 'No member has that member number.');
        } elseif (!$pos) {
            flash('error', 'Choose a position.');
        } elseif (val('SELECT id FROM candidates WHERE election_id = ? AND member_id = ?', [$eid, $m['id']])) {
            flash('error', 'This member is already a candidate in this election.');
        } else {
            $mi = trim($m['middle_name']) !== '' ? ' ' . mb_substr($m['middle_name'], 0, 1) . '.' : '';
            $id = insert('candidates', [
                'coop_id' => coop_id(), 'election_id' => $eid, 'position_id' => $pos['id'], 'member_id' => $m['id'],
                'ballot_name' => mb_strtoupper($m['last_name']) . ', ' . $m['first_name'] . $mi . ($m['suffix'] ? ' ' . $m['suffix'] : ''),
                'area_id' => $m['area_id'], 'years_member' => min(255, years_between($m['date_admitted'])),
                'status' => 'pending', 'created_at' => now(),
            ]);
            audit('config_change', ['what' => 'candidate filed', 'member_no' => $m['member_no'], 'position' => $pos['name']], ['election_id' => $eid, 'member_id' => (int) $m['id']]);
            flash('success', 'Candidate added. Complete the profile and photo.');
            redirect('admin/candidate_form.php', ['id' => $id]);
        }
    } elseif (post('action') === 'order' && $e['ballot_order_mode'] === 'lots') {
        foreach ((array) ($_POST['order'] ?? []) as $cid => $n) {
            update('candidates', ['ballot_order' => max(0, (int) $n)], 'id = ? AND election_id = ?', [(int) $cid, $eid]);
        }
        audit('config_change', ['what' => 'ballot order from draw of lots', 'order' => $_POST['order'] ?? []], ['election_id' => $eid]);
        flash('success', 'Ballot order saved.');
    }
    redirect('admin/candidates.php', ['election' => $eid]);
}

$positions = rows('SELECT * FROM positions WHERE election_id = ? ORDER BY display_order, id', [$eid]);
$actions = '<a class="btn btn-light" href="' . e(url('admin/election_view.php', ['id' => $eid])) . '">Back to election</a>'
    . '<a class="btn btn-light" href="' . e(url('admin/screening.php', ['election' => $eid])) . '">Screening</a>'
    . '<a class="btn btn-light" href="' . e(url('admin/reports/candidate_list.php', ['election' => $eid])) . '">Printable list</a>';
staff_header('Candidates', $actions, ['wide' => true, 'sub' => e($e['title'])]);

if ($canEdit && $setup && $positions): ?>
  <div class="card">
    <h2>File a candidacy</h2>
    <form method="post" class="row">
      <?= csrf_field() ?><input type="hidden" name="election" value="<?= $eid ?>"><input type="hidden" name="action" value="add">
      <input type="text" name="member_no" required placeholder="Member number" class="inline-input">
      <select name="position_id" required class="inline-input"><option value="">Position</option><?php foreach ($positions as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select>
      <button class="btn">Add candidate</button>
    </form>
    <p class="small muted mt mb-0">Members can also file online during Candidate Filing from the member portal.</p>
  </div>
<?php endif;

$lots = $e['ballot_order_mode'] === 'lots' && $setup && $canEdit;
if ($lots) {
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="election" value="' . $eid . '"><input type="hidden" name="action" value="order">';
}
foreach ($positions as $p):
    $cands = rows('SELECT c.*, m.member_no, a.name AS area_name FROM candidates c JOIN members m ON m.id = c.member_id LEFT JOIN member_areas a ON a.id = c.area_id WHERE c.position_id = ? ORDER BY c.ballot_order, c.ballot_name', [$p['id']]);
    ?>
  <div class="card">
    <div class="card-head"><h2><?= e($p['name']) ?></h2><span class="muted small"><?= (int) $p['vacancies'] ?> seat(s), vote for up to <?= (int) $p['max_votes'] ?></span></div>
    <div class="table-wrap"><table class="table stack-sm">
      <thead><tr><th></th><th>Ballot name</th><th>Member no.</th><th>Area</th><th>Status</th><?= $lots ? '<th>Draw order</th>' : '<th class="num">Order</th>' ?><th></th></tr></thead>
      <tbody>
      <?php foreach ($cands as $c): ?>
        <tr>
          <td data-label="Photo"><img class="thumb" src="<?= e(image_url($c['thumb_file'])) ?>" alt=""></td>
          <td data-label="Ballot name"><strong><?= e($c['ballot_name']) ?></strong><?= $c['nickname'] ? ' <span class="muted">"' . e($c['nickname']) . '"</span>' : '' ?><?= (int) $c['filed_by_member'] ? '<div class="small muted">Filed online</div>' : '' ?></td>
          <td data-label="Member no." class="mono"><?= e($c['member_no']) ?></td>
          <td data-label="Area"><?= e($c['area_name'] ?? '') ?></td>
          <td data-label="Status"><?= $c['status'] === 'qualified' ? '<span class="text-ok">Qualified</span>' : ($c['status'] === 'disqualified' ? '<span class="text-bad">Disqualified</span>' : ($c['status'] === 'withdrawn' ? 'Withdrawn' : '<span class="text-warn">Not screened</span>')) ?></td>
          <?php if ($lots): ?>
            <td data-label="Draw order"><input type="number" min="0" name="order[<?= (int) $c['id'] ?>]" value="<?= (int) $c['ballot_order'] ?>" class="inline-input"></td>
          <?php else: ?>
            <td data-label="Order" class="num"><?= (int) $c['ballot_order'] ?: '' ?></td>
          <?php endif; ?>
          <td class="actions"><a class="btn btn-sm btn-light" href="<?= e(url('admin/candidate_form.php', ['id' => $c['id']])) ?>"><?= $setup && $canEdit ? 'Edit' : 'View' ?></a>
            <?php if ($canEdit && in_array($e['status'], ['filing', 'screening', 'list_frozen'], true)): ?><a class="btn btn-sm btn-light" href="<?= e(url('admin/screening.php', ['election' => $eid, 'candidate' => $c['id']])) ?>">Screen</a><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$cands): ?><tr><td colspan="7" class="muted">No candidates yet.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
<?php endforeach;
if ($lots) {
    echo '<div class="card row-between"><span class="small muted">Enter the order drawn by lots in front of the watchers. Every candidate in a position needs a different number.</span><button class="btn">Save ballot order</button></div></form>';
}
if (!$positions) {
    echo '<div class="card"><p class="muted mb-0">Add positions first.</p></div>';
}
staff_footer();
