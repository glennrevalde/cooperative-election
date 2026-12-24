<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_READ);
$e = election_or_404(get_int('election') ?: post_int('election'));
$eid = (int) $e['id'];
$isElecom = has_role(ROLE_CHAIR, ROLE_ELECOM);
$shares = rows('SELECT * FROM key_shares WHERE election_id = ? ORDER BY share_x', [$eid]);
$key = row('SELECT * FROM election_keys WHERE election_id = ?', [$eid]);
$recount = null;

if (is_post()) {
    if (!$isElecom) {
        abort(403);
    }
    $action = post('action');
    $entries = [];
    foreach ((array) ($_POST['pass'] ?? []) as $uid => $pw) {
        $entries[(int) $uid] = (string) $pw;
    }
    if ($action === 'canvass') {
        $res = canvass_run($e, $entries);
        if ($res['ok']) {
            flash('success', 'The votes were counted: ' . $res['summary']['valid'] . ' valid ballot(s), ' . $res['summary']['invalid'] . ' invalid. The key was rebuilt in memory only and discarded.');
        } else {
            flash('error', $res['error']);
        }
        redirect('admin/canvass.php', ['election' => $eid]);
    } elseif ($action === 'recount') {
        $recount = canvass_recount($e, $entries);
        if (!$recount['ok']) {
            flash('error', $recount['error']);
            redirect('admin/canvass.php', ['election' => $eid]);
        }
    } elseif ($action === 'tie') {
        $ordered = [];
        foreach ((array) ($_POST['rank'] ?? []) as $cid => $rank) {
            $ordered[(int) $cid] = (int) $rank;
        }
        asort($ordered);
        $res = tie_resolve(post_int('tie_id'), array_keys($ordered), (string) post('method'), (string) post('witnesses'));
        flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Tie result recorded.' : $res['error']);
        redirect('admin/canvass.php', ['election' => $eid]);
    }
}

$actions = '<a class="btn btn-light" href="' . e(url('admin/election_view.php', ['id' => $eid])) . '">Back to election</a>';
if (status_at_least($e, 'canvassed')) {
    $actions .= '<a class="btn btn-light" href="' . e(url('admin/reports/certificate_of_canvass.php', ['election' => $eid])) . '">Certificate of Canvass</a>';
}
staff_header('Canvass', $actions, ['wide' => true, 'sub' => e($e['title']) . '. ' . e(status_label($e['status']))]);

if ($e['status'] === 'closed'):
    if (!$e['canvass_approved_at']): ?>
      <div class="card"><p>The canvass must first be approved by two Election Committee members. Request "Start the canvass" on the <a href="<?= e(url('admin/election_view.php', ['id' => $eid])) ?>">election page</a>.</p></div>
    <?php else: ?>
      <form method="post" class="card" autocomplete="off" data-confirm="Count the votes now? This decrypts every ballot in memory.">
        <?= csrf_field() ?><input type="hidden" name="election" value="<?= $eid ?>"><input type="hidden" name="action" value="canvass">
        <h2>Decryption session</h2>
        <p>At least <strong><?= (int) $key['threshold'] ?></strong> of the <?= count($shares) ?> key holders type their key passphrase on this screen, in front of the watchers. The election key is rebuilt in memory, every ballot is decrypted and counted, and the key is discarded.</p>
        <p class="small muted">Ballots in the box: <?= (int) $e['ballot_count'] ?>. Members marked as voted: <?= (int) val('SELECT COUNT(*) FROM voter_status WHERE election_id = ? AND has_voted = 1', [$eid]) ?>.</p>
        <div class="fields-3">
          <?php foreach ($shares as $s): ?>
            <div class="field"><label for="pass<?= (int) $s['user_id'] ?>"><?= e($s['holder_name']) ?></label><input type="password" id="pass<?= (int) $s['user_id'] ?>" name="pass[<?= (int) $s['user_id'] ?>]" autocomplete="off"></div>
          <?php endforeach; ?>
        </div>
        <button class="btn btn-lg">Count the votes</button>
      </form>
    <?php endif;
elseif (!status_at_least($e, 'canvassed')): ?>
  <div class="card"><p class="mb-0">The canvass takes place after voting is closed. Candidate vote counts stay hidden until then.</p></div>
