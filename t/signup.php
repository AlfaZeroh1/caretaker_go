<?php
/**
 * Tenant self sign-up (and password reset): phone on file → one-time code by SMS → choose username + password.
 * The landlord must already have the tenant (with that phone) in the system.
 * In test mode (no SMS provider) the code is shown on screen so the flow can be tried.
 */
define('NY_APP', 'tenant');
require dirname(__DIR__) . '/core/bootstrap.php';
require NY_ROOT . '/layout/tenant_auth.php';
$acc = t_account_from_request();
if (!$acc) t_find_form();
if ($acc['status'] !== 'active') redirect(url('t/login.php', ['a' => $acc['code']]));
$reset = !empty($_GET['reset']) || !empty($_POST['reset']);
$step = $_SESSION['t_signup']['step'] ?? 1;
if (($_SESSION['t_signup']['acc'] ?? 0) !== (int)$acc['id'] || isset($_GET['restart'])) { $step = 1; unset($_SESSION['t_signup']); }
$testCode = null;
$smsLive = config('sms.provider') === 'africastalking' && config('sms.api_key');

if (is_post()) {
    verify_csrf();
    if (input('stage') === 'phone') {
        $phone = normalize_phone((string)input('phone'));
        if (!$phone) flash('error', 'Enter your phone number, e.g. 0712 345 678.');
        elseif (!rate_limit('totp:' . client_ip(), 6, 900) || !rate_limit('totp:' . $phone, 4, 900)) flash('error', 'Too many codes requested. Wait 15 minutes and try again.');
        else {
            $t = one("SELECT * FROM ppt_tenants WHERE account_id = ? AND phone = ? ORDER BY id DESC LIMIT 1", [$acc['id'], $phone]);
            if (!$t) flash('error', 'That number isn\'t on ' . $acc['name'] . '\'s tenant list. Ask your landlord or caretaker to add it, then try again.');
            elseif ($t['portal_status'] === 'disabled') flash('error', 'Your portal access has been paused by the landlord.');
            elseif ($t['portal_status'] === 'active' && !$reset) { flash('error', 'You already have an account. Sign in, or use "Forgot?" to reset your password.'); redirect(url('t/login.php', ['a' => $acc['code']])); }
            else {
                $code = (string)random_int(100000, 999999);
                update('ppt_tenants', ['portal_otp_hash' => hash('sha256', $t['id'] . ':' . $code), 'portal_otp_expires' => date('Y-m-d H:i:s', time() + 600)], 'id = :id', ['id' => $t['id']]);
                send_sms((int)$acc['id'], $phone, $code . ' is your ' . $acc['name'] . ' tenant portal code. It expires in 10 minutes.', 'portal_otp', (int)$t['id']);
                $_SESSION['t_signup'] = ['acc' => (int)$acc['id'], 'tenant' => (int)$t['id'], 'step' => 2, 'tries' => 0, 'reset' => $reset || $t['portal_status'] === 'active'];
                if (!$smsLive) $_SESSION['t_signup']['test_code'] = $code;
                $step = 2;
            }
        }
    } elseif (input('stage') === 'finish' && $step === 2) {
        $s = &$_SESSION['t_signup'];
        $t = one("SELECT * FROM ppt_tenants WHERE id = ? AND account_id = ?", [$s['tenant'], $acc['id']]);
        $user = strtolower(trim((string)input('username'))); $pw = (string)($_POST['password'] ?? '');
        if (++$s['tries'] > 6) { unset($_SESSION['t_signup']); flash('error', 'Too many wrong tries. Start again.'); redirect(url('t/signup.php', ['a' => $acc['code']])); }
        if (!$t || !$t['portal_otp_hash'] || strtotime((string)$t['portal_otp_expires']) < time()) { unset($_SESSION['t_signup']); flash('error', 'That code expired. Request a new one.'); redirect(url('t/signup.php', ['a' => $acc['code']])); }
        if (!hash_equals($t['portal_otp_hash'], hash('sha256', $t['id'] . ':' . preg_replace('/\D/', '', (string)input('code'))))) flash('error', 'That code isn\'t right. Check the SMS and try again.');
        elseif (!preg_match('/^[a-z0-9._]{3,30}$/', $user)) flash('error', 'Username: 3–30 letters, numbers, dots or underscores.');
        elseif (val("SELECT 1 FROM ppt_tenants WHERE account_id = ? AND portal_username = ? AND id <> ?", [$acc['id'], $user, $t['id']])) flash('error', 'That username is taken. Try another.');
        elseif (strlen($pw) < 6) flash('error', 'Use a password of at least 6 characters.');
        elseif ($pw !== ($_POST['password2'] ?? '')) flash('error', 'The two passwords don\'t match.');
        else {
            update('ppt_tenants', ['portal_username' => $user, 'portal_password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'portal_status' => 'active', 'portal_otp_hash' => null, 'portal_otp_expires' => null, 'portal_invite_hash' => null], 'id = :id', ['id' => $t['id']]);
            $wasReset = !empty($s['reset']); unset($_SESSION['t_signup']);
            if (!$wasReset) notify_account((int)$acc['id'], $t['name'] . ' joined the tenant portal', 'They can now see their bills and receipts.', 'fa-user-check', page('tenant', ['id' => $t['id']]));
            tenant_login((int)$acc['id'], $user, $pw);
            redirect(url('t/', ['welcome' => $wasReset ? null : 1]));
        }
    }
}
$s = $_SESSION['t_signup'] ?? [];
if ($step === 2 && !empty($s['tenant'])) {
    $t = one("SELECT name, phone, portal_username FROM ppt_tenants WHERE id = ?", [$s['tenant']]);
    $masked = substr($t['phone'], 0, 5) . '•••' . substr($t['phone'], -3);
    $test = !empty($s['test_code']) ? '<div class="rounded-md border border-amber-300 bg-amber-50 text-amber-900 p-3 text-sm mb-4"><i class="fa-solid fa-flask mr-1"></i><b>Test mode:</b> SMS isn\'t connected yet, so here is the code: <b class="tracking-widest text-base">' . e($s['test_code']) . '</b></div>' : '';
    t_auth_page($acc, !empty($s['reset']) ? 'Reset your password' : 'Almost there, ' . strtok($t['name'], ' '), $test . '<form method="post" class="space-y-4">' . csrf_field() . '<input type="hidden" name="a" value="' . e($acc['code']) . '"><input type="hidden" name="stage" value="finish">
      <label class="block"><span class="ny-label">6-digit code sent to ' . e($masked) . '</span><input name="code" inputmode="numeric" maxlength="6" class="ny-input text-center text-2xl tracking-[.5em] font-bold" required autofocus autocomplete="one-time-code"></label>
      <label class="block"><span class="ny-label">Choose a username</span><input name="username" class="ny-input" value="' . e($t['portal_username'] ?: strtolower(preg_replace('/[^a-z0-9]/i', '', strtok($t['name'], ' ')) . random_int(10, 99))) . '" required autocapitalize="none"><span class="text-xs text-muted">You can also sign in with your phone number.</span></label>
      <label class="block"><span class="ny-label">Password</span><input name="password" type="password" class="ny-input" required minlength="6" autocomplete="new-password"></label>
      <label class="block"><span class="ny-label">Type it again</span><input name="password2" type="password" class="ny-input" required></label>
      <button class="ny-btn w-full bg-accent text-accentink !py-3">' . (!empty($s['reset']) ? 'Save and sign in' : 'Create my account') . '</button>
      <p class="text-center text-xs"><a class="underline text-muted" href="' . e(url('t/signup.php', ['a' => $acc['code'], 'restart' => 1])) . '">Use a different number / send a new code</a></p></form>');
}
t_auth_page($acc, $reset ? 'Reset your password' : 'Create your tenant account', '<form method="post" class="space-y-4">' . csrf_field() . '<input type="hidden" name="a" value="' . e($acc['code']) . '"><input type="hidden" name="stage" value="phone">' . ($reset ? '<input type="hidden" name="reset" value="1">' : '') . '
  <label class="block"><span class="ny-label">Your phone number</span><input name="phone" type="tel" class="ny-input text-lg" required autofocus placeholder="0712 345 678"></label>
  <p class="text-xs text-muted">Use the number ' . e($acc['name']) . ' has for you. We\'ll send a one-time code to it.</p>
  <button class="ny-btn w-full bg-accent text-accentink !py-3">Send my code</button>
  <p class="text-center text-sm text-muted">Already have an account? <a class="font-bold text-ink underline" href="' . e(url('t/login.php', ['a' => $acc['code']])) . '">Sign in</a></p></form>', $reset ? 'We\'ll text a code to your phone.' : 'See your bills and receipts any time.');
