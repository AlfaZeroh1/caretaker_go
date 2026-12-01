<?php
/** Rent engine: houses, tenants, tenancies, bills, payments. Every query is scoped to the account in scope. */

const UNIT_TYPES = ['single' => 'Single room', 'bedsitter' => 'Bedsitter', 'one_bed' => '1 bedroom', 'two_bed' => '2 bedroom', 'three_bed' => '3 bedroom', 'shop' => 'Shop', 'other' => 'Other'];

/** Generate houses for a property: floors × houses per floor, e.g. G1..G4, 11..14 or A1..A4 style. */
function units_generate(int $propertyId, int $floors, int $perFloor, string $style, float $rent, float $deposit, string $type): int {
    $acc = acc_id(); $n = 0;
    for ($f = 0; $f < $floors; $f++) {
        for ($i = 1; $i <= $perFloor; $i++) {
            $no = match ($style) {
                'letters' => chr(65 + $f) . $i,                                  // A1, A2 … B1
                'numbers' => (string)(($f + 1) * 100 + $i),                      // 101, 102 … 201
                default   => ($f === 0 ? 'G' : (string)$f) . str_pad((string)$i, 2, '0', STR_PAD_LEFT), // G01 … 101
            };
            if (val("SELECT 1 FROM ppt_units WHERE property_id = ? AND unit_no = ?", [$propertyId, $no])) continue;
            insert('ppt_units', ['account_id' => $acc, 'property_id' => $propertyId, 'unit_no' => $no, 'floor_no' => $f, 'floor_label' => $f === 0 ? 'Ground floor' : 'Floor ' . $f,
                'unit_type' => $type, 'rent' => $rent, 'deposit' => $deposit]);
            $n++;
        }
    }
    q("UPDATE ppt_properties SET floors = GREATEST(floors, ?) WHERE id = ? AND account_id = ?", [$floors, $propertyId, $acc]);
    return $n;
}

function tenant_create(array $d): int {
    $phone = normalize_phone($d['phone'] ?? '');
    if (!$phone) throw new ValidationError(['phone' => 'Enter a valid Kenyan phone number, e.g. 0712 345 678.']);
    if (val("SELECT 1 FROM ppt_tenants WHERE account_id = ? AND phone = ?", [acc_id(), $phone])) throw new ValidationError(['phone' => 'A tenant with this phone number already exists.']);
    $id = insert('ppt_tenants', ['account_id' => acc_id(), 'number' => next_no('tenant'), 'name' => trim($d['name']), 'phone' => $phone, 'email' => nullable(strtolower(trim((string)($d['email'] ?? '')))),
        'id_number' => nullable($d['id_number'] ?? null), 'next_of_kin' => nullable($d['next_of_kin'] ?? null), 'occupation' => nullable($d['occupation'] ?? null), 'notes' => nullable($d['notes'] ?? null)]);
    audit('tenant_add', 'Added tenant ' . $d['name']);
    return $id;
}

