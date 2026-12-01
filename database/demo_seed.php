<?php
/** Demo data: three landlord accounts (Premium, Free, Trial) with real-looking months of rent. Included by install.php. */
mt_srand(2026);
insert('az_admins', ['name' => 'Achieng Support', 'email' => 'support@caretakergo.co.ke', 'password_hash' => password_hash('Azania@2026', PASSWORD_DEFAULT), 'role' => 'support']);

$first = ['Wanjiku', 'Otieno', 'Kamau', 'Achieng', 'Mutua', 'Njeri', 'Kiprono', 'Atieno', 'Mwangi', 'Wairimu', 'Omondi', 'Chebet', 'Karanja', 'Nyambura', 'Kibet', 'Akinyi', 'Njoroge', 'Wambui', 'Ochieng', 'Jepkosgei', 'Maina', 'Moraa', 'Kiptoo', 'Muthoni', 'Barasa', 'Nekesa', 'Gitau', 'Adhiambo', 'Rotich', 'Wangari'];
$last = ['Mwangi', 'Odhiambo', 'Kariuki', 'Otieno', 'Mutiso', 'Kimani', 'Langat', 'Owino', 'Ndungu', 'Wekesa', 'Koech', 'Nyaga', 'Ouma', 'Chege', 'Kiplagat', 'Onyango', 'Macharia', 'Mbugua'];
$phoneN = 700100100;
$mkTenant = function () use (&$first, &$last, &$phoneN) { $phoneN += mt_rand(1013, 9973); return ['name' => $first[array_rand($first)] . ' ' . $last[array_rand($last)], 'phone' => '0' . $phoneN]; };
$ym = fn(int $back) => date('Y-m', strtotime(date('Y-m-01') . " -$back month"));

/**
 * Build one account. $o: name, code, palette, plan, plan_status, owner, email, floors, per, rent, letPct, months, payRate, extras
 */
