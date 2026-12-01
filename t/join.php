<?php
/** Invite link from the landlord: the token proves the phone, so no OTP needed. */
define('NY_APP', 'tenant');
require dirname(__DIR__) . '/core/bootstrap.php';
require NY_ROOT . '/layout/tenant_auth.php';
$acc = t_account_from_request(); if (!$acc) t_find_form();
$k = (string)($_GET['k'] ?? $_POST['k'] ?? '');
$t = $k ? one("SELECT * FROM ppt_tenants WHERE account_id = ? AND portal_invite_hash = ? AND portal_invite_expires > NOW() AND portal_status IN ('invited','none')", [$acc['id'], hash('sha256', $k)]) : null;
if (!$t) { flash('error', 'That invite link has expired or was already used. Create your account with your phone number instead.'); redirect(url('t/signup.php', ['a' => $acc['code']])); }
$user = strtolower(preg_replace('/[^a-z0-9]/i', '', strtok($t['name'], ' ')) . random_int(10, 99));
if (is_post()) {
    verify_csrf(); $user = strtolower(trim((string)input('username'))); $pw = (string)($_POST['password'] ?? '');
    if (!preg_match('/^[a-z0-9._]{3,30}$/', $user)) flash('error', 'Username: 3–30 letters, numbers, dots or underscores.');
    elseif (val("SELECT 1 FROM ppt_tenants WHERE account_id = ? AND portal_username = ? AND id <> ?", [$acc['id'], $user, $t['id']])) flash('error', 'That username is taken.');
    elseif (strlen($pw) < 6) flash('error', 'Use at least 6 characters.');
    elseif ($pw !== ($_POST['password2'] ?? '')) flash('error', 'The two passwords don\'t match.');
    else {
        update('ppt_tenants', ['portal_username' => $user, 'portal_password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'portal_status' => 'active', 'portal_invite_hash' => null, 'portal_invite_expires' => null], 'id = :id', ['id' => $t['id']]);
        notify_account((int)$acc['id'], $t['name'] . ' joined the tenant portal', 'From your invite link.', 'fa-user-check', page('tenant', ['id' => $t['id']]));
        tenant_login((int)$acc['id'], $user, $pw); redirect(url('t/', ['welcome' => 1]));
    }
}
t_auth_page($acc, 'Karibu, ' . strtok($t['name'], ' '), '<form method="post" class="space-y-4">' . csrf_field() . '<input type="hidden" name="a" value="' . e($acc['code']) . '"><input type="hidden" name="k" value="' . e($k) . '">
  <label class="block"><span class="ny-label">Choose a username</span><input name="username" class="ny-input" value="' . e($user) . '" required autocapitalize="none"></label>
  <label class="block"><span class="ny-label">Password</span><input name="password" type="password" class="ny-input" required minlength="6" autocomplete="new-password"></label>
  <label class="block"><span class="ny-label">Type it again</span><input name="password2" type="password" class="ny-input" required></label>
  <button class="ny-btn w-full bg-accent text-accentink !py-3">Create my account</button></form>', e($acc['name']) . ' invited you to your tenant portal.');
