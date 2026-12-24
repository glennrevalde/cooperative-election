<?php
/*
 * Generates the secret_key and backup_key for config.php.
 * Usage: php cli/make_keys.php          (prints the keys)
 *        php cli/make_keys.php --write  (writes them into config/config.php if they are still CHANGE_ME)
 */
if (PHP_SAPI !== 'cli') {
    exit('Run from the command line.');
}
$secret = bin2hex(random_bytes(32));
$backup = bin2hex(random_bytes(32));
echo "secret_key => '$secret'\n";
echo "backup_key => '$backup'\n";

if (in_array('--write', $argv, true)) {
    $path = __DIR__ . '/../config/config.php';
    if (!is_file($path)) {
        copy(__DIR__ . '/../config/config.sample.php', $path);
        echo "Created config/config.php from the sample.\n";
    }
    $text = file_get_contents($path);
    $text = preg_replace("/'secret_key' => 'CHANGE_ME'/", "'secret_key' => '$secret'", $text, 1, $c1);
    $text = preg_replace("/'backup_key' => 'CHANGE_ME'/", "'backup_key' => '$backup'", $text, 1, $c2);
    if ($c1 + $c2 === 0) {
        echo "The keys in config/config.php are already set. Nothing changed.\n";
        exit;
    }
    file_put_contents($path, $text);
    echo "Keys written to config/config.php. Keep a copy of backup_key somewhere safe: without it backups cannot be opened.\n";
}
