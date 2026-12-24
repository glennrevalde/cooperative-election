<?php
/*
 * Decrypts a backup file to plain SQL on standard output.
 *   php cli/restore_backup.php storage/backups/demo-20270101-090000.sql.gz.enc > restore.sql
 * Then import restore.sql into an EMPTY database (mysql -u root -p new_db < restore.sql).
 */
if (PHP_SAPI !== 'cli') {
    exit('Run from the command line.');
}
require __DIR__ . '/../includes/bootstrap.php';
$file = $argv[1] ?? '';
if ($file === '' || !is_file($file)) {
    fwrite(STDERR, "Usage: php cli/restore_backup.php FILE > restore.sql\n");
    exit(1);
}
echo backup_decrypt((string) file_get_contents($file));
