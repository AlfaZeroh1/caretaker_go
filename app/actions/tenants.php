<?php
return [
    'save-tenant' => [function () {
        $d = validate($_POST, ['name' => 'required|max:120', 'phone' => 'required', 'email' => 'email']);
        if ($id = input_int('id')) {
            $phone = normalize_phone($d['phone']); if (!$phone) throw new ValidationError(['phone' => 'Enter a valid phone number.']);
            if (val("SELECT 1 FROM ppt_tenants WHERE account_id = ? AND phone = ? AND id <> ?", [acc_id(), $phone, $id])) throw new ValidationError(['phone' => 'Another tenant has this phone number.']);
            update('ppt_tenants', ['name' => trim($d['name']), 'phone' => $phone, 'email' => nullable(strtolower(trim((string)input('email')))), 'id_number' => nullable(input('id_number')), 'next_of_kin' => nullable(input('next_of_kin')), 'occupation' => nullable(input('occupation')), 'notes' => nullable(input('notes'))], 'id = :id AND account_id = :a', ['id' => $id, 'a' => acc_id()]);
            json_ok([], 'Tenant saved');
        }
        $id = tenant_create($_POST);
        json_ok(['id' => $id, 'name' => trim($d['name']), 'redirect' => input('stay') ? null : page('tenant', ['id' => $id])], 'Tenant added');
    }],
    'move-in' => [function () {
        $d = validate($_POST, ['unit_id' => 'required', 'start_date' => 'required|date', 'rent' => 'required|numeric']);
        $tenantId = input('who') === 'existing' ? input_int('tenant_id') : null;
        if (input('who') === 'existing' && !$tenantId) throw new ValidationError(['tenant_id' => 'Choose the tenant.']);
        if (!$tenantId) { validate($_POST, ['new_name' => 'required', 'new_phone' => 'required']); $tenantId = tenant_create(['name' => input('new_name'), 'phone' => input('new_phone'), 'email' => input('new_email'), 'id_number' => input('new_id_number')]); }
        $charges = []; foreach ((array)($_POST['charge_name'] ?? []) as $i => $n) $charges[] = ['name' => $n, 'amount' => $_POST['charge_amount'][$i] ?? 0];
        $r = move_in(['unit_id' => (int)$d['unit_id'], 'tenant_id' => $tenantId, 'start_date' => $d['start_date'], 'rent' => (float)input_num('rent'), 'deposit' => (float)input_num('deposit', 0), 'charges' => $charges,
            'bill_deposit' => (bool)input('bill_deposit'), 'bill_first_month' => (bool)input('bill_first_month')]);
        if (feature('reminders')) foreach ($r['bills'] as $b) bill_notify($b);
        json_ok(['redirect' => page('tenant', ['id' => $tenantId, 'welcome' => 1])], 'Moved in' . ($r['bills'] ? ' · ' . plural(count($r['bills']), 'bill') . ' created' : ''));
    }],
    'move-out' => [function () { move_out((int)input_int('tenancy_id'), input_date('date', date('Y-m-d')), input('note')); json_ok([], 'Moved out — the house is vacant again'); }],
    'delete-tenant' => [function () {
        $id = (int)input_int('id');
        if (val("SELECT 1 FROM bil_invoices WHERE tenant_id = ?", [$id]) || val("SELECT 1 FROM bil_payments WHERE tenant_id = ?", [$id]) || val("SELECT 1 FROM ppt_tenancies WHERE tenant_id = ?", [$id])) throw new RuntimeException('This tenant has history, so they can\'t be deleted.');
        q("DELETE FROM ppt_tenants WHERE id = ? AND account_id = ?", [$id, acc_id()]); json_ok(['redirect' => page('tenants')], 'Tenant removed');
    }, 'manager'],
    /* tenant portal */
    'portal-invite' => [function () {
        $t = one("SELECT * FROM ppt_tenants WHERE id = ? AND account_id = ?", [(int)input_int('id'), acc_id()]); if (!$t) throw new RuntimeException('Tenant not found.');
        if ($t['portal_status'] === 'active') throw new RuntimeException($t['name'] . ' already has a portal account.');
        $tok = bin2hex(random_bytes(16));
        update('ppt_tenants', ['portal_invite_hash' => hash('sha256', $tok), 'portal_invite_expires' => date('Y-m-d H:i:s', strtotime('+14 days')), 'portal_status' => 'invited'], 'id = :id', ['id' => $t['id']]);
        $link = abs_url('t/join.php', ['a' => account()['code'], 'k' => $tok]);
        $sent = false;
        if (feature('reminders')) { send_sms(acc_id(), $t['phone'], account()['name'] . ': create your tenant account to see bills and pay rent: ' . $link, 'portal_invite', (int)$t['id']); $sent = true; }
        $wa = 'https://wa.me/' . ltrim($t['phone'], '+') . '?text=' . rawurlencode('Hello ' . $t['name'] . ', create your ' . account()['name'] . ' tenant account here: ' . $link);
        json_ok(['link' => $link, 'whatsapp' => $wa, 'sent' => $sent], $sent ? 'Invite sent by SMS' : 'Invite link ready');
    }],
    'portal-status' => [function () {
        $s = input('status') === 'disabled' ? 'disabled' : 'active';
        q("UPDATE ppt_tenants SET portal_status = ? WHERE id = ? AND account_id = ? AND portal_password_hash IS NOT NULL", [$s, (int)input_int('id'), acc_id()]);
        json_ok([], $s === 'disabled' ? 'Portal access paused' : 'Portal access restored');
    }, 'manager'],
];