<?php else:
    $results = position_results($e);
    $rec = reconciliation($eid);
    $ties = rows("SELECT * FROM tie_breaks WHERE election_id = ? AND status = 'pending'", [$eid]);
    $exports = glob(storage_path('exports/election-' . $eid . '-anonymous-ballots-*.csv')) ?: [];
    rsort($exports);
    ?>
  <div class="grid grid-4">
    <div class="stat"><div class="stat-label">Ballots counted</div><div class="stat-value"><?= (int) $e['ballots_counted'] ?></div><div class="stat-note"><?= (int) $e['invalid_ballots'] ?> invalid</div></div>
    <div class="stat"><div class="stat-label">Members marked voted</div><div class="stat-value"><?= $rec['voted'] ?></div><div class="stat-note">ballots in the box: <?= $rec['box'] ?></div></div>
    <div class="stat"><div class="stat-label">Online / kiosk ballots</div><div class="stat-value"><?= $rec['channels']['online']['ballots'] ?> / <?= $rec['channels']['kiosk']['ballots'] ?></div><div class="stat-note">voters: <?= $rec['channels']['online']['voters'] ?> / <?= $rec['channels']['kiosk']['voters'] ?></div></div>
    <div class="stat"><div class="stat-label">Reconciliation</div><div class="stat-value <?= (int) $e['reconciliation_ok'] === 1 ? 'text-ok' : 'text-bad' ?>"><?= (int) $e['reconciliation_ok'] === 1 ? 'Matches' : 'Mismatch' ?></div><div class="stat-note"><?= e((string) $e['reconciliation_note']) ?></div></div>
  </div>

  <?php foreach ($ties as $t):
      $ids = array_map('intval', explode(',', $t['candidate_ids']));
      $tcands = rows('SELECT id, ballot_name FROM candidates WHERE id IN (' . in_placeholders($ids) . ')', $ids);
      $pos = row('SELECT name FROM positions WHERE id = ?', [$t['position_id']]);
      ?>
    <form method="post" class="card mt-lg">
      <?= csrf_field() ?><input type="hidden" name="election" value="<?= $eid ?>"><input type="hidden" name="action" value="tie"><input type="hidden" name="tie_id" value="<?= (int) $t['id'] ?>">
      <h2>Tie: <?= e($pos['name']) ?></h2>
      <p>These candidates have the same number of votes at rank <?= (int) $t['boundary_rank'] ?>. Break the tie by the rule for this position, then enter the result: 1 for the candidate who places higher.</p>
      <fieldset<?= $isElecom ? '' : ' disabled' ?>>
      <div class="fields-3">
        <?php foreach ($tcands as $i => $c): ?><div class="field"><label><?= e($c['ballot_name']) ?></label><input type="number" name="rank[<?= (int) $c['id'] ?>]" min="1" max="<?= count($tcands) ?>" value="<?= $i + 1 ?>" required></div><?php endforeach; ?>
      </div>
      <div class="fields-2">
        <div class="field"><label>Method used</label><select name="method"><option value="draw_lots"<?= selected('draw_lots', $t['method']) ?>>Draw of lots</option><option value="runoff"<?= selected('runoff', $t['method']) ?>>Run-off vote</option><option value="bylaws"<?= selected('bylaws', $t['method']) ?>>By-laws rule</option></select></div>
        <div class="field"><label>Witnesses</label><input type="text" name="witnesses" required placeholder="Names of the watchers present"></div>
      </div>
      <button class="btn">Record tie result</button>
      </fieldset>
    </form>
  <?php endforeach; ?>

  <?php foreach ($results as $p): ?>
    <div class="card">
      <div class="card-head"><h2><?= e($p['name']) ?></h2><span class="muted small"><?= (int) $p['vacancies'] ?> seat(s)<?= $p['unopposed'] ? ', proclaimed unopposed' : '' ?><?= $p['pending_tie'] ? ', <span class="text-warn">tie to resolve</span>' : '' ?></span></div>
      <div class="table-wrap"><table class="table stack-sm">
        <thead><tr><th class="num">Rank</th><th>Candidate</th><th class="num">Online</th><th class="num">Kiosk</th><th class="num">Total</th><th>Result</th></tr></thead>
        <tbody>
        <?php foreach ($p['candidates'] as $c): ?>
          <tr><td data-label="Rank" class="num"><?= (int) $c['rank'] ?></td><td data-label="Candidate"><strong><?= e($c['ballot_name']) ?></strong></td><td data-label="Online" class="num"><?= (int) $c['online'] ?></td><td data-label="Kiosk" class="num"><?= (int) $c['kiosk'] ?></td><td data-label="Total" class="num"><strong><?= (int) $c['votes'] ?></strong></td>
            <td data-label="Result"><?= $c['winner'] ? '<span class="text-ok">Elected, ' . (int) $c['term_years'] . ' year term</span>' : '' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  <?php endforeach; ?>

  <div class="grid grid-2">
    <div class="card">
      <h2>Anonymous ballots for auditors</h2>
      <p class="small muted">Every counted ballot in random order, without ballot ID or tracking code.</p>
      <?php foreach ($exports as $f): ?><div><a href="<?= e(url('download.php', ['t' => 'export', 'f' => basename($f)])) ?>"><?= e(basename($f)) ?></a></div><?php endforeach; ?>
      <?php if (!$exports): ?><p class="muted">No export file found.</p><?php endif; ?>
    </div>
    <?php if ($shares && $isElecom): ?>
    <form method="post" class="card" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="election" value="<?= $eid ?>"><input type="hidden" name="action" value="recount">
      <h2>Recount (protest period)</h2>
      <p class="small muted">Decrypts again and compares with the official totals. Changes nothing.</p>
      <?php if ($recount): ?>
        <div class="alert <?= $recount['differences'] ? 'alert-error' : 'alert-success' ?>"><?= $recount['differences'] ? count($recount['differences']) . ' candidate total(s) differ.' : 'The recount matches the official totals.' ?></div>
      <?php endif; ?>
      <div class="fields-2"><?php foreach ($shares as $s): ?><div class="field"><label><?= e($s['holder_name']) ?></label><input type="password" name="pass[<?= (int) $s['user_id'] ?>]" autocomplete="off"></div><?php endforeach; ?></div>
      <button class="btn btn-light">Run recount</button>
    </form>
    <?php endif; ?>
  </div>
<?php endif;
staff_footer();
