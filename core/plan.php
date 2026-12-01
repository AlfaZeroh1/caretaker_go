<?php
/**
 * Freemium: what Free can do end to end, what Premium unlocks, and how Premium is billed
 * (KSh <price_per_unit> per actively-let unit per month).
 */

/** Premium features. Free accounts can open every page and see how it works, but can't complete these. */
const FEATURES = [
    'meters'      => ['Water meters & metered bills', 'fa-droplet', 'Read meters on your phone and add each house\'s water to its bill automatically.'],
    'reminders'   => ['SMS & email reminders', 'fa-comment-sms', 'Bills, receipts and polite reminders go out by SMS and email on their own.'],
    'mpesa_auto'  => ['M-Pesa auto-matching', 'fa-mobile-screen-button', 'Connect your paybill or till. Payments land, get matched to the right tenant and clear their bill.'],
    'tenant_pay'  => ['Tenants pay in their portal', 'fa-wallet', 'Tenants pay rent from their own portal with an M-Pesa prompt, and get receipts instantly.'],
    'repairs'     => ['Repairs & requests', 'fa-screwdriver-wrench', 'Tenants report problems from their portal, you track fundis, costs and fixes.'],
    'notices'     => ['Notices to tenants', 'fa-bullhorn', 'Post a notice once — it shows in every tenant portal and goes out by SMS.'],
    'expenses'    => ['Expenses & profit', 'fa-receipt', 'Record what the building costs and see what it really earns.'],
    'reports'     => ['Reports & insights', 'fa-chart-line', 'Collection rate, arrears ageing, occupancy and income over time.'],
    'statements'  => ['Statements & PDF downloads', 'fa-file-arrow-down', 'Download tenant statements and receipts as PDF to share or print.'],
    'late_fees'   => ['Automatic late fees', 'fa-clock', 'Add a late fee to unpaid bills after the grace days you choose.'],
    'exports'     => ['Excel / CSV exports', 'fa-file-csv', 'Take your tenants, bills and payments out to Excel any time.'],
    'multi_property' => ['More than one building', 'fa-building', 'Manage every building you own from one account.'],
    'bigger_team' => ['A bigger team', 'fa-users', 'Add more caretakers and family members.'],
];

/** Everything Free does end to end (shown on the pricing page). */
const FREE_FEATURES = [
    'Register your building and every house', 'Tenants, move-in and move-out', 'Monthly bills for everyone in one tap', 'Record cash, bank and M-Pesa payments',
    'Receipts and printable bills', 'Share bills on WhatsApp', 'Who owes what, at a glance', 'Tenant portal sign-up, bills and receipts', 'Your logo, slogan and colours', 'Owner + 1 team member',
];

function trial_check(array $acc): array {
    if ($acc['plan_status'] === 'trial' && $acc['trial_ends_at'] && strtotime($acc['trial_ends_at']) < time()) {
        update('acc_accounts', ['plan' => 'free', 'plan_status' => 'active'], 'id = :id', ['id' => $acc['id']]);
        notify_account((int)$acc['id'], 'Your Premium trial has ended', 'You\'re on Free now — your data is safe. Go Premium any time to switch everything back on.', 'fa-crown', page('plan'));
        audit('trial_end', 'Premium trial ended', (int)$acc['id']);
        $acc = account((int)$acc['id'], true);
    }
    if ($acc['plan_status'] === 'comped' && $acc['comped_until'] && $acc['comped_until'] < date('Y-m-d')) {
        update('acc_accounts', ['plan' => 'free', 'plan_status' => 'active', 'comped_until' => null], 'id = :id', ['id' => $acc['id']]);
        $acc = account((int)$acc['id'], true);
    }
    return $acc;
}
function is_premium(?array $acc = null): bool {
    $acc = $acc ?? account(); if (!$acc) return false;
    return $acc['plan'] === 'premium' && in_array($acc['plan_status'], ['active', 'trial', 'past_due', 'comped'], true);
}
function feature(string $key, ?array $acc = null): bool { return is_premium($acc); }
function plan_label(?array $acc = null): string {
    $acc = $acc ?? account();
    if (!is_premium($acc)) return 'Free';
    return match ($acc['plan_status']) { 'trial' => 'Premium trial', 'comped' => 'Premium (gifted)', 'past_due' => 'Premium — payment due', default => 'Premium' };
}
/** Stop a premium-only action. AJAX gets a 402 the front end turns into the upgrade sheet. */
function require_feature(string $key): void {
    if (feature($key)) return;
    $f = FEATURES[$key] ?? [ucfirst($key), 'fa-crown', ''];
    json_out(['ok' => false, 'upgrade' => true, 'feature' => $key, 'title' => $f[0], 'message' => $f[0] . ' is a Premium feature.', 'pitch' => $f[2]], 402);
}
function free_limit(string $what): int { return (int)az_setting('free_max_' . $what); }
function max_users(?array $acc = null): int { return is_premium($acc) ? (int)az_setting('premium_max_users') : free_limit('users'); }

