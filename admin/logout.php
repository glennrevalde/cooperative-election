<?php
require __DIR__ . '/../includes/bootstrap.php';

if (is_post()) {
    staff_logout();
    session_boot();
    flash('info', 'You are signed out.');
}
redirect('admin/login.php');
