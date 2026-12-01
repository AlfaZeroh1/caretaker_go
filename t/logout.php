<?php
define('NY_APP', 'tenant');
require dirname(__DIR__) . '/core/bootstrap.php';
$code = $_SESSION['tenant_account_code'] ?? '';
$_SESSION = []; session_destroy();
header('Location: ' . url('t/login.php', ['a' => $code])); exit;
