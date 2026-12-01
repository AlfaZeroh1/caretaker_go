<?php
/** Platform-wide bits: Azania settings, audit, encryption, numbering. */

/** Defaults for every Azania setting (Azania → Settings can override each one). */
const AZ_DEFAULTS = [
    'price_per_unit'      => ['100', 'Premium price per active unit per month (KSh)', 'plan'],
    'trial_days'          => ['14', 'Free Premium trial for new accounts (days, 0 = no trial)', 'plan'],
    'invoice_due_days'    => ['7', 'Days to pay a Premium invoice', 'plan'],
    'grace_days'          => ['7', 'Days after the due date before an unpaid account drops to Free', 'plan'],
    'prorate_first_month' => ['1', 'Charge only the remaining days in the month someone upgrades', 'plan'],
    'free_max_properties' => ['1', 'Free plan: properties allowed', 'limits'],
    'free_max_users'      => ['2', 'Free plan: team members allowed (owner included)', 'limits'],
    'premium_max_users'   => ['8', 'Premium plan: team members allowed', 'limits'],
    'azania_paybill'      => ['4123999', 'Paybill accounts pay their Premium invoices to', 'payments'],
    'azania_mpesa_live'   => ['0', 'Take real M-Pesa payments for subscriptions (0 = test mode)', 'payments'],
    'company_name'        => ['Nyatta Ploti', 'Name on Premium invoices', 'company'],
    'support_email'       => ['support@nyattaploti.co.ke', 'Support email shown to accounts', 'company'],
    'support_phone'       => ['+254 700 000 777', 'Support phone shown to accounts', 'company'],
    'signup_open'         => ['1', 'Allow new accounts to sign up', 'plan'],
];
function az_setting(string $k, $default = null) {
    static $cache = null;
    if ($cache === null) { $cache = []; try { foreach (all("SELECT skey, svalue FROM az_settings") as $r) $cache[$r['skey']] = $r['svalue']; } catch (Throwable $e) {} }
    return $cache[$k] ?? (AZ_DEFAULTS[$k][0] ?? $default);
}
function az_price(): float { return (float)az_setting('price_per_unit'); }

/** Audit trail visible in Azania (and per account). */
function audit(string $action, string $summary, ?int $accountId = null): void {
    [$type, $id] = match (true) {
        NY_APP === 'azania' && !empty($_SESSION['az_id']) => ['azania', (int)$_SESSION['az_id']],
        NY_APP === 'tenant' && !empty($_SESSION['tenant_id']) => ['tenant', (int)$_SESSION['tenant_id']],
        !empty($_SESSION['user_id']) => ['user', (int)$_SESSION['user_id']],
        default => ['system', null],
    };
    try { insert('az_audit', ['actor_type' => $type, 'actor_id' => $id, 'account_id' => $accountId ?? (function_exists('acc_id_or_null') ? acc_id_or_null() : null), 'action' => $action, 'summary' => mb_substr($summary, 0, 255), 'ip' => client_ip()]); } catch (Throwable $e) {}
}

/** Symmetric encryption for stored secrets (M-Pesa keys). */
function ny_encrypt(?string $plain): ?string {
    if ($plain === null || $plain === '') return null;
    $key = hash('sha256', (string)config('app.key'), true); $iv = random_bytes(12);
    $ct = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $ct);
}
function ny_decrypt(?string $v): ?string {
    if (!$v) return null; $raw = base64_decode($v, true); if ($raw === false || strlen($raw) < 29) return null;
    $key = hash('sha256', (string)config('app.key'), true);
    $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $p === false ? null : $p;
}

/** Per-account document numbers: INV-0001, RCT-0001, TNT-001, REQ-001 */
function next_no(string $key, ?int $accountId = null): string {
    $acc = $accountId ?? acc_id();
    $prefix = ['invoice' => 'INV', 'payment' => 'RCT', 'tenant' => 'TNT', 'request' => 'REQ'][$key] ?? strtoupper(substr($key, 0, 3));
    return tx(function () use ($acc, $key, $prefix) {
        q("INSERT INTO acc_sequences (account_id, skey, next_value) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE next_value = next_value", [$acc, $key]);
        $n = (int)val("SELECT next_value FROM acc_sequences WHERE account_id = ? AND skey = ? FOR UPDATE", [$acc, $key]);
        q("UPDATE acc_sequences SET next_value = next_value + 1 WHERE account_id = ? AND skey = ?", [$acc, $key]);
        return $prefix . '-' . str_pad((string)$n, $key === 'tenant' || $key === 'request' ? 3 : 4, '0', STR_PAD_LEFT);
    });
}
/** Platform numbers (Azania): PLI-2026-0001 plan invoices, SUP-0001 tickets */
function platform_no(string $key): string {
    return tx(function () use ($key) {
        q("INSERT INTO acc_sequences (account_id, skey, next_value) VALUES (0, ?, 1) ON DUPLICATE KEY UPDATE next_value = next_value", [$key]);
        $n = (int)val("SELECT next_value FROM acc_sequences WHERE account_id = 0 AND skey = ? FOR UPDATE", [$key]);
        q("UPDATE acc_sequences SET next_value = next_value + 1 WHERE account_id = 0 AND skey = ?", [$key]);
        return $key === 'plan_invoice' ? 'PLI-' . date('Y') . '-' . str_pad((string)$n, 4, '0', STR_PAD_LEFT) : 'SUP-' . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
    });
}