$build = function (array $o) use ($mkTenant, $ym) {
    [$pn, $p, $n, $s] = PALETTES[$o['palette']];
    $aid = insert('acc_accounts', ['uuid' => uuid4(), 'code' => $o['code'], 'name' => $o['name'], 'slogan' => $o['slogan'], 'palette' => $o['palette'], 'color_primary' => $p, 'color_nav' => $n, 'color_soft' => $s,
        'phone' => $o['phone'], 'email' => $o['email'], 'town' => $o['town'], 'plan' => $o['plan'], 'plan_status' => $o['plan_status'], 'trial_ends_at' => $o['trial_ends_at'] ?? null, 'premium_since' => $o['premium_since'] ?? null,
        'onboarding_step' => 3, 'due_day' => 5, 'invoice_day' => 1, 'mpesa_type' => 'paybill', 'mpesa_number' => $o['paybill'] ?? null, 'water_rate' => 150, 'late_fee_type' => $o['plan'] === 'premium' ? 'fixed' : 'none', 'late_fee_value' => 500, 'late_fee_grace_days' => 5,
        'receipt_footer' => 'Asante kwa kulipa kwa wakati. Questions? Call ' . $o['phone'], 'last_active_at' => date('Y-m-d H:i:s', time() - mt_rand(600, 86400 * 2)), 'created_at' => date('Y-m-d H:i:s', strtotime('-' . ($o['months'] + 1) . ' months'))]);
    insert('acc_users', ['account_id' => $aid, 'name' => $o['owner'], 'email' => $o['email'], 'phone' => $o['phone'], 'password_hash' => password_hash('Karibu@2026', PASSWORD_DEFAULT), 'role' => 'owner', 'last_login_at' => date('Y-m-d H:i:s', time() - 3600)]);
    if (!empty($o['caretaker'])) insert('acc_users', ['account_id' => $aid, 'name' => $o['caretaker'][0], 'email' => $o['caretaker'][1], 'phone' => $o['caretaker'][2], 'password_hash' => password_hash('Karibu@2026', PASSWORD_DEFAULT), 'role' => 'caretaker']);
    $GLOBALS['__seed_tenants'][$o['code']] = [];
    as_account($aid, function () use ($aid, $o, $mkTenant, $ym) {
        $pid = insert('ppt_properties', ['account_id' => $aid, 'name' => $o['name'], 'location' => $o['town'], 'caretaker_name' => $o['caretaker'][0] ?? null, 'caretaker_phone' => $o['caretaker'][2] ?? null]);
        units_generate($pid, $o['floors'], $o['per'], 'floors', $o['rent'], $o['rent'], $o['type']);
        $units = all("SELECT * FROM ppt_units WHERE property_id = ? ORDER BY floor_no, unit_no", [$pid]);
        foreach ($units as $i => $u) if ($u['floor_no'] > 0) q("UPDATE ppt_units SET rent = ?, deposit = ? WHERE id = ?", [$o['rent'] + 500 * $u['floor_no'] * ($o['rent'] > 9000 ? 1 : 0), $o['rent'], $u['id']]);
        $units = all("SELECT * FROM ppt_units WHERE property_id = ? ORDER BY floor_no, unit_no", [$pid]);
        $start = $ym($o['months']) . '-01'; $usedFirst = empty($o['firstTenant']);
        foreach ($units as $i => $u) {
            if (mt_rand(1, 100) > $o['letPct']) { if (mt_rand(1, 12) === 1) q("UPDATE ppt_units SET status = 'maintenance' WHERE id = ?", [$u['id']]); continue; }
            $tn = $mkTenant(); if (!$usedFirst) { $tn = $o['firstTenant']; $usedFirst = true; }
            $tid = tenant_create($tn + ['occupation' => ['Teacher', 'Nurse', 'Boda rider', 'Shop owner', 'Accountant', 'Mechanic', 'Student', 'Civil servant'][mt_rand(0, 7)]]);
            $GLOBALS['__seed_tenants'][$o['code']][] = $tid;
            $tcStart = mt_rand(1, 5) === 1 ? date('Y-m-d', strtotime($start . ' -' . mt_rand(2, 20) . ' months')) : $start;
            $r = move_in(['unit_id' => $u['id'], 'tenant_id' => $tid, 'rent' => $u['rent'], 'deposit' => $u['deposit'], 'start_date' => $tcStart]);
            if ($o['code'] !== 'BARA31' && $i % 4 === 1) insert('ppt_charges', ['account_id' => $aid, 'tenancy_id' => $r['tenancy_id'], 'name' => 'Garbage collection', 'amount' => 200]);
        }
        // months of bills + payments (oldest first)
        for ($b = $o['months'] - 1; $b >= 0; $b--) {
            $per = $ym($b); $due = $per . '-05';
            foreach (all("SELECT tc.*, t.phone, u.unit_no FROM ppt_tenancies tc JOIN ppt_tenants t ON t.id = tc.tenant_id JOIN ppt_units u ON u.id = tc.unit_id WHERE tc.account_id = ? AND tc.status = 'active'", [$aid]) as $tc) {
                $lines = [['Rent ' . month_label($per), (float)$tc['rent']]];
                foreach (all("SELECT * FROM ppt_charges WHERE tenancy_id = ?", [$tc['id']]) as $c) $lines[] = [$c['name'], (float)$c['amount']];
                if ($o['plan'] === 'premium') { $m3 = mt_rand(3, 9); $lines[] = ['Water ' . month_label($per) . ' — ' . $m3 . ' m³ × 150', $m3 * 150]; }
                $inv = invoice_create(['tenancy_id' => $tc['id'], 'tenant_id' => $tc['tenant_id'], 'unit_id' => $tc['unit_id'], 'kind' => 'rent', 'period' => $per, 'issue_date' => $per . '-01', 'due_date' => $due], $lines);
                q("UPDATE bil_invoices SET created_at = ?, sent_at = ? WHERE id = ?", [$per . '-01 08:00:00', $o['plan'] === 'premium' ? $per . '-01 08:05:00' : null, $inv['id']]);
                $roll = mt_rand(1, 100);
                $isCurrent = $b === 0; $day = min((int)date('j'), 28);
                if ($isCurrent && $roll > ($o['payRate'] - 25)) continue;      // this month: some haven't paid yet
                if (!$isCurrent && $roll > $o['payRate'] + 6) continue;        // chronic arrears
                $amt = !$isCurrent && $roll > $o['payRate'] ? round($inv['total'] / 2, -2) : (float)$inv['total'];
                $paidAt = $isCurrent ? $per . '-' . str_pad((string)mt_rand(1, max(1, $day)), 2, '0', STR_PAD_LEFT) : $per . '-' . str_pad((string)mt_rand(1, 12), 2, '0', STR_PAD_LEFT);
                $mp = mt_rand(1, 10) <= 8;
                payment_record(['tenant_id' => $tc['tenant_id'], 'amount' => $amt, 'method' => $mp ? 'mpesa' : 'cash', 'reference' => $mp ? 'S' . strtoupper(substr($per, 2, 2)) . random_code(8, 'ABCDEFGHJKLMNPQRSTUVWXYZ0123456789') : null, 'payer_phone' => $tc['phone'],
                    'source' => $mp && $o['plan'] === 'premium' ? 'mpesa_auto' : 'manual', 'paid_at' => $paidAt . ' ' . sprintf('%02d:%02d:00', mt_rand(7, 21), mt_rand(0, 59)), 'invoice_ids' => [$inv['id']]]);
            }
        }
        if ($o['code'] === 'MAMA42') payment_record(['tenant_id' => null, 'amount' => 6500, 'method' => 'mpesa', 'reference' => 'SDEMO' . random_code(5), 'payer_name' => 'JOHN OUMA', 'payer_phone' => '+254722000111', 'account_ref' => 'G7', 'source' => 'mpesa_auto', 'paid_at' => date('Y-m-d H:i:s', time() - 7200)]);
        // operations for Premium/trial accounts
        if ($o['plan'] === 'premium') {
            $tids = $GLOBALS['__seed_tenants'][$o['code']];
            foreach ([['Kitchen sink leaking', 'plumbing', 'in_progress', 'urgent'], ['Corridor bulb on 2nd floor out', 'electrical', 'new', 'normal'], ['Door lock stiff', 'security', 'done', 'normal'], ['No water since morning', 'water', 'done', 'urgent']] as $k => [$tt, $cat, $st, $pr]) {
                if (!isset($tids[$k])) break;
                $unit = val("SELECT unit_id FROM ppt_tenancies WHERE tenant_id = ? AND status = 'active'", [$tids[$k]]);
                $rid = insert('ops_requests', ['account_id' => $aid, 'number' => next_no('request'), 'unit_id' => $unit, 'tenant_id' => $tids[$k], 'title' => $tt, 'category' => $cat, 'priority' => $pr, 'status' => $st, 'source' => $k % 2 ? 'staff' : 'tenant_app', 'fundi' => $st !== 'new' ? 'Juma Fundi' : null, 'cost' => $st === 'done' ? 1500 : null, 'resolved_at' => $st === 'done' ? date('Y-m-d H:i:s', time() - 86400 * 3) : null, 'created_at' => date('Y-m-d H:i:s', time() - 86400 * (6 - $k))]);
                insert('ops_request_updates', ['request_id' => $rid, 'author_type' => 'user', 'author_id' => null, 'body' => $st === 'done' ? 'Fixed — thanks for your patience.' : 'Fundi is booked and will pass by tomorrow morning.']);
            }
            insert('ops_notices', ['account_id' => $aid, 'title' => 'Water tank cleaning on Saturday', 'body' => "We'll clean the tanks this Saturday from 8am to 1pm. Please store enough water on Friday evening.\nAsante for understanding.", 'is_urgent' => 0, 'created_at' => date('Y-m-d H:i:s', time() - 86400 * 2)]);
            insert('ops_notices', ['account_id' => $aid, 'title' => 'Rent is due on the 5th', 'body' => 'A friendly reminder that rent is due by the 5th of every month. Pay through the portal or our paybill using your house number as the account.', 'created_at' => date('Y-m-d H:i:s', time() - 86400 * 20)]);
            for ($b = $o['months'] - 1; $b >= 0; $b--) foreach ([['Caretaker salary', 15000, 'Peter Kioko'], ['Electricity (common areas)', mt_rand(3500, 5200), 'KPLC'], ['Water bill (Nairobi Water)', mt_rand(18000, 26000), 'Nairobi Water'], ['Garbage collection', 4000, 'Clean City Ltd']] as [$cat, $amt, $to])
                insert('ops_expenses', ['account_id' => $aid, 'property_id' => $pid, 'category' => $cat, 'amount' => $amt, 'spent_on' => $ym($b) . '-' . str_pad((string)mt_rand(2, 25), 2, '0', STR_PAD_LEFT), 'paid_to' => $to]);
        }
    });
    return $aid;
};

