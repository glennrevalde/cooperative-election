<?php
/* Sub-navigation shared by the Super Admin pages. */

function superadmin_tabs(string $active): string
{
    $tabs = [
        'index' => ['Overview', 'superadmin/index.php'],
        'databases' => ['Databases', 'superadmin/databases.php'],
        'users' => ['Users', 'superadmin/users.php'],
        'access' => ['Access by database', 'superadmin/access.php'],
        'audit' => ['Audit log', 'superadmin/audit.php'],
    ];
    $h = '<nav class="subnav">';
    foreach ($tabs as $k => [$label, $path]) {
        $h .= '<a href="' . e(url($path)) . '"' . ($k === $active ? ' class="active" aria-current="page"' : '') . '>' . e($label) . '</a>';
    }
    return $h . '</nav>';
}

/** Connects to the server without choosing a database (used to create one). */
function provision_pdo(array $form): PDO
{
    $m = cfg('master_db');
    $p = cfg('provision_db', []);
    $host = $form['db_host'] !== '' ? $form['db_host'] : (string) $m['host'];
    $port = (int) ($form['db_port'] ?: ($m['port'] ?? 3306));
    $user = ($p['user'] ?? '') !== '' ? $p['user'] : (string) $m['user'];
    $pass = ($p['user'] ?? '') !== '' ? (string) ($p['pass'] ?? '') : (string) $m['pass'];
    $pdo = new PDO('mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4', $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    return $pdo;
}
