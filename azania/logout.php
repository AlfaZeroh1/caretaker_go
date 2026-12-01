<?php
define('NY_APP', 'azania');
require dirname(__DIR__) . '/core/bootstrap.php';
$_SESSION = []; session_destroy(); redirect(url('azania/login.php'));