// 1) Premium, paying, M-Pesa set up
$a1 = $build(['name' => 'Mama Njeri Apartments', 'code' => 'MAMA42', 'slogan' => 'Homes you\'ll love coming back to', 'palette' => 'battle', 'plan' => 'premium', 'plan_status' => 'active', 'premium_since' => date('Y-m-d H:i:s', strtotime('-3 months')),
    'owner' => 'Njeri Kamau', 'email' => 'njeri@demo.co.ke', 'phone' => '+254711000201', 'town' => 'Kahawa West, Nairobi', 'caretaker' => ['Peter Kioko', 'peter@demo.co.ke', '+254711000202'], 'paybill' => '522533',
    'floors' => 4, 'per' => 6, 'rent' => 12000, 'type' => 'one_bed', 'letPct' => 88, 'months' => 4, 'payRate' => 86, 'firstTenant' => ['name' => 'Wanjiku Mwangi', 'phone' => '0712345678']]);
// 2) Free
$a2 = $build(['name' => 'Kamau Flats', 'code' => 'KAMA17', 'slogan' => 'Simple, clean, secure', 'palette' => 'sunset', 'plan' => 'free', 'plan_status' => 'active',
    'owner' => 'John Kamau', 'email' => 'kamau@demo.co.ke', 'phone' => '+254722000301', 'town' => 'Ruiru', 'paybill' => null,
    'floors' => 2, 'per' => 5, 'rent' => 7500, 'type' => 'bedsitter', 'letPct' => 85, 'months' => 3, 'payRate' => 80, 'firstTenant' => ['name' => 'Otieno Owino', 'phone' => '0723456789']]);
