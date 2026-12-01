<?php
return [
    'meters-save' => [function () {
        $period = preg_match('/^\d{4}-\d{2}$/', (string)input('period')) ? input('period') : date('Y-m'); $rate = (float)input_num('rate', (float)account()['water_rate']); $n = 0;
        if ($rate <= 0) throw new ValidationError(['rate' => 'Enter the price per m³.']);
        q("UPDATE acc_accounts SET water_rate = ? WHERE id = ?", [$rate, acc_id()]);
        foreach ((array)($_POST['reading'] ?? []) as $unitId => $cur) {
            if ($cur === '' || !is_numeric($cur)) continue; $unitId = (int)$unitId;
            if (!val("SELECT 1 FROM ppt_units WHERE id = ? AND account_id = ?", [$unitId, acc_id()])) continue;
            $prev = (float)($_POST['previous'][$unitId] ?? 0); $cur = (float)$cur;
            if ($cur < $prev) throw new ValidationError(['reading[' . $unitId . ']' => 'Lower than last month.']);
            $used = round($cur - $prev, 2);
            q("INSERT INTO ppt_readings (account_id, unit_id, period, previous_reading, current_reading, units_used, rate, amount, read_by) VALUES (?,?,?,?,?,?,?,?,?)
               ON DUPLICATE KEY UPDATE previous_reading = VALUES(previous_reading), current_reading = VALUES(current_reading), units_used = VALUES(units_used), rate = VALUES(rate), amount = VALUES(amount)",
               [acc_id(), $unitId, $period, $prev, $cur, $used, $rate, round($used * $rate, 2), me()['id']]); $n++;
        }
        json_ok([], plural($n, 'reading') . ' saved — they go on the next bills');
    }, null, 'meters'],
    'repair-save' => [function () {
        $d = validate($_POST, ['title' => 'required|max:160']);
        $id = insert('ops_requests', ['account_id' => acc_id(), 'number' => next_no('request'), 'unit_id' => input_int('unit_id'), 'tenant_id' => input_int('tenant_id') ?: (input_int('unit_id') ? val("SELECT tenant_id FROM ppt_tenancies WHERE unit_id = ? AND status = 'active'", [input_int('unit_id')]) : null),
            'title' => $d['title'], 'details' => nullable(input('details')), 'category' => in_array(input('category'), ['plumbing','electrical','water','security','cleaning','structure','other'], true) ? input('category') : 'other',
            'priority' => in_array(input('priority'), ['low','normal','urgent'], true) ? input('priority') : 'normal', 'fundi' => nullable(input('fundi')), 'photo_path' => save_upload('photo', 'repairs', ['image/jpeg', 'image/png', 'image/webp'])]);
        json_ok(['redirect' => page('repairs')], 'Repair logged');
    }, null, 'repairs'],
    'repair-update' => [function () {
        $r = one("SELECT * FROM ops_requests WHERE id = ? AND account_id = ?", [(int)input_int('id'), acc_id()]); if (!$r) throw new RuntimeException('Not found.');
        $st = in_array(input('status'), ['new','in_progress','done','closed'], true) ? input('status') : $r['status'];
        update('ops_requests', ['status' => $st, 'fundi' => nullable(input('fundi')) ?? $r['fundi'], 'cost' => input_num('cost') ?? $r['cost'], 'resolved_at' => in_array($st, ['done','closed'], true) ? ($r['resolved_at'] ?? date('Y-m-d H:i:s')) : null], 'id = :id', ['id' => $r['id']]);
        if ($body = trim((string)input('body'))) insert('ops_request_updates', ['request_id' => $r['id'], 'author_type' => 'user', 'author_id' => me()['id'], 'body' => $body]);
        if (input_num('cost') && input('as_expense') && !val("SELECT 1 FROM ops_expenses WHERE request_id = ?", [$r['id']]))
            insert('ops_expenses', ['account_id' => acc_id(), 'request_id' => $r['id'], 'unit_id' => $r['unit_id'], 'category' => 'Repairs', 'description' => $r['number'] . ' ' . $r['title'], 'amount' => (float)input_num('cost'), 'spent_on' => date('Y-m-d'), 'paid_to' => nullable(input('fundi')), 'recorded_by' => me()['id']]);
        if ($r['tenant_id'] && $body && feature('reminders')) send_sms(acc_id(), (string)val("SELECT phone FROM ppt_tenants WHERE id = ?", [$r['tenant_id']]), account()['name'] . ' · ' . $r['number'] . ': ' . excerpt($body, 120), 'repair', (int)$r['tenant_id']);
        json_ok([], 'Repair updated');
    }, null, 'repairs'],
    'notice-save' => [function () {
        $d = validate($_POST, ['title' => 'required|max:160', 'body' => 'required']);
        $id = insert('ops_notices', ['account_id' => acc_id(), 'property_id' => input_int('property_id'), 'title' => $d['title'], 'body' => $d['body'], 'is_urgent' => (int)(bool)input('is_urgent'), 'created_by' => me()['id']]);
        $n = 0; if (input('sms')) { foreach (all("SELECT DISTINCT t.id, t.phone FROM ppt_tenants t JOIN ppt_tenancies tc ON tc.tenant_id = t.id AND tc.status = 'active' WHERE t.account_id = ?", [acc_id()]) as $t) { send_sms(acc_id(), $t['phone'], account()['name'] . ': ' . $d['title'] . ' — ' . excerpt($d['body'], 110), 'notice', (int)$t['id']); $n++; } q("UPDATE ops_notices SET sms_sent = 1 WHERE id = ?", [$id]); }
        json_ok([], 'Notice posted' . ($n ? ' and sent to ' . plural($n, 'tenant') : ''));
    }, null, 'notices'],
    'notice-delete' => [function () { q("DELETE FROM ops_notices WHERE id = ? AND account_id = ?", [(int)input_int('id'), acc_id()]); json_ok([], 'Notice removed'); }, null, 'notices'],
    'expense-save' => [function () {
        $d = validate($_POST, ['category' => 'required|max:60', 'amount' => 'required|positive', 'spent_on' => 'required|date']);
        insert('ops_expenses', ['account_id' => acc_id(), 'property_id' => input_int('property_id'), 'unit_id' => input_int('unit_id'), 'category' => trim($d['category']), 'description' => nullable(input('description')), 'amount' => (float)str_replace(',', '', $d['amount']),
            'spent_on' => $d['spent_on'], 'paid_to' => nullable(input('paid_to')), 'receipt_path' => save_upload('receipt', 'expenses', ['image/jpeg', 'image/png', 'image/webp', 'application/pdf']), 'recorded_by' => me()['id']]);
        json_ok([], 'Expense recorded');
    }, null, 'expenses'],
    'expense-delete' => [function () { q("DELETE FROM ops_expenses WHERE id = ? AND account_id = ?", [(int)input_int('id'), acc_id()]); json_ok([], 'Expense deleted'); }, 'manager', 'expenses'],
    'mpesa-save' => [function () {
        $type = in_array(input('mpesa_type'), ['none', 'paybill', 'till'], true) ? input('mpesa_type') : 'none';
        $row = ['mpesa_type' => $type, 'mpesa_number' => nullable(preg_replace('/\D/', '', (string)input('mpesa_number')))];
        if ($type !== 'none' && !$row['mpesa_number']) throw new ValidationError(['mpesa_number' => 'Enter your paybill or till number.']);
        $creds = json_decode((string)ny_decrypt(account()['mpesa_creds']), true) ?: [];
        foreach (['consumer_key', 'consumer_secret', 'passkey'] as $k) if (($v = trim((string)input($k))) !== '' && $v !== '••••••••') $creds[$k] = $v;
        $creds['sandbox'] = (bool)input('sandbox');
        $row['mpesa_creds'] = ny_encrypt(json_encode($creds)); $row['mpesa_live'] = (int)(bool)input('mpesa_live');
        if ($row['mpesa_live'] && (empty($creds['consumer_key']) || empty($creds['consumer_secret']))) throw new ValidationError(['consumer_key' => 'Add your Daraja keys before going live.']);
        update('acc_accounts', $row, 'id = :id', ['id' => acc_id()]); audit('mpesa_settings', 'Updated M-Pesa settings');
        json_ok([], 'M-Pesa settings saved');
    }, 'manager', 'mpesa_auto'],
    'mpesa-test' => [function () {
        $d = validate($_POST, ['amount' => 'required|positive']);
        $r = mpesa_c2b_ingest(account(), ['TransID' => mpesa_test_ref(), 'TransAmount' => (float)$d['amount'], 'BillRefNumber' => input('ref'), 'MSISDN' => input('phone') ?: '0700000000', 'FirstName' => 'TEST', 'LastName' => 'PAYER', '_test' => 1]);
        json_ok([], !empty($r['matched']) ? 'Test payment matched to a tenant and applied ✔' : 'Test payment received but needs matching (check the house number)');
    }, 'manager', 'mpesa_auto'],
];
