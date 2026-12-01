<?php
/**
 * Nyatta Ploti core. Define NY_APP before requiring:
 *   'app' (public site + account app) · 'tenant' (tenant portal) · 'azania' (platform console) · 'cli'
 */
declare(strict_types=1);
define('NY_ROOT', dirname(__DIR__));
defined('NY_APP') || define('NY_APP', PHP_SAPI === 'cli' ? 'cli' : 'app');

$__cfg = is_file(NY_ROOT . '/config/config.php') ? NY_ROOT . '/config/config.php' : NY_ROOT . '/config/config.sample.php';
$GLOBALS['__config'] = require $__cfg;
function config(string $key, $default = null) {
    $v = $GLOBALS['__config'];
    foreach (explode('.', $key) as $p) { if (!is_array($v) || !array_key_exists($p, $v)) return $default; $v = $v[$p]; }
    return $v;
}
date_default_timezone_set(config('app.timezone', 'Africa/Nairobi'));
mb_internal_encoding('UTF-8');
ini_set('display_errors', config('app.env') === 'production' ? '0' : '1');
error_reporting(E_ALL);

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_name(['tenant' => 'ploti_tenant', 'azania' => 'ploti_azania'][NY_APP] ?? 'ploti_app');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}
foreach (['db', 'helpers', 'files', 'platform', 'auth', 'account', 'plan', 'rent', 'notify', 'mpesa'] as $f) require NY_ROOT . "/core/$f.php";