// 3) Trial ending in 5 days
$a3 = $build(['name' => 'Baraka Court', 'code' => 'BARA31', 'slogan' => 'Your home in Kitengela', 'palette' => 'jacaranda', 'plan' => 'premium', 'plan_status' => 'trial', 'trial_ends_at' => date('Y-m-d H:i:s', strtotime('+5 days')),
    'owner' => 'Grace Baraka', 'email' => 'grace@demo.co.ke', 'phone' => '+254733000401', 'town' => 'Kitengela', 'paybill' => null,
    'floors' => 3, 'per' => 4, 'rent' => 9500, 'type' => 'one_bed', 'letPct' => 55, 'months' => 1, 'payRate' => 90]);

// Tenant portal logins (one per account so the portal can be tried)
foreach ([[$a1, '+254712345678', 'wanjiku'], [$a2, '+254723456789', 'otieno']] as [$aid, $ph, $user])
    q("UPDATE ppt_tenants SET portal_username = ?, portal_password_hash = ?, portal_status = 'active', email = ? WHERE account_id = ? AND phone = ?", [$user, password_hash('Tenant@2026', PASSWORD_DEFAULT), $user . '@mail.test', $aid, $ph]);

// Premium invoices for account 1 (past months paid, current month unpaid)
as_account($a1, function () use ($a1, $ym) {
    for ($b = 2; $b >= 0; $b--) {
        $per = $ym($b); $units = active_units($a1); $amt = $units * az_price();
        $id = insert('az_plan_invoices', ['number' => platform_no('plan_invoice'), 'account_id' => $a1, 'period' => $per, 'period_start' => $per . '-01', 'period_end' => date('Y-m-t', strtotime($per . '-01')), 'active_units' => $units, 'unit_price' => az_price(), 'amount' => $amt, 'due_date' => $b > 0 ? $per . '-08' : date('Y-m-d', strtotime('+5 days')), 'created_at' => $per . '-01 06:00:00']);
        if ($b > 0) plan_payment_record($id, $amt, 'mpesa', 'SPL' . random_code(7), '+254711000201', false);
        if ($b > 0) q("UPDATE az_plan_payments SET paid_at = ? WHERE invoice_id = ?", [$per . '-04 10:12:00', $id]);
    }
});
// Support ticket from the Free account + an announcement
$tk = insert('az_tickets', ['number' => platform_no('ticket'), 'account_id' => $a2, 'opened_by' => val("SELECT id FROM acc_users WHERE account_id = ? AND role = 'owner'", [$a2]), 'subject' => 'How do I add a second building?', 'category' => 'question', 'status' => 'open', 'last_message_at' => date('Y-m-d H:i:s', time() - 5400)]);
insert('az_ticket_messages', ['ticket_id' => $tk, 'author_type' => 'user', 'author_id' => val("SELECT opened_by FROM az_tickets WHERE id = ?", [$tk]), 'body' => "Habari. I have another block in Juja with 8 houses. Can I manage it from the same account?", 'created_at' => date('Y-m-d H:i:s', time() - 5400)]);
insert('az_announcements', ['title' => 'New: tenants can now report repairs with a photo', 'body' => 'Premium tenants can snap a photo of the problem straight from their portal.', 'tone' => 'success', 'audience' => 'all']);
q("UPDATE acc_notifications SET read_at = NOW() WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)");
echo "• demo accounts (password Karibu@2026):\n";
echo "    Premium  njeri@demo.co.ke  (caretaker: peter@demo.co.ke) · tenant portal /t/login.php?a=MAMA42 → wanjiku / Tenant@2026\n";
echo "    Free     kamau@demo.co.ke  · tenant portal ?a=KAMA17 → otieno / Tenant@2026\n";
echo "    Trial    grace@demo.co.ke\n";
echo "• Azania support: support@caretakergo.co.ke / Azania@2026\n";
