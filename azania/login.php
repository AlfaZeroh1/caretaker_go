<?php
define('NY_APP', 'azania');
require dirname(__DIR__) . '/core/bootstrap.php';
if (az_me()) redirect(url('azania/'));
$err = null; $email = '';
if (is_post()) {
    verify_csrf(); $email = (string)input('email');
    if (!rate_limit('azlogin:' . client_ip(), 8, 900)) $err = 'Too many tries. Wait 15 minutes.';
    elseif (!($err = az_login($email, (string)($_POST['password'] ?? '')))) redirect(url('azania/'));
}
$acc = ['color_primary' => '#C9A227', 'color_nav' => '#0E0E10', 'color_soft' => '#F4F2EC'];
$title = 'Azania';
ob_start(); ?>
<div class="min-h-screen grid place-items-center bg-[#0E0E10] px-4" style="background-image:radial-gradient(circle at 20% 10%,rgba(201,162,39,.18),transparent 45%),radial-gradient(circle at 90% 90%,rgba(200,16,46,.15),transparent 40%)">
  <div class="w-full max-w-sm">
    <div class="text-center text-white mb-6"><img src="<?= asset('img/logo-mark-dark.svg') ?>" class="h-14 w-14 mx-auto" alt=""><p class="font-display text-3xl font-extrabold mt-3 tracking-tight">Azania</p><p class="text-xs uppercase tracking-[.3em] text-[#C9A227] mt-1">Nyatta Ploti control room</p></div>
    <form method="post" class="rounded-xl bg-white p-6 shadow-2xl space-y-4"><?= csrf_field() ?>
      <?php if ($err): ?><div class="rounded-md bg-red-50 border border-red-200 text-red-800 text-sm px-3 py-2"><?= e($err) ?></div><?php endif; ?>
      <label class="block"><span class="ny-label">Email</span><input name="email" type="email" class="ny-input" value="<?= e($email) ?>" required autofocus></label>
      <label class="block"><span class="ny-label">Password</span><input name="password" type="password" class="ny-input" required></label>
      <button class="ny-btn w-full !py-3 bg-[#0E0E10] text-white">Enter Azania</button>
    </form>
  </div>
</div>
<?php $content = ob_get_clean(); include NY_ROOT . '/layout/site.php';
