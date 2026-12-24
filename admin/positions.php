<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_READ);
$e = election_or_404(get_int('election') ?: post_int('election'));
$eid = (int) $e['id'];
$editable = election_setup_open($e) && has_role(ROLE_CHAIR, ROLE_ELECOM);
$areas = rows('SELECT * FROM member_areas WHERE coop_id = ? ORDER BY name', [coop_id()]);
$tieRules = ['draw_lots' => 'Draw lots in front of watchers', 'runoff' => 'Run-off vote', 'bylaws' => 'As stated in the by-laws'];

function position_own(int $id, int $eid): ?array
{
    return row('SELECT * FROM positions WHERE id = ? AND election_id = ?', [$id, $eid]);
}

if (is_post()) {
    if (!$editable) {
        abort(409, 'Positions can be changed only before the ballot is locked, by the Election Committee.');
    }
    $action = post('action');
    if ($action === 'save') {
        $id = post_int('position_id');
        $vac = max(1, min(30, post_int('vacancies', 1)));
        $data = [
            'name' => clean_text((string) post('name'), 150),
            'description' => clean_text((string) post('description'), 1000),
            'vacancies' => $vac,
            'max_votes' => max(1, min($vac, post_int('max_votes', $vac))),
            'display_order' => post_int('display_order'),
            'term_years' => max(1, min(10, post_int('term_years', 2))),
            'area_id' => post_int('area_id') ?: null,
            'area_voters_only' => post('area_voters_only') && post_int('area_id') ? 1 : 0,
            'tie_rule' => isset($tieRules[post('tie_rule')]) ? post('tie_rule') : 'draw_lots',
            'uncontested_mode' => post('uncontested_mode') === 'proclaim' ? 'proclaim' : 'vote',
            'updated_at' => now(),
        ];
        if ($data['name'] === '') {
            flash('error', 'Enter the position name.');
        } elseif ($id && ($p = position_own($id, $eid))) {
            update('positions', $data, 'id = ?', [$id]);
            audit('config_change', ['what' => 'position updated', 'before' => array_intersect_key($p, $data), 'after' => $data], ['election_id' => $eid]);
            flash('success', 'Position saved.');
        } else {
            $data += ['coop_id' => coop_id(), 'election_id' => $eid, 'created_at' => now()];
            if (!$data['display_order']) {
                $data['display_order'] = (int) val('SELECT COALESCE(MAX(display_order), 0) + 1 FROM positions WHERE election_id = ?', [$eid]);
            }
            $pid = insert('positions', $data);
            insert('position_rules', ['position_id' => $pid, 'rule_type' => 'regular_member', 'rule_value' => '', 'label' => position_rule_types()['regular_member']]);
            insert('position_rules', ['position_id' => $pid, 'rule_type' => 'active_member', 'rule_value' => '', 'label' => position_rule_types()['active_member']]);
            audit('config_change', ['what' => 'position added', 'position' => $data['name'], 'vacancies' => $vac], ['election_id' => $eid]);
            flash('success', 'Position added.');
        }
    } elseif ($action === 'delete') {
        $p = position_own(post_int('position_id'), $eid);
        if ($p && !(int) val('SELECT COUNT(*) FROM candidates WHERE position_id = ?', [$p['id']])) {
            q('DELETE FROM positions WHERE id = ?', [$p['id']]);
            audit('config_change', ['what' => 'position removed', 'position' => $p['name']], ['election_id' => $eid]);
            flash('success', 'Position removed.');
        } else {
            flash('error', 'Remove the candidates of this position first.');
        }
    } elseif ($action === 'add_term') {
        $p = position_own(post_int('position_id'), $eid);
        $from = post_int('rank_from');
        $to = post_int('rank_to');
        $years = post_int('term_years');
        if ($p && $from >= 1 && $to >= $from && $to <= (int) $p['vacancies'] && $years >= 1) {
            insert('position_seat_terms', ['position_id' => $p['id'], 'rank_from' => $from, 'rank_to' => $to, 'term_years' => $years]);
            audit('config_change', ['what' => 'seat term added', 'position' => $p['name'], 'ranks' => "$from-$to", 'years' => $years], ['election_id' => $eid]);
            flash('success', 'Term rule added.');
        } else {
            flash('error', 'Ranks must be within the number of vacancies, and years at least 1.');
        }
    } elseif ($action === 'delete_term') {
        q('DELETE t FROM position_seat_terms t JOIN positions p ON p.id = t.position_id WHERE t.id = ? AND p.election_id = ?', [post_int('term_id'), $eid]);
        flash('success', 'Term rule removed.');
    } elseif ($action === 'add_rule') {
        $p = position_own(post_int('position_id'), $eid);
        $type = (string) post('rule_type');
        $types = position_rule_types();
        $value = clean_text((string) post('rule_value'), 100);
        $label = clean_text((string) post('label'), 255);
        if ($p && isset($types[$type])) {
            if (in_array($type, ['min_years_member', 'min_share_capital'], true) && !is_numeric($value)) {
                flash('error', 'Enter a number for this rule.');
            } elseif (in_array($type, ['required_training', 'manual'], true) && $value === '' && $label === '') {
                flash('error', 'Describe the requirement.');
            } else {
                if ($label === '') {
                    $label = $types[$type] . ($value !== '' ? ': ' . ($type === 'min_share_capital' ? fmt_money($value) : $value) : '');
                }
                insert('position_rules', ['position_id' => $p['id'], 'rule_type' => $type, 'rule_value' => $value, 'label' => $label]);
                audit('config_change', ['what' => 'qualification rule added', 'position' => $p['name'], 'rule' => $label], ['election_id' => $eid]);
                flash('success', 'Qualification rule added.');
            }
        }
    } elseif ($action === 'delete_rule') {
        q('DELETE r FROM position_rules r JOIN positions p ON p.id = r.position_id WHERE r.id = ? AND p.election_id = ?', [post_int('rule_id'), $eid]);
        flash('success', 'Rule removed.');
    }
    redirect('admin/positions.php', ['election' => $eid]);
}

