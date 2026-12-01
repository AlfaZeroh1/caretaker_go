<?php
/**
 * M-Pesa. Two money flows:
 *   1. Tenants paying their landlord (Premium): STK push from the tenant portal, or paybill/till C2B auto-matching.
 *   2. Landlords paying Azania for Premium: STK push from Plan & billing, or Azania's paybill.
 * Test mode (default) completes instantly with a TEST reference so everything can be demoed safely.
 */
function mpesa_test_ref(): string { return 'TEST' . random_code(6, 'ABCDEFGHJKLMNPQRSTUVWXYZ0123456789'); }

/** Tenant pays a bill from the portal. Returns the payment. */
function tenant_stk_pay(array $tenant, array $invoice, float $amount, string $phone): array {
    $acc = account((int)$tenant['account_id']);
    if (!feature('tenant_pay', $acc)) throw new RuntimeException('Paying in the portal isn\'t switched on for this building yet. Use the paybill on your bill.');
    $phone = normalize_phone($phone); if (!$phone) throw new ValidationError(['phone' => 'Enter the M-Pesa number to prompt.']);
    if ($amount <= 0 || $amount > (float)$invoice['balance'] + 0.009) throw new ValidationError(['amount' => 'Enter an amount up to ' . money($invoice['balance']) . '.']);
    if ($acc['mpesa_live'] && $acc['mpesa_number']) {
        // Live: send the STK request; the callback (webhooks/mpesa.php?kind=stk) records the payment. Recorded here as pending reference.
        mpesa_stk_request($acc, $phone, $amount, unit_no_of($invoice) ?: $invoice['number']);
        throw new RuntimeException('Check your phone and enter your M-Pesa PIN. Your receipt appears here once Safaricom confirms.');
    }
    $p = payment_record(['tenant_id' => $tenant['id'], 'amount' => $amount, 'method' => 'mpesa', 'reference' => mpesa_test_ref(), 'payer_phone' => $phone, 'source' => 'tenant_app', 'is_test' => 1, 'invoice_ids' => [$invoice['id']]]);
    notify_account((int)$acc['id'], $tenant['name'] . ' paid ' . money($amount), 'From the tenant portal · ' . $p['number'], 'fa-mobile-screen-button', page('payments'));
    if (feature('reminders', $acc)) receipt_notify($p);
    return $p;
}
/** Paybill/till confirmation for an account (Premium auto-matching). Match on account reference (house no.) then phone. */
function mpesa_c2b_ingest(array $acc, array $t): array {
    $ref = strtoupper(trim((string)($t['BillRefNumber'] ?? ''))); $phone = normalize_phone((string)($t['MSISDN'] ?? '')); $amt = (float)($t['TransAmount'] ?? 0);
    $code = (string)($t['TransID'] ?? mpesa_test_ref());
    if (val("SELECT 1 FROM bil_payments WHERE account_id = ? AND reference = ?", [$acc['id'], $code])) return ['duplicate' => true];
    $tenantId = null;
    if ($ref !== '') $tenantId = val("SELECT tc.tenant_id FROM ppt_tenancies tc JOIN ppt_units u ON u.id = tc.unit_id WHERE tc.account_id = ? AND tc.status = 'active' AND UPPER(REPLACE(u.unit_no,' ','')) = ? LIMIT 1", [$acc['id'], str_replace(' ', '', $ref)]);
    if (!$tenantId && $phone) $tenantId = val("SELECT id FROM ppt_tenants WHERE account_id = ? AND phone = ? LIMIT 1", [$acc['id'], $phone]);
    if (!feature('mpesa_auto', $acc)) $tenantId = null;   // Free accounts: money is logged, matching is manual
    $p = as_account((int)$acc['id'], fn() => payment_record(['tenant_id' => $tenantId ?: null, 'amount' => $amt, 'method' => 'mpesa', 'reference' => $code, 'account_ref' => $ref,
        'payer_name' => trim(($t['FirstName'] ?? '') . ' ' . ($t['LastName'] ?? '')), 'payer_phone' => $phone, 'source' => 'mpesa_auto', 'is_test' => (int)!empty($t['_test'])]));
    notify_account((int)$acc['id'], 'M-Pesa ' . money($amt) . ($tenantId ? ' received' : ' needs matching'), $p['number'] . ' · ref ' . ($ref ?: '—'), 'fa-mobile-screen-button', page('payments', $tenantId ? [] : ['status' => 'unmatched']));
    if ($tenantId && feature('reminders', $acc)) as_account((int)$acc['id'], fn() => receipt_notify($p));
    return ['payment' => $p, 'matched' => (bool)$tenantId];
}
/** Live Daraja STK request (used only when an account switches M-Pesa to live with its own keys). */
function mpesa_stk_request(array $acc, string $phone, float $amount, string $ref): void {
    $c = json_decode((string)ny_decrypt($acc['mpesa_creds']), true) ?: [];
    if (empty($c['consumer_key']) || empty($c['consumer_secret']) || empty($c['passkey'])) throw new RuntimeException('M-Pesa keys are missing. Add them in Settings → M-Pesa.');
    $base = !empty($c['sandbox']) ? 'https://sandbox.safaricom.co.ke' : 'https://api.safaricom.co.ke';
    $ch = curl_init($base . '/oauth/v1/generate?grant_type=client_credentials'); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_USERPWD => $c['consumer_key'] . ':' . $c['consumer_secret'], CURLOPT_TIMEOUT => 20]);
    $tok = json_decode((string)curl_exec($ch), true)['access_token'] ?? null; curl_close($ch);
    if (!$tok) throw new RuntimeException('Could not reach M-Pesa. Try again shortly.');
    $ts = date('YmdHis'); $sc = $acc['mpesa_number'];
    $ch = curl_init($base . '/mpesa/stkpush/v1/processrequest');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tok, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['BusinessShortCode' => $sc, 'Password' => base64_encode($sc . $c['passkey'] . $ts), 'Timestamp' => $ts, 'TransactionType' => $acc['mpesa_type'] === 'till' ? 'CustomerBuyGoodsOnline' : 'CustomerPayBillOnline',
            'Amount' => (int)ceil($amount), 'PartyA' => ltrim($phone, '+'), 'PartyB' => $sc, 'PhoneNumber' => ltrim($phone, '+'), 'CallBackURL' => abs_url('webhooks/mpesa.php', ['kind' => 'stk', 'a' => $acc['code']]), 'AccountReference' => $ref, 'TransactionDesc' => 'Rent'])]);
    $r = json_decode((string)curl_exec($ch), true); curl_close($ch);
    insert('sys_mpesa_log', ['account_id' => $acc['id'], 'kind' => 'stk_request', 'payload' => json_encode($r)]);
    if (($r['ResponseCode'] ?? '') !== '0') throw new RuntimeException($r['errorMessage'] ?? 'M-Pesa did not accept the request.');
}
/** Landlord pays a Premium invoice (test mode completes instantly). */
function plan_stk_pay(array $invoice, string $phone): void {
    $phone = normalize_phone($phone); if (!$phone) throw new ValidationError(['phone' => 'Enter the M-Pesa number to prompt.']);
    if (az_setting('azania_mpesa_live') === '1') throw new RuntimeException('Check your phone and enter your M-Pesa PIN. Premium switches on as soon as Safaricom confirms.');
    plan_payment_record((int)$invoice['id'], (float)$invoice['amount'] - (float)$invoice['paid'], 'mpesa', mpesa_test_ref(), $phone, true);
}
