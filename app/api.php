<?php
/** Account app AJAX: /app/api.php?r=action. Actions live in app/actions/*.php and return [name => [fn, 'manager'?, feature?]]. */
define('NY_APP', 'app');
require dirname(__DIR__) . '/core/bootstrap.php';
require NY_ROOT . '/layout/ui.php';
header('X-Content-Type-Options: nosniff');
$me = require_user();
$acc = trial_check(account());
if ($acc['status'] === 'suspended' && !impersonating()) json_fail('This account is paused. Contact Caretaker Go support.', 403);
$r = (string)($_GET['r'] ?? '');
$actions = [];
foreach (glob(NY_ROOT . '/app/actions/*.php') as $f) $actions += require $f;
if (!isset($actions[$r])) json_fail('Unknown action.', 404);
[$fn, $guard, $feature] = array_pad($actions[$r], 3, null);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') verify_csrf();
if ($guard === 'manager') require_manager();
if ($feature) require_feature($feature);
try { $fn(); json_ok(); }
catch (ValidationError $e) { json_fail($e->getMessage(), 422, $e->errors); }
catch (RuntimeException $e) { json_fail($e->getMessage(), 400); }
catch (Throwable $e) { error_log((string)$e); json_fail(config('app.env') === 'production' ? 'Something went wrong. Please try again.' : $e->getMessage(), 500); }
