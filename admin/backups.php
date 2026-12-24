<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(ROLES_ADMIN);

if (is_post() && post('action') === 'backup') {
    try {
        $file = backup_run(db_current(), 'manual');
        flash('success', 'Backup created: ' . basename($file));
    } catch (Throwable $e) {
        flash('error', 'Backup failed: ' . $e->getMessage());
    }
    redirect('admin/backups.php');
}
$code = db_current()['code'];
$files = array_values(array_filter(backup_list(), fn($f) => strpos($f['name'], $code . '-') === 0));
$copy = (string) cfg('backup_copy_dir', '');

staff_header('Backups', '<a class="btn btn-light" href="' . e(url('admin/settings.php')) . '">Back to setup</a>', ['wide' => true]);
?>
<div class="grid grid-2">
  <div class="card">
    <h2>Backup now</h2>
    <p>Creates an encrypted, compressed copy of this election database (<?= e(db_current()['db_name']) ?>).</p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="backup"><button class="btn">Create backup</button></form>
    <p class="small muted mt">Second copy folder: <?= $copy !== '' ? e($copy) . (is_dir($copy) && is_writable($copy) ? '' : ' <span class="text-bad">(not writable)</span>') : 'not set (backup_copy_dir in the configuration)' ?>.</p>
  </div>
  <div class="card">
    <h2>Automatic backups</h2>
    <p class="small">While voting is open, schedule this command every 15 minutes:</p>
    <p class="mono small break">php <?= e(CES_ROOT) ?>/cli/backup.php</p>
    <p class="small">It backs up every election database that has voting open, plus the master database. Use Windows Task Scheduler on XAMPP or cron on Linux (see README).</p>
    <p class="small text-warn">Backups can be opened only with the backup_key from the configuration. Keep a copy of that key somewhere safe.</p>
  </div>
</div>
<div class="card">
  <h2>Backup files</h2>
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>File</th><th>Created</th><th class="num">Size</th><th></th></tr></thead>
    <tbody>
    <?php foreach (array_slice($files, 0, 60) as $f): ?>
      <tr><td data-label="File" class="mono small"><?= e($f['name']) ?></td><td data-label="Created"><?= e(fmt_date($f['time'], true)) ?></td><td data-label="Size" class="num"><?= number_format($f['size'] / 1024, 1) ?> KB</td>
        <td class="actions"><a class="btn btn-sm btn-light" href="<?= e(url('download.php', ['t' => 'backup', 'f' => $f['name']])) ?>">Download</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$files): ?><tr><td colspan="4" class="muted">No backups yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <p class="small muted mt">Restore with: <span class="mono">php cli/restore_backup.php FILE &gt; restore.sql</span>, then import restore.sql into an empty database.</p>
</div>
<?php
staff_footer();
