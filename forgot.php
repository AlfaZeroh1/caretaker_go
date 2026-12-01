<?php
/** Password reset for account users: email link valid 1 hour. */
define('NY_APP', 'app');
require __DIR__ . '/core/bootstrap.php';
require NY_ROOT . '/layout/auth.php';
$k = (string)($_GET['k'] ?? $_POST['k'] ?? '');
if ($k !== '') {
    $u = one("SELECT * FROM acc_users WHERE reset_token_hash = ? AND reset_expires_at > NOW() AND is_active = 1", [hash('sha256', $k)]);
    if (!$u) { auth_err('That reset link has expired or was already used. Ask for a new one.'); redirect(url('forgot.php')); }
    if (is_post()) {
        verify_csrf(); $p = (string)($_POST['password'] ?? '');
        if (strlen($p) < 8) auth_err('Use at least 8 characters.');
        elseif ($p !== ($_POST['password2'] ?? '')) auth_err('The two passwords don\'t match.');
        else {
            update('acc_users', ['password_hash' => password_hash($p, PASSWORD_DEFAULT), 'reset_token_hash' => null, 'reset_expires_at' => null], 'id = :id', ['id' => $u['id']]);
            audit('password_reset', 'Password reset by email link', (int)$u['account_id']);
            flash('success', 'Password changed. Sign in with your new password.'); redirect(url('login.php'));
        }
    }
    auth_page('Choose a new password', '<form method="post" class="space-y-4 mt-6">' . csrf_field() . '<input type="hidden" name="k" value="' . e($k) . '"><label class="block"><span class="ny-label">New password</span><input name="password" type="password" class="ny-input" required minlength="8" autocomplete="new-password"></label><label class="block"><span class="ny-label">Type it again</span><input name="password2" type="password" class="ny-input" required></label><button class="ny-btn w-full bg-[#C8102E] text-white !py-3">Save password</button></form>');
}
$sent = null;
if (is_post()) {
    verify_csrf();
    $email = strtolower((string)input('email'));
    if (rate_limit('forgot:' . client_ip(), 5, 900) && ($u = one("SELECT * FROM acc_users WHERE email = ? AND is_active = 1", [$email]))) {
        $tok = bin2hex(random_bytes(24));
        update('acc_users', ['reset_token_hash' => hash('sha256', $tok), 'reset_expires_at' => date('Y-m-d H:i:s', time() + 3600)], 'id = :id', ['id' => $u['id']]);
        $link = abs_url('forgot.php?k=' . $tok);
        send_email((int)$u['account_id'], $u['email'], 'Reset your Nyatta Ploti password', '<p>Hi ' . e(strtok($u['name'], ' ')) . ',</p><p>Tap the link below to choose a new password. It works for one hour.</p><p><a href="' . e($link) . '">' . e($link) . '</a></p><p>If you didn\'t ask for this, ignore this email.</p>', 'reset');
        if (config('app.env') !== 'production') $sent = $link;   // dev/test: show the link since email is simulated
    }
    flash('success', 'If that email has an account, we\'ve sent a reset link. Check your inbox.');
}
ob_start(); ?>
<p class="text-muted mt-1 mb-6">Enter your email and we'll send you a link to choose a new password.</p>
<?php if ($sent): ?><div class="rounded-md border border-amber-300 bg-amber-50 text-amber-900 p-3 text-sm mb-4"><b>Test mode:</b> email isn't sent here. <a class="underline font-bold break-all" href="<?= e($sent) ?>">Open the reset link</a></div><?php endif; ?>
<form method="post" class="space-y-4"><?= csrf_field() ?>
  <label class="block"><span class="ny-label">Email</span><input name="email" type="email" class="ny-input" required autofocus></label>
  <button class="ny-btn w-full bg-[#C8102E] text-white !py-3">Send reset link</button>
  <p class="text-sm text-center"><a href="<?= e(url('login.php')) ?>" class="underline text-muted">Back to sign in</a></p>
</form>
<?php auth_page('Forgot your password?', ob_get_clean());
