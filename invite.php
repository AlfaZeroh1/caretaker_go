<?php
/** Team member accepts an invite: sets a password, then lands in the account. */
define('NY_APP', 'app');
require __DIR__ . '/core/bootstrap.php';
require NY_ROOT . '/layout/auth.php';
$k = (string)($_GET['k'] ?? $_POST['k'] ?? '');
$u = $k ? one("SELECT * FROM acc_users WHERE invite_token_hash = ? AND invite_expires_at > NOW()", [hash('sha256', $k)]) : null;
if (!$u) { auth_err('That invite link has expired or was already used. Ask the account owner to send a new one.'); redirect(url('login.php')); }
$acc = account((int)$u['account_id']);
if (is_post()) {
    verify_csrf(); $p = (string)($_POST['password'] ?? '');
    if (strlen($p) < 8) auth_err('Use at least 8 characters.');
    elseif ($p !== ($_POST['password2'] ?? '')) auth_err('The two passwords don\'t match.');
    else {
        update('acc_users', ['password_hash' => password_hash($p, PASSWORD_DEFAULT), 'invite_token_hash' => null, 'invite_expires_at' => null, 'phone' => normalize_phone(input('phone')) ?: $u['phone'], 'is_active' => 1], 'id = :id', ['id' => $u['id']]);
        audit('team_join', $u['email'] . ' accepted the invite', (int)$u['account_id']);
        user_login($u['email'], $p);
        redirect(url('app/'));
    }
}
$roleTxt = ['owner' => 'an owner', 'manager' => 'a manager', 'caretaker' => 'the caretaker'][$u['role']] ?? 'a team member';
auth_page('Karibu, ' . strtok($u['name'], ' '), '<p class="text-muted mt-1 mb-6">You\'ve been added to <b class="text-ink">' . e($acc['name']) . '</b> as ' . $roleTxt . '. Choose a password to get started.</p>
<form method="post" class="space-y-4">' . csrf_field() . '<input type="hidden" name="k" value="' . e($k) . '">
<label class="block"><span class="ny-label">Email</span><input class="ny-input bg-surface2" value="' . e($u['email']) . '" readonly></label>
<label class="block"><span class="ny-label">Phone <span class="font-normal text-muted">(optional)</span></span><input name="phone" type="tel" class="ny-input" value="' . e($u['phone']) . '"></label>
<label class="block"><span class="ny-label">Password</span><input name="password" type="password" class="ny-input" required minlength="8" autocomplete="new-password"></label>
<label class="block"><span class="ny-label">Type it again</span><input name="password2" type="password" class="ny-input" required></label>
<button class="ny-btn w-full !py-3 bg-accent text-accentink">Join ' . e($acc['name']) . '</button></form>', $acc,
'<p class="text-xs font-extrabold tracking-[.25em] uppercase opacity-60">Team invite</p><h2 class="font-display text-4xl font-extrabold leading-tight mt-3">' . e($acc['name']) . '</h2><p class="mt-3 opacity-80">' . e($acc['slogan'] ?? '') . '</p>');
