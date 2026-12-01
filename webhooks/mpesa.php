<?php
/**
 * Safaricom Daraja callbacks.
 *   Landlord paybill/till (C2B):   webhooks/mpesa.php?kind=c2b&a=ACCOUNTCODE      (+ kind=validate)
 *   Tenant STK prompt result:       webhooks/mpesa.php?kind=stk&a=ACCOUNTCODE
 *   Azania's own paybill (Premium): webhooks/mpesa.php?kind=azania&token=CRON_TOKEN   (BillRefNumber = account code)
 * Register the C2B URLs per account from Settings → M-Pesa (shown there), or in the Daraja portal.
 */
define('NY_APP', 'cli');
require dirname(__DIR__) . '/core/bootstrap.php';
header('Content-Type: application/json');
$raw = file_get_contents('php://input') ?: '{}';
$body = json_decode($raw, true) ?: [];
$kind = (string)($_GET['kind'] ?? '');
$ok = fn(string $m = 'Accepted') => exit(json_encode(['ResultCode' => 0, 'ResultDesc' => $m]));
$acc = isset($_GET['a']) ? account_by_code((string)$_GET['a']) : null;
insert('sys_mpesa_log', ['account_id' => $acc['id'] ?? null, 'kind' => mb_substr($kind, 0, 20), 'payload' => mb_substr($raw, 0, 60000)]);
try {
    switch ($kind) {
        case 'validate': $ok();
        case 'c2b':
            if (!$acc || $acc['status'] !== 'active') $ok('Unknown account');
            mpesa_c2b_ingest($acc, $body); $ok();
        case 'stk':
            if (!$acc) $ok('Unknown account');
            $cb = $body['Body']['stkCallback'] ?? [];
            if ((int)($cb['ResultCode'] ?? 1) !== 0) $ok('Not completed');
            $meta = []; foreach ($cb['CallbackMetadata']['Item'] ?? [] as $it) $meta[$it['Name']] = $it['Value'] ?? null;
            mpesa_c2b_ingest($acc, ['TransID' => $meta['MpesaReceiptNumber'] ?? null, 'TransAmount' => $meta['Amount'] ?? 0, 'MSISDN' => (string)($meta['PhoneNumber'] ?? ''), 'BillRefNumber' => '']);
            $ok();
        case 'azania':
            if (!hash_equals((string)config('cron_token'), (string)($_GET['token'] ?? ''))) { http_response_code(403); exit('{}'); }
            $a = account_by_code((string)($body['BillRefNumber'] ?? ''));
            $code = (string)($body['TransID'] ?? ''); $amt = (float)($body['TransAmount'] ?? 0);
            if (!$a || $amt <= 0 || val("SELECT 1 FROM az_plan_payments WHERE reference = ?", [$code])) $ok('Ignored');
            foreach (all("SELECT * FROM az_plan_invoices WHERE account_id = ? AND status = 'unpaid' ORDER BY due_date", [$a['id']]) as $inv) {
                if ($amt <= 0) break; $pay = min($amt, (float)$inv['amount'] - (float)$inv['paid']);
                plan_payment_record((int)$inv['id'], $pay, 'mpesa', $code, normalize_phone((string)($body['MSISDN'] ?? ''))); $amt -= $pay;
            }
            if ($amt > 0.009) insert('az_plan_payments', ['account_id' => $a['id'], 'amount' => $amt, 'method' => 'mpesa', 'reference' => $code . '-X', 'phone' => normalize_phone((string)($body['MSISDN'] ?? ''))]);
            $ok();
        default: http_response_code(404); exit('{}');
    }
} catch (Throwable $e) { error_log('mpesa webhook: ' . $e->getMessage()); $ok('Logged'); }
