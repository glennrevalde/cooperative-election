<?php
/*
 * Prints the MySQL statements that create a least-privilege application user.
 * The application user may only INSERT and SELECT on ballots and the audit logs,
 * so even a bug or a stolen password for that user cannot change them.
 *
 *   php cli/grants.php ces_app 'StrongPassword' localhost > grants.sql
 * Run grants.sql as the MySQL root user, then put ces_app in config.php.
 * Run it again after adding an election database.
 */
if (PHP_SAPI !== 'cli') {
    exit('Run from the command line.');
}
define('CES_ALLOW_NO_KEYS', true);
require __DIR__ . '/../includes/bootstrap.php';
$user = $argv[1] ?? 'ces_app';
$pass = $argv[2] ?? 'CHANGE_THIS_PASSWORD';
$host = $argv[3] ?? 'localhost';
$u = "'" . addslashes($user) . "'@'" . addslashes($host) . "'";
echo "-- Least-privilege MySQL user for the Cooperative Election System\n";
echo "-- MySQL 5.5: CREATE USER fails if the user exists; drop it first or skip this line.\n";
echo "CREATE USER $u IDENTIFIED BY '" . addslashes($pass) . "';\n";
$appendOnly = ['ballots', 'audit_log', 'master_audit_log'];
$targets = [[cfg('master_db.name'), mdb()]];
foreach (registry_all() as $r) {
    $targets[] = [$r['db_name'], db_connect_row($r)];
}
$done = [];
foreach ($targets as [$dbName, $pdo]) {
    if (isset($done[$dbName])) {
        continue;
    }
    $done[$dbName] = true;
    echo "\n-- $dbName\n";
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $priv = in_array($t, $appendOnly, true) ? 'SELECT, INSERT' : 'SELECT, INSERT, UPDATE, DELETE';
        echo "GRANT $priv ON `$dbName`.`$t` TO $u;\n";
    }
}
echo "FLUSH PRIVILEGES;\n";
