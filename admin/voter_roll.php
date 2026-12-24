<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_READ);
$e = election_or_404(get_int('election') ?: post_int('election'));
$eid = (int) $e['id'];
$canEdit = has_role(ROLE_CHAIR, ROLE_ELECOM);
$frozen = status_at_least($e, 'list_frozen');

if (is_post() && post('action') === 'override') {
    if (!$canEdit) {
        abort(403);
    }
    $res = voter_roll_override($e, post_int('member_id'), post('eligible') === '1', (string) post('reason'));
    flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Eligibility changed and recorded in the audit log.' : $res['error']);
    redirect('admin/voter_roll.php', ['election' => $eid, 'q' => get('q')]);
}

$filter = get('show', 'all');
$q = get('q');
if ($frozen) {
    $where = 'r.election_id = ?';
    $params = [$eid];
    if ($filter === 'eligible') {
        $where .= ' AND r.eligible = 1';
    } elseif ($filter === 'ineligible') {
        $where .= ' AND r.eligible = 0';
    } elseif ($filter === 'changed') {
        $where .= ' AND r.override_by IS NOT NULL';
    }
    if ($q !== '') {
        $where .= ' AND (m.member_no LIKE ? OR m.last_name LIKE ? OR m.first_name LIKE ?)';
        array_push($params, "%$q%", "%$q%", "%$q%");
    }
    $list = rows("SELECT r.*, m.member_no, m.last_name, m.first_name, m.middle_name, m.suffix, a.name AS area_name, vs.has_voted, vs.channel FROM voter_roll r JOIN members m ON m.id = r.member_id LEFT JOIN member_areas a ON a.id = m.area_id LEFT JOIN voter_status vs ON vs.election_id = r.election_id AND vs.member_id = r.member_id WHERE $where ORDER BY m.last_name, m.first_name LIMIT 500", $params);
    $tot = ['eligible' => (int) val('SELECT COUNT(*) FROM voter_roll WHERE election_id = ? AND eligible = 1', [$eid]), 'ineligible' => (int) val('SELECT COUNT(*) FROM voter_roll WHERE election_id = ? AND eligible = 0', [$eid])];
} else {
    $preview = voter_roll_preview($e);
    $tot = ['eligible' => count(array_filter($preview, fn($r) => $r['eligible'])), 'ineligible' => count(array_filter($preview, fn($r) => !$r['eligible']))];
}

$actions = '<a class="btn btn-light" href="' . e(url('admin/election_view.php', ['id' => $eid])) . '">Back to election</a>';
if ($frozen) {
    $actions .= '<a class="btn btn-light" href="' . e(url('admin/reports/voter_list.php', ['election' => $eid])) . '">Print list for posting</a>';
}
staff_header('Voter list', $actions, ['wide' => true, 'sub' => e($e['title'])]);
?>
<div class="grid grid-3">
  <div class="stat"><div class="stat-label">Eligible</div><div class="stat-value"><?= number_format($tot['eligible']) ?></div></div>
  <div class="stat"><div class="stat-label">Not eligible</div><div class="stat-value"><?= number_format($tot['ineligible']) ?></div></div>
  <div class="stat"><div class="stat-label">List</div><div class="stat-value small"><?= $frozen ? 'Frozen' : 'Preview' ?></div><div class="stat-note"><?= $frozen ? 'snapshot taken when the list was frozen' : 'changes as member records change' ?></div></div>
</div>

<?php if (!$frozen): ?>
  <div class="alert alert-info mt-lg">This is a preview using the current member records and the rules on the election page. The list is saved as a snapshot when the Election Committee freezes it.</div>
  <div class="card">
    <h2>Members who would not be eligible</h2>
    <div class="table-wrap"><table class="table stack-sm"><thead><tr><th>Member no.</th><th>Name</th><th>Reason</th></tr></thead><tbody>
    <?php foreach ($preview as $r): if ($r['eligible']) { continue; } ?>
      <tr><td data-label="Member no." class="mono"><?= e($r['member']['member_no']) ?></td><td data-label="Name"><?= e(member_name($r['member'])) ?></td><td data-label="Reason" class="text-bad"><?= e($r['reason']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$tot['ineligible']): ?><tr><td colspan="3" class="muted">Every member meets the rules.</td></tr><?php endif; ?>
    </tbody></table></div>
  </div>
<?php else: ?>
  <?php if ($e['status'] === 'list_frozen'): ?><div class="alert alert-info mt-lg">Claims and objections period: the Election Committee may include or exclude a member with a written reason until the ballot is locked.</div><?php endif; ?>
  <div class="card mt-lg">
    <form method="get" class="row mb-0">
      <input type="hidden" name="election" value="<?= $eid ?>">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Member number or name" class="inline-input">
      <select name="show" class="inline-input"><?php foreach (['all' => 'Everyone', 'eligible' => 'Eligible', 'ineligible' => 'Not eligible', 'changed' => 'Changed by ElecCom'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($k, $filter) ?>><?= $l ?></option><?php endforeach; ?></select>
      <button class="btn btn-light btn-sm">Show</button>
    </form>
  </div>
  <div class="card">
    <div class="table-wrap"><table class="table stack-sm">
      <thead><tr><th>Member no.</th><th>Name</th><th>Area</th><th>Eligible</th><th>Reason</th><th>Voted</th><?= $e['status'] === 'list_frozen' && $canEdit ? '<th>Claim or objection</th>' : '' ?></tr></thead>
      <tbody>
      <?php foreach ($list as $r): ?>
        <tr>
          <td data-label="Member no." class="mono"><?= e($r['member_no']) ?></td>
          <td data-label="Name"><?= e(member_name($r)) ?></td>
          <td data-label="Area"><?= e($r['area_name'] ?? '') ?></td>
          <td data-label="Eligible"><?= (int) $r['eligible'] ? '<span class="text-ok">Yes</span>' : '<span class="text-bad">No</span>' ?></td>
          <td data-label="Reason" class="small"><?= e($r['reason']) ?><?= $r['override_reason'] ? '<div class="muted">ElecCom: ' . e($r['override_reason']) . '</div>' : '' ?></td>
          <td data-label="Voted"><?= (int) $r['has_voted'] ? e(ucfirst((string) $r['channel'])) : '' ?></td>
          <?php if ($e['status'] === 'list_frozen' && $canEdit): ?>
            <td data-label="Claim or objection">
              <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="election" value="<?= $eid ?>"><input type="hidden" name="action" value="override"><input type="hidden" name="member_id" value="<?= (int) $r['member_id'] ?>"><input type="hidden" name="eligible" value="<?= (int) $r['eligible'] ? '0' : '1' ?>">
                <input type="text" name="reason" placeholder="Reason" required class="inline-input"><button class="btn btn-sm btn-light"><?= (int) $r['eligible'] ? 'Exclude' : 'Include' ?></button></form>
            </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="7" class="muted">No members match.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <?php if (count($list) >= 500): ?><p class="small muted mt">Showing the first 500. Use the search to find a member.</p><?php endif; ?>
  </div>
<?php endif;
staff_footer();