/** Move a tenant into a vacant house; optionally bill the deposit and the first month (prorated). */
function move_in(array $d): array {
    $acc = acc_id();
    $u = one("SELECT * FROM ppt_units WHERE id = ? AND account_id = ? FOR UPDATE", [(int)$d['unit_id'], $acc]);
    if (!$u) throw new ValidationError(['unit_id' => 'Choose a house.']);
    if (val("SELECT 1 FROM ppt_tenancies WHERE unit_id = ? AND status = 'active'", [$u['id']])) throw new ValidationError(['unit_id' => 'Someone already lives in ' . $u['unit_no'] . '. Move them out first.']);
    $t = one("SELECT * FROM ppt_tenants WHERE id = ? AND account_id = ?", [(int)$d['tenant_id'], $acc]);
    if (!$t) throw new ValidationError(['tenant_id' => 'Choose or add the tenant.']);
    return tx(function () use ($acc, $u, $t, $d) {
        $rent = (float)($d['rent'] ?? $u['rent']); $dep = (float)($d['deposit'] ?? $u['deposit']); $start = $d['start_date'] ?? date('Y-m-d');
        $id = insert('ppt_tenancies', ['account_id' => $acc, 'unit_id' => $u['id'], 'tenant_id' => $t['id'], 'start_date' => $start, 'rent' => $rent, 'deposit' => $dep]);
        foreach ($d['charges'] ?? [] as $c) if (!empty($c['name']) && (float)($c['amount'] ?? 0) > 0) insert('ppt_charges', ['account_id' => $acc, 'tenancy_id' => $id, 'name' => mb_substr($c['name'], 0, 60), 'amount' => (float)$c['amount']]);
        q("UPDATE ppt_units SET status = 'occupied' WHERE id = ?", [$u['id']]);
        $bills = [];
        if (!empty($d['bill_deposit']) && $dep > 0) $bills[] = invoice_create(['tenancy_id' => $id, 'tenant_id' => $t['id'], 'unit_id' => $u['id'], 'kind' => 'deposit', 'due_date' => $start], [['Deposit — house ' . $u['unit_no'], $dep]]);
        if (!empty($d['bill_first_month'])) {
            $days = (int)date('t', strtotime($start)); $left = $days - (int)date('j', strtotime($start)) + 1;
            $lines = [['Rent ' . month_label(substr($start, 0, 7)) . ($left < $days ? " ($left of $days days)" : ''), round($rent * $left / $days, 2)]];
            foreach (all("SELECT * FROM ppt_charges WHERE tenancy_id = ?", [$id]) as $c) $lines[] = [$c['name'], (float)$c['amount']];
            $bills[] = invoice_create(['tenancy_id' => $id, 'tenant_id' => $t['id'], 'unit_id' => $u['id'], 'kind' => 'rent', 'period' => substr($start, 0, 7), 'due_date' => $start], $lines);
        }
        audit('move_in', $t['name'] . ' moved into ' . $u['unit_no']);
        return ['tenancy_id' => $id, 'bills' => $bills];
    });
}
function move_out(int $tenancyId, string $date, ?string $note): void {
    $tc = one("SELECT tc.*, u.unit_no, t.name FROM ppt_tenancies tc JOIN ppt_units u ON u.id = tc.unit_id JOIN ppt_tenants t ON t.id = tc.tenant_id WHERE tc.id = ? AND tc.account_id = ? AND tc.status = 'active'", [$tenancyId, acc_id()]);
    if (!$tc) throw new RuntimeException('Tenancy not found.');
    tx(function () use ($tc, $date, $note) {
        update('ppt_tenancies', ['status' => 'ended', 'end_date' => $date, 'moved_out_at' => $date, 'move_out_note' => $note], 'id = :id', ['id' => $tc['id']]);
        q("UPDATE ppt_units SET status = 'vacant' WHERE id = ?", [$tc['unit_id']]);
    });
    audit('move_out', $tc['name'] . ' moved out of ' . $tc['unit_no']);
}

