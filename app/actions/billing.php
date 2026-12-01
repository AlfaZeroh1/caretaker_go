<?php
return [
    'tenant-open-bills' => [function () {
        $rows = all("SELECT id, number, period, kind, balance, due_date FROM bil_invoices WHERE tenant_id = ? AND account_id = ? AND status IN ('unpaid','partial') ORDER BY due_date, id", [(int)input_int('tenant_id'), acc_id()]);
        json_out(['bills' => array_map(fn($r) => ['id' => (int)$r['id'], 'number' => $r['number'], 'label' => ($r['period'] ? month_label($r['period']) : ucfirst($r['kind'])) . ' · due ' . fdate($r['due_date']), 'balance' => (float)$r['balance']], $rows), 'total' => round(array_sum(array_column($rows, 'balance')), 2)]);
    }],
    'bills-preview' => [function () { $p = preg_match('/^\d{4}-\d{2}$/', (string)input('period')) ? input('period') : date('Y-m'); $r = bill_month($p, true); json_ok(['preview' => $r['preview'], 'total' => $r['total'], 'skipped' => $r['skipped'], 'period_label' => month_label($p)]); }],
    'bills-run' => [function () {
        $p = preg_match('/^\d{4}-\d{2}$/', (string)input('period')) ? input('period') : date('Y-m');
        $r = bill_month($p);
        json_ok(['redirect' => page('bills', ['period' => $p])], count($r['created']) ? plural(count($r['created']), 'bill') . ' created for ' . month_label($p) . ' · ' . money($r['total']) : 'Everyone is already billed for ' . month_label($p));
    }],
    'bill-create' => [function () {
        $d = validate($_POST, ['tenant_id' => 'required', 'due_date' => 'required|date']); $lines = [];
        foreach ((array)($_POST['line_desc'] ?? []) as $i => $desc) { $amt = (float)str_replace(',', '', (string)($_POST['line_amount'][$i] ?? 0)); if (trim($desc) !== '' && $amt > 0) $lines[] = [trim($desc), $amt]; }
        if (!$lines) throw new ValidationError(['line_desc[]' => 'Add at least one item with an amount.']);
        $tc = one("SELECT * FROM ppt_tenancies WHERE tenant_id = ? AND account_id = ? AND status = 'active' LIMIT 1", [(int)$d['tenant_id'], acc_id()]);
        if (!val("SELECT 1 FROM ppt_tenants WHERE id = ? AND account_id = ?", [(int)$d['tenant_id'], acc_id()])) throw new ValidationError(['tenant_id' => 'Choose the tenant.']);
        $inv = invoice_create(['tenant_id' => (int)$d['tenant_id'], 'tenancy_id' => $tc['id'] ?? null, 'unit_id' => $tc['unit_id'] ?? null, 'kind' => 'other', 'due_date' => $d['due_date']], $lines);
        if (feature('reminders') && input('send')) bill_notify($inv);
        json_ok(['redirect' => page('bill', ['id' => $inv['id']])], 'Bill ' . $inv['number'] . ' created');
    }],
    'bill-void' => [function () { invoice_void((int)input_int('id'), (string)input('reason', 'Cancelled')); json_ok([], 'Bill cancelled'); }, 'manager'],
    'bill-send' => [function () { $inv = one("SELECT * FROM bil_invoices WHERE id = ? AND account_id = ?", [(int)input_int('id'), acc_id()]); if (!$inv) throw new RuntimeException('Bill not found.'); bill_notify($inv); json_ok([], 'Sent by SMS' . (val("SELECT email FROM ppt_tenants WHERE id = ?", [$inv['tenant_id']]) ? ' and email' : '')); }, null, 'reminders'],
    'bills-send-all' => [function () { $n = 0; foreach (all("SELECT * FROM bil_invoices WHERE account_id = ? AND period = ? AND sent_at IS NULL AND status IN ('unpaid','partial')", [acc_id(), (string)input('period', date('Y-m'))]) as $inv) { bill_notify($inv); $n++; } json_ok([], plural($n, 'bill') . ' sent'); }, null, 'reminders'],
    'payment-record' => [function () {
        $d = validate($_POST, ['tenant_id' => 'required', 'amount' => 'required|positive', 'method' => 'required|in:cash,mpesa,bank,card,other']);
        $p = payment_record(['tenant_id' => (int)$d['tenant_id'], 'amount' => (float)str_replace(',', '', $d['amount']), 'method' => $d['method'], 'reference' => input('reference'), 'paid_at' => (input_date('paid_on') ?: date('Y-m-d')) . ' ' . date('H:i:s'),
            'notes' => input('notes'), 'invoice_ids' => array_map('intval', input_array('invoice_ids'))]);
        if (feature('reminders') && input('send_receipt')) receipt_notify($p);
        json_ok(['redirect' => page('payment', ['id' => $p['id']])], 'Payment ' . $p['number'] . ' recorded');
    }],
    'payment-assign' => [function () { payment_assign((int)input_int('id'), (int)input_int('tenant_id')); json_ok([], 'Matched and applied to their bills'); }],
    'payment-reverse' => [function () { payment_reverse((int)input_int('id'), (string)input('reason', 'Reversed')); json_ok([], 'Payment reversed'); }, 'manager'],
    'receipt-send' => [function () { $p = one("SELECT * FROM bil_payments WHERE id = ? AND account_id = ?", [(int)input_int('id'), acc_id()]); receipt_notify($p); json_ok([], 'Receipt sent by SMS'); }, null, 'reminders'],
    'remind' => [function () {
        $t = one("SELECT * FROM ppt_tenants WHERE id = ? AND account_id = ?", [(int)input_int('id'), acc_id()]); if (!$t) throw new RuntimeException('Tenant not found.');
        $bal = tenant_balance((int)$t['id']); if ($bal <= 0) throw new RuntimeException($t['name'] . ' doesn\'t owe anything.');
        $acc = account(); send_sms($acc['id'], $t['phone'], 'Hello ' . strtok($t['name'], ' ') . ', a friendly reminder from ' . $acc['name'] . ': your balance is ' . money($bal) . '. ' . ($acc['mpesa_number'] ? 'Pay via ' . ($acc['mpesa_type'] === 'till' ? 'till ' : 'paybill ') . $acc['mpesa_number'] . '. ' : '') . 'Asante.', 'reminder', (int)$t['id']);
        q("UPDATE bil_invoices SET reminded_at = NOW() WHERE tenant_id = ? AND status IN ('unpaid','partial')", [$t['id']]);
        json_ok([], 'Reminder sent to ' . $t['name']);
    }, null, 'reminders'],
    'remind-all' => [function () { $n = 0; foreach (arrears_list() as $a) { $_POST['id'] = $a['id']; $t = one("SELECT * FROM ppt_tenants WHERE id = ?", [$a['id']]); $acc = account();
            send_sms($acc['id'], $t['phone'], 'Hello ' . strtok($t['name'], ' ') . ', a friendly reminder from ' . $acc['name'] . ': your balance is ' . money($a['owed']) . '. Asante.', 'reminder', (int)$t['id']);
            q("UPDATE bil_invoices SET reminded_at = NOW() WHERE tenant_id = ? AND status IN ('unpaid','partial')", [$t['id']]); $n++; }
        json_ok([], plural($n, 'reminder') . ' sent'); }, null, 'reminders'],
];
