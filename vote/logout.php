<?php
require __DIR__ . '/../includes/bootstrap.php';
use_public_db();
member_logout();
redirect('vote/index.php', ['db' => db_current()['code']]);
