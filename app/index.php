<?php
/** Account app front controller: /app/?r=page */
define('NY_APP', 'app');
require dirname(__DIR__) . '/core/bootstrap.php';
require NY_ROOT . '/layout/ui.php';
require NY_ROOT . '/app/nav.php';

if (!empty($_GET['impersonate']) && consume_impersonation((string)$_GET['impersonate'])) redirect(page('home'));
$me = require_user();
$acc = trial_check(account());
if ($acc['status'] === 'suspended' && !impersonating()) { $title = 'Account paused'; $content = '<div class="ny-panel max-w-lg mx-auto mt-10">' . ui_empty('fa-pause', 'This account is paused', $acc['suspended_reason'] ?: 'Please contact Nyatta Ploti support.', '<a class="ny-btn-ghost" href="' . e(url('logout.php')) . '">Sign out</a>') . '</div>'; $layout = 'bare'; $route = ''; $meta = null; include NY_ROOT . '/layout/app_shell.php'; exit; }
q("UPDATE acc_accounts SET last_active_at = NOW() WHERE id = ? AND (last_active_at IS NULL OR last_active_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE))", [$acc['id']]);

$route = preg_replace('/[^a-z0-9-]/', '', (string)($_GET['r'] ?? 'home')) ?: 'home';
if ($acc['onboarding_step'] < 1 && $route === 'home') $route = 'setup';
$meta = nav_meta($route);
$title = $meta['label'] ?? 'Not found'; $subtitle = null; $actions = ''; $layout = 'app'; $crumbs = [];
ob_start();
if (!$meta || !is_file(NY_ROOT . "/app/pages/$route.php")) { http_response_code(404); echo '<div class="ny-panel">' . ui_empty('fa-map-signs', 'Page not found', 'That page doesn\'t exist.') . '</div>'; }
else {
    try { include NY_ROOT . "/app/pages/$route.php"; }
    catch (Throwable $e) { error_log((string)$e); echo '<div class="ny-alert-error">Something went wrong: ' . e($e->getMessage()) . '</div>'; }
    if (!empty($GLOBALS['__forbidden'])) { ob_clean(); $title = 'Not allowed'; echo '<div class="ny-panel">' . ui_empty('fa-lock', 'Only the owner or a manager can open this', 'Ask the account owner if you need access.') . '</div>'; }
}
$content = ob_get_clean();
if ($layout === 'print') { include NY_ROOT . '/layout/print.php'; exit; }
include NY_ROOT . '/layout/app_shell.php';