$positions = rows('SELECT p.*, a.name AS area_name, (SELECT COUNT(*) FROM candidates c WHERE c.position_id = p.id) AS cands FROM positions p LEFT JOIN member_areas a ON a.id = p.area_id WHERE p.election_id = ? ORDER BY p.display_order, p.id', [$eid]);
staff_header('Positions and vacancies', '<a class="btn btn-light" href="' . e(url('admin/election_view.php', ['id' => $eid])) . '">Back to election</a>' . ($editable ? '<a class="btn" href="#new">Add position</a>' : ''), ['wide' => true, 'sub' => e($e['title'])]);
if (!$editable) {
    echo '<div class="alert alert-info">Positions are read-only now. They can be changed by the Election Committee only before the ballot is locked.</div>';
}

$positionForm = function (?array $p) use ($eid, $areas, $tieRules, $editable) {
    $v = $p ?: ['id' => 0, 'name' => '', 'description' => '', 'vacancies' => 1, 'max_votes' => 1, 'display_order' => 0, 'term_years' => 2, 'area_id' => null, 'area_voters_only' => 0, 'tie_rule' => 'draw_lots', 'uncontested_mode' => 'vote'];
    $fid = 'p' . (int) $v['id'];
    ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="election" value="<?= $eid ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="position_id" value="<?= (int) $v['id'] ?>">
      <fieldset class="fieldset"<?= $editable ? '' : ' disabled' ?>>
      <div class="fields-3">
        <div class="field"><label for="<?= $fid ?>n">Position name</label><input type="text" id="<?= $fid ?>n" name="name" required value="<?= e($v['name']) ?>" placeholder="Board of Directors"></div>
        <div class="field"><label for="<?= $fid ?>v">Vacancies this election</label><input type="number" id="<?= $fid ?>v" name="vacancies" min="1" max="30" value="<?= (int) $v['vacancies'] ?>"></div>
        <div class="field"><label for="<?= $fid ?>m">Maximum votes per voter</label><input type="number" id="<?= $fid ?>m" name="max_votes" min="1" max="30" value="<?= (int) $v['max_votes'] ?>"><div class="help">Usually the same as the vacancies.</div></div>
        <div class="field"><label for="<?= $fid ?>t">Default term (years)</label><input type="number" id="<?= $fid ?>t" name="term_years" min="1" max="10" value="<?= (int) $v['term_years'] ?>"></div>
        <div class="field"><label for="<?= $fid ?>o">Order on the ballot</label><input type="number" id="<?= $fid ?>o" name="display_order" value="<?= (int) $v['display_order'] ?>"></div>
        <div class="field"><label for="<?= $fid ?>a">Area seat (optional)</label><select id="<?= $fid ?>a" name="area_id"><option value="">Open to all areas</option><?php foreach ($areas as $a): ?><option value="<?= (int) $a['id'] ?>"<?= selected($a['id'], $v['area_id']) ?>><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="<?= $fid ?>r">If there is a tie</label><select id="<?= $fid ?>r" name="tie_rule"><?php foreach ($tieRules as $k => $l): ?><option value="<?= $k ?>"<?= selected($k, $v['tie_rule']) ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="<?= $fid ?>u">If candidates equal vacancies</label><select id="<?= $fid ?>u" name="uncontested_mode"><option value="vote"<?= selected('vote', $v['uncontested_mode']) ?>>Still show on the ballot</option><option value="proclaim"<?= selected('proclaim', $v['uncontested_mode']) ?>>Proclaim unopposed (if by-laws allow)</option></select></div>
      </div>
      <label class="check"><input type="checkbox" name="area_voters_only" value="1"<?= checked((int) $v['area_voters_only']) ?>> Only members of that area vote for this seat</label>
      <div class="field"><label for="<?= $fid ?>d">Description</label><input type="text" id="<?= $fid ?>d" name="description" value="<?= e($v['description']) ?>"></div>
      <?php if ($editable): ?><button class="btn btn-sm"><?= $p ? 'Save position' : 'Add position' ?></button><?php endif; ?>
      </fieldset>
    </form>
    <?php
};

