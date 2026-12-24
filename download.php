<?php
/*
 * Downloads of generated files kept in storage/ (never reachable directly).
 *   t=export  anonymous ballot exports (ElecCom and auditors)
 *   t=backup  encrypted backups (System Administrator)
 *   t=doc     candidate screening documents (ElecCom)
 */
require __DIR__ . '/includes/bootstrap.php';

$type = get('t');
$file = get('f');
if ($type === 'export') {
    require_staff(ROLES_READ);
    if (!preg_match('/^election-\d+-anonymous-ballots-\d{8}-\d{6}\.csv$/', $file)) {
        abort(404);
    }
    $eid = (int) explode('-', $file)[1];
    if (!election_get($eid)) {
        abort(404);
    }
    $path = storage_path('exports/' . $file);
    $mime = 'text/csv';
} elseif ($type === 'backup') {
    require_staff(ROLES_ADMIN);
    if (!preg_match('/^[a-z0-9_-]+-\d{8}-\d{6}\.sql\.gz\.enc$/', $file) || strpos($file, db_current()['code'] . '-') !== 0) {
        abort(404);
    }
    $path = storage_path('backups/' . $file);
    $mime = 'application/octet-stream';
} elseif ($type === 'doc') {
    require_staff(ROLES_ELECOM);
    $doc = row('SELECT d.* FROM candidate_documents d JOIN candidates c ON c.id = d.candidate_id WHERE d.file_name = ? AND c.coop_id = ?', [$file, coop_id()]);
    if (!$doc) {
        abort(404);
    }
    $path = storage_path('uploads/docs/' . $doc['file_name']);
    $mime = $doc['mime'];
    $file = $doc['original_name'];
} else {
    abort(404);
}
if (!is_file($path)) {
    abort(404);
}
audit('export', ['what' => $type, 'file' => basename($path)]);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._ -]/', '_', $file) . '"');
header('Cache-Control: no-store');
readfile($path);
