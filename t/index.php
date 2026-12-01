<?php
/** Tenant portal front controller: /t/?p=home|bills|bill|receipts|receipt|requests|request|notices|statement|profile */
define('NY_APP', 'tenant');
require dirname(__DIR__) . '/core/bootstrap.php';
require NY_ROOT . '/layout/ui.php';
require NY_ROOT . '/layout/tenant_auth.php';
if (!tenant_me()) {
    $acc = t_account_from_request();
    redirect($acc ? url('t/login.php', ['a' => $acc['code']]) : url('t/login.php'));
}
$t = require_tenant();
$acc = account((int)$t['account_id']);
$_SESSION['tenant_account_code'] = $acc['code'];
if ($acc['status'] !== 'active') { $_SESSION = []; t_auth_page($acc, 'Portal unavailable', '<p class="text-sm text-muted">This portal is paused right now. Please contact your landlord directly.</p>'); }
trial_check($acc); $acc = account((int)$acc['id'], true);

const T_PAGES = ['home' => ['Home', 'fa-house'], 'bills' => ['Bills', 'fa-file-invoice'], 'receipts' => ['Receipts', 'fa-receipt'], 'requests' => ['Repairs', 'fa-screwdriver-wrench'], 'notices' => ['Notices', 'fa-bullhorn'],
    'statement' => ['Statement', 'fa-file-lines'], 'profile' => ['Me', 'fa-user'], 'bill' => ['Bill', null], 'receipt' => ['Receipt', null], 'request' => ['Repair', null]];
$p = (string)($_GET['p'] ?? 'home'); if (!isset(T_PAGES[$p])) $p = 'home';
$active = ['bill' => 'bills', 'receipt' => 'receipts', 'request' => 'requests'][$p] ?? $p;
$tc = one("SELECT tc.*, u.unit_no, u.unit_type, pr.name property, pr.location FROM ppt_tenancies tc JOIN ppt_units u ON u.id = tc.unit_id JOIN ppt_properties pr ON pr.id = u.property_id WHERE tc.tenant_id = ? ORDER BY tc.status = 'active' DESC, tc.start_date DESC LIMIT 1", [$t['id']]);
$balance = tenant_balance((int)$t['id']);
$title = T_PAGES[$p][0]; $back = null;

/** Shown in place of a feature the landlord hasn't switched on (Premium). Tenants are never asked to pay us. */
function t_locked(string $what, string $fallback = ''): string {
    return '<div class="ny-panel p-6 text-center"><span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-surface2 text-muted text-xl"><i class="fa-solid fa-lock"></i></span><p class="font-display text-lg font-extrabold mt-3">' . e($what) . ' isn\'t switched on yet</p><p class="text-sm text-muted mt-1 max-w-sm mx-auto">Your landlord can turn this on for the building. Until then, ' . ($fallback ?: 'contact them directly.') . '</p></div>';
}
function t_pay_hint(array $acc, ?string $ref): string {
    if (!$acc['mpesa_number']) return 'pay the way your landlord has asked you to.';
    return $acc['mpesa_type'] === 'till' ? 'pay via M-Pesa Buy Goods, till <b>' . e($acc['mpesa_number']) . '</b>.' : 'pay via M-Pesa paybill <b>' . e($acc['mpesa_number']) . '</b>, account <b>' . e($ref ?: '—') . '</b>.';
}

ob_start();
$__ok = (function () use ($p, $t, $acc, $tc, $balance, &$title, &$back) { require __DIR__ . "/pages/$p.php"; })();
$content = ob_get_clean();
require NY_ROOT . '/layout/tenant_shell.php';
