<?php
/*
 * Candidate profile form, shared by the staff page (admin/candidate_form.php)
 * and the candidate portal (candidate/profile.php).
 * Expects: $c (candidate_full row), $editable (bool), $id (candidate id).
 * Staff mode when $positions is set.
 */
$staffMode = isset($positions);
$repeatTraining = function (array $t = []) {
    return '<div class="repeat-row"><input type="text" name="t_title[]" placeholder="Title" value="' . e($t['title'] ?? '') . '"><input type="text" name="t_provider[]" placeholder="Given by" value="' . e($t['provider'] ?? '') . '"><input type="number" name="t_year[]" placeholder="Year" value="' . e($t['year'] ?? '') . '"><button type="button" class="btn btn-sm btn-light" data-remove>Remove</button></div>';
};
$repeatHeld = function (array $h = []) {
    return '<div class="repeat-row two"><input type="text" name="h_title[]" placeholder="Position" value="' . e($h['position_title'] ?? '') . '"><input type="text" name="h_years[]" placeholder="Years, e.g. 2019-2023" value="' . e($h['years'] ?? '') . '"><button type="button" class="btn btn-sm btn-light" data-remove>Remove</button></div>';
};
$repeatOther = function (array $o = []) {
    return '<div class="repeat-row one"><input type="text" name="o_desc[]" placeholder="Qualification" value="' . e($o['description'] ?? '') . '"><button type="button" class="btn btn-sm btn-light" data-remove>Remove</button></div>';
};
?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>"><input type="hidden" name="action" value="profile">
  <fieldset class="grid grid-2"<?= $editable ? '' : ' disabled' ?>>
    <div class="card">
      <h2>Profile</h2>
      <div class="row">
        <img src="<?= e(image_url($c['photo_file'])) ?>" alt="Candidate photo" class="thumb">
        <div class="field mb-0"><label for="photo">Photo (JPG or PNG, up to 5 MB)</label><input type="file" id="photo" name="photo" accept="image/jpeg,image/png">
          <div class="help">A clear, recent portrait. It is cropped to 4:5.</div></div>
      </div>
      <?php if ($staffMode): ?>
        <div class="fields-2 mt">
          <div class="field"><label for="ballot_name">Ballot name</label><input type="text" id="ballot_name" name="ballot_name" value="<?= e($c['ballot_name']) ?>" required><div class="help">Surname first, as it will appear on the ballot.</div></div>
          <div class="field"><label for="position_id">Position</label><select id="position_id" name="position_id"><?php foreach ($positions as $p): ?><option value="<?= (int) $p['id'] ?>"<?= selected($p['id'], $c['position_id']) ?>><?= e($p['name']) ?></option><?php endforeach; ?></select><div class="help">Changing it sends the candidate back to screening.</div></div>
          <div class="field"><label for="years_member">Years as member</label><input type="number" id="years_member" name="years_member" min="0" value="<?= (int) $c['years_member'] ?>"></div>
        </div>
      <?php else: ?>
        <p class="mt"><strong><?= e($c['ballot_name']) ?></strong>, <?= e($c['position_name']) ?></p>
      <?php endif; ?>
      <div class="fields-2">
        <div class="field"><label for="nickname">Nickname (optional)</label><input type="text" id="nickname" name="nickname" value="<?= e($c['nickname']) ?>"></div>
        <div class="field"><label for="occupation">Occupation</label><input type="text" id="occupation" name="occupation" value="<?= e($c['occupation']) ?>"></div>
      </div>
      <div class="field"><label for="education">Educational attainment</label><input type="text" id="education" name="education" value="<?= e($c['education']) ?>"></div>
      <div class="field"><label for="statement">Statement or platform (up to 500 characters)</label><textarea id="statement" name="statement" maxlength="500" rows="4"><?= e($c['statement']) ?></textarea></div>
    </div>
    <div class="card">
      <h2>Qualifications</h2>
      <div data-repeat>
        <div class="label">Trainings and seminars</div>
        <div class="repeat-list"><?php foreach ($c['trainings'] as $t) { echo $repeatTraining($t); } ?></div>
        <template><?= $repeatTraining() ?></template>
        <button type="button" class="btn btn-sm btn-light" data-add>Add training</button>
      </div>
      <div data-repeat class="mt-lg">
        <div class="label">Cooperative positions held</div>
        <div class="repeat-list"><?php foreach ($c['held'] as $h) { echo $repeatHeld($h); } ?></div>
        <template><?= $repeatHeld() ?></template>
        <button type="button" class="btn btn-sm btn-light" data-add>Add position held</button>
      </div>
      <div data-repeat class="mt-lg">
        <div class="label">Other qualifications</div>
        <div class="repeat-list"><?php foreach ($c['others'] as $o) { echo $repeatOther($o); } ?></div>
        <template><?= $repeatOther() ?></template>
        <button type="button" class="btn btn-sm btn-light" data-add>Add qualification</button>
      </div>
    </div>
  </fieldset>
  <?php if ($editable): ?><div class="form-actions"><button class="btn btn-lg">Save profile</button></div><?php endif; ?>
</form>
