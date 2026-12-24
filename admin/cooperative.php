<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_ADMIN);
$c = coop();

if (is_post()) {
    $data = [
        'name' => clean_text((string) post('name'), 191),
        'short_name' => clean_text((string) post('short_name'), 60),
        'code' => strtolower(clean_text((string) post('code'), 40)),
        'address' => clean_text((string) post('address'), 255),
        'cda_reg_no' => clean_text((string) post('cda_reg_no'), 60),
        'contact_email' => clean_text((string) post('contact_email'), 150),
        'contact_phone' => clean_text((string) post('contact_phone'), 40),
        'color_primary' => (string) post('color_primary'),
        'color_accent' => (string) post('color_accent'),
        'privacy_notice' => clean_text((string) post('privacy_notice'), 5000),
        'updated_at' => now(),
    ];
    $err = [];
    if ($data['name'] === '') {
        $err[] = 'Enter the cooperative name.';
    }
    if (!v_code($data['code'])) {
        $err[] = 'Code: lower-case letters, numbers, dash or underscore.';
    }
    if (!v_email($data['contact_email'])) {
        $err[] = 'The contact email is not valid.';
    }
    if (!v_color($data['color_primary']) || !v_color($data['color_accent'])) {
        $err[] = 'Choose valid colors.';
    }
    if (!empty($_FILES['logo']['name'])) {
        $res = logo_store($_FILES['logo']);
        if ($res['ok']) {
            $data['logo_file'] = $res['file'];
        } else {
            $err[] = $res['error'];
        }
    }
    if (post('remove_logo')) {
        $data['logo_file'] = null;
    }
    if ($err) {
        flash('error', implode(' ', $err));
    } else {
        $before = array_intersect_key($c, $data);
        update('cooperatives', $data, 'id = ?', [$c['id']]);
        audit('config_change', ['what' => 'cooperative profile', 'before' => $before, 'after' => $data]);
        flash('success', 'The cooperative profile was saved.');
    }
    redirect('admin/cooperative.php');
}

staff_header('Cooperative profile', '<a class="btn btn-light" href="' . e(url('admin/settings.php')) . '">Back to setup</a>');
?>
<form method="post" enctype="multipart/form-data" class="grid grid-2">
  <?= csrf_field() ?>
  <div class="card">
    <h2>Details</h2>
    <div class="field"><label for="name">Registered name</label><input type="text" id="name" name="name" required value="<?= e($c['name']) ?>"></div>
    <div class="fields-2">
      <div class="field"><label for="short_name">Short name</label><input type="text" id="short_name" name="short_name" value="<?= e($c['short_name']) ?>"></div>
      <div class="field"><label for="code">Code</label><input type="text" id="code" name="code" required value="<?= e($c['code']) ?>"></div>
    </div>
    <div class="field"><label for="address">Address</label><input type="text" id="address" name="address" value="<?= e($c['address']) ?>"></div>
    <div class="field"><label for="cda_reg_no">CDA registration number</label><input type="text" id="cda_reg_no" name="cda_reg_no" value="<?= e($c['cda_reg_no']) ?>"></div>
    <div class="fields-2">
      <div class="field"><label for="contact_phone">Election Committee phone</label><input type="text" id="contact_phone" name="contact_phone" value="<?= e($c['contact_phone']) ?>"></div>
      <div class="field"><label for="contact_email">Election Committee email</label><input type="email" id="contact_email" name="contact_email" value="<?= e($c['contact_email']) ?>"></div>
    </div>
    <div class="help">Shown to members as the contact for problems or questions.</div>
  </div>
  <div class="card">
    <h2>Look</h2>
    <div class="fields-2">
      <div class="field"><label for="color_primary">Main color</label><input type="color" id="color_primary" name="color_primary" value="<?= e($c['color_primary']) ?>"></div>
      <div class="field"><label for="color_accent">Accent color</label><input type="color" id="color_accent" name="color_accent" value="<?= e($c['color_accent']) ?>"></div>
    </div>
    <div class="field"><label for="logo">Logo (PNG or JPG)</label><input type="file" id="logo" name="logo" accept="image/png,image/jpeg">
      <?php if ($c['logo_file']): ?><div class="row mt"><img src="<?= e(purl('image.php', ['k' => 'logo', 'f' => $c['logo_file']])) ?>" alt="Current logo" class="thumb"><label class="check"><input type="checkbox" name="remove_logo" value="1"> Remove logo</label></div><?php endif; ?>
    </div>
    <div class="field"><label for="privacy_notice">Privacy notice shown before members sign in</label>
      <textarea id="privacy_notice" name="privacy_notice" rows="8"><?= e($c['privacy_notice']) ?></textarea>
      <div class="help">Explain what personal data the election uses, why, who can see it and how long it is kept (Data Privacy Act of 2012).</div></div>
  </div>
  <div class="form-actions"><button class="btn btn-lg">Save profile</button></div>
</form>
<?php
staff_footer();