/* ---------------- billing Premium: price per active unit ---------------- */
function active_units(int $accountId): int { return (int)val("SELECT COUNT(DISTINCT t.unit_id) FROM ppt_tenancies t WHERE t.account_id = ? AND t.status = 'active'", [$accountId]); }
function plan_estimate(int $accountId): array {
    $u = active_units($accountId); $p = az_price();
    $daysLeft = (int)date('t') - (int)date('j') + 1; $factor = az_setting('prorate_first_month') ? round($daysLeft / (int)date('t'), 4) : 1.0;
    return ['units' => $u, 'price' => $p, 'monthly' => round($u * $p, 2), 'factor' => $factor, 'first' => round($u * $p * $factor, 2), 'days_left' => $daysLeft];
}
/** Create a Premium invoice for an account (monthly run or the first, prorated month). */
function plan_invoice_create(int $accountId, string $period, float $factor = 1.0, ?string $note = null, ?string $start = null): ?array {
    $start = $start ?? $period . '-01'; $end = date('Y-m-t', strtotime($period . '-01'));
    if ($ex = one("SELECT * FROM az_plan_invoices WHERE account_id = ? AND period = ? AND status <> 'void' ORDER BY id LIMIT 1", [$accountId, $period])) return $ex;   // one invoice per month (the prorated first one counts)
    $units = active_units($accountId); $price = az_price(); $amount = round($units * $price * $factor, 2);
    if ($amount <= 0) return null;
    $id = insert('az_plan_invoices', ['number' => platform_no('plan_invoice'), 'account_id' => $accountId, 'period' => $period, 'period_start' => $start, 'period_end' => $end,
        'active_units' => $units, 'unit_price' => $price, 'prorate_factor' => $factor, 'amount' => $amount, 'due_date' => date('Y-m-d', strtotime('+' . (int)az_setting('invoice_due_days') . ' days')), 'note' => $note]);
    $inv = one("SELECT * FROM az_plan_invoices WHERE id = ?", [$id]);
    notify_account($accountId, 'Premium invoice ' . $inv['number'], money($amount) . ' for ' . plural($units, 'active house') . ' · due ' . fdate($inv['due_date']), 'fa-file-invoice-dollar', page('plan'));
    if ($owner = one("SELECT * FROM acc_users WHERE account_id = ? AND role = 'owner' ORDER BY id LIMIT 1", [$accountId]))
        send_email($accountId, $owner['email'], 'Your Nyatta Ploti invoice ' . $inv['number'], '<p>Hi ' . e($owner['name']) . ',</p><p>Your Premium invoice for ' . e(month_label($period)) . ' is <b>' . money($amount) . '</b> (' . $units . ' active houses × ' . money($price) . ').</p><p>Pay by M-Pesa paybill <b>' . e(az_setting('azania_paybill')) . '</b>, account <b>' . e(account($accountId)['code']) . '</b>, or from Plan & billing in your dashboard.</p>', 'plan_invoice');
    return $inv;
}
/** Start Premium: first (prorated) invoice; becomes active once that invoice is paid. */
function plan_start_premium(int $accountId): array {
    $est = plan_estimate($accountId);
    if ($est['units'] < 1) {   // nothing to bill yet: premium starts free until houses are let
        update('acc_accounts', ['plan' => 'premium', 'plan_status' => 'active', 'premium_since' => date('Y-m-d H:i:s'), 'trial_ends_at' => null], 'id = :id', ['id' => $accountId]);
        return ['invoice' => null, 'active' => true];
    }
    $inv = plan_invoice_create($accountId, date('Y-m'), (float)$est['factor'], $est['factor'] < 1 ? 'First month, ' . $est['days_left'] . ' days' : null, date('Y-m-d'));
    return ['invoice' => $inv, 'active' => false];
}
function plan_payment_record(int $invoiceId, float $amount, string $method, ?string $ref, ?string $phone = null, bool $test = false): void {
    tx(function () use ($invoiceId, $amount, $method, $ref, $phone, $test) {
        $inv = one("SELECT * FROM az_plan_invoices WHERE id = ? FOR UPDATE", [$invoiceId]);
        if (!$inv || $inv['status'] === 'void') throw new RuntimeException('Invoice not found.');
        insert('az_plan_payments', ['account_id' => $inv['account_id'], 'invoice_id' => $invoiceId, 'amount' => $amount, 'method' => $method, 'reference' => $ref, 'phone' => $phone, 'is_test' => (int)$test, 'recorded_by' => NY_APP === 'azania' ? ($_SESSION['az_id'] ?? null) : null]);
        $paid = round((float)$inv['paid'] + $amount, 2);
        update('az_plan_invoices', ['paid' => $paid, 'status' => $paid + 0.009 >= (float)$inv['amount'] ? 'paid' : 'unpaid', 'paid_at' => $paid + 0.009 >= (float)$inv['amount'] ? date('Y-m-d H:i:s') : null], 'id = :id', ['id' => $invoiceId]);
        $acc = account((int)$inv['account_id'], true);
        $owing = (float)val("SELECT COALESCE(SUM(amount - paid),0) FROM az_plan_invoices WHERE account_id = ? AND status = 'unpaid'", [$inv['account_id']]);
        if ($owing <= 0.009) {
            $upd = ['plan' => 'premium', 'plan_status' => 'active', 'trial_ends_at' => null];
            if (!$acc['premium_since'] || $acc['plan'] !== 'premium') $upd['premium_since'] = date('Y-m-d H:i:s');
            update('acc_accounts', $upd, 'id = :id', ['id' => $inv['account_id']]);
            if ($acc['plan'] !== 'premium' || $acc['plan_status'] !== 'active') notify_account((int)$inv['account_id'], 'Premium is on 🎉', 'Every feature is unlocked. Thank you for supporting Nyatta Ploti.', 'fa-crown', page('plan'));
        }
        audit('plan_payment', 'Premium payment ' . money($amount) . ' on ' . $inv['number'] . ($test ? ' (test)' : ''), (int)$inv['account_id']);
    });
}
/** Monthly run (cron on the 1st, or Azania → Billing): invoice every paying Premium account. */
function plan_billing_run(?string $period = null): array {
    $period = $period ?? date('Y-m'); $made = []; $skipped = 0; $maxId = (int)val("SELECT COALESCE(MAX(id),0) FROM az_plan_invoices");
    foreach (all("SELECT id FROM acc_accounts WHERE plan = 'premium' AND plan_status IN ('active','past_due') AND status = 'active'") as $a) {
        $inv = plan_invoice_create((int)$a['id'], $period);
        if ($inv && (int)$inv['id'] > $maxId) $made[] = $inv; else $skipped++;
    }
    audit('plan_run', 'Premium billing run ' . $period . ': ' . count($made) . ' invoices');
    return ['created' => $made, 'skipped' => $skipped];
}
/** Daily: past-due after the due date, back to Free after the grace days. Data is never deleted. */
function plan_enforce(): array {
    $past = $lapsed = 0; $grace = (int)az_setting('grace_days');
    foreach (all("SELECT a.*, MIN(i.due_date) oldest FROM acc_accounts a JOIN az_plan_invoices i ON i.account_id = a.id AND i.status = 'unpaid' WHERE a.plan = 'premium' AND a.plan_status IN ('active','past_due') GROUP BY a.id") as $a) {
        if ($a['oldest'] < date('Y-m-d', strtotime("-$grace days"))) {
            update('acc_accounts', ['plan' => 'free', 'plan_status' => 'lapsed'], 'id = :id', ['id' => $a['id']]); $lapsed++;
            notify_account((int)$a['id'], 'You\'re on Free for now', 'Your Premium invoice wasn\'t paid in time. Your data is safe — pay any time and Premium switches straight back on.', 'fa-lock', page('plan'));
            audit('plan_lapse', 'Moved to Free (unpaid invoice)', (int)$a['id']);
        } elseif ($a['oldest'] < date('Y-m-d') && $a['plan_status'] === 'active') {
            update('acc_accounts', ['plan_status' => 'past_due'], 'id = :id', ['id' => $a['id']]); $past++;
            notify_account((int)$a['id'], 'Premium payment is overdue', 'Pay within ' . $grace . ' days to keep Premium switched on.', 'fa-triangle-exclamation', page('plan'));
        }
    }
    foreach (all("SELECT * FROM acc_accounts WHERE plan_status IN ('trial','comped')") as $a) trial_check($a);
    return ['past_due' => $past, 'lapsed' => $lapsed];
}