/* ---------------- bills ---------------- */
function invoice_create(array $h, array $lines): array {
    $acc = acc_id(); $total = round(array_sum(array_map(fn($l) => (float)$l[1], $lines)), 2);
    $issue = $h['issue_date'] ?? date('Y-m-d');
    $due = $h['due_date'] ?? date('Y-m-') . str_pad((string)min(28, (int)(account()['due_day'] ?? 5)), 2, '0', STR_PAD_LEFT);
    if ($due < $issue) $due = $issue;
    $id = insert('bil_invoices', ['account_id' => $acc, 'number' => next_no('invoice'), 'share_token' => bin2hex(random_bytes(16)), 'tenancy_id' => $h['tenancy_id'] ?? null, 'tenant_id' => $h['tenant_id'],
        'unit_id' => $h['unit_id'] ?? null, 'kind' => $h['kind'] ?? 'rent', 'period' => $h['period'] ?? null, 'issue_date' => $issue, 'due_date' => $due, 'total' => $total, 'balance' => $total,
        'created_by' => $_SESSION['user_id'] ?? null]);
    foreach ($lines as [$desc, $amt]) insert('bil_invoice_lines', ['invoice_id' => $id, 'description' => mb_substr($desc, 0, 160), 'amount' => round((float)$amt, 2)]);
    $credit = (float)val("SELECT credit FROM ppt_tenants WHERE id = ?", [$h['tenant_id']]);
    if ($credit > 0) apply_credit((int)$h['tenant_id']);
    return one("SELECT * FROM bil_invoices WHERE id = ?", [$id]);
}
function invoice_recalc(int $id): void {
    $paid = (float)val("SELECT COALESCE(SUM(a.amount),0) FROM bil_allocations a JOIN bil_payments p ON p.id = a.payment_id AND p.status <> 'reversed' WHERE a.invoice_id = ?", [$id]);
    $inv = one("SELECT * FROM bil_invoices WHERE id = ?", [$id]); if (!$inv || $inv['status'] === 'void') return;
    $bal = round((float)$inv['total'] - $paid, 2);
    update('bil_invoices', ['paid' => $paid, 'balance' => max(0, $bal), 'status' => $bal <= 0.009 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid')], 'id = :id', ['id' => $id]);
}
/** Lines a tenancy owes for a month: rent + extra charges (+ water reading and late fees on Premium). */
function month_lines(array $tc, string $period): array {
    $lines = [['Rent ' . month_label($period), (float)$tc['rent']]];
    foreach (all("SELECT * FROM ppt_charges WHERE tenancy_id = ?", [$tc['id']]) as $c) $lines[] = [$c['name'], (float)$c['amount']];
    if (feature('meters')) {
        $prev = date('Y-m', strtotime($period . '-01 -1 month'));
        foreach (all("SELECT * FROM ppt_readings WHERE unit_id = ? AND period IN (?, ?) AND billed_invoice_id IS NULL", [$tc['unit_id'], $prev, $period]) as $r)
            $lines[] = ['Water ' . month_label($r['period']) . ' — ' . num($r['units_used'], 1) . ' m³ × ' . money($r['rate'], false), (float)$r['amount'], 'reading:' . $r['id']];
    }
    return $lines;
}
/** One tap: bill every active tenancy for the month (skips anyone already billed). */
function bill_month(string $period, bool $dryRun = false): array {
    $acc = acc_id(); $out = ['created' => [], 'skipped' => 0, 'total' => 0.0, 'preview' => []];
    $tcs = all("SELECT tc.*, u.unit_no, t.name FROM ppt_tenancies tc JOIN ppt_units u ON u.id = tc.unit_id JOIN ppt_tenants t ON t.id = tc.tenant_id WHERE tc.account_id = ? AND tc.status = 'active' AND tc.start_date <= LAST_DAY(?) ORDER BY u.floor_no, u.unit_no", [$acc, $period . '-01']);
    foreach ($tcs as $tc) {
        if (val("SELECT 1 FROM bil_invoices WHERE tenancy_id = ? AND period = ? AND kind = 'rent' AND status <> 'void'", [$tc['id'], $period])) { $out['skipped']++; continue; }
        $lines = month_lines($tc, $period); $sum = array_sum(array_column($lines, 1));
        $out['total'] += $sum; $out['preview'][] = ['unit' => $tc['unit_no'], 'tenant' => $tc['name'], 'lines' => count($lines), 'total' => $sum];
        if ($dryRun) continue;
        $inv = tx(function () use ($tc, $period, $lines) {
            $inv = invoice_create(['tenancy_id' => $tc['id'], 'tenant_id' => $tc['tenant_id'], 'unit_id' => $tc['unit_id'], 'kind' => 'rent', 'period' => $period, 'issue_date' => date('Y-m-d') < $period . '-01' ? $period . '-01' : date('Y-m-d'),
                'due_date' => $period . '-' . str_pad((string)min(28, (int)account()['due_day']), 2, '0', STR_PAD_LEFT)], array_map(fn($l) => [$l[0], $l[1]], $lines));
            foreach ($lines as $l) if (isset($l[2]) && str_starts_with($l[2], 'reading:')) q("UPDATE ppt_readings SET billed_invoice_id = ? WHERE id = ?", [$inv['id'], (int)substr($l[2], 8)]);
            return $inv;
        });
        $out['created'][] = $inv;
        if (feature('reminders')) bill_notify($inv);
    }
    if (!$dryRun) audit('bill_run', 'Billed ' . month_label($period) . ': ' . count($out['created']) . ' bills, ' . money($out['total']));
    return $out;
}
function bill_notify(array $inv): void {
    $t = one("SELECT * FROM ppt_tenants WHERE id = ?", [$inv['tenant_id']]); $acc = account();
    $link = abs_url('i.php', ['t' => $inv['share_token']]);
    send_sms((int)$acc['id'], $t['phone'], $acc['name'] . ': bill ' . $inv['number'] . ' ' . money($inv['balance']) . ' due ' . fdate($inv['due_date']) . '. ' . ($acc['mpesa_number'] ? ($acc['mpesa_type'] === 'till' ? 'Till ' : 'Paybill ') . $acc['mpesa_number'] . ($acc['mpesa_type'] === 'paybill' ? ' acc ' . unit_no_of($inv) : '') . '. ' : '') . $link, 'bill', (int)$t['id']);
    if ($t['email']) send_email((int)$acc['id'], $t['email'], 'Your bill ' . $inv['number'] . ' from ' . $acc['name'], '<p>Hi ' . e($t['name']) . ',</p><p>Your bill <b>' . e($inv['number']) . '</b> for <b>' . money($inv['balance']) . '</b> is due on ' . fdate($inv['due_date']) . '.</p><p><a href="' . e($link) . '">View your bill</a></p>', 'bill', (int)$t['id']);
    q("UPDATE bil_invoices SET sent_at = NOW() WHERE id = ?", [$inv['id']]);
}
function unit_no_of(array $inv): string { return (string)val("SELECT unit_no FROM ppt_units WHERE id = ?", [$inv['unit_id']]); }
function invoice_void(int $id, string $reason): void {
    $inv = one("SELECT * FROM bil_invoices WHERE id = ? AND account_id = ?", [$id, acc_id()]);
    if (!$inv) throw new RuntimeException('Bill not found.');
    if ((float)$inv['paid'] > 0) throw new RuntimeException('Money has already been paid against this bill. Reverse the payment first.');
    update('bil_invoices', ['status' => 'void', 'balance' => 0, 'void_reason' => $reason], 'id = :id', ['id' => $id]);
    q("UPDATE ppt_readings SET billed_invoice_id = NULL WHERE billed_invoice_id = ?", [$id]);
    audit('bill_void', 'Cancelled bill ' . $inv['number'] . ': ' . $reason);
}
/** Late fees (Premium): one fee per overdue rent bill after the grace days. */
function apply_late_fees(): int {
    $acc = account(); if (!feature('late_fees', $acc) || $acc['late_fee_type'] === 'none' || (float)$acc['late_fee_value'] <= 0) return 0; $n = 0;
    foreach (all("SELECT * FROM bil_invoices WHERE account_id = ? AND kind = 'rent' AND status IN ('unpaid','partial') AND due_date < DATE_SUB(CURDATE(), INTERVAL ? DAY)", [$acc['id'], (int)$acc['late_fee_grace_days']]) as $inv) {
        if (val("SELECT 1 FROM bil_invoice_lines WHERE invoice_id = ? AND description LIKE 'Late fee%'", [$inv['id']])) continue;
        $fee = $acc['late_fee_type'] === 'percent' ? round((float)$inv['balance'] * (float)$acc['late_fee_value'] / 100, 2) : (float)$acc['late_fee_value'];
        insert('bil_invoice_lines', ['invoice_id' => $inv['id'], 'description' => 'Late fee', 'amount' => $fee]);
        q("UPDATE bil_invoices SET total = total + ? WHERE id = ?", [$fee, $inv['id']]); invoice_recalc((int)$inv['id']); $n++;
    }
    return $n;
}

/* ---------------- payments ---------------- */
/** Record money from a tenant and clear their bills, oldest first (or the bills chosen). Extra money becomes credit. */
function payment_record(array $d): array {
    $acc = acc_id(); $amount = round((float)$d['amount'], 2);
    if ($amount <= 0) throw new ValidationError(['amount' => 'Enter how much was paid.']);
    if (!empty($d['reference']) && val("SELECT 1 FROM bil_payments WHERE account_id = ? AND reference = ? AND status <> 'reversed'", [$acc, $d['reference']])) throw new ValidationError(['reference' => 'This reference has already been recorded.']);
    $tenantId = nullable($d['tenant_id'] ?? null);
    if ($tenantId && !val("SELECT 1 FROM ppt_tenants WHERE id = ? AND account_id = ?", [$tenantId, $acc])) throw new ValidationError(['tenant_id' => 'Choose the tenant.']);
    return tx(function () use ($acc, $amount, $d, $tenantId) {
        $id = insert('bil_payments', ['account_id' => $acc, 'number' => next_no('payment'), 'tenant_id' => $tenantId, 'amount' => $amount, 'method' => $d['method'] ?? 'mpesa', 'reference' => nullable(strtoupper(trim((string)($d['reference'] ?? '')))),
            'payer_name' => $d['payer_name'] ?? null, 'payer_phone' => $d['payer_phone'] ?? null, 'account_ref' => $d['account_ref'] ?? null, 'source' => $d['source'] ?? 'manual', 'is_test' => (int)!empty($d['is_test']),
            'status' => $tenantId ? 'matched' : 'unmatched', 'paid_at' => $d['paid_at'] ?? date('Y-m-d H:i:s'), 'notes' => $d['notes'] ?? null, 'recorded_by' => $_SESSION['user_id'] ?? null]);
        if ($tenantId) allocate_payment($id, $d['invoice_ids'] ?? []);
        $p = one("SELECT * FROM bil_payments WHERE id = ?", [$id]);
        audit('payment', 'Payment ' . $p['number'] . ' ' . money($amount) . ($tenantId ? '' : ' (not matched yet)'));
        return $p;
    });
}
function allocate_payment(int $paymentId, array $invoiceIds = []): void {
    $p = one("SELECT * FROM bil_payments WHERE id = ?", [$paymentId]); $left = round((float)$p['amount'] - (float)$p['allocated'] - (float)$p['to_credit'], 2);
    $sql = "SELECT * FROM bil_invoices WHERE tenant_id = ? AND status IN ('unpaid','partial')" . ($invoiceIds ? ' AND id IN (' . in_ints($invoiceIds) . ')' : '') . " ORDER BY due_date, id";
    $alloc = 0;
    foreach (all($sql, [$p['tenant_id']]) as $inv) {
        if ($left <= 0.009) break;
        $take = min($left, (float)$inv['balance']); if ($take <= 0) continue;
        insert('bil_allocations', ['payment_id' => $paymentId, 'invoice_id' => $inv['id'], 'amount' => $take]);
        invoice_recalc((int)$inv['id']); $left = round($left - $take, 2); $alloc += $take;
    }
    $credit = max(0, $left);
    update('bil_payments', ['allocated' => round((float)$p['allocated'] + $alloc, 2), 'to_credit' => round((float)$p['to_credit'] + $credit, 2), 'status' => 'matched'], 'id = :id', ['id' => $paymentId]);
    if ($credit > 0) q("UPDATE ppt_tenants SET credit = credit + ? WHERE id = ?", [$credit, $p['tenant_id']]);
}
/** Use a tenant's credit on their open bills (runs whenever a new bill is created). */
function apply_credit(int $tenantId): void {
    $credit = (float)val("SELECT credit FROM ppt_tenants WHERE id = ?", [$tenantId]); if ($credit <= 0) return;
    foreach (all("SELECT id FROM bil_payments WHERE tenant_id = ? AND to_credit > 0 AND status = 'matched' ORDER BY paid_at", [$tenantId]) as $p) {
        foreach (all("SELECT * FROM bil_invoices WHERE tenant_id = ? AND status IN ('unpaid','partial') ORDER BY due_date, id", [$tenantId]) as $inv) {
            $pc = (float)val("SELECT to_credit FROM bil_payments WHERE id = ?", [$p['id']]); if ($pc <= 0.009) break;
            $take = min($pc, (float)$inv['balance']); if ($take <= 0) continue;
            insert('bil_allocations', ['payment_id' => $p['id'], 'invoice_id' => $inv['id'], 'amount' => $take]);
            q("UPDATE bil_payments SET to_credit = to_credit - ?, allocated = allocated + ? WHERE id = ?", [$take, $take, $p['id']]);
            q("UPDATE ppt_tenants SET credit = GREATEST(0, credit - ?) WHERE id = ?", [$take, $tenantId]);
            invoice_recalc((int)$inv['id']);
        }
    }
}
/** Give an unmatched M-Pesa payment to a tenant. */
function payment_assign(int $paymentId, int $tenantId): void {
    $p = one("SELECT * FROM bil_payments WHERE id = ? AND account_id = ? AND status = 'unmatched'", [$paymentId, acc_id()]);
    if (!$p) throw new RuntimeException('Payment not found or already matched.');
    if (!val("SELECT 1 FROM ppt_tenants WHERE id = ? AND account_id = ?", [$tenantId, acc_id()])) throw new RuntimeException('Tenant not found.');
    q("UPDATE bil_payments SET tenant_id = ? WHERE id = ?", [$tenantId, $paymentId]);
    allocate_payment($paymentId);
    audit('payment_assign', 'Matched ' . $p['number'] . ' to tenant #' . $tenantId);
}
function payment_reverse(int $id, string $reason): void {
    $p = one("SELECT * FROM bil_payments WHERE id = ? AND account_id = ? AND status <> 'reversed'", [$id, acc_id()]);
    if (!$p) throw new RuntimeException('Payment not found.');
    tx(function () use ($p, $reason) {
        $invs = col("SELECT invoice_id FROM bil_allocations WHERE payment_id = ?", [$p['id']]);
        update('bil_payments', ['status' => 'reversed', 'notes' => trim(($p['notes'] ? $p['notes'] . ' · ' : '') . 'Reversed: ' . $reason)], 'id = :id', ['id' => $p['id']]);
        if ((float)$p['to_credit'] > 0 && $p['tenant_id']) q("UPDATE ppt_tenants SET credit = GREATEST(0, credit - ?) WHERE id = ?", [$p['to_credit'], $p['tenant_id']]);
        foreach ($invs as $i) invoice_recalc((int)$i);
    });
    audit('payment_reverse', 'Reversed ' . $p['number'] . ': ' . $reason);
}
function receipt_notify(array $p): void {
    if (!$p['tenant_id']) return; $t = one("SELECT * FROM ppt_tenants WHERE id = ?", [$p['tenant_id']]); $acc = account();
    $bal = tenant_balance((int)$t['id']);
    send_sms((int)$acc['id'], $t['phone'], $acc['name'] . ': received ' . money($p['amount']) . ' (' . $p['number'] . '). Balance ' . money(max(0, $bal)) . '. Asante!', 'receipt', (int)$t['id']);
}

/* ---------------- balances & lookups ---------------- */
function tenant_balance(int $tenantId): float {
    return round((float)val("SELECT COALESCE(SUM(balance),0) FROM bil_invoices WHERE tenant_id = ? AND status IN ('unpaid','partial')", [$tenantId]) - (float)val("SELECT credit FROM ppt_tenants WHERE id = ?", [$tenantId]), 2);
}
function arrears_list(?int $minDays = null): array {
    return all("SELECT t.id, t.name, t.phone, t.number, u.unit_no, SUM(i.balance) owed, MIN(i.due_date) oldest, COUNT(i.id) bills, MAX(i.reminded_at) reminded
        FROM bil_invoices i JOIN ppt_tenants t ON t.id = i.tenant_id LEFT JOIN ppt_tenancies tc ON tc.tenant_id = t.id AND tc.status = 'active' LEFT JOIN ppt_units u ON u.id = tc.unit_id
        WHERE i.account_id = ? AND i.status IN ('unpaid','partial') AND i.due_date < CURDATE()" . ($minDays ? ' AND i.due_date < DATE_SUB(CURDATE(), INTERVAL ' . (int)$minDays . ' DAY)' : '') . "
        GROUP BY t.id, u.unit_no ORDER BY owed DESC", [acc_id()]);
}
function month_summary(string $period): array {
    $acc = acc_id();
    $billed = (float)val("SELECT COALESCE(SUM(total),0) FROM bil_invoices WHERE account_id = ? AND period = ? AND kind = 'rent' AND status <> 'void'", [$acc, $period]);
    $coll = (float)val("SELECT COALESCE(SUM(amount),0) FROM bil_payments WHERE account_id = ? AND status <> 'reversed' AND DATE_FORMAT(paid_at, '%Y-%m') = ?", [$acc, $period]);
    $expected = (float)val("SELECT COALESCE(SUM(rent),0) FROM ppt_tenancies WHERE account_id = ? AND status = 'active'", [$acc]);
    return ['billed' => $billed, 'collected' => $coll, 'expected' => $expected];
}
