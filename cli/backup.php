<?php
/*
 * Encrypted backups for scheduled tasks.
 *   php cli/backup.php           every election database with voting open, plus the master database
 *   php cli/backup.php --all     every active election database, plus the master database
 *   php cli/backup.php --db=CODE one election database
 * Old backups: files older than --keep-days (default 60) are deleted.
 */
if (PHP_SAPI !== 'cli') {
    exit('Run from the command line.');
}
require __DIR__ . '/../includes/bootstrap.php';

$opts = getopt('', ['all', 'db:', 'keep-days:']);
$targets = [];
foreach (registry_all(true) as $row) {
    if (isset($opts['db']) && $row['code'] !== $opts['db']) {
        continue;
    }
    if (!isset($opts['all']) && !isset($opts['db'])) {
        try {
            $open = (int) db_connect_row($row)->query("SELECT COUNT(*) FROM elections WHERE status = 'open'")->fetchColumn();
        } catch (Throwable $e) {
            fwrite(STDERR, $row['code'] . ': ' . $e->getMessage() . "\n");
            continue;
        }
        if (!$open) {
            continue;
        }
    }
    $targets[] = $row;
}
foreach ($targets as $row) {
    try {
        db_use($row);
        $file = backup_run($row, 'scheduled');
        echo 'OK ' . basename($file) . "\n";
    } catch (Throwable $e) {
        fwrite(STDERR, 'FAILED ' . $row['code'] . ': ' . $e->getMessage() . "\n");
    }
}
if ($targets || isset($opts['all'])) {
    $file = backup_run(null, 'scheduled');
    echo 'OK ' . basename($file) . "\n";
}
$keep = (int) ($opts['keep-days'] ?? 60);
foreach (glob(storage_path('backups') . '/*.sql.gz.enc') ?: [] as $f) {
    if (filemtime($f) < time() - $keep * 86400) {
        unlink($f);
    }
}
if (!$targets && !isset($opts['all'])) {
    echo "No election has voting open. Nothing to back up (use --all to force).\n";
}
