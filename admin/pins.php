<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_ELECOM);
$e = election_or_404(get_int('election') ?: post_int('election'));
$eid = (int) $e['id'];
if (!in_array($e['status'], ['ballot_locked', 'open'], true)) {
    abort(409, 'PINs and links are issued after the ballot is locked and while voting is open.');
}

$slips = null;
if (is_post()) {
    $scope = post('scope');
    $nos = array_filter(array_map('trim', preg_split('/[\s,;]+/', (string) post('member_nos'))));
    if ($scope === 'list' && $nos) {
        $ids = array_column(rows('SELECT m.id FROM members m JOIN voter_status vs ON vs.member_id = m.id AND vs.election_id = ? WHERE m.coop_id = ? AND vs.has_voted = 0 AND m.member_no IN (' . in_placeholders($nos) . ')', array_merge([$eid, coop_id()], $nos)), 'id');
    } else {
        $ids = array_column(rows("SELECT vs.member_id AS id FROM voter_status vs WHERE vs.election_id = ? AND vs.has_voted = 0 AND NOT EXISTS (SELECT 1 FROM voter_credentials c WHERE c.election_id = vs.election_id AND c.member_id = vs.member_id AND c.cred_type = 'pin' AND c.revoked = 0)", [$eid]), 'id');
    }
    if (post('action') === 'pins') {
        if (!$ids) {
            flash('info', 'No members need a PIN.');
            redirect('admin/pins.php', ['election' => $eid]);
        }
        $pins = pins_generate($eid, array_map('intval', $ids));
        $members = rows('SELECT * FROM members WHERE id IN (' . in_placeholders(array_keys($pins)) . ') ORDER BY last_name, first_name', array_keys($pins));
        $slips = [];
        foreach ($members as $m) {
            $slips[] = ['member' => $m, 'pin' => $pins[$m['id']]];
        }
        audit('print', ['what' => 'PIN slips', 'count' => count($slips)], ['election_id' => $eid]);
    } elseif (post('action') === 'links' && (int) $e['allow_links']) {
        if ($scope !== 'list') {
            $ids = array_column(rows('SELECT member_id AS id FROM voter_status WHERE election_id = ? AND has_voted = 0', [$eid]), 'id');
        }
        $tokens = links_generate($eid, array_map('intval', $ids));
        $members = $tokens ? rows('SELECT * FROM members WHERE id IN (' . in_placeholders(array_keys($tokens)) . ')', array_keys($tokens)) : [];
        $n = 0;
        foreach (['sms', 'email'] as $ch) {
            $n += notice_queue($e, 'credentials', $ch, $members, fn($m) => ['link' => purl('vote/login.php', ['t' => $tokens[$m['id']]])]);
        }
        audit('config_change', ['what' => 'voting links queued', 'members' => count($members), 'messages' => $n], ['election_id' => $eid]);
        flash('success', $n . ' message(s) queued. Send them from Notices.');
        redirect('admin/notices.php', ['election' => $eid]);
    }
}

$issued = (int) val("SELECT COUNT(*) FROM voter_credentials WHERE election_id = ? AND cred_type = 'pin' AND revoked = 0", [$eid]);
$used = (int) val("SELECT COUNT(*) FROM voter_credentials WHERE election_id = ? AND cred_type = 'pin' AND used = 1", [$eid]);

if ($slips !== null) {
    $c = coop();
    render_head('Voting PIN slips', 'print-page');
    echo '<main class="page"><div class="pagebar no-print"><div class="pagebar-title"><h1>Voting PIN slips</h1><p class="pagebar-sub">' . count($slips) . ' slip(s). Shown only once: print now and seal each slip in an envelope.</p></div><div class="pagebar-actions"><button class="btn" data-print>Print</button><a class="btn btn-light" href="' . e(url('admin/pins.php', ['election' => $eid])) . '">Done</a></div></div><div class="slips">';
    foreach ($slips as $s) {
        echo '<div class="slip"><div class="slip-head">' . e($c['name']) . '</div><div class="small">' . e($e['title']) . '</div>';
        echo '<div class="mt"><strong>' . e(member_name($s['member'])) . '</strong><br>Member number: ' . e($s['member']['member_no']) . '</div>';
        echo '<div class="code-big mt">' . e(group_code($s['pin'], 5)) . '</div>';
        echo '<div class="small mt">Vote online at ' . e(purl('vote/index.php')) . ' with your member number and this PIN. Keep it secret. It works once.</div></div>';
    }
    echo '</div></main></body></html>';
    exit;
}

staff_header('Voting PINs and links', '<a class="btn btn-light" href="' . e(url('admin/election_view.php', ['id' => $eid])) . '">Back to election</a>', ['sub' => e($e['title'])]);
?>
<div class="grid grid-3">
  <div class="stat"><div class="stat-label">PINs issued</div><div class="stat-value"><?= $issued ?></div></div>
  <div class="stat"><div class="stat-label">PINs used</div><div class="stat-value"><?= $used ?></div></div>
  <div class="stat"><div class="stat-label">Online sign-in</div><div class="stat-value small"><?= e(['both' => 'Code or PIN', 'otp' => 'Code only', 'pin' => 'PIN only'][$e['auth_methods']]) ?></div></div>
</div>
<div class="grid grid-2 mt-lg">
  <form method="post" class="card" data-confirm="Create new PINs? Any unused older PIN for these members stops working.">
    <?= csrf_field() ?><input type="hidden" name="election" value="<?= $eid ?>"><input type="hidden" name="action" value="pins">
    <h2>Print sealed PIN slips</h2>
    <p class="small muted">PINs are stored only as protected hashes. The printable slips appear once, right after you create them.</p>
    <label class="check"><input type="radio" name="scope" value="missing" checked> Every eligible member who has not voted and has no PIN yet</label>
    <label class="check"><input type="radio" name="scope" value="list"> Only these member numbers (replaces their PIN)</label>
    <textarea name="member_nos" rows="3" placeholder="2024-0001, 2024-0002"></textarea>
    <div class="form-actions"><button class="btn">Create PINs and show slips</button></div>
  </form>
  <form method="post" class="card">
    <?= csrf_field() ?><input type="hidden" name="election" value="<?= $eid ?>"><input type="hidden" name="action" value="links">
    <h2>Personal voting links</h2>
    <?php if ((int) $e['allow_links']): ?>
      <p class="small muted">Sends each member a personal link by SMS and email. After opening it the member still receives a one-time code.</p>
      <label class="check"><input type="radio" name="scope" value="missing" checked> Every eligible member who has not voted</label>
      <label class="check"><input type="radio" name="scope" value="list"> Only these member numbers</label>
      <textarea name="member_nos" rows="3"></textarea>
      <div class="form-actions"><button class="btn">Queue voting links</button></div>
    <?php else: ?>
      <p class="muted">Personal links are switched off in the election settings.</p>
    <?php endif; ?>
  </form>
</div>
<?php
staff_footer();
