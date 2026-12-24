<?php
/*
 * Sends queued SMS and email notices for every active election database.
 *   php cli/send_queue.php            up to 200 per database
 *   php cli/send_queue.php --limit=500
 */
if (PHP_SAPI !== 'cli') {
    exit('Run from the command line.');
}
require __DIR__ . '/../includes/bootstrap.php';
$opts = getopt('', ['limit:']);
$limit = max(1, (int) ($opts['limit'] ?? 200));
foreach (registry_all(true) as $row) {
    try {
        db_use($row);
        [$sent, $failed, $remaining] = notice_process_queue($limit);
        echo $row['code'] . ": sent $sent, failed $failed, still queued $remaining\n";
    } catch (Throwable $e) {
        fwrite(STDERR, $row['code'] . ': ' . $e->getMessage() . "\n");
    }
}
