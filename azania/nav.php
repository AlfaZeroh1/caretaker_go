<?php
/** Azania console routes: [label, icon, section, permission] */
const AZ_NAV = [
    'dashboard' => ['Overview', 'fa-gauge-high', 'main', null],
    'accounts' => ['Accounts', 'fa-building-user', 'main', null],
    'tickets' => ['Support tickets', 'fa-life-ring', 'main', 'support'],
    'invoices' => ['Premium invoices', 'fa-file-invoice-dollar', 'money', 'finance'],
    'payments' => ['Payments', 'fa-sack-dollar', 'money', 'finance'],
    'announcements' => ['Announcements', 'fa-bullhorn', 'platform', 'support'],
    'messages' => ['SMS & email log', 'fa-envelope-open-text', 'platform', 'support'],
    'settings' => ['Pricing & settings', 'fa-sliders', 'platform', 'owner'],
    'admins' => ['Azania team', 'fa-user-shield', 'platform', 'owner'],
    'audit' => ['Audit trail', 'fa-clock-rotate-left', 'platform', null],
];
const AZ_DETAIL = ['account' => 'accounts', 'ticket' => 'tickets'];
function az_allowed(?string $perm): bool { return $perm === null || ($perm === 'owner' ? (az_me()['role'] ?? '') === 'owner' : az_can($perm)); }
/** Accounts with their size and owner, for lists. */
function az_accounts(string $where = '1=1', array $p = [], string $order = 'a.created_at DESC', int $limit = 200, int $offset = 0): array {
    return all("SELECT a.*, (SELECT COUNT(DISTINCT tc.unit_id) FROM ppt_tenancies tc WHERE tc.account_id = a.id AND tc.status = 'active') let_units,
        (SELECT COUNT(*) FROM ppt_units u WHERE u.account_id = a.id) units, (SELECT COUNT(*) FROM ppt_tenants t WHERE t.account_id = a.id) tenants,
        o.name owner_name, o.email owner_email, o.phone owner_phone, o.id owner_id
        FROM acc_accounts a LEFT JOIN acc_users o ON o.id = (SELECT id FROM acc_users WHERE account_id = a.id AND role = 'owner' ORDER BY id LIMIT 1)
        WHERE $where ORDER BY $order LIMIT $limit OFFSET $offset", $p);
}
/** Monthly recurring revenue: let houses × price for paying Premium accounts. */
function az_mrr(): array {
    $paying = (int)val("SELECT COUNT(*) FROM acc_accounts WHERE plan = 'premium' AND plan_status IN ('active','past_due') AND status = 'active'");
    $units = (int)val("SELECT COUNT(DISTINCT tc.unit_id) FROM ppt_tenancies tc JOIN acc_accounts a ON a.id = tc.account_id WHERE tc.status = 'active' AND a.plan = 'premium' AND a.plan_status IN ('active','past_due') AND a.status = 'active'");
    $trialUnits = (int)val("SELECT COUNT(DISTINCT tc.unit_id) FROM ppt_tenancies tc JOIN acc_accounts a ON a.id = tc.account_id WHERE tc.status = 'active' AND a.plan_status = 'trial' AND a.status = 'active'");
    $freeUnits = (int)val("SELECT COUNT(DISTINCT tc.unit_id) FROM ppt_tenancies tc JOIN acc_accounts a ON a.id = tc.account_id WHERE tc.status = 'active' AND a.plan = 'free' AND a.status = 'active'");
    return ['paying' => $paying, 'units' => $units, 'mrr' => $units * az_price(), 'trial_units' => $trialUnits, 'trial_mrr' => $trialUnits * az_price(), 'free_units' => $freeUnits, 'free_mrr' => $freeUnits * az_price()];
}
function az_plan_pill(array $a): string {
    if ($a['status'] !== 'active') return pill($a['status']);
    if ($a['plan_status'] === 'trial') return pill('trial', 'Trial · ' . max(0, (int)ceil((strtotime((string)$a['trial_ends_at']) - time()) / 86400)) . 'd');
    if ($a['plan_status'] === 'comped') return pill('comped', 'Gifted');
    if ($a['plan'] === 'premium') return pill($a['plan_status'] === 'past_due' ? 'past_due' : 'premium', $a['plan_status'] === 'past_due' ? 'Past due' : 'Premium');
    return pill($a['plan_status'] === 'lapsed' ? 'lapsed' : 'free', $a['plan_status'] === 'lapsed' ? 'Lapsed' : 'Free');
}
