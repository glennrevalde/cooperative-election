<?php
/*
 * Encrypted database backups. Each backup is a SQL dump, gzip-compressed and
 * encrypted with the backup_key from the configuration (sodium secretbox).
 */

function backup_key(): string
{
    $hex = (string) cfg('backup_key');
    if (!preg_match('/^[0-9a-f]{64}$/', $hex)) {
        throw new RuntimeException('backup_key is not configured.');
    }
    return hex2bin($hex);
}

function sql_value(PDO $pdo, $v): string
{
    if ($v === null) {
        return 'NULL';
    }
    if (is_int($v) || is_float($v)) {
        return (string) $v;
    }
    return $pdo->quote((string) $v);
}

/** Full dump: structure, data and triggers of every table. */
function backup_dump(PDO $pdo, bool $withStructure = true): string
{
    $out = "-- Cooperative Election System backup\n-- Created " . now() . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";
    $tables = $pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM);
    foreach ($tables as $t) {
        if (($t[1] ?? '') !== 'BASE TABLE') {
            continue;
        }
        $name = $t[0];
        if ($withStructure) {
            $create = $pdo->query('SHOW CREATE TABLE `' . $name . '`')->fetch(PDO::FETCH_NUM)[1];
            $out .= "DROP TABLE IF EXISTS `$name`;\n" . $create . ";\n\n";
        }
        $out .= backup_table_data($pdo, $name);
    }
    if ($withStructure) {
        foreach ($pdo->query('SHOW TRIGGERS')->fetchAll() as $tr) {
            $out .= 'DROP TRIGGER IF EXISTS `' . $tr['Trigger'] . "`;\n";
            $out .= 'CREATE TRIGGER `' . $tr['Trigger'] . '` ' . $tr['Timing'] . ' ' . $tr['Event'] . ' ON `' . $tr['Table'] . '` FOR EACH ROW ' . $tr['Statement'] . ";\n";
        }
    }
    return $out . "\nSET FOREIGN_KEY_CHECKS = 1;\n";
}

function backup_table_data(PDO $pdo, string $name): string
{
    $out = '';
    $st = $pdo->query('SELECT * FROM `' . $name . '`');
    $batch = [];
    $cols = null;
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        if ($cols === null) {
            $cols = '`' . implode('`, `', array_keys($r)) . '`';
        }
        $batch[] = '(' . implode(', ', array_map(fn($v) => sql_value($pdo, $v), array_values($r))) . ')';
        if (count($batch) >= 200) {
            $out .= "INSERT INTO `$name` ($cols) VALUES\n" . implode(",\n", $batch) . ";\n";
            $batch = [];
        }
    }
    if ($batch) {
        $out .= "INSERT INTO `$name` ($cols) VALUES\n" . implode(",\n", $batch) . ";\n";
    }
    return $out === '' ? '' : $out . "\n";
}

function backup_encrypt(string $sql): string
{
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return "CESBK1" . $nonce . sodium_crypto_secretbox(gzencode($sql, 6), $nonce, backup_key());
}

function backup_decrypt(string $blob): string
{
    if (substr($blob, 0, 6) !== 'CESBK1') {
        throw new RuntimeException('Not a backup file.');
    }
    $nonce = substr($blob, 6, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $gz = sodium_crypto_secretbox_open(substr($blob, 6 + SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, backup_key());
    if ($gz === false) {
        throw new RuntimeException('The backup cannot be opened with this backup_key.');
    }
    return gzdecode($gz);
}

/** Backs up the given election database row (or the master database when null). Returns the file path. */
function backup_run(?array $dbRow, string $reason = 'manual'): string
{
    $pdo = $dbRow ? db_connect_row($dbRow) : mdb();
    $code = $dbRow ? $dbRow['code'] : 'master';
    $dir = storage_path('backups');
    ensure_dir($dir);
    $file = $dir . '/' . $code . '-' . date('Ymd-His') . '.sql.gz.enc';
    file_put_contents($file, backup_encrypt(backup_dump($pdo)));
    $copy = (string) cfg('backup_copy_dir', '');
    if ($copy !== '' && is_dir($copy) && is_writable($copy)) {
        @copy($file, rtrim($copy, '/\\') . '/' . basename($file));
    }
    if ($dbRow && db_current() && db_current()['id'] === $dbRow['id']) {
        audit('backup', ['file' => basename($file), 'reason' => $reason]);
    }
    return $file;
}

/** Splits a SQL script into statements, respecting quotes and skipping -- comments. */
function sql_split(string $sql): array
{
    $out = [];
    $buf = '';
    $len = strlen($sql);
    $quote = null;
    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        if ($quote !== null) {
            $buf .= $ch;
            if ($ch === '\\') {
                $buf .= $sql[++$i] ?? '';
            } elseif ($ch === $quote) {
                $quote = null;
            }
            continue;
        }
        if ($ch === "'" || $ch === '"' || $ch === '`') {
            $quote = $ch;
            $buf .= $ch;
            continue;
        }
        if ($ch === '-' && ($sql[$i + 1] ?? '') === '-' && trim(substr($buf, strrpos("\n" . $buf, "\n"))) === '') {
            $nl = strpos($sql, "\n", $i);
            $i = $nl === false ? $len : $nl;
            continue;
        }
        if ($ch === ';') {
            if (trim($buf) !== '') {
                $out[] = trim($buf);
            }
            $buf = '';
            continue;
        }
        $buf .= $ch;
    }
    if (trim($buf) !== '') {
        $out[] = trim($buf);
    }
    return $out;
}

function sql_import(PDO $pdo, string $sql): int
{
    $n = 0;
    foreach (sql_split($sql) as $stmt) {
        $pdo->exec($stmt);
        $n++;
    }
    return $n;
}

function backup_list(): array
{
    $dir = storage_path('backups');
    $files = is_dir($dir) ? glob($dir . '/*.sql.gz.enc') : [];
    rsort($files);
    return array_map(fn($f) => ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)], $files);
}
