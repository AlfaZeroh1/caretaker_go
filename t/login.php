<?php
define('NY_APP', 'tenant');
require dirname(__DIR__) . '/core/bootstrap.php';
require NY_ROOT . '/layout/tenant_auth.php';
$acc = t_account_from_request();
if (!$acc) { if (!empty($_GET['a'])) t_find_form('We couldn\'t find that code. Check your bill or ask your landlord.'); t_find_form(); }
if ($acc['status'] !== 'active') t_auth_page($acc, 'Portal unavailable', '<p class="text-sm text-muted">This portal is paused right now. Please contact your landlord directly' . ($acc['phone'] ? ' on <b>' . e($acc['phone']) . '</b>' : '') . '.</p>');
if (tenant_me() && (int)tenant_me()['account_id'] === (int)$acc['id']) redirect(url('t/'));
$login = '';
if (is_post()) {
    verify_csrf(); $login = (string)input('login');
    if (!rate_limit('tlogin:' . client_ip(), 15, 900)) flash('error', 'Too many tries. Wait 15 minutes.');
    elseif ($err = tenant_login((int)$acc['id'], $login, (string)($_POST['password'] ?? ''))) flash('error', $err);
    else redirect(url('t/'));
}
t_auth_page($acc, 'Sign in', '<form method="post" class="space-y-4">' . csrf_field() . '<input type="hidden" name="a" value="' . e($acc['code']) . '">
  <label class="block"><span class="ny-label">Username or phone</span><input name="login" class="ny-input" value="' . e($login) . '" required autofocus autocapitalize="none" autocomplete="username"></label>
  <label class="block"><span class="ny-label flex">Password <a class="ml-auto font-normal text-muted underline" href="' . e(url('t/signup.php', ['a' => $acc['code'], 'reset' => 1])) . '">Forgot?</a></span><input name="password" type="password" class="ny-input" required autocomplete="current-password"></label>
  <button class="ny-btn w-full bg-accent text-accentink !py-3">Sign in</button>
  <div class="rounded-lg bg-surface2/70 p-4 text-sm text-center"><p class="font-bold">First time here?</p><p class="text-muted text-xs mb-3">Use the phone number you gave ' . e($acc['name']) . '.</p><a href="' . e(url('t/signup.php', ['a' => $acc['code']])) . '" class="ny-btn-ghost w-full">Create my tenant account</a></div></form>', 'Your bills, receipts and more.');
