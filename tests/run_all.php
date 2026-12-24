<?php
/*
 * Prepares fresh test databases and runs every UTC test file in its own process.
 *   php tests/run_all.php            all tests
 *   php tests/run_all.php 07 09 21   only these
 *
 * The test databases (test_db in the configuration) are dropped and recreated.
 * The MySQL account used (provision_db, or master_db when empty) must be allowed
 * to create databases and triggers. Never point test_db at real databases.
 */
if (PHP_SAPI !== 'cli') {
    exit('Run from the command line.');
}
require __DIR__ . '/../includes/bootstrap.php';

$master = (string) cfg('test_db.master', 'ces_test_master');
$election = (string) cfg('test_db.election', 'ces_test_election');
foreach ([$master, $election] as $n) {
    if (!preg_match('/test/', $n) || $n === cfg('master_db.name')) {
        fwrite(STDERR, "Refusing to use '$n': test database names must contain 'test' and differ from the real master database.\n");
        exit(2);
    }
}
$m = cfg('master_db');
$p = cfg('provision_db', []);
$user = ($p['user'] ?? '') !== '' ? $p['user'] : $m['user'];
$pass = ($p['user'] ?? '') !== '' ? ($p['pass'] ?? '') : $m['pass'];
$pdo = new PDO('mysql:host=' . $m['host'] . ';port=' . ($m['port'] ?? 3306) . ';charset=utf8mb4', $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
echo "Preparing $master and $election...\n";
foreach ([$master, $election] as $n) {
    $pdo->exec("DROP DATABASE IF EXISTS `$n`");
    $pdo->exec("CREATE DATABASE `$n` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
}
$pdo->exec("USE `$master`");
sql_import($pdo, (string) file_get_contents(CES_ROOT . '/sql/master.sql'));
$pdo->exec('DELETE FROM user_access');
$pdo->exec('DELETE FROM election_databases');
$ins = $pdo->prepare('INSERT INTO election_databases (code, label, db_name, is_active, is_default, created_at) VALUES (?, ?, ?, 1, 1, ?)');
$ins->execute(['utc', 'Unit tests', $election, date('Y-m-d H:i:s')]);
$pdo->exec("USE `$election`");
sql_import($pdo, (string) file_get_contents(CES_ROOT . '/sql/schema_clean.sql'));

$only = array_slice($argv, 1);
$files = glob(__DIR__ . '/UTC-*.php');
sort($files);
$passed = 0;
$failed = [];
foreach ($files as $f) {
    $id = basename($f, '.php');
    if ($only && !in_array(substr($id, 4), $only, true)) {
        continue;
    }
    $proc = proc_open([PHP_BINARY, $f], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    $code = proc_close($proc);
    echo $out;
    if ($code === 0) {
        $passed++;
    } else {
        $failed[] = $id;
    }
}
echo "\n" . $passed . ' passed, ' . count($failed) . ' failed' . ($failed ? ': ' . implode(', ', $failed) : '') . "\n";
exit($failed ? 1 : 0);
