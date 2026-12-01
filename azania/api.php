<?php
/** Azania console AJAX: /azania/api.php?r=action */
define('NY_APP', 'azania');
require dirname(__DIR__) . '/core/bootstrap.php';
require __DIR__ . '/nav.php';
header('X-Content-Type-Options: nosniff');
$az = require_az();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') json_fail('Use POST.', 405);
verify_csrf();
$need = function (string $perm) { if (!az_allowed($perm)) throw new RuntimeException('Your Azania role can\'t do that.'); };
$accOf = function (): array { $a = account((int)input_int('id'), true); if (!$a) throw new RuntimeException('Account not found.'); return $a; };
$r = (string)($_GET['r'] ?? '');
try {
    switch ($r) {
        /* ---------- accounts ---------- */
        case 'account-plan':
            $need('support'); $a = $accOf(); $id = (int)$a['id']; $note = trim((string)input('note'));
            switch (input('do')) {
                case 'trial':
                    $days = max(1, min(365, (int)input_int('days', 14)));
                    update('acc_accounts', ['plan' => 'premium', 'plan_status' => 'trial', 'trial_ends_at' => date('Y-m-d H:i:s', strtotime("+$days days")), 'comped_until' => null], 'id = :id', ['id' => $id]);
                    notify_account($id, 'Premium trial: ' . $days . ' days', 'Caretaker Go switched on every Premium feature for you. Enjoy!', 'fa-gift', page('plan'));
                    $msg = "Trial set to $days days"; break;
                case 'comp':
                    $until = input_date('until');
                    update('acc_accounts', ['plan' => 'premium', 'plan_status' => 'comped', 'comped_until' => $until, 'trial_ends_at' => null], 'id = :id', ['id' => $id]);
                    q("UPDATE az_plan_invoices SET status = 'void', note = CONCAT(COALESCE(note,''), ' (voided: gifted)') WHERE account_id = ? AND status = 'unpaid'", [$id]);
                    notify_account($id, 'Premium is on us 🎁', 'Caretaker Go gifted you Premium' . ($until ? ' until ' . fdate($until) : '') . '.', 'fa-gift', page('plan'));
                    $msg = 'Premium gifted' . ($until ? ' until ' . fdate($until) : ''); break;
                case 'premium':
                    update('acc_accounts', ['plan' => 'free', 'plan_status' => 'active', 'trial_ends_at' => null, 'comped_until' => null], 'id = :id', ['id' => $id]);
                    $res = as_account($id, fn() => plan_start_premium($id));
                    $msg = $res['invoice'] ? 'Invoice ' . $res['invoice']['number'] . ' raised — Premium switches on when paid' : 'Premium on (no let houses to bill yet)'; break;
                case 'free':
                    update('acc_accounts', ['plan' => 'free', 'plan_status' => 'active', 'trial_ends_at' => null, 'comped_until' => null], 'id = :id', ['id' => $id]);
                    notify_account($id, 'You\'re on the Free plan', 'Your data is safe. Go Premium any time from Plan & billing.', 'fa-circle-info', page('plan'));
                    $msg = 'Moved to Free'; break;
                default: throw new RuntimeException('Choose what to do.');
            }
            audit('az_plan', $msg . ($note ? " — $note" : ''), $id);
            json_ok([], $msg);
        case 'account-status':
            $need('support'); $a = $accOf();
            if (input('status') === 'suspended') {
                $reason = trim((string)input('reason')); if ($reason === '') throw new ValidationError(['reason' => 'Give a reason — the account will see it.']);
                update('acc_accounts', ['status' => 'suspended', 'suspended_reason' => $reason], 'id = :id', ['id' => $a['id']]);
                audit('az_suspend', 'Suspended: ' . $reason, (int)$a['id']); json_ok([], 'Account suspended');
            }
            update('acc_accounts', ['status' => 'active', 'suspended_reason' => null], 'id = :id', ['id' => $a['id']]);
            audit('az_reactivate', 'Reactivated', (int)$a['id']); json_ok([], 'Account reactivated');
        case 'account-notes':
            $a = $accOf(); update('acc_accounts', ['notes_azania' => nullable(mb_substr((string)input('notes'), 0, 5000))], 'id = :id', ['id' => $a['id']]);
            json_ok([], 'Notes saved');
        case 'impersonate':
            $need('support'); $a = $accOf();
            $owner = one("SELECT * FROM acc_users WHERE account_id = ? AND role = 'owner' AND is_active = 1 ORDER BY id LIMIT 1", [$a['id']]);
            if (!$owner) throw new RuntimeException('This account has no active owner.');
            audit('az_view_as', $az['name'] . ' opened the account as ' . $owner['email'], (int)$a['id']);
            json_ok(['redirect' => url('app/', ['impersonate' => impersonation_token((int)$owner['id'])])], 'Opening ' . $a['name']);

        /* ---------- billing ---------- */
        case 'invoice-run':
            $need('finance'); $per = preg_match('/^\d{4}-\d{2}$/', (string)input('period')) ? input('period') : date('Y-m');
            $res = plan_billing_run($per);
            json_ok(['redirect' => az_page('invoices', ['period' => $per])], count($res['created']) . ' invoices created, ' . $res['skipped'] . ' skipped');
        case 'enforce-run':
            $need('finance'); $res = plan_enforce();
            json_ok([], $res['past_due'] . ' now past due · ' . $res['lapsed'] . ' moved to Free');
        case 'invoice-pay':
            $need('finance');
            $inv = one("SELECT * FROM az_plan_invoices WHERE id = ? AND status = 'unpaid'", [(int)input_int('id')]); if (!$inv) throw new RuntimeException('Invoice not found or already paid.');
            $amt = (float)input_num('amount'); if ($amt <= 0) throw new ValidationError(['amount' => 'Enter the amount received.']);
            $method = in_array(input('method'), ['mpesa', 'bank', 'manual'], true) ? input('method') : 'manual';
            plan_payment_record((int)$inv['id'], $amt, $method, nullable(input('reference')));
            json_ok([], 'Payment recorded');
        case 'invoice-void':
            $need('finance');
            $inv = one("SELECT * FROM az_plan_invoices WHERE id = ? AND status = 'unpaid'", [(int)input_int('id')]); if (!$inv) throw new RuntimeException('Only unpaid invoices can be voided.');
            if ((float)$inv['paid'] > 0) throw new RuntimeException('Part of this invoice is paid; record the rest instead.');
            update('az_plan_invoices', ['status' => 'void'], 'id = :id', ['id' => $inv['id']]);
            audit('az_invoice_void', 'Voided ' . $inv['number'], (int)$inv['account_id']); json_ok([], 'Invoice voided');

        /* ---------- tickets ---------- */
        case 'ticket-reply':
            $need('support');
            $t = one("SELECT * FROM az_tickets WHERE id = ?", [(int)input_int('id')]); if (!$t) throw new RuntimeException('Ticket not found.');
            $body = trim((string)input('body')); if ($body === '') throw new ValidationError(['body' => 'Write something.']);
            $internal = input('internal') === '1';
            insert('az_ticket_messages', ['ticket_id' => $t['id'], 'author_type' => 'azania', 'author_id' => $az['id'], 'body' => $body, 'is_internal' => (int)$internal]);
            if (!$internal) {
                $st = in_array(input('status'), ['pending_customer', 'resolved', 'pending_azania'], true) ? input('status') : 'pending_customer';
                update('az_tickets', ['status' => $st, 'last_message_at' => date('Y-m-d H:i:s'), 'assigned_to' => $t['assigned_to'] ?: $az['id']], 'id = :id', ['id' => $t['id']]);
                notify_account((int)$t['account_id'], 'Caretaker Go support replied', $t['subject'], 'fa-life-ring', page('ticket', ['id' => $t['id']]), $t['opened_by'] ? (int)$t['opened_by'] : null);
                if ($u = one("SELECT * FROM acc_users WHERE id = ?", [$t['opened_by']])) send_email((int)$t['account_id'], $u['email'], 'Re: ' . $t['subject'] . ' [' . $t['number'] . ']', '<p>' . nl2br(e($body)) . '</p><p><a href="' . e(abs_url('app/?r=ticket&id=' . $t['id'])) . '">Reply in your dashboard</a></p>', 'support');
            }
            json_ok([], $internal ? 'Note added' : 'Reply sent');
        case 'ticket-update':
            $need('support');
            $t = one("SELECT * FROM az_tickets WHERE id = ?", [(int)input_int('id')]); if (!$t) throw new RuntimeException('Ticket not found.');
            update('az_tickets', ['status' => in_array(input('status'), ['open', 'pending_azania', 'pending_customer', 'resolved', 'closed'], true) ? input('status') : $t['status'],
                'priority' => in_array(input('priority'), ['low', 'normal', 'high', 'urgent'], true) ? input('priority') : $t['priority'],
                'assigned_to' => input_int('assigned_to') ?: null], 'id = :id', ['id' => $t['id']]);
            json_ok([], 'Ticket updated');

        /* ---------- platform ---------- */
        case 'announcement-save':
            $need('support');
            $title = trim((string)input('title')); if ($title === '') throw new ValidationError(['title' => 'Add a title.']);
            $row = ['title' => mb_substr($title, 0, 160), 'body' => nullable(input('body')), 'tone' => in_array(input('tone'), ['info', 'success', 'warning', 'promo'], true) ? input('tone') : 'info',
                'audience' => in_array(input('audience'), ['all', 'free', 'premium', 'trial'], true) ? input('audience') : 'all', 'link_url' => filter_var(input('link_url'), FILTER_VALIDATE_URL) ?: null,
                'starts_at' => input_date('starts_at') ? input_date('starts_at') . ' 00:00:00' : null, 'ends_at' => input_date('ends_at') ? input_date('ends_at') . ' 23:59:59' : null, 'is_active' => (int)(input('is_active') === '1')];
            if ($id = input_int('id')) update('az_announcements', $row, 'id = :id', ['id' => $id]); else insert('az_announcements', $row + ['created_by' => $az['id']]);
            audit('az_announcement', 'Announcement: ' . $title); json_ok([], 'Announcement saved');
        case 'announcement-delete':
            $need('support'); q("DELETE FROM az_announcement_dismissals WHERE announcement_id = ?", [(int)input_int('id')]); q("DELETE FROM az_announcements WHERE id = ?", [(int)input_int('id')]);
            json_ok([], 'Deleted');
        case 'settings-save':
            $need('owner'); $in = $_POST['s'] ?? []; $changed = [];
            foreach (AZ_DEFAULTS as $k => [$def, $label, $grp]) {
                if (!array_key_exists($k, $in)) continue;
                $v = trim((string)$in[$k]);
                if (is_numeric($def) && !is_numeric($v)) throw new ValidationError(["s[$k]" => 'Enter a number.']);
                if ($k === 'price_per_unit' && (float)$v < 0) throw new ValidationError(["s[$k]" => 'Price can\'t be negative.']);
                if ((string)az_setting($k) !== $v) $changed[] = "$k=$v";
                q("REPLACE INTO az_settings (skey, svalue, label, grp, updated_at) VALUES (?, ?, ?, ?, NOW())", [$k, $v, $label, $grp]);
            }
            if ($changed) audit('az_settings', 'Settings: ' . implode(', ', $changed));
            json_ok([], 'Settings saved');
        case 'admin-save':
            $need('owner');
            $name = trim((string)input('name')); $email = strtolower(trim((string)input('email'))); $pw = (string)input('password'); $id = input_int('id');
            if ($name === '') throw new ValidationError(['name' => 'Add a name.']);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new ValidationError(['email' => 'Enter a valid email.']);
            if (val("SELECT 1 FROM az_admins WHERE email = ? AND id <> ?", [$email, (int)$id])) throw new ValidationError(['email' => 'Someone already uses this email.']);
            if ((!$id && strlen($pw) < 8) || ($pw !== '' && strlen($pw) < 8)) throw new ValidationError(['password' => 'Use at least 8 characters.']);
            if ($id === (int)$az['id']) throw new RuntimeException('Edit your own account from another owner\'s login.');
            $row = ['name' => $name, 'email' => $email, 'role' => in_array(input('role'), ['owner', 'finance', 'support'], true) ? input('role') : 'support', 'is_active' => (int)(input('is_active') === '1')];
            if ($pw !== '') $row['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
            if ($id) update('az_admins', $row, 'id = :id', ['id' => $id]); else insert('az_admins', $row);
            audit('az_admin', ($id ? 'Updated' : 'Added') . ' Azania admin ' . $email . ' (' . $row['role'] . ')');
            json_ok([], 'Saved');
        default: json_fail('Unknown action.', 404);
    }
} catch (ValidationError $e) { json_fail($e->getMessage(), 422, $e->errors); }
catch (RuntimeException $e) { json_fail($e->getMessage(), 400); }
catch (Throwable $e) { error_log((string)$e); json_fail(config('app.env') === 'production' ? 'Something went wrong.' : $e->getMessage(), 500); }
