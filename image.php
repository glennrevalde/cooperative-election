<?php
/*
 * Serves stored images with access checks.
 *   k=logo    cooperative logo (public)
 *   k=photo   candidate photo (public once the gallery is published or the ballot is locked)
 *   k=member  member photo (staff only)
 */
require __DIR__ . '/includes/bootstrap.php';

$kind = get('k');
$file = get('f');
if (!preg_match('/^[0-9a-f]{20,24}(_t)?\.(jpg|png)$/', $file)) {
    abort(404);
}
if (!staff_user() || !db_current() || get('db') !== '') {
    use_public_db();
}

$allowed = false;
$path = '';
if ($kind === 'logo') {
    $allowed = (bool) val('SELECT id FROM cooperatives WHERE logo_file = ?', [$file]);
    $path = storage_path('uploads/logos/' . $file);
} elseif ($kind === 'photo') {
    $c = row('SELECT c.*, e.gallery_published, e.status AS election_status FROM candidates c JOIN elections e ON e.id = c.election_id WHERE c.photo_file = ? OR c.thumb_file = ?', [$file, $file]);
    if ($c) {
        $public = (int) $c['gallery_published'] === 1 || status_rank($c['election_status']) >= status_rank('ballot_locked');
        $own = ($m = member_current()) && (int) $m['id'] === (int) $c['member_id'];
        $allowed = $public || $own || (staff_user() && staff_roles());
    }
    $path = storage_path('uploads/photos/' . $file);
} elseif ($kind === 'member') {
    $allowed = staff_user() && roles_allow(staff_roles(), array_merge(ROLES_ELECOM, ROLES_ADMIN, ROLES_OFFICER));
    $path = storage_path('uploads/members/' . $file);
}

if (!$allowed || !is_file($path)) {
    abort(404);
}
header('Content-Type: ' . (substr($file, -3) === 'png' ? 'image/png' : 'image/jpeg'));
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
readfile($path);
