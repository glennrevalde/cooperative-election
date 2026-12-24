<?php
require __DIR__ . '/../includes/bootstrap.php';
staff_check_session();
$u = staff_user();

if (is_post()) {
    $id = post_int('db_id');
    if ($id && staff_select_database($id)) {
        unset($GLOBALS['CES_COOP']);
        redirect('admin/dashboard.php');
    }
    flash('error', 'You do not have access to that database.');
    redirect('admin/select_db.php');
}

$list = staff_database_list((int) $u['id']);
staff_header('Choose a database');
if (!$list) {
    echo '<div class="card"><p>Your account has no access to any election database yet. Ask the Super Admin to give you access.</p></div>';
}
echo '<div class="grid grid-3">';
foreach ($list as $d) {
    $roles = array_map('role_label', $d['roles']);
    echo '<div class="card"><h2>' . e($d['label']) . '</h2>';
    echo '<p class="muted small">Code ' . e($d['code']) . ((int) $d['is_active'] ? '' : '. Switched off') . '</p>';
    echo '<p>' . ($roles ? e(implode(', ', $roles)) : '<span class="muted">No role in this database</span>') . '</p>';
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="db_id" value="' . (int) $d['id'] . '"><button class="btn">Open</button></form></div>';
}
echo '</div>';
staff_footer();
