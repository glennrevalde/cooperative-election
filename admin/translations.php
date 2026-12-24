<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_ADMIN);
$langs = i18n_languages();
$lang = get('lang') ?: (post('lang') ?: (array_keys(array_diff_key($langs, ['en' => 1]))[0] ?? 'fil'));
$lang = preg_replace('/[^a-z]/', '', strtolower($lang));
$defaults = i18n_defaults();
$en = $defaults['en'];

if (is_post()) {
    $n = 0;
    foreach ((array) ($_POST['t'] ?? []) as $key => $text) {
        if (!isset($en[$key])) {
            continue;
        }
        $text = clean_text((string) $text, 1000);
        if ($text === '') {
            q('DELETE FROM translations WHERE coop_id = ? AND lang = ? AND tkey = ?', [coop_id(), $lang, $key]);
        } else {
            q('INSERT INTO translations (coop_id, lang, tkey, ttext) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE ttext = VALUES(ttext)', [coop_id(), $lang, $key, $text]);
            $n++;
        }
    }
    audit('config_change', ['what' => 'translations', 'lang' => $lang, 'texts' => $n]);
    flash('success', 'Translations saved.');
    redirect('admin/translations.php', ['lang' => $lang]);
}

$saved = [];
foreach (rows('SELECT tkey, ttext FROM translations WHERE coop_id = ? AND lang = ?', [coop_id(), $lang]) as $r) {
    $saved[$r['tkey']] = $r['ttext'];
}
$builtin = $defaults[$lang] ?? [];

staff_header('Translations', '<a class="btn btn-light" href="' . e(url('admin/settings.php')) . '">Back to setup</a>', ['wide' => true, 'sub' => 'Text members see on the voting pages and kiosks. Leave a box empty to use the built-in text.']);
?>
<div class="card">
  <form method="get" class="row mb-0">
    <label for="lang" class="label mb-0">Language</label>
    <select id="lang" name="lang" data-autosubmit class="inline-input">
      <?php foreach ($langs as $code => $name): if ($code === 'en') { continue; } ?><option value="<?= e($code) ?>"<?= selected($code, $lang) ?>><?= e($name) ?> (<?= e($code) ?>)</option><?php endforeach; ?>
      <option value="en"<?= selected('en', $lang) ?>>English (en)</option>
    </select>
  </form>
</div>
<form method="post" class="card">
  <?= csrf_field() ?><input type="hidden" name="lang" value="<?= e($lang) ?>">
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>English</th><th><?= e($langs[$lang] ?? $lang) ?></th></tr></thead>
    <tbody>
    <?php foreach ($en as $key => $text): ?>
      <tr><td data-label="English" class="small"><?= e($text) ?></td>
        <td data-label="<?= e($langs[$lang] ?? $lang) ?>"><input type="text" name="t[<?= e($key) ?>]" value="<?= e($saved[$key] ?? '') ?>" placeholder="<?= e($builtin[$key] ?? '') ?>"></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="form-actions"><button class="btn">Save translations</button></div>
</form>
<?php
staff_footer();