foreach ($positions as $p):
    $terms = rows('SELECT * FROM position_seat_terms WHERE position_id = ? ORDER BY rank_from', [$p['id']]);
    $prules = rows('SELECT * FROM position_rules WHERE position_id = ? ORDER BY id', [$p['id']]);
    ?>
  <div class="card">
    <div class="card-head"><h2><?= e($p['name']) ?></h2><span class="muted small"><?= (int) $p['vacancies'] ?> seat(s), <?= (int) $p['cands'] ?> candidate(s)<?= $p['area_name'] ? ', ' . e($p['area_name']) . ' seat' : '' ?></span></div>
    <?php $positionForm($p); ?>
    <div class="grid grid-2 mt">
      <div>
        <h3>Staggered terms</h3>
        <p class="small muted">Example: top 2 serve 2 years, rank 3 serves 1 year. Ranks not covered get the default term of <?= (int) $p['term_years'] ?> years.</p>
        <ul class="small"><?php foreach ($terms as $t): ?><li class="row-between"><span>Rank <?= (int) $t['rank_from'] ?><?= $t['rank_to'] != $t['rank_from'] ? ' to ' . (int) $t['rank_to'] : '' ?>: <?= (int) $t['term_years'] ?> year(s)</span>
          <?php if ($editable): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="election" value="<?= $eid ?>"><input type="hidden" name="action" value="delete_term"><input type="hidden" name="term_id" value="<?= (int) $t['id'] ?>"><button class="btn btn-sm btn-light">Remove</button></form><?php endif; ?></li><?php endforeach; ?>
          <?php if (!$terms): ?><li class="muted">Every seat serves <?= (int) $p['term_years'] ?> years.</li><?php endif; ?></ul>
        <?php if ($editable): ?>
        <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="election" value="<?= $eid ?>"><input type="hidden" name="action" value="add_term"><input type="hidden" name="position_id" value="<?= (int) $p['id'] ?>">
          <label class="small">Ranks <input type="number" name="rank_from" min="1" value="1" class="inline-input"></label>
          <label class="small">to <input type="number" name="rank_to" min="1" value="1" class="inline-input"></label>
          <label class="small">years <input type="number" name="term_years" min="1" value="2" class="inline-input"></label>
          <button class="btn btn-sm btn-light">Add</button></form>
        <?php endif; ?>
      </div>
      <div>
        <h3>Qualifications to run</h3>
        <ul class="small"><?php foreach ($prules as $r): ?><li class="row-between"><span><?= e($r['label']) ?></span>
          <?php if ($editable): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="election" value="<?= $eid ?>"><input type="hidden" name="action" value="delete_rule"><input type="hidden" name="rule_id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-light">Remove</button></form><?php endif; ?></li><?php endforeach; ?></ul>
        <?php if ($editable): ?>
        <form method="post" class="fieldset"><?= csrf_field() ?><input type="hidden" name="election" value="<?= $eid ?>"><input type="hidden" name="action" value="add_rule"><input type="hidden" name="position_id" value="<?= (int) $p['id'] ?>">
          <div class="fields-2">
            <div class="field"><label>Rule</label><select name="rule_type"><?php foreach (position_rule_types() as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label>Value</label><input type="text" name="rule_value" placeholder="5, 10000 or training title"></div>
          </div>
          <div class="field"><label>Label on the checklist (optional)</label><input type="text" name="label" placeholder="Not related within the third degree to a sitting officer"></div>
          <button class="btn btn-sm btn-light">Add rule</button>
        </form>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($editable && !(int) $p['cands']): ?>
      <form method="post" class="mt" data-confirm="Remove this position?"><?= csrf_field() ?><input type="hidden" name="election" value="<?= $eid ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="position_id" value="<?= (int) $p['id'] ?>"><button class="btn btn-sm btn-danger">Remove position</button></form>
    <?php endif; ?>
  </div>
<?php endforeach;
if (!$positions) {
    echo '<div class="card"><p class="muted mb-0">No positions yet.</p></div>';
}
if ($editable) {
    echo '<div class="card" id="new"><h2>Add position</h2>';
    $positionForm(null);
    echo '</div>';
}
staff_footer();
