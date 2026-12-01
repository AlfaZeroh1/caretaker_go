<?php
define('NY_APP', 'app');
require __DIR__ . '/core/bootstrap.php';
if (impersonating()) { $_SESSION = []; session_destroy(); redirect(url('azania/')); }
$_SESSION = []; session_destroy();
redirect(url('login.php'));
