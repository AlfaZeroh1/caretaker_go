<?php
define('NY_APP', 'app');
require __DIR__ . '/core/bootstrap.php';
require NY_ROOT . '/layout/auth.php';
if (me()) redirect(url('app/'));
$email = '';
if (is_post()) {
    verify_csrf();
    $email = strtolower((string)input('email'));
    if (!rate_limit('login:' . client_ip(), 12, 900)) auth_err('Too many tries. Wait 15 minutes and try again.');
    elseif ($err = user_login($email, (string)($_POST['password'] ?? ''))) auth_err($err);
    else { $to = $_SESSION['intended'] ?? ''; unset($_SESSION['intended']); redirect($to && str_contains($to, '/app/') ? $to : url('app/')); }
}
ob_start(); ?>
<p class="text-muted mt-1 mb-6">For landlords, family members and caretakers.</p>
<form method="post" class="space-y-4">
  <?= csrf_field() ?>
  <label class="block"><span class="ny-label">Email</span><input name="email" type="email" class="ny-input" value="<?= e($email) ?>" required autofocus autocomplete="email"></label>
  <label class="block"><span class="ny-label flex">Password <a href="<?= e(url('forgot.php')) ?>" class="ml-auto font-normal text-muted underline">Forgot?</a></span><input name="password" type="password" class="ny-input" required autocomplete="current-password"></label>
  <button class="ny-btn w-full bg-[#C8102E] text-white !py-3">Sign in</button>
  <p class="text-sm text-center text-muted">New to Nyatta Ploti? <a href="<?= e(url('signup.php')) ?>" class="font-bold text-ink underline">Create a free account</a></p>
  <p class="text-xs text-center text-muted pt-2 border-t border-line">Are you a tenant? Use the link your landlord shared, or <a class="underline" href="<?= e(url('t/')) ?>">open the tenant portal</a>.</p>
</form>
<?php auth_page('Welcome back', ob_get_clean());
