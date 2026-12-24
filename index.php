<?php
/*
 * Front door: members go to the cooperative page, staff to their dashboard.
 */
require __DIR__ . '/includes/bootstrap.php';

if (get('staff') !== '' || (staff_user() && get('db') === '')) {
    redirect(staff_user() ? 'admin/dashboard.php' : 'admin/login.php');
}
redirect('member/index.php', get('db') !== '' ? ['db' => get('db')] : []);
