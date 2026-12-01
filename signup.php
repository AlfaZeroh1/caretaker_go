<?php
/** Create a landlord account: business + owner user, optional Premium trial, then the setup wizard. */
define('NY_APP', 'app');
require __DIR__ . '/core/bootstrap.php';
require NY_ROOT . '/layout/auth.php';
if (me()) redirect(url('app/'));
$old = ['name' => '', 'owner' => '', 'email' => '', 'phone' => '', 'town' => ''];
if (is_post()) {
    verify_csrf();
    $old = ['name' => (string)input('name'), 'owner' => (string)input('owner'), 'email' => strtolower((string)input('email')), 'phone' => (string)input('phone'), 'town' => (string)input('town')];
    $pw = (string)($_POST['password'] ?? '');
    $err = null;
    if (az_setting('signup_open') !== '1') $err = 'New sign-ups are paused for now. Please try again soon.';
    elseif (!rate_limit('signup:' . client_ip(), 6, 3600)) $err = 'Too many sign-ups from this connection. Try again in an hour.';
    elseif (mb_strlen($old['name']) < 2 || mb_strlen($old['owner']) < 2) $err = 'Please fill in your name and your building or business name.';
    elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $err = 'That email address doesn\'t look right.';
    elseif (!normalize_phone($old['phone'])) $err = 'Please enter a Kenyan phone number, e.g. 0712 345 678.';
    elseif (strlen($pw) < 8) $err = 'Use a password of at least 8 characters.';
    elseif (empty($_POST['terms'])) $err = 'Please accept the terms to continue.';
    elseif (val("SELECT 1 FROM acc_users WHERE email = ?", [$old['email']])) $err = 'That email already has an account. Sign in instead, or reset your password.';
    if ($err) auth_err($err);
    else {
        $trialDays = (int)az_setting('trial_days');
        [$aid, $uid] = tx(function () use ($old, $pw, $trialDays) {
            $aid = insert('acc_accounts', ['uuid' => uuid4(), 'code' => account_code_generate($old['name']), 'name' => $old['name'], 'phone' => normalize_phone($old['phone']), 'email' => $old['email'], 'town' => $old['town'] ?: null,
                'plan' => $trialDays > 0 ? 'premium' : 'free', 'plan_status' => $trialDays > 0 ? 'trial' : 'active', 'trial_ends_at' => $trialDays > 0 ? date('Y-m-d H:i:s', strtotime("+$trialDays days")) : null,
                'onboarding_step' => 0, 'last_active_at' => date('Y-m-d H:i:s')]);
            $uid = insert('acc_users', ['account_id' => $aid, 'name' => $old['owner'], 'email' => $old['email'], 'phone' => normalize_phone($old['phone']), 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => 'owner']);
            return [$aid, $uid];
        });
        audit('signup', 'New account: ' . $old['name'] . ($trialDays ? " (Premium trial $trialDays days)" : ''), $aid);
        notify_account($aid, 'Karibu to Nyatta Ploti!', $trialDays ? "You have Premium free for $trialDays days. Set up your building and move tenants in." : 'Set up your building and move your tenants in.', 'fa-hand-sparkles', page('setup'));
        send_email($aid, $old['email'], 'Karibu to Nyatta Ploti', '<p>Hi ' . e(strtok($old['owner'], ' ')) . ',</p><p>Your account <b>' . e($old['name']) . '</b> is ready. Your account code is <b>' . e(account($aid)['code']) . '</b> — tenants use it to find your portal.</p><p><a href="' . e(abs_url('app/')) . '">Open your dashboard</a></p>', 'welcome');
        user_login($old['email'], $pw);
        redirect(page('setup'));
    }
}
$trial = (int)az_setting('trial_days');
ob_start(); ?>
<p class="text-muted mt-1 mb-6">Free for one building. <?= $trial ? "Every Premium feature included for your first $trial days — no card needed." : 'No card needed.' ?></p>
<form method="post" class="space-y-4" novalidate>
  <?= csrf_field() ?>
  <div class="grid sm:grid-cols-2 gap-4">
    <label class="block"><span class="ny-label">Your name</span><input name="owner" class="ny-input" value="<?= e($old['owner']) ?>" required autocomplete="name"></label>
    <label class="block"><span class="ny-label">Phone</span><input name="phone" type="tel" class="ny-input" value="<?= e($old['phone']) ?>" required placeholder="0712 345 678"></label>
  </div>
  <label class="block"><span class="ny-label">Building or business name</span><input name="name" class="ny-input" value="<?= e($old['name']) ?>" required placeholder="e.g. Mama Njeri Apartments"><span class="text-xs text-muted">Tenants see this on their bills and portal. You can change it later.</span></label>
  <label class="block"><span class="ny-label">Town <span class="font-normal text-muted">(optional)</span></span><input name="town" class="ny-input" value="<?= e($old['town']) ?>" placeholder="e.g. Ruiru"></label>
  <label class="block"><span class="ny-label">Email</span><input name="email" type="email" class="ny-input" value="<?= e($old['email']) ?>" required autocomplete="email"></label>
  <label class="block"><span class="ny-label">Password</span><input name="password" type="password" class="ny-input" required minlength="8" autocomplete="new-password" placeholder="At least 8 characters"></label>
  <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="terms" value="1" class="mt-1 accent-[#C8102E]"><span>I agree to the terms of use and to Nyatta Ploti storing my tenants' details to run my account.</span></label>
  <button class="ny-btn w-full bg-[#C8102E] text-white !py-3">Create my account<i class="fa-solid fa-arrow-right"></i></button>
  <p class="text-sm text-center text-muted">Already have an account? <a href="<?= e(url('login.php')) ?>" class="font-bold text-ink underline">Sign in</a></p>
</form>
<?php auth_page('Create your free account', ob_get_clean());
