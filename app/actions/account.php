<?php
return [
    'brand-save' => [function () {
        $d = validate($_POST, ['name' => 'required|max:120']);
        $pal = array_key_exists((string)input('palette'), PALETTES) ? (string)input('palette') : 'custom';
        $row = ['name' => trim($d['name']), 'slogan' => nullable(mb_substr(trim((string)input('slogan')), 0, 160)), 'phone' => normalize_phone(input('phone')), 'email' => nullable(input('email')), 'town' => nullable(input('town')), 'palette' => $pal, 'receipt_footer' => nullable(input('receipt_footer'))];
        if ($pal === 'custom') { foreach (['color_primary', 'color_nav', 'color_soft'] as $k) { $v = (string)input($k); if (!is_hex($v)) throw new ValidationError([$k => 'Pick a colour.']); $row[$k] = strtoupper($v); } }
        else [, $row['color_primary'], $row['color_nav'], $row['color_soft']] = PALETTES[$pal];
        if ($logo = save_upload('logo', 'brand', ['image/jpeg', 'image/png', 'image/webp'])) $row['logo_path'] = $logo;
        if (input('remove_logo')) $row['logo_path'] = null;
        update('acc_accounts', $row, 'id = :id', ['id' => acc_id()]); audit('brand', 'Updated branding');
        json_ok(['redirect' => input('next') ?: null], 'Looking good — your branding is saved');
    }, 'manager'],
    'rules-save' => [function () {
        $row = ['invoice_day' => max(1, min(28, (int)input_int('invoice_day', 1))), 'due_day' => max(1, min(28, (int)input_int('due_day', 5)))];
        if (feature('late_fees')) { $row['late_fee_type'] = in_array(input('late_fee_type'), ['none', 'fixed', 'percent'], true) ? input('late_fee_type') : 'none'; $row['late_fee_value'] = (float)input_num('late_fee_value', 0); $row['late_fee_grace_days'] = max(0, min(30, (int)input_int('late_fee_grace_days', 5))); }
        elseif (input('late_fee_type') && input('late_fee_type') !== 'none') require_feature('late_fees');
        update('acc_accounts', $row, 'id = :id', ['id' => acc_id()]); json_ok([], 'Rent rules saved');
    }, 'manager'],
    /* team */
    'team-invite' => [function () {
        $d = validate($_POST, ['name' => 'required|max:120', 'email' => 'required|email', 'role' => 'required|in:manager,caretaker']);
        if ((int)val("SELECT COUNT(*) FROM acc_users WHERE account_id = ? AND is_active = 1", [acc_id()]) >= max_users()) { if (!is_premium()) require_feature('bigger_team'); throw new RuntimeException('You\'ve reached the team limit for your plan.'); }
        $email = strtolower(trim($d['email'])); if (val("SELECT 1 FROM acc_users WHERE email = ?", [$email])) throw new ValidationError(['email' => 'This email already has a Nyatta Ploti login.']);
        $tok = bin2hex(random_bytes(16));
        insert('acc_users', ['account_id' => acc_id(), 'name' => trim($d['name']), 'email' => $email, 'phone' => normalize_phone(input('phone')), 'role' => $d['role'], 'invite_token_hash' => hash('sha256', $tok), 'invite_expires_at' => date('Y-m-d H:i:s', strtotime('+7 days'))]);
        $link = abs_url('invite.php', ['k' => $tok]);
        send_email(acc_id(), $email, 'Join ' . account()['name'] . ' on Nyatta Ploti', '<p>Hi ' . e($d['name']) . ',</p><p>' . e(me()['name']) . ' added you to <b>' . e(account()['name']) . '</b>. Set your password to get started:</p><p><a href="' . e($link) . '">' . e($link) . '</a></p>', 'team_invite');
        audit('team_invite', 'Invited ' . $email . ' as ' . $d['role']);
        json_ok(['link' => $link], 'Invite sent to ' . $email);
    }, 'manager'],
    'team-update' => [function () {
        $u = one("SELECT * FROM acc_users WHERE id = ? AND account_id = ?", [(int)input_int('id'), acc_id()]); if (!$u) throw new RuntimeException('Not found.');
        if ($u['role'] === 'owner' && (int)val("SELECT COUNT(*) FROM acc_users WHERE account_id = ? AND role = 'owner' AND is_active = 1", [acc_id()]) <= 1 && (input('role') !== 'owner' || input('is_active') === '0')) throw new RuntimeException('The account needs at least one active owner.');
        $row = [];
        if (in_array(input('role'), ['owner', 'manager', 'caretaker'], true)) { if (input('role') === 'owner' && !is_owner()) throw new RuntimeException('Only an owner can make someone an owner.'); $row['role'] = input('role'); }
        if (input('is_active') !== null) $row['is_active'] = (int)(input('is_active') === '1');
        if ($row) update('acc_users', $row, 'id = :id', ['id' => $u['id']]);
        json_ok([], 'Team member updated');
    }, 'manager'],
    /* plan */
    'plan-trial' => [function () {
        $acc = account(); if ($acc['trial_ends_at'] || $acc['premium_since'] || is_premium($acc)) throw new RuntimeException('Your free trial has already been used.');
        $days = (int)az_setting('trial_days'); if ($days < 1) throw new RuntimeException('Trials are not available right now.');
        update('acc_accounts', ['plan' => 'premium', 'plan_status' => 'trial', 'trial_ends_at' => date('Y-m-d H:i:s', strtotime("+$days days"))], 'id = :id', ['id' => $acc['id']]);
        notify_account((int)$acc['id'], "Premium trial started — $days days", 'Everything is unlocked. Explore M-Pesa matching, SMS reminders, water billing and the tenant portal.', 'fa-gift', page('plan'));
        audit('trial_start', "Started a $days-day Premium trial");
        json_ok(['redirect' => page('plan', ['welcome' => 1])], 'Premium trial started 🎉');
    }, 'manager'],
    'plan-upgrade' => [function () {
        $r = plan_start_premium(acc_id());
        if ($r['active']) json_ok(['redirect' => page('plan', ['welcome' => 1])], 'Premium is on — you\'ll be billed once houses are let');
        json_ok(['invoice_id' => $r['invoice']['id'], 'amount' => $r['invoice']['amount']], 'Invoice ready — pay to switch Premium on');
    }, 'manager'],
    'plan-pay' => [function () {
        $inv = one("SELECT * FROM az_plan_invoices WHERE id = ? AND account_id = ? AND status = 'unpaid'", [(int)input_int('id'), acc_id()]); if (!$inv) throw new RuntimeException('Invoice not found or already paid.');
        plan_stk_pay($inv, (string)input('phone'));
        json_ok(['redirect' => page('plan', ['paid' => 1])], 'Payment received — thank you!');
    }, 'manager'],
    'plan-downgrade' => [function () {
        $acc = account(); if (!is_premium($acc)) throw new RuntimeException('You are already on Free.');
        update('acc_accounts', ['plan' => 'free', 'plan_status' => 'active', 'trial_ends_at' => $acc['trial_ends_at'] ?? date('Y-m-d H:i:s')], 'id = :id', ['id' => $acc['id']]);
        audit('downgrade', 'Switched to Free'); json_ok(['redirect' => page('plan')], 'You\'re on Free now. Your data is safe.');
    }, 'manager'],
    /* help desk to Azania */
    'ticket-create' => [function () {
        $d = validate($_POST, ['subject' => 'required|max:160', 'body' => 'required', 'category' => 'required|in:question,bug,billing,feature,account,other']);
        $id = insert('az_tickets', ['number' => platform_no('ticket'), 'account_id' => acc_id(), 'opened_by' => me()['id'], 'subject' => $d['subject'], 'category' => $d['category'], 'priority' => is_premium() ? 'high' : 'normal', 'status' => 'open', 'last_message_at' => date('Y-m-d H:i:s')]);
        insert('az_ticket_messages', ['ticket_id' => $id, 'author_type' => 'user', 'author_id' => me()['id'], 'body' => $d['body'], 'attachment_path' => save_upload('attachment', 'support', ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])]);
        audit('ticket', 'Opened support ticket: ' . $d['subject']);
        json_ok(['redirect' => page('ticket', ['id' => $id])], 'Sent to Nyatta Ploti support');
    }],
    'ticket-reply' => [function () {
        $t = one("SELECT * FROM az_tickets WHERE id = ? AND account_id = ?", [(int)input_int('id'), acc_id()]); if (!$t) throw new RuntimeException('Not found.');
        $body = trim((string)input('body')); if ($body === '') throw new ValidationError(['body' => 'Write a message.']);
        insert('az_ticket_messages', ['ticket_id' => $t['id'], 'author_type' => 'user', 'author_id' => me()['id'], 'body' => $body, 'attachment_path' => save_upload('attachment', 'support', ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])]);
        update('az_tickets', ['status' => input('resolved') ? 'resolved' : 'pending_azania', 'last_message_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $t['id']]);
        json_ok([], 'Reply sent');
    }],
];
